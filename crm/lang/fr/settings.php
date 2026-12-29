<?php

return [
    'groups' => [
        'company' => 'Société',
        'bank' => 'Coordonnées bancaires',
        'documents' => 'Documents',
        'fiscal' => 'Fiscalité',
        'reminders' => 'Relances',
        'approval' => 'Validations',
    ],
    'fiscal_help' => 'Valeurs à faire vérifier par un expert-comptable avant la première facture réelle (taux de TVA, droit de timbre, mentions).',
    'logo' => 'Logo (PNG, JPEG ou WebP, 2 Mo max.)',
    'logo_current' => 'Un logo est enregistré ; en choisir un autre le remplace.',
    'company' => [
        'name' => 'Raison sociale',
        'legal_form' => 'Forme juridique',
        'tax_id' => 'Matricule fiscal',
        'trade_register' => 'Registre national des entreprises (RNE)',
        'address' => 'Adresse',
        'city' => 'Ville',
        'postal_code' => 'Code postal',
        'country' => 'Pays (code ISO, ex. TN)',
        'phone' => 'Téléphone',
        'email' => 'E-mail',
        'website' => 'Site web',
        'currency' => 'Devise de base',
    ],
    'bank' => [
        'name' => 'Banque',
        'rib' => 'RIB',
        'iban' => 'IBAN',
        'bic' => 'BIC / SWIFT',
    ],
    'documents' => [
        'payment_terms_days' => 'Délai de paiement par défaut (jours)',
        'quote_validity_days' => 'Validité des devis (jours)',
        'footer_fr' => 'Pied de page des documents (français)',
        'footer_en' => 'Pied de page des documents (anglais)',
        'footer_ar' => 'Pied de page des documents (arabe)',
    ],
    'fiscal' => [
        'stamp_enabled' => 'Appliquer le droit de timbre sur les factures',
        'stamp_amount' => 'Montant du droit de timbre (devise de base)',
        'withholding_rate' => 'Taux de retenue à la source proposé à l’encaissement (%, vide = aucun)',
        'validated' => 'Paramètres fiscaux validés par l’expert-comptable',
    ],
    'reminders' => [
        'days' => 'Relances : jours de retard après l’échéance (ex. 7, 15, 30 ; vide = aucune relance)',
        'auto_send' => 'Envoyer les relances automatiquement par e-mail (sinon, elles attendent une validation)',
    ],
    'approval' => [
        'quote_threshold' => 'Seuil de validation des devis (HT, vide = aucune validation)',
        'purchase_threshold' => 'Seuil de validation des achats (HT, vide = aucune validation)',
    ],
];
