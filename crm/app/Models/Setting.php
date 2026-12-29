<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Paramètres de la société (clé / valeur), mis en cache. Toute modification est journalisée. */
class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    private const CACHE_KEY = 'crm.settings';

    /** @return array<string,string|null> */
    public static function allValues(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->pluck('value', 'key')->all());
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = static::allValues()[$key] ?? null;
        return $value === null || $value === '' ? $default : $value;
    }

    /** @param array<string,string|null> $values */
    public static function put(array $values): void
    {
        $current = static::allValues();
        $old = [];
        $new = [];
        foreach ($values as $key => $value) {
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
