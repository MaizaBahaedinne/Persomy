<?php

namespace Database\Seeders;

use App\Models\Currency;
use App\Models\NumberSequence;
use App\Models\Setting;
use App\Models\TaxRate;
use Illuminate\Database\Seeder;

/**
 * Valeurs initiales (n'écrase jamais une valeur existante).
 * Les valeurs fiscales sont des PROPOSITIONS à faire valider par un expert-comptable : tant que le
 * paramètre « fiscal.validated » n'est pas coché, l'application affiche un avertissement.
 */
class DefaultsSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['TND', 'Dinar tunisien', 'DT', 3],
            ['EUR', 'Euro', '€', 2],
            ['USD', 'Dollar américain', '$', 2],
        ] as [$code, $name, $symbol, $decimals]) {
            Currency::query()->firstOrCreate(['code' => $code], compact('name', 'symbol', 'decimals') + ['is_active' => true]);
        }

        if (TaxRate::query()->doesntExist()) {
            foreach ([
                ['TVA 19 %', 19, null, true, 10],
                ['TVA 13 %', 13, null, false, 20],
                ['TVA 7 %', 7, null, false, 30],
                ['Exonéré (export de services)', 0, 'Mention d’exonération à faire valider par l’expert-comptable.', false, 40],
            ] as [$name, $rate, $mention, $default, $sort]) {
                TaxRate::query()->create(['name' => $name, 'rate' => $rate, 'legal_mention' => $mention, 'is_default' => $default, 'is_active' => true, 'sort_order' => $sort]);
            }
        }

        $year = (int) now()->format('Y');
        foreach (NumberSequence::TYPES as $type => $prefix) {
            NumberSequence::query()->firstOrCreate(['type' => $type, 'year' => $year], ['prefix' => $prefix, 'padding' => 4, 'next_number' => 1]);
        }

        $defaults = [
            'company.country' => 'TN',
            'company.currency' => 'TND',
            'documents.payment_terms_days' => '30',
            'documents.quote_validity_days' => '30',
            'fiscal.stamp_enabled' => '1',
            'fiscal.stamp_amount' => '1.000',
            'fiscal.validated' => '0',
            'approval.quote_threshold' => '',
            'approval.purchase_threshold' => '',
            'reminders.days' => '7,15,30',
            'reminders.auto_send' => '0',
        ];
        $existing = Setting::allValues();
        Setting::put(array_diff_key($defaults, $existing));
    }
}
