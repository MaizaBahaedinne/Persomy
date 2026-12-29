<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Site\Service;
use App\Services\CatalogPricingImporter;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CrmPricingImportTest extends CrmTestCase
{
    private function siteService(string $slug, string $title, ?int $parent = null): int
    {
        $id = DB::connection('site')->table('services')->insertGetId(['slug' => $slug, 'parent_id' => $parent, 'icon' => 'web', 'is_active' => 1, 'sort_order' => 1]);
        DB::connection('site')->table('service_translations')->insert(['service_id' => $id, 'locale' => 'fr', 'title' => $title]);
        return $id;
    }

    public function test_pricing_grid_creates_hidden_sub_services_and_products(): void
    {
        $web = $this->siteService('sites-web', 'Sites web sur mesure');
        $ai = $this->siteService('intelligence-artificielle', 'L’IA utile au quotidien');
        Service::flush();
        $webProduct = Product::query()->create(['type' => 'service', 'site_service_id' => $web, 'unit' => 'year', 'price' => 300, 'is_active' => true]);
        $aiProduct = Product::query()->create(['type' => 'service', 'site_service_id' => $ai, 'unit' => 'flat', 'price' => 0, 'is_active' => true]);

        $grid = implode("\n", [
            "Sites web sur mesure\t\t300\tan\t\t\tVotre prix actuel\t\t\t\t",
            "Sites web sur mesure\tDéveloppement\t1 100\tforfait\t800\t3 000\tMarché\tWEB-DEV\tÀ partir de : site vitrine\tDevelopment\tالتطوير",
            "Sites web sur mesure\tSEO\t400\tmois\t349\t949\tMarché\tWEB-SEO\tOffre d'entrée\tSEO\tSEO",
            "L'IA utile au quotidien\t\t2 700\tforfait\t3 000\t12 000\tMarché\t\tÀ partir de\t\t",
            "L'IA utile au quotidien\tDéveloppement\t4 000\tforfait\t\t\tEstimation\tIA-DEV\t10 jours à 400\tDevelopment\tالتطوير",
        ]);
        $importer = app(CatalogPricingImporter::class);

        // Simulation : rien n'est écrit.
        $plan = $importer->run($grid, false);
        $this->assertStringContainsString('simulation', end($plan));
        $this->assertSame(2, Product::query()->count());
        $this->assertSame(2, DB::connection('site')->table('services')->count());

        $importer->run($grid, true);
        $dev = DB::connection('site')->table('services')->where('parent_id', $web)->where('slug', 'developpement')->first();
        $this->assertNotNull($dev);
        $this->assertSame(0, (int) $dev->is_active, 'masqué sur le site jusqu’à publication');
        $this->assertNotNull(DB::connection('site')->table('services')->where('parent_id', $ai)->where('slug', 'developpement')->first(), 'même identifiant sous un autre parent');
        $this->assertSame('التطوير', DB::connection('site')->table('service_translations')->where('service_id', $dev->id)->where('locale', 'ar')->value('title'));

        $p = Product::query()->where('sku', 'WEB-DEV')->sole();
        $this->assertSame(['1100.000', 'flat', '800.000', '3000.000', 'market'], [$p->price, $p->unit, $p->market_min, $p->market_max, $p->price_basis]);
        $this->assertSame('Sites web sur mesure – Développement', $p->name('fr'));
        $this->assertSame('month', Product::query()->where('sku', 'WEB-SEO')->value('unit'));

        // « Votre prix actuel » : prix inchangé ; sinon le prix du service est mis à jour.
        $this->assertSame('300.000', $webProduct->fresh()->price);
        $this->assertSame('current', $webProduct->fresh()->price_basis);
        $this->assertSame('2700.000', $aiProduct->fresh()->price);

        // Relancer ne modifie pas les articles existants.
        Product::query()->where('sku', 'WEB-DEV')->update(['price' => 1250]);
        $importer->run($grid, true);
        $this->assertSame('1250.000', Product::query()->where('sku', 'WEB-DEV')->value('price'));
        $this->assertSame(5, Product::query()->count());

        // Les repères internes ne sont jamais imprimés.
        $this->actingAsRole('admin');
        $this->get(route('products.edit', $p))->assertOk()->assertSee('À partir de : site vitrine');
    }

    public function test_unknown_service_or_bad_line_is_refused(): void
    {
        $this->siteService('sites-web', 'Sites web sur mesure');
        $importer = app(CatalogPricingImporter::class);
        $this->expectException(InvalidArgumentException::class);
        $importer->run("Service inconnu\tAudit\t400\tforfait\t\t\tMarché\tX-1\t\t\t", true);
    }

    public function test_command_runs_as_simulation_by_default(): void
    {
        $this->siteService('sites-web', 'Sites web sur mesure');
        Service::flush();
        $file = tempnam(sys_get_temp_dir(), 'grid');
        file_put_contents($file, "Sites web sur mesure;Audit;400;forfait;450;1 200;Marché;WEB-AUD;Comparé aux audits SEO;Audit;التدقيق\n");
        $this->artisan('crm:import-pricing', ['file' => $file])->expectsOutputToContain('simulation')->assertSuccessful();
        $this->assertSame(0, Product::query()->count());
        $this->artisan('crm:import-pricing', ['file' => $file, '--apply' => true])->assertSuccessful();
        $this->assertSame(1, Product::query()->count());
        unlink($file);
    }

    public function test_existing_products_with_the_same_reference_are_linked_not_duplicated(): void
    {
        $web = $this->siteService('sites-web', 'Sites web sur mesure');
        $other = $this->siteService('conseil', 'Conseil et intégration');
        Service::flush();
        $manual = Product::query()->create(['type' => 'service', 'sku' => 'WEB-DEV', 'name_fr' => 'Développement site', 'unit' => 'flat', 'price' => 1000, 'is_active' => true]);
        $toDefine = Product::query()->create(['type' => 'service', 'sku' => 'WEB-HEB', 'name_fr' => 'Site web – Hébergement', 'unit' => 'unit', 'price' => 0, 'is_active' => true, 'tax_rate_id' => null]);
        $taken = Product::query()->create(['type' => 'service', 'sku' => 'WEB-SEO', 'site_service_id' => $other, 'unit' => 'month', 'price' => 400, 'is_active' => true]);
        $grid = "Sites web sur mesure;Développement;1 100;forfait;800;3 000;Marché;WEB-DEV;À partir de;Development;التطوير\n"
            . "Sites web sur mesure;SEO;400;mois;349;949;Marché;WEB-SEO;Entrée;SEO;SEO\n"
            . "Sites web sur mesure;Hébergement;140;an;99;379;Marché;WEB-HEB;Mutualisé;Hosting;الاستضافة\n";

        $plan = implode("\n", app(CatalogPricingImporter::class)->run($grid, false));
        $this->assertStringContainsString('prix conservé 1000.000 / flat (grille : 1100 / flat)', $plan);
        $this->assertStringContainsString('déjà rattaché à un autre service', $plan);

        app(CatalogPricingImporter::class)->run($grid, true);
        $this->assertSame(3, Product::query()->count(), 'aucun doublon');
        $this->assertStringContainsString('prix à définir → 140 / year', $plan);
        $toDefine->refresh();
        $this->assertSame(['140.000', 'year', null], [$toDefine->price, $toDefine->unit, $toDefine->tax_rate_id], 'prix de la grille, TVA inchangée');
        Service::flush();
        $this->assertSame('Site web – Hébergement', $toDefine->name('fr'), 'la désignation saisie prime');
        $this->assertSame('الاستضافة', explode(' – ', $toDefine->name('ar'))[1], 'sans désignation arabe : titre du site');
        $dev = DB::connection('site')->table('services')->where('parent_id', $web)->where('slug', 'developpement')->value('id');
        $manual->refresh();
        $this->assertSame((int) $dev, $manual->site_service_id);
        $this->assertSame(['1000.000', '800.000', 'market'], [$manual->price, $manual->market_min, $manual->price_basis]);
        $this->assertSame($other, $taken->fresh()->site_service_id);
    }
}
