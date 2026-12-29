<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Lignes saisies dans l'éditeur (devis, factures) : normalisation, règles de validation et messages communs. */
final class LineInput
{
    /** Normalise les lignes de la requête : article sans texte complété depuis le catalogue, lignes vides retirées, nombres « 1 200,5 » acceptés. */
    public static function normalize(Request $request): void
    {
        $raw = (array) $request->input('lines', []);
        $products = Product::query()->whereIn('id', array_filter(array_map(fn ($l) => is_array($l) ? (int) ($l['product_id'] ?? 0) : 0, $raw)))->get()->keyBy('id');
        $locale = in_array($request->input('locale'), ['fr', 'en', 'ar'], true) ? $request->input('locale') : 'fr';
        $lines = [];
        foreach ($raw as $l) {
            if (!is_array($l)) {
                continue;
            }
            $p = $products->get((int) ($l['product_id'] ?? 0));
            if ($p && ($l['kind'] ?? 'item') === 'item') {
                if (trim((string) ($l['description'] ?? '')) === '') {
                    $l['description'] = trim($p->name($locale) . "\n" . $p->description($locale));
                }
                if (trim((string) ($l['unit_price'] ?? '')) === '') {
                    $l['unit_price'] = (string) $p->price;
                }
            }
            if (trim((string) ($l['description'] ?? '')) === '') {
                continue;
            }
            foreach (['quantity', 'unit_price', 'discount_percent'] as $f) {
                $l[$f] = Money::parse($l[$f] ?? null);
            }
            $lines[] = $l;
        }
        $request->merge(['lines' => $lines, 'discount_percent' => Money::parse($request->input('discount_percent'))]);
    }

    /** @return array<string,array> */
    public static function rules(): array
    {
        return [
            'lines' => ['array', 'max:200'],
            'lines.*.kind' => ['required', Rule::in(['item', 'section'])],
            'lines.*.product_id' => ['nullable', 'integer', Rule::exists('products', 'id')],
            'lines.*.description' => ['required', 'string', 'max:5000'],
            'lines.*.quantity' => ['nullable', 'required_if:lines.*.kind,item', 'decimal:0,3', 'min:0', 'max:9999999'],
            'lines.*.unit' => ['nullable', Rule::in(Product::UNITS)],
            'lines.*.unit_price' => ['nullable', 'required_if:lines.*.kind,item', 'decimal:0,3', 'min:0', 'max:999999999'],
            'lines.*.discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.tax_rate_id' => ['nullable', 'integer', Rule::exists('tax_rates', 'id')],
        ];
    }

    /** @return array<string,string> */
    public static function attributes(): array
    {
        return ['lines.*.description' => __('documents.description'), 'lines.*.quantity' => __('documents.quantity'), 'lines.*.unit_price' => __('documents.unit_price')];
    }

    /** @param array<string,mixed> $data données validées @return list<array<string,mixed>> */
    public static function extract(array &$data): array
    {
        $lines = $data['lines'] ?? [];
        unset($data['lines']);
        if ($lines === []) {
            throw ValidationException::withMessages(['lines' => __('crm.quotes.no_lines')]);
        }
        $data['discount_percent'] = $data['discount_percent'] ?? 0;
        return $lines;
    }
}
