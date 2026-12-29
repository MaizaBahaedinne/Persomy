<?php

namespace App\Support;

/**
 * Paramètres modifiables dans Administration > Paramètres : groupe => [clé => [type, règles de validation]].
 * Les libellés sont dans lang/{fr,en,ar}/settings.php (clé = nom du paramètre).
 */
final class SettingsSchema
{
    /**
     * Coordonnées reprises des paramètres du site vitrine (table site_settings) : une seule saisie,
     * dans l'administration du site. Clé CRM => clé du site. La société étant tunisienne, l'adresse
     * légale est celle de Tunis.
     */
    public const FROM_SITE = [
        'company.address' => 'address_tunis',
        'company.phone' => 'contact_phone',
        'company.email' => 'contact_email',
    ];

    public const GROUPS = [
        'company' => [
            'company.name' => ['text', ['nullable', 'string', 'max:150']],
            'company.legal_form' => ['text', ['nullable', 'string', 'max:80']],
            'company.tax_id' => ['text', ['nullable', 'string', 'max:40']],
            'company.trade_register' => ['text', ['nullable', 'string', 'max:60']],
            'company.city' => ['text', ['nullable', 'string', 'max:80']],
            'company.postal_code' => ['text', ['nullable', 'string', 'max:20']],
            'company.country' => ['text', ['nullable', 'string', 'size:2']],
            'company.website' => ['url', ['nullable', 'url:https', 'max:150']],
        ],
        'bank' => [
            'bank.name' => ['text', ['nullable', 'string', 'max:100']],
            'bank.rib' => ['text', ['nullable', 'string', 'max:40']],
            'bank.iban' => ['text', ['nullable', 'string', 'max:40']],
            'bank.bic' => ['text', ['nullable', 'string', 'max:15']],
        ],
        'documents' => [
            'company.currency' => ['currency', ['required', 'string', 'size:3', 'exists:currencies,code']],
            'documents.payment_terms_days' => ['number', ['required', 'integer', 'min:0', 'max:365']],
            'documents.quote_validity_days' => ['number', ['required', 'integer', 'min:1', 'max:365']],
            'documents.footer_fr' => ['textarea', ['nullable', 'string', 'max:1000']],
            'documents.footer_en' => ['textarea', ['nullable', 'string', 'max:1000']],
            'documents.footer_ar' => ['textarea', ['nullable', 'string', 'max:1000']],
        ],
        'fiscal' => [
            'fiscal.stamp_enabled' => ['checkbox', ['boolean']],
            'fiscal.stamp_amount' => ['decimal', ['nullable', 'decimal:0,3', 'min:0', 'max:1000']],
            'fiscal.withholding_rate' => ['decimal', ['nullable', 'decimal:0,3', 'min:0', 'max:100']],
            'fiscal.validated' => ['checkbox', ['boolean']],
        ],
        'reminders' => [
            'reminders.days' => ['text', ['nullable', 'string', 'max:40', 'regex:/^\\s*\\d{1,3}(\\s*[,;]\\s*\\d{1,3})*\\s*$/']],
            'reminders.auto_send' => ['checkbox', ['boolean']],
        ],
        'approval' => [
            'approval.quote_threshold' => ['decimal', ['nullable', 'decimal:0,3', 'min:0']],
            'approval.purchase_threshold' => ['decimal', ['nullable', 'decimal:0,3', 'min:0']],
        ],
    ];

    /** @return array<string,array> */
    public static function rules(): array
    {
        $rules = [];
        foreach (self::GROUPS as $fields) {
            foreach ($fields as $key => [, $r]) {
                $rules[self::input($key)] = $r;
            }
        }
        return $rules;
    }

    /** Libellés traduits pour les messages d'erreur de validation. @return array<string,string> */
    public static function attributes(): array
    {
        $names = [];
        foreach (self::GROUPS as $fields) {
            foreach (array_keys($fields) as $key) {
                $names[self::input($key)] = __('settings.' . $key);
            }
        }
        return $names;
    }

    /** Nom du champ de formulaire (les points sont interprétés par la validation Laravel). */
    public static function input(string $key): string
    {
        return str_replace('.', '__', $key);
    }
}
