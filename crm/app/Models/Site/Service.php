<?php

namespace App\Models\Site;

use Illuminate\Support\Facades\DB;
use Throwable;

/** Services et sous-services du site vitrine (services + service_translations), en lecture seule. */
final class Service
{
    /** @var array<int,array<string,array{title:string,summary:string}>>|null */
    private static ?array $cache = null;

    /** @var array<int,object{id:int,parent_id:?int,sort_order:int,is_active:bool}>|null */
    private static ?array $rows = null;

    /** @return array<int,array<string,array{title:string,summary:string}>> id => locale => {title, summary} */
    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = [];
            try {
                $rows = DB::connection('site')->table('service_translations')->get(['service_id', 'locale', 'title', 'summary']);
                foreach ($rows as $r) {
                    self::$cache[(int) $r->service_id][$r->locale] = ['title' => (string) $r->title, 'summary' => (string) $r->summary];
                }
            } catch (Throwable) {
                // table absente (développement sans le site)
            }
        }
        return self::$cache;
    }

    /** @return array<int,object> id => {id, parent_id, sort_order, is_active}, dans l'ordre du site */
    public static function rows(): array
    {
        if (self::$rows === null) {
            self::$rows = [];
            try {
                foreach (DB::connection('site')->table('services')->orderBy('sort_order')->orderBy('id')->get(['id', 'parent_id', 'sort_order', 'is_active']) as $r) {
                    self::$rows[(int) $r->id] = (object) ['id' => (int) $r->id, 'parent_id' => $r->parent_id ? (int) $r->parent_id : null, 'sort_order' => (int) $r->sort_order, 'is_active' => (bool) $r->is_active];
                }
            } catch (Throwable) {
                // table absente (développement sans le site)
            }
        }
        return self::$rows;
    }

    /** @return array{title:string,summary:string}|null */
    public static function translation(int $id, string $locale): ?array
    {
        $t = self::all()[$id] ?? [];
        return $t[$locale] ?? $t['fr'] ?? (reset($t) ?: null);
    }

    public static function title(int $id, string $locale): string
    {
        $t = self::translation($id, $locale)['title'] ?? '';
        return $t !== '' ? $t : '#' . $id;
    }

    /** Service principal d'un service (lui-même s'il n'a pas de parent). */
    public static function rootId(int $id): int
    {
        return self::rows()[$id]->parent_id ?? $id;
    }

    /** « Service › Sous-service » pour un sous-service, sinon le titre seul. */
    public static function path(int $id, string $locale): string
    {
        $parent = self::rows()[$id]->parent_id ?? null;
        return ($parent ? self::title($parent, $locale) . ' › ' : '') . self::title($id, $locale);
    }

    /**
     * Arborescence pour les listes déroulantes : services principaux puis leurs sous-services.
     *
     * @return list<array{id:int,title:string,children:list<array{id:int,title:string}>}>
     */
    public static function tree(string $locale): array
    {
        $rows = self::rows();
        $out = [];
        foreach ($rows as $r) {
            if ($r->parent_id === null || !isset($rows[$r->parent_id])) {
                $out[$r->id] = ['id' => $r->id, 'title' => self::title($r->id, $locale), 'children' => []];
            }
        }
        foreach ($rows as $r) {
            if ($r->parent_id !== null && isset($out[$r->parent_id])) {
                $out[$r->parent_id]['children'][] = ['id' => $r->id, 'title' => self::title($r->id, $locale)];
            }
        }
        return array_values($out);
    }

    /** Le service et ses sous-services. @return list<int> */
    public static function withChildren(int $id): array
    {
        return [$id, ...array_keys(array_filter(self::rows(), fn ($r) => $r->parent_id === $id))];
    }

    public static function flush(): void
    {
        self::$cache = null;
        self::$rows = null;
    }
}
