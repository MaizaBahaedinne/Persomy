<?php

namespace App\Support;

/**
 * Catalogue des rôles et permissions (source unique, appliquée par RolesSeeder).
 * Le super admin a tous les droits via Gate::before (AppServiceProvider), sans liste.
 */
final class Permissions
{
    /** @var array<string,string> rôle => libellé */
    public const ROLES = [
        'super-admin' => 'Super admin',
        'admin' => 'Admin',
        'finance' => 'Responsable finance',
        'purchasing' => 'Responsable achats',
        'marketing' => 'Responsable marketing',
        'project-manager' => 'Chef de projet',
    ];

    /** @var array<string,string> permission => libellé */
    public const PERMISSIONS = [
        'settings.manage' => 'Gérer les paramètres',
        'users.manage' => 'Gérer les utilisateurs',
        'audit.view' => 'Consulter le journal d’audit',
        'companies.view' => 'Voir les clients',
        'companies.edit' => 'Modifier les clients',
        'leads.view' => 'Voir les prospects',
        'leads.edit' => 'Modifier les prospects',
        'calendar.use' => 'Utiliser le calendrier',
        'calendar.all' => 'Voir et modifier les calendriers de tous',
        'products.view' => 'Voir le catalogue',
        'products.edit' => 'Modifier le catalogue',
        'quotes.view' => 'Voir les devis',
        'quotes.edit' => 'Modifier les devis',
        'quotes.approve' => 'Valider les devis',
        'quotes.margins' => 'Voir les marges',
        'invoices.view' => 'Voir les factures',
        'invoices.edit' => 'Modifier les factures et paiements',
        'invoices.approve' => 'Émettre et valider les factures',
        'recurring.manage' => 'Gérer les factures périodiques',
        'suppliers.view' => 'Voir les fournisseurs',
        'suppliers.edit' => 'Modifier les fournisseurs et commandes',
        'purchases.approve' => 'Valider les achats',
        'supplier-invoices.edit' => 'Saisir les factures fournisseurs',
        'projects.view' => 'Voir les projets',
        'projects.edit' => 'Modifier les projets',
        'portal.manage' => 'Gérer les accès à l’espace client',
        'requests.manage' => 'Traiter les demandes des clients',
        'site.manage' => 'Gérer le site web (contenus, messages, réglages)',
        'hosting.manage' => 'Suivre l’hébergement (sites, certificats, facturation)',
        'dashboard.finance' => 'Tableau de bord finances',
        'dashboard.purchasing' => 'Tableau de bord achats',
        'dashboard.marketing' => 'Tableau de bord marketing',
        'dashboard.projects' => 'Tableau de bord projets',
    ];

    /** @return array<string,list<string>> rôle => permissions (hors super admin) */
    public static function matrix(): array
    {
        $all = array_keys(self::PERMISSIONS);
        return [
            'admin' => array_values(array_diff($all, ['settings.manage', 'users.manage', 'audit.view'])),
            'finance' => [
                'companies.view', 'leads.view', 'calendar.use', 'products.view', 'products.edit',
                'quotes.view', 'quotes.edit', 'quotes.margins',
                'invoices.view', 'invoices.edit', 'invoices.approve', 'recurring.manage', 'hosting.manage',
                'suppliers.view', 'purchases.approve', 'supplier-invoices.edit',
                'projects.view', 'dashboard.finance',
            ],
            'purchasing' => [
                'companies.view', 'calendar.use', 'products.view',
                'suppliers.view', 'suppliers.edit', 'supplier-invoices.edit',
                'projects.view', 'dashboard.purchasing',
            ],
            'marketing' => [
                'companies.view', 'companies.edit', 'leads.view', 'leads.edit', 'calendar.use',
                'products.view', 'quotes.view', 'site.manage', 'dashboard.marketing',
            ],
            'project-manager' => [
                'companies.view', 'calendar.use', 'products.view', 'quotes.view',
                'suppliers.view', 'projects.view', 'projects.edit', 'requests.manage', 'dashboard.projects',
            ],
        ];
    }
}
