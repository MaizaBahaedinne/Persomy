<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Site\SiteSetting;
use App\Support\SettingsSchema;
use Illuminate\Support\Facades\Cache;

/** Paramètres de la société (clé / valeur), mis en cache. Toute modification est journalisée. */
class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'crm.settings';

    /** Paramètres du CRM, plus les coordonnées lues en direct dans les paramètres du site. @return array<string,string|null> */
    public static function allValues(): array
    {
        $values = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());
        foreach (SettingsSchema::FROM_SITE as $key => $siteKey) {
            $values[$key] = SiteSetting::get($siteKey);
        }
        return $values;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = isset(SettingsSchema::FROM_SITE[$key]) ? SiteSetting::get(SettingsSchema::FROM_SITE[$key]) : (static::allValues()[$key] ?? null);
        return $value === null || $value === '' ? $default : $value;
    }

    /** @param array<string,string|null> $values */
    public static function put(array $values): void
    {
        $current = static::allValues();
        $old = [];
        $new = [];
        foreach ($values as $key => $value) {
            if (isset(SettingsSchema::FROM_SITE[$key])) {
                continue; // jamais écrit par le CRM
            }
            $value = $value === null ? null : (string) $value;
            if (($current[$key] ?? null) === $value) {
                continue;
            }
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
            $old[$key] = $current[$key] ?? null;
            $new[$key] = $value;
        }
        Cache::forget(self::CACHE_KEY);
        if ($new !== []) {
            AuditLog::record('settings.updated', null, $old, $new);
        }
    }
}
