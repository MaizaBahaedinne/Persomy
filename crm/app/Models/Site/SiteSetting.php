<?php

namespace App\Models\Site;

use Illuminate\Support\Facades\DB;
use Throwable;

/** Lecture des paramètres du site vitrine (table `site_settings`). Le CRM ne les modifie pas. */
final class SiteSetting
{
    /** @var array<string,string>|null */
    private static ?array $cache = null;

    /** @return array<string,string> */
    public static function all(): array
    {
        if (self::$cache === null) {
            try {
                self::$cache = DB::connection('site')->table('site_settings')->pluck('setting_value', 'setting_key')
                    ->map(fn ($v) => (string) $v)->all();
            } catch (Throwable) {
                self::$cache = []; // table absente (environnement de développement sans le site)
            }
        }
        return self::$cache;
    }

    public static function get(string $key): ?string
    {
        $v = self::all()[$key] ?? '';
        return $v === '' ? null : $v;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
