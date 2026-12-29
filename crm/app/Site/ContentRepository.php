<?php

namespace App\Site;

use App\Models\AuditLog;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** Lecture et écriture des contenus du site (tables du site, connexion « site »), selon ContentTypes. */
final class ContentRepository
{
    public const LOCALES = ['fr', 'en', 'ar'];

    public static function db(): ConnectionInterface
    {
        return DB::connection('site');
    }

    /**
     * Transaction sur la base du site. En test, les connexions « site » et CRM partagent la même connexion SQLite,
     * déjà en transaction : on exécute alors directement (le test est annulé en bloc à la fin).
     *
     * @template T
     * @param callable():T $callback
     * @return T
     */
    public static function transaction(callable $callback): mixed
    {
        $db = self::db();
        if ($db->transactionLevel() === 0 && $db->getPdo()->inTransaction()) {
            return $callback();
        }
        return $db->transaction($callback);
    }

    /** Lignes avec « label » (champ principal dans la langue de l'utilisateur, avec repli) et « locales » remplies. @return list<object> */
    public static function list(array $def, ?string $status = null): array
    {
        $q = self::db()->table($def['table']);
        if ($status !== null && $def['publish'] !== null) {
            $def['publish'] === 'status' ? $q->where('status', $status) : $q->where('is_active', $status === 'published' ? 1 : 0);
        }
        foreach ($def['order'] as [$col, $dir]) {
            $q->orderBy($col, $dir);
        }
        $rows = $q->get()->all();
        if ($def['type'] === 'services') {
            $rows = self::asTree($rows);
        }
        $tr = self::translations($def, array_map(fn ($r) => (int) $r->id, $rows));
        foreach ($rows as $row) {
            $row->tr = $tr[(int) $row->id] ?? [];
            $row->label = self::label($def, $row->tr);
            $row->locales = array_keys(array_filter($row->tr, fn ($t) => trim((string) ($t[$def['main']] ?? '')) !== ''));
        }
        return $rows;
    }

    public static function find(array $def, int $id): ?object
    {
        $row = self::db()->table($def['table'])->where('id', $id)->first();
        if ($row === null) {
            return null;
        }
        $row->tr = self::translations($def, [$id])[$id] ?? [];
        $row->label = self::label($def, $row->tr);
        return $row;
    }

    /** @return array<int,array<string,array<string,mixed>>> [id => [langue => champs]] */
    public static function translations(array $def, array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $out = [];
        foreach (self::db()->table($def['tr_table'])->whereIn($def['fk'], $ids)->get() as $t) {
            $out[(int) $t->{$def['fk']}][$t->locale] = (array) $t;
        }
        return $out;
    }

    /** Champ principal dans la langue de l'interface, sinon français, anglais, arabe. */
    public static function label(array $def, array $tr): string
    {
        foreach (array_unique([app()->getLocale(), 'fr', 'en', 'ar']) as $locale) {
            $v = trim((string) ($tr[$locale][$def['main']] ?? ''));
            if ($v !== '') {
                return $v;
            }
        }
        return __('site.untitled');
    }

    /** Options d'une liste déroulante. @return array<string,string> */
    public static function options(string $source): array
    {
        if ($source === 'icons') {
            return collect(ContentTypes::ICONS)->mapWithKeys(fn ($i) => [$i => __('site.icons.' . $i)])->all();
        }
        $type = ['project_categories' => 'project-categories', 'blog_categories' => 'blog-categories', 'realisations' => 'realisations', 'parent_services' => 'services'][$source];
        $def = ContentTypes::get($type);
        $rows = self::list($def, $source === 'realisations' ? 'published' : null);
        if ($source === 'parent_services') {
            // Un seul niveau : seuls les services principaux peuvent recevoir des sous-services.
            $rows = array_filter($rows, fn ($r) => empty($r->parent_id));
        }
        return collect($rows)->mapWithKeys(fn ($r) => [(string) $r->id => $r->label])->all();
    }

    /**
     * Valide le formulaire comme l'ancien /admin et enregistre (images comprises). Lève ValidationException.
     */
    public static function save(array $def, Request $request, ?object $existing): int
    {
        $errors = [];
        $tr = self::cleanTranslations($def, (array) $request->input('tr', []), $errors);
        $data = self::cleanFields($def, $request, $existing, $tr, $errors);

        // Images : traitées seulement si le reste est valide ; l'ancien fichier n'est supprimé qu'après l'enregistrement.
        $new = [];
        $replaced = [];
        foreach ($def['images'] as $col => $folder) {
            $data[$col] = $existing->{$col} ?? null;
            $file = $request->file('image_' . $col);
            if ($file instanceof UploadedFile) {
                if ($errors !== []) {
                    $errors[] = __('site.errors.reselect_file');
                    continue;
                }
                try {
                    $new[$col] = SiteUploader::store($file, $folder);
                    $data[$col] = $new[$col];
                } catch (RuntimeException $e) {
                    $errors[] = $e->getMessage();
                }
            } elseif ($request->boolean('remove_' . $col)) {
                $data[$col] = null;
            }
            if (($existing->{$col} ?? null) !== null && $data[$col] !== $existing->{$col}) {
                $replaced[$col] = $existing->{$col};
            }
        }
        $cleanup = function (array $files) use ($def): void {
            foreach ($files as $col => $name) {
                SiteUploader::delete($name, $def['images'][$col]);
            }
        };

        if ($errors !== []) {
            $cleanup($new);
            throw ValidationException::withMessages(['site' => array_values(array_unique($errors))]);
        }

        try {
            $id = self::transaction(function () use ($def, $data, $tr, $existing): int {
                $now = now()->format('Y-m-d H:i:s');
                if ($def['published_at'] === 'auto') {
                    $data['published_at'] = $data['status'] === 'published' ? ($existing->published_at ?? $now) : ($existing->published_at ?? null);
                }
                if ($def['published_at'] === 'field' && $data['status'] === 'published' && $data['published_at'] === null) {
                    $data['published_at'] = $now;
                }
                if ($existing === null) {
                    $id = (int) self::db()->table($def['table'])->insertGetId($data + ['created_at' => $now, 'updated_at' => $now]);
                } else {
                    $id = (int) $existing->id;
                    self::db()->table($def['table'])->where('id', $id)->update($data + ['updated_at' => $now]);
                }
                self::saveTranslations($def, $id, $tr);
                return $id;
            });
        } catch (\Throwable $e) {
            $cleanup($new);
            report($e);
            throw ValidationException::withMessages(['site' => [__('site.errors.technical')]]);
        }
        $cleanup($replaced);
        AuditLog::record('site.' . $def['type'] . '.' . ($existing ? 'updated' : 'created'), null, [], ['id' => $id] + array_intersect_key($data, ['slug' => 1, 'status' => 1, 'is_active' => 1]));
        return $id;
    }

    public static function delete(array $def, object $row): void
    {
        if ($def['type'] === 'services' && self::db()->table('services')->where('parent_id', $row->id)->exists()) {
            throw ValidationException::withMessages(['site' => [__('site.errors.has_children')]]);
        }
        self::transaction(function () use ($def, $row): void {
            self::db()->table($def['tr_table'])->where($def['fk'], $row->id)->delete();
            self::db()->table($def['table'])->where('id', $row->id)->delete();
        });
        foreach ($def['images'] as $col => $folder) {
            SiteUploader::delete($row->{$col} ?? null, $folder);
        }
        AuditLog::record('site.' . $def['type'] . '.deleted', null, ['id' => $row->id, 'label' => $row->label]);
    }

    /** Publie ou dépublie (statut brouillon/publié, ou actif/inactif). */
    public static function toggle(array $def, object $row): bool
    {
        $now = now()->format('Y-m-d H:i:s');
        if ($def['publish'] === 'status') {
            $on = $row->status !== 'published';
            self::db()->table($def['table'])->where('id', $row->id)->update([
                'status' => $on ? 'published' : 'draft', 'published_at' => $on ? ($row->published_at ?? $now) : $row->published_at, 'updated_at' => $now,
            ]);
        } else {
            $on = !(bool) $row->is_active;
            self::db()->table($def['table'])->where('id', $row->id)->update(['is_active' => $on ? 1 : 0, 'updated_at' => $now]);
        }
        AuditLog::record('site.' . $def['type'] . '.' . ($on ? 'published' : 'unpublished'), null, [], ['id' => $row->id]);
        return $on;
    }

    public static function isPublished(array $def, object $row): bool
    {
        return $def['publish'] === 'status' ? $row->status === 'published' : (bool) ($row->is_active ?? true);
    }

    /** @param list<string> $errors @return array<string,array<string,string>> */
    private static function cleanTranslations(array $def, array $posted, array &$errors): array
    {
        $clean = [];
        $hasMain = false;
        foreach (self::LOCALES as $locale) {
            $row = is_array($posted[$locale] ?? null) ? $posted[$locale] : [];
            $filled = false;
            foreach ($def['tr'] as $field => [$max]) {
                $value = is_string($row[$field] ?? null) ? trim(str_replace("\r\n", "\n", $row[$field])) : '';
                if (mb_strlen($value) > $max) {
                    $errors[] = __('site.errors.too_long', ['field' => __('site.fields.' . $field), 'max' => $max, 'locale' => strtoupper($locale)]);
                }
                $clean[$locale][$field] = $value;
                $filled = $filled || $value !== '';
            }
            if ($filled && $clean[$locale][$def['main']] === '') {
                $errors[] = __('site.errors.main_required', ['field' => __('site.fields.' . $def['main']), 'locale' => strtoupper($locale)]);
            }
            $hasMain = $hasMain || $clean[$locale][$def['main']] !== '';
        }
        if (!$hasMain) {
            $errors[] = __('site.errors.one_locale');
        }
        return $clean;
    }

    /** @param list<string> $errors @return array<string,mixed> */
    private static function cleanFields(array $def, Request $request, ?object $existing, array $tr, array &$errors): array
    {
        $data = [];
        foreach ($def['fields'] as $name => $spec) {
            $label = __('site.fields.' . $name);
            $raw = trim((string) $request->input($name, ''));
            switch ($spec[0]) {
                case 'slug':
                    $slug = Str::slug($raw);
                    if ($slug === '') {
                        foreach (self::LOCALES as $locale) {
                            if ($tr[$locale][$def['main']] !== '') {
                                $slug = Str::slug($tr[$locale][$def['main']]);
                                break;
                            }
                        }
                    }
                    if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) || strlen($slug) > 120 || in_array($slug, $def['reserved'], true)) {
                        $errors[] = __('site.errors.slug');
                    } elseif (self::db()->table($def['table'])->where('slug', $slug)->where('id', '<>', $existing->id ?? 0)
                        // Services : identifiant unique parmi les services de même parent.
                        ->when(isset($def['fields']['parent_id']), fn ($q) => ($p = (int) $request->input('parent_id')) > 0 ? $q->where('parent_id', $p) : $q->whereNull('parent_id'))
                        ->exists()) {
                        $errors[] = __('site.errors.slug_taken');
                    }
                    $data[$name] = $slug;
                    break;
                case 'status':
                    $data[$name] = $raw === 'published' ? 'published' : 'draft';
                    break;
                case 'bool':
                    $data[$name] = $request->boolean($name) ? 1 : 0;
                    break;
                case 'sort':
                    $data[$name] = max(-9999, min(9999, (int) $raw));
                    break;
                case 'text':
                    if (mb_strlen($raw) > $spec[1]) {
                        $errors[] = __('site.errors.field_too_long', ['field' => $label, 'max' => $spec[1]]);
                    }
                    $data[$name] = $name === 'author' ? mb_substr($raw, 0, $spec[1]) : ($raw !== '' ? $raw : null);
                    break;
                case 'url':
                    if ($raw !== '' && (mb_strlen($raw) > 255 || !filter_var($raw, FILTER_VALIDATE_URL) || !str_starts_with(strtolower($raw), 'https://'))) {
                        $errors[] = __('site.errors.url', ['field' => $label]);
                    }
                    $data[$name] = $raw !== '' ? $raw : null;
                    break;
                case 'year':
                    if ($raw !== '' && (!preg_match('/^(19|20)\d{2}$/', $raw) || (int) $raw > (int) date('Y'))) {
                        $errors[] = __('site.errors.year', ['field' => $label]);
                    }
                    $data[$name] = $raw !== '' ? (int) $raw : null;
                    break;
                case 'date':
                    $d = $raw !== '' ? \DateTimeImmutable::createFromFormat('!Y-m-d', $raw) : null;
                    if ($raw !== '' && ($d === false || $d->format('Y-m-d') !== $raw)) {
                        $errors[] = __('site.errors.date', ['field' => $label]);
                    }
                    $data[$name] = $raw !== '' ? $raw : null;
                    break;
                case 'datetime':
                    $d = $raw !== '' && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $raw) ? \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $raw) : null;
                    if ($raw !== '' && !$d) {
                        $errors[] = __('site.errors.date', ['field' => $label]);
                    }
                    $data[$name] = $d ? $d->format('Y-m-d H:i:00') : null;
                    break;
                case 'select':
                    $options = self::options($spec[1]);
                    if ($spec[1] === 'icons') {
                        if (!isset($options[$raw])) {
                            $errors[] = __('site.errors.select', ['field' => $label]);
                        }
                        $data[$name] = isset($options[$raw]) ? $raw : 'code';
                    } else {
                        if ($raw !== '' && $raw !== '0' && !isset($options[$raw])) {
                            $errors[] = __('site.errors.select', ['field' => $label]);
                        }
                        $data[$name] = isset($options[$raw]) ? (int) $raw : null;
                    }
                    if ($spec[1] === 'parent_services' && $data[$name] !== null && $existing !== null) {
                        if ($data[$name] === (int) $existing->id) {
                            $errors[] = __('site.errors.parent_self');
                        } elseif (self::db()->table('services')->where('parent_id', $existing->id)->exists()) {
                            $errors[] = __('site.errors.parent_has_children');
                        }
                    }
                    break;
            }
        }
        return $data;
    }

    /** Services principaux, chacun suivi de ses sous-services (ordre du site). @param list<object> $rows @return list<object> */
    private static function asTree(array $rows): array
    {
        $ids = array_map(fn ($r) => (int) $r->id, $rows);
        $children = [];
        foreach ($rows as $r) {
            if (!empty($r->parent_id) && in_array((int) $r->parent_id, $ids, true)) {
                $children[(int) $r->parent_id][] = $r;
            }
        }
        $out = [];
        foreach ($rows as $r) {
            if (empty($r->parent_id) || !in_array((int) $r->parent_id, $ids, true)) {
                $out[] = $r;
                array_push($out, ...($children[(int) $r->id] ?? []));
            }
        }
        return $out;
    }

    /** @param array<string,array<string,string>> $tr */
    private static function saveTranslations(array $def, int $id, array $tr): void
    {
        foreach (self::LOCALES as $locale) {
            $values = $tr[$locale] ?? [];
            $key = [$def['fk'] => $id, 'locale' => $locale];
            if (implode('', $values) === '') {
                self::db()->table($def['tr_table'])->where($key)->delete();
            } else {
                self::db()->table($def['tr_table'])->updateOrInsert($key, $values);
            }
        }
    }
}
