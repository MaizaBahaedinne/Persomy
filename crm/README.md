# Persomy CRM

Application de gestion interne (CRM, ventes, projets, achats, espace client) servie sur `crm.persomy.com`.
Laravel 13, PHP 8.3+, MySQL. Pas de build front : `public/css/crm.css` et `public/js/crm.js` sont écrits à la main (CSP stricte, aucun script ni style inline).

- Spécification : [`../docs/crm/SPEC.md`](../docs/crm/SPEC.md)
- Mise en production : [`../docs/crm/DEPLOY.md`](../docs/crm/DEPLOY.md)

## Développement local

```bash
composer install
cp .env.example .env && php artisan key:generate
# base locale : DB_CONNECTION=sqlite dans .env
php artisan migrate --seed
php artisan crm:create-admin
php artisan serve
php artisan test
```

Les textes de l'interface sont dans `lang/{fr,en,ar}/` (mêmes clés dans les trois langues).
