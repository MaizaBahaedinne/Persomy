# Persomy CRM

Application de gestion interne (CRM, ventes, projets, achats, espace client) servie sur `crm.persomy.com`.
Laravel 13, PHP 8.3+, MySQL. Pas de build front : `public/css/crm.css` et `public/js/crm.js` sont écrits à la main (CSP stricte, aucun script ni style inline).

- Spécification : [`../docs/crm/SPEC.md`](../docs/crm/SPEC.md)
- Mise en production : [`../docs/crm/DEPLOY.md`](../docs/crm/DEPLOY.md)

## Développement local

```bash
composer install
cp .env.example .env && php artisan key:generate
# en local : APP_ENV=local et APP_DEBUG=true dans .env (le modèle est réglé pour la production)
# base locale : DB_CONNECTION=sqlite dans .env, avec une copie minimale des tables du site
php artisan migrate --seed
php artisan crm:dev-site-tables
php artisan crm:grant-access vous@example.com
php artisan serve
php artisan test
```

Le CRM partage la base du site vitrine : ses tables sont préfixées `crm_`, et il lit les tables du site
par la connexion `site` (sans préfixe). Les comptes sont ceux de l'administration du site (table `admins`) :
même e-mail, même nom, même mot de passe ; le CRM n'ajoute que les rôles, la langue et la double authentification.

Les textes de l'interface sont dans `lang/{fr,en,ar}/` (mêmes clés dans les trois langues).
