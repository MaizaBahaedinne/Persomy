<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\Site\Service;
use App\Models\TaxRate;
use App\Site\ContentRepository;
use App\Support\Money;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Grille de prix (colonnes séparées par des tabulations ou des points-virgules, une ligne par service ou sous-service) :
 * service · sous-service · prix HT · unité · marché min · marché max · base · référence · note · titre EN · titre AR.
 *
 * - Ligne sans sous-service : article du service principal. Base « Votre prix actuel » : le prix du CRM n'est
 *   pas modifié (seuls les repères vides sont remplis) ; sinon le prix est mis à jour.
 * - Ligne avec sous-service : le sous-service est créé sur le site (masqué, à publier depuis Site web) s'il
 *   n'existe pas, puis son article. Un article qui porte déjà la référence est rattaché au sous-service (prix de
 *   la grille s'il était « à définir », sinon conservé ; TVA inchangée ; repères vides complétés) ; un article
 *   déjà rattaché n'est jamais modifié.
 * Sans $apply, rien n'est écrit : le plan est seulement renvoyé.
 */
class CatalogPricingImporter
{
    private const UNITS = ['an' => 'year', 'année' => 'year', 'forfait' => 'flat', 'mois' => 'month', 'h' => 'hour', 'heure' => 'hour', 'j' => 'day', 'jour' => 'day', 'unité' => 'unit'];
    private const BASES = ['votre prix actuel' => 'current', 'marché' => 'market', 'estimation' => 'estimate'];

    /** @return list<string> lignes du compte rendu */
    public function run(string $text, bool $apply, ?int $userId = null): array
    {
        $rows = $this->parse($text);
        $parents = $this->parents();
        $missing = array_values(array_unique(array_filter(array_map(fn ($r) => isset($parents[$this->key($r['service'])]) ? null : $r['service'], $rows))));
        if ($missing !== []) {
            throw new InvalidArgumentException('Service(s) principal(aux) introuvable(s) sur le site : ' . implode(', ', $missing));
        }
        $skus = array_filter(array_column($rows, 'sku'));
        if (count($skus) !== count(array_unique($skus))) {
            throw new InvalidArgumentException('Référence en double dans la grille.');
        }

        $db = ContentRepository::db();
        $tax = TaxRate::query()->where('is_default', true)->value('id');
        $report = [];
        $counts = ['services' => 0, 'products' => 0, 'updated' => 0, 'skipped' => 0];
        $sort = [];
        foreach ($rows as $r) {
            $parent = $parents[$this->key($r['service'])];
            if ($r['sub'] === '') {
                $report[] = $this->parentProduct($parent, $r, $apply, $tax, $counts);
                continue;
            }
            $slug = Str::slug($r['sub']);
            $sub = $db->table('services')->where('parent_id', $parent->id)->where('slug', $slug)->first();
            $sort[$parent->id] ??= (int) $db->table('services')->where('parent_id', $parent->id)->max('sort_order');
            if ($sub === null) {
                $counts['services']++;
                $report[] = "+ sous-service « {$r['service']} › {$r['sub']} » (masqué sur le site)";
                if ($apply) {
                    $now = now()->format('Y-m-d H:i:s');
                    $id = $db->table('services')->insertGetId([
                        'parent_id' => $parent->id, 'slug' => $slug, 'icon' => $parent->icon, 'sort_order' => ++$sort[$parent->id],
                        'is_active' => 0, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                    foreach (['fr' => $r['sub'], 'en' => $r['title_en'], 'ar' => $r['title_ar']] as $locale => $title) {
                        if ($title !== '') {
                            $db->table('service_translations')->insert(['service_id' => $id, 'locale' => $locale, 'title' => $title]);
                        }
                    }
                    $sub = (object) ['id' => $id];
                }
            }
            $product = $sub ? Product::query()->where('site_service_id', $sub->id)->first() : null;
            if ($product !== null) {
                $counts['skipped']++;
                $report[] = "= article « {$r['sub']} » déjà au catalogue : inchangé";
                continue;
            }
            // Article déjà saisi avec cette référence : rattaché au sous-service, sans doublon ni changement de prix.
            $existing = $r['sku'] !== '' ? Product::query()->where('sku', $r['sku'])->first() : null;
            if ($existing !== null) {
                $label = $existing->name('fr') ?: '#' . $existing->id;
                if ($existing->site_service_id && ($sub === null || (int) $existing->site_service_id !== (int) $sub->id)) {
                    $counts['skipped']++;
                    $report[] = "! article {$r['sku']} « {$label} » déjà rattaché à un autre service : inchangé";
                    continue;
                }
                $counts['updated']++;
                $toDefine = (float) $existing->price == 0.0;
                if ($toDefine) {
                    $report[] = "~ article {$r['sku']} « {$label} » existant, rattaché à « {$r['service']} › {$r['sub']} » : prix à définir → {$r['price']} / {$r['unit']}";
                } else {
                    $gap = (float) $existing->price == (float) $r['price'] && $existing->unit === $r['unit'] ? '' : " (grille : {$r['price']} / {$r['unit']})";
                    $report[] = "~ article {$r['sku']} « {$label} » existant, rattaché à « {$r['service']} › {$r['sub']} » : prix conservé {$existing->price} / {$existing->unit}{$gap}";
                }
                if ($apply) {
                    $existing->update(['site_service_id' => $sub->id] + ($toDefine ? ['price' => $r['price'], 'unit' => $r['unit']] : []) + $this->emptyBenchmarks($existing, $r));
                }
                continue;
            }
            $counts['products']++;
            $report[] = "+ article {$r['sku']} « {$r['service']} › {$r['sub']} » : {$r['price']} / {$r['unit']}";
            $sku = $r['sku'] !== '' ? $r['sku'] : null;
            if ($apply) {
                Service::flush();
                Product::query()->create($this->attributes($r) + ['type' => 'service', 'site_service_id' => $sub->id, 'sku' => $sku, 'tax_rate_id' => $tax, 'is_active' => true]);
            }
        }
        if ($apply) {
            Service::flush();
            AuditLog::record('products.pricing_imported', null, [], $counts);
        }
        $report[] = sprintf('Sous-services créés : %d · articles créés : %d · articles mis à jour : %d · inchangés : %d%s',
            $counts['services'], $counts['products'], $counts['updated'], $counts['skipped'], $apply ? '' : ' (simulation : rien n’a été écrit)');
        return $report;
    }

    /** @return list<array<string,string>> */
    public function parse(string $text): array
    {
        $rows = [];
        foreach (preg_split('/\R/u', trim($text)) as $n => $line) {
            if (trim($line) === '') {
                continue;
            }
            $c = array_map(fn ($v) => trim(str_replace("\u{00A0}", ' ', $v)), explode(str_contains($line, "\t") ? "\t" : ';', $line));
            $c = array_pad($c, 11, '');
            $unit = self::UNITS[mb_strtolower($c[3])] ?? null;
            $basis = self::BASES[mb_strtolower($c[6])] ?? null;
            $price = Money::parse($c[2]);
            if ($c[0] === '' || $unit === null || $basis === null || !is_numeric($price)) {
                throw new InvalidArgumentException('Ligne ' . ($n + 1) . ' illisible (service, prix, unité ou base) : ' . mb_substr($line, 0, 80));
            }
            $num = fn ($v) => $v === '' ? null : (is_numeric($x = Money::parse($v)) ? $x : throw new InvalidArgumentException('Ligne ' . ($n + 1) . ' : montant « ' . $v . ' » illisible'));
            $rows[] = [
                'service' => $c[0], 'sub' => $c[1], 'price' => $price, 'unit' => $unit, 'min' => $num($c[4]), 'max' => $num($c[5]),
                'basis' => $basis, 'sku' => mb_strtoupper($c[7]), 'note' => mb_substr($c[8], 0, 2000), 'title_en' => mb_substr($c[9], 0, 200), 'title_ar' => mb_substr($c[10], 0, 200),
            ];
        }
        return $rows;
    }

    /** @param array<string,int> $counts */
    private function parentProduct(object $parent, array $r, bool $apply, ?int $tax, array &$counts): string
    {
        $product = Product::query()->where('site_service_id', $parent->id)->first();
        if ($product === null) {
            $counts['products']++;
            if ($apply) {
                Product::query()->create($this->attributes($r) + ['type' => 'service', 'site_service_id' => $parent->id, 'sku' => null, 'tax_rate_id' => $tax, 'is_active' => true]);
            }
            return "+ article « {$r['service']} » : {$r['price']} / {$r['unit']}";
        }
        $fill = $this->emptyBenchmarks($product, $r);
        if ($r['basis'] !== 'current') {
            $fill += ['price' => $r['price'], 'unit' => $r['unit']];
        }
        if ($fill === []) {
            $counts['skipped']++;
            return "= article « {$r['service']} » : inchangé";
        }
        $counts['updated']++;
        if ($apply) {
            $product->update($fill);
        }
        return isset($fill['price'])
            ? "~ article « {$r['service']} » : prix " . $product->price . ' → ' . $r['price'] . " / {$r['unit']}"
            : "~ article « {$r['service']} » : prix inchangé (" . $product->price . '), repères internes complétés';
    }

    /** Repères internes de la grille, seulement pour ceux qui sont vides dans l'article. @return array<string,mixed> */
    private function emptyBenchmarks(Product $product, array $r): array
    {
        return array_filter([
            'market_min' => $product->market_min === null ? $r['min'] : null,
            'market_max' => $product->market_max === null ? $r['max'] : null,
            'price_basis' => $product->price_basis === null ? $r['basis'] : null,
            'internal_notes' => blank($product->internal_notes) && $r['note'] !== '' ? $r['note'] : null,
        ], fn ($v) => $v !== null);
    }

    /** @return array<string,mixed> */
    private function attributes(array $r): array
    {
        return ['unit' => $r['unit'], 'price' => $r['price'], 'market_min' => $r['min'], 'market_max' => $r['max'], 'price_basis' => $r['basis'], 'internal_notes' => $r['note'] !== '' ? $r['note'] : null];
    }

    /** Services principaux du site par titre français normalisé. @return array<string,object> */
    private function parents(): array
    {
        $db = ContentRepository::db();
        $out = [];
        foreach ($db->table('services')->whereNull('parent_id')->get(['id', 'slug', 'icon']) as $s) {
            foreach ($db->table('service_translations')->where('service_id', $s->id)->pluck('title') as $title) {
                $out[$this->key((string) $title)] ??= $s;
            }
        }
        return $out;
    }

    private function key(string $title): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', str_replace(['’', '‘'], "'", $title))));
    }
}
