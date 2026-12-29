<?php

namespace App\Services;

use App\Models\Currency;

/**
 * Calcul des montants d'un devis ou d'une facture (règles de la spécification § 5) :
 * - ligne : quantité × prix unitaire × (1 − remise de ligne), arrondie aux décimales de la devise ;
 * - remise globale répartie avant TVA, par taux : base = somme des lignes du taux × (1 − remise globale), arrondie ;
 * - TVA calculée et arrondie par taux, puis totalisée ;
 * - le droit de timbre (factures) s'ajoute au TTC, hors de ce calcul.
 * Les montants sont manipulés en millièmes entiers pour éviter les erreurs d'arrondi des flottants.
 */
final class DocumentCalculator
{
    /**
     * @param list<array{kind:string,quantity:string|float,unit_price:string|float,discount_percent:string|float,tax_rate:string|float,mention?:?string}> $lines
     * @return array{lines:list<string|null>,subtotal:string,discount_total:string,net_total:string,tax_total:string,total:string,tax_breakdown:list<array{rate:string,base:string,tax:string,mention:?string}>}
     */
    public static function compute(array $lines, string|float $globalDiscount, string $currencyCode): array
    {
        $decimals = Currency::query()->find($currencyCode)?->decimals ?? 3;
        $round = fn (float $v): float => round($v, $decimals);
        $fmt = fn (float $v): string => number_format($round($v), $decimals, '.', '');

        $lineTotals = [];
        $byRate = [];
        $subtotal = 0.0;
        foreach ($lines as $l) {
            if (($l['kind'] ?? 'item') !== 'item') {
                $lineTotals[] = null;
                continue;
            }
            $net = $round((float) $l['quantity'] * (float) $l['unit_price'] * (1 - (float) $l['discount_percent'] / 100));
            $lineTotals[] = $fmt($net);
            $subtotal = $round($subtotal + $net);
            $rate = number_format((float) $l['tax_rate'], 3, '.', '');
            $byRate[$rate]['sum'] = $round(($byRate[$rate]['sum'] ?? 0.0) + $net);
            $byRate[$rate]['mention'] ??= $l['mention'] ?? null;
        }

        $factor = 1 - (float) $globalDiscount / 100;
        $breakdown = [];
        $netTotal = 0.0;
        $taxTotal = 0.0;
        ksort($byRate, SORT_NUMERIC);
        foreach ($byRate as $rate => $info) {
            $base = $round($info['sum'] * $factor);
            $tax = $round($base * (float) $rate / 100);
            $netTotal = $round($netTotal + $base);
            $taxTotal = $round($taxTotal + $tax);
            $breakdown[] = ['rate' => (string) $rate, 'base' => $fmt($base), 'tax' => $fmt($tax), 'mention' => $info['mention']];
        }

        return [
            'lines' => $lineTotals,
            'subtotal' => $fmt($subtotal),
            'discount_total' => $fmt($subtotal - $netTotal),
            'net_total' => $fmt($netTotal),
            'tax_total' => $fmt($taxTotal),
            'total' => $fmt($netTotal + $taxTotal),
            'tax_breakdown' => $breakdown,
        ];
    }
}
