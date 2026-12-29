<?php

namespace App\Support;

use App\Models\Currency;

/** Affichage d'un montant selon les décimales de la devise (TND : 3) et la langue. */
final class Money
{
    /** @var array<string,int> */
    private static array $decimals = [];

    public static function format(string|float|null $amount, string $currency, ?string $locale = null): string
    {
        $d = self::$decimals[$currency] ??= (Currency::query()->find($currency)?->decimals ?? 2);
        $locale ??= app()->getLocale();
        [$dec, $thousands] = $locale === 'en' ? ['.', ','] : [',', "\u{00A0}"];
        return number_format((float) $amount, $d, $dec, $thousands) . "\u{00A0}" . $currency;
    }

    /** Nombre saisi (« 1 200,5 », « 1200.5 ») → chaîne décimale avec point ; autre valeur renvoyée telle quelle. */
    public static function parse(mixed $value): mixed
    {
        if (!is_string($value)) {
            return $value;
        }
        $v = str_replace([' ', "\u{00A0}", "\u{202F}"], '', trim($value));
        if (preg_match('/^\d+,\d+$/', $v)) {
            $v = str_replace(',', '.', $v);
        }
        return $v;
    }
}
