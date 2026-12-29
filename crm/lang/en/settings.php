<?php

return [
    'groups' => [
        'company' => 'Company',
        'bank' => 'Bank details',
        'documents' => 'Documents',
        'fiscal' => 'Tax',
        'reminders' => 'Reminders',
        'approval' => 'Approvals',
    ],
    'fiscal_help' => 'Values to be checked by an accountant before the first real invoice (VAT rates, stamp duty, mentions).',
    'logo' => 'Logo (PNG, JPEG or WebP, 2 MB max.)',
    'logo_current' => 'A logo is saved; choosing another replaces it.',
    'company' => [
        'name' => 'Company name',
        'legal_form' => 'Legal form',
        'tax_id' => 'Tax ID (matricule fiscal)',
        'trade_register' => 'Company register number (RNE)',
        'address' => 'Address',
        'city' => 'City',
        'postal_code' => 'Postal code',
        'country' => 'Country (ISO code, e.g. TN)',
        'phone' => 'Phone',
        'email' => 'Email',
        'website' => 'Website',
        'currency' => 'Base currency',
    ],
    'bank' => [
        'name' => 'Bank',
        'rib' => 'RIB (bank account number)',
        'iban' => 'IBAN',
        'bic' => 'BIC / SWIFT',
    ],
    'documents' => [
        'payment_terms_days' => 'Default payment term (days)',
        'quote_validity_days' => 'Quote validity (days)',
        'footer_fr' => 'Document footer (French)',
        'footer_en' => 'Document footer (English)',
        'footer_ar' => 'Document footer (Arabic)',
    ],
    'fiscal' => [
        'stamp_enabled' => 'Apply stamp duty on invoices',
        'stamp_amount' => 'Stamp duty amount (base currency)',
        'withholding_rate' => 'Withholding tax rate suggested when recording a payment (%, empty = none)',
        'validated' => 'Tax settings validated by the accountant',
    ],
    'reminders' => [
        'days' => 'Reminders: days overdue after the due date (e.g. 7, 15, 30; empty = no reminders)',
        'auto_send' => 'Send reminders automatically by e-mail (otherwise they wait for approval)',
    ],
    'approval' => [
        'quote_threshold' => 'Quote approval threshold (excl. tax, empty = none)',
        'purchase_threshold' => 'Purchase approval threshold (excl. tax, empty = none)',
    ],
];
