<?php

namespace App\Models\Site;

use Illuminate\Support\Facades\DB;
use Throwable;

/** Services du site vitrine (services + service_translations), en lecture seule. */
final class Service
{
    /** @var array<int,array<string,array{title:string,summary:string}>>|null */
    private static ?array $cache = null;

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

    /** @return array{title:string,summary:string}|null */
    public static function translation(int $id, string $locale): ?array
    {
        $t = self::all()[$id] ?? [];
        return $t[$locale] ?? $t['fr'] ?? (reset($t) ?: null);
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
