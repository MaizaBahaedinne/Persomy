<?php

namespace App\Services;

use App\Models\Product;
use App\Models\TaxRate;

/** Prépare les lignes validées d'un devis ou d'une facture : taux de TVA et coût d'achat figés sur la ligne. */
final class LineBuilder
{
    /**
     * @param list<array<string,mixed>> $lines
     * @return list<array<string,mixed>> lignes prêtes à enregistrer (+ « mention » pour le calcul, à retirer avant enregistrement)
     */
    public static function prepare(array $lines): array
    {
        $rates = TaxRate::query()->get()->keyBy('id');
        $products = Product::query()->whereIn('id', array_filter(array_column($lines, 'product_id')))->get()->keyBy('id');
        $prepared = [];
        foreach (array_values($lines) as $i => $l) {
            $kind = ($l['kind'] ?? 'item') === 'section' ? 'section' : 'item';
            $rate = $kind === 'item' && !empty($l['tax_rate_id']) ? $rates->get((int) $l['tax_rate_id']) : null;
            $product = !empty($l['product_id']) ? $products->get((int) $l['product_id']) : null;
            $prepared[] = [
                'position' => $i,
                'kind' => $kind,
                'product_id' => $product?->id,
                'description' => trim((string) $l['description']),
                'quantity' => $kind === 'item' ? (string) ($l['quantity'] ?? 1) : '0',
                'unit' => $kind === 'item' ? ($l['unit'] ?? null) : null,
                'unit_price' => $kind === 'item' ? (string) ($l['unit_price'] ?? 0) : '0',
                'discount_percent' => $kind === 'item' ? (string) ($l['discount_percent'] ?? 0) : '0',
                'tax_rate_id' => $rate?->id,
                'tax_rate' => $kind === 'item' ? (string) ($rate?->rate ?? ($l['tax_rate'] ?? 0)) : '0',
                'mention' => $rate?->legal_mention,
                'unit_cost' => $l['unit_cost'] ?? $product?->purchase_price,
            ];
        }
        return $prepared;
    }

    /** Enregistre les lignes préparées sur le document (relation lines()) et renvoie les totaux. @return array<string,mixed> */
    public static function store(\Illuminate\Database\Eloquent\Model $doc, array $prepared, array $totals): void
    {
        $doc->lines()->delete();
        foreach ($prepared as $i => $p) {
            unset($p['mention']);
            $doc->lines()->create($p + ['line_total' => $totals['lines'][$i] ?? '0']);
        }
    }
}
