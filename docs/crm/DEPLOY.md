# Mise en production du CRM — crm.persomy.com

Serveur : le même CyberPanel / OpenLiteSpeed que le site. Le code vit dans le même dépôt, dossier `crm/`.
**Rien de ce guide n'est exécuté sans l'accord explicite du propriétaire.**

## 0. Pré-requis

- PHP 8.3 (déjà en production : 8.3.30) avec les extensions `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo`, `gd`, `bcmath`, `intl`.
  Vérifier : `php -m | grep -Ei 'pdo_mysql|mbstring|fileinfo|gd|bcmath|intl'`
- Composer 2 en ligne de commande.
- Toutes les commandes se lancent **avec l'utilisateur du site, jamais en root** (sinon `.env` et `storage/` deviennent illisibles par le serveur web : c'est la panne « No database selected » déjà rencontrée).

```bash
cd /home/persomy.com/public_html
U=$(stat -c %U public/index.php)   # propriétaire des fichiers du site
echo "$U"                           # ne doit pas être root
```

## 1. Sous-domaine

CyberPanel → Websites → *persomy.com* → **Add Sub Domain / Child Domain** :

- Domaine : `crm.persomy.com`
- Path (racine web) : `/home/persomy.com/public_html/crm/public`
- PHP : 8.3
- Puis **Issue SSL** pour `crm.persomy.com` (le DNS `crm` doit pointer vers le serveur avant).

La racine web est `crm/public` : `.env`, `vendor/`, `storage/` ne sont jamais servis.
Le `.htaccess` racine du site interdit en plus toute URL `www.persomy.com/crm/...` (réponse 403).

## 2. Base de données

Le CRM utilise **la même base MySQL que le site** (mêmes identifiants que dans le `.env` du site : `DB_NAME`, `DB_USER`, `DB_PASSWORD`).
Toutes ses tables sont préfixées `crm_` (`crm_users`, `crm_migrations`…) : aucune table du site n'est créée, modifiée ni supprimée.
Le CRM pourra ainsi lire directement les demandes de contact du site (phase 1).

Avant la première installation, faire une sauvegarde de la base (CyberPanel → Databases → phpMyAdmin → Exporter).

## 3. Installation

Bloc à coller tel quel : il s'arrête à la première erreur, et ne crée `crm/.env` que s'il n'existe pas
(le `.env` du site, dans `public_html`, n'est jamais touché).

```bash
SITE=/home/persomy.com/public_html
U=$(stat -c %U "$SITE/public/index.php"); echo "Utilisateur du site : $U"   # ne doit pas être root ni vide
( set -e
  [ -n "$U" ] || exit 1; [ "$U" != root ] || exit 1
  sudo -u "$U" git -C "$SITE" pull --ff-only origin main
  test -f "$SITE/crm/artisan"
  sudo -u "$U" composer --working-dir="$SITE/crm" install --no-dev --optimize-autoloader
  [ -f "$SITE/crm/.env" ] || sudo -u "$U" cp "$SITE/crm/.env.example" "$SITE/crm/.env"
  sudo -u "$U" php "$SITE/crm/artisan" key:generate
)
[ $? -eq 0 ] && echo "OK" || echo "ARRÊT : une étape a échoué, rien de plus n'a été exécuté"
```

Éditer `crm/.env` (avec l'utilisateur du site) :

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://crm.persomy.com
DB_DATABASE=…        # = DB_NAME du .env du site
DB_USERNAME=…        # = DB_USER du .env du site
DB_PASSWORD=…        # = DB_PASSWORD du .env du site
DB_PREFIX=crm_       # ne pas changer
MAIL_USERNAME=…      # boîte OVH MX Plan utilisée pour les envois (ex. réinitialisation de mot de passe)
MAIL_PASSWORD=…
MAIL_FROM_ADDRESS=…
```

Puis :

```bash
CRM=/home/persomy.com/public_html/crm
chmod 640 "$CRM/.env"
sudo -u "$U" php "$CRM/artisan" migrate --force --seed
sudo -u "$U" php "$CRM/artisan" crm:grant-access vous@example.com   # e-mail de votre compte admin du site
sudo -u "$U" php "$CRM/artisan" optimize
```

`--seed` crée les rôles, les devises (TND, EUR, USD), les taux de TVA **proposés** et la numérotation. Il ne crée aucun utilisateur.

`crm:grant-access` donne le rôle super admin à votre compte d'administration du site : on se connecte au CRM
avec **le même e-mail et le même mot de passe** que sur `www.persomy.com/admin`. Si le compte n'existe pas,
la commande propose de le créer (nom et mot de passe demandés, saisie masquée).

## 4. Premier accès

1. Ouvrir `https://crm.persomy.com`, se connecter avec le compte créé.
2. Activer la double authentification (obligatoire pour super admin, admin et finance) et **conserver les codes de secours**.
3. Administration → Paramètres : raison sociale, matricule fiscal, RNE, banque (RIB/IBAN).
   L'adresse (Tunis), le téléphone et l'e-mail sont repris des paramètres du site : les modifier dans l'administration du site.
4. Administration → Utilisateurs : la liste reprend les comptes du site. Donner l'accès au CRM et les rôles
   au second compte, ou en créer un (il aura aussi accès à l'administration du site : le site n'a pas de rôle restreint).
   Un changement de nom, d'e-mail ou de mot de passe fait dans le CRM vaut aussi pour le site, et inversement.
5. Administration → Numérotation : si des factures ont déjà été émises cette année hors CRM, fixer le prochain numéro (il ne pourra plus redescendre).

**Fiscalité** : les taux 19 / 13 / 7 / exonéré et le droit de timbre à 1,000 TND sont des valeurs par défaut à faire valider par un expert-comptable. Tant que la case « Paramètres fiscaux validés » n'est pas cochée, le tableau de bord affiche un avertissement.

## 5. Tâches planifiées

Nécessaire depuis la phase 1 : import automatique des demandes du formulaire du site en prospects (toutes les
5 minutes) ; puis factures périodiques et relances (phase 2). Une seule entrée, pour l'utilisateur du site :

```bash
U=perso2300; LINE='* * * * * php /home/persomy.com/public_html/crm/artisan schedule:run >> /dev/null 2>&1'
crontab -u "$U" -l 2>/dev/null | grep -qF 'crm/artisan schedule:run' || ( crontab -u "$U" -l 2>/dev/null; echo "$LINE" ) | crontab -u "$U" -
crontab -u "$U" -l
```

Sans cette tâche, le bouton « Importer les demandes du site » de la page Prospects fait la même chose à la demande.

## 6. Mises à jour suivantes

Ne pas écrire `( set -e … ) && echo OK || echo ARRÊT` : bash ignore `set -e` dans un bloc dont le résultat est
testé par `&&` ou `||`, et les étapes suivantes s'exécutent malgré une erreur. Tester `$?` sur la ligne suivante.
Ne jamais modifier ni déposer de fichiers suivis par Git directement sur le serveur : `git pull` les refuse ensuite.

```bash
SITE=/home/persomy.com/public_html
U=$(stat -c %U "$SITE/public/index.php"); echo "Utilisateur du site : $U"
( set -e
  [ -n "$U" ] || exit 1; [ "$U" != root ] || exit 1
  sudo -u "$U" git -C "$SITE" pull --ff-only origin main
  sudo -u "$U" composer --working-dir="$SITE/crm" install --no-dev --optimize-autoloader
  sudo -u "$U" php "$SITE/crm/artisan" migrate --force
  sudo -u "$U" php "$SITE/crm/artisan" db:seed --force      # idempotent : met à jour les droits des rôles
  sudo -u "$U" php "$SITE/crm/artisan" optimize:clear
  sudo -u "$U" php "$SITE/crm/artisan" optimize
)
[ $? -eq 0 ] && echo "OK" || echo "ARRÊT : une étape a échoué"
```

### Administration du site dans le CRM

Le CRM écrit les images du site dans `public/uploads/{projects,clients,blog,certifications}` (chemin
`SITE_PUBLIC_PATH`, par défaut le dossier `public` voisin de `crm/`). Ces dossiers doivent appartenir à
l'utilisateur du site (le même que celui du CRM) :

```bash
SITE=/home/persomy.com/public_html
U=$(stat -c %U "$SITE/public/index.php")
sudo -u "$U" mkdir -p "$SITE/public/uploads/projects" "$SITE/public/uploads/clients" "$SITE/public/uploads/blog" "$SITE/public/uploads/certifications"
find "$SITE/public/uploads" ! -user "$U" -exec ls -ld {} +    # doit n'afficher aucune ligne
```

Après validation de la section « Site web » du CRM, rediriger l'ancien `/admin` : ajouter dans le `.env` du
**site** (`$SITE/.env`, pas celui du CRM) `CRM_URL=https://crm.persomy.com` et `ADMIN_MOVED=true`, puis vérifier
que `https://www.persomy.com/admin` renvoie (301) vers `https://crm.persomy.com/`.

### Hébergement (liste des sites CyberPanel)

Le CRM n'a **aucun accès** à CyberPanel. Chaque nuit à 05:50, root exporte la liste des sites et de leurs sous-domaines
(« Child Domains », lus dans la base de CyberPanel) — domaine, compte, forfait, état ; **sans les e-mails** — dans `crm/storage/app/private/cyberpanel-sites.json` (dossier privé du CRM, jamais servi par le web ; le PHP du site
ne peut pas lire `/home/persomy.com` en dehors de `public_html`) ; le CRM
la relit à 06:20 (`crm:hosting-sync`) et vérifie les certificats SSL en se connectant à chaque site. Chemin modifiable
par `HOSTING_SITES_FILE` dans le `.env` du CRM ; articles d'hébergement attendus dans les factures périodiques :
`HOSTING_SKUS` (par défaut `WEB-HEB,SAAS-HEB`).

```bash
cat > /usr/local/sbin/persomy-export-sites <<'FIN'
#!/bin/sh
# Liste des sites CyberPanel et de leurs sous-domaines pour le CRM (lecture seule, sans les e-mails).
set -e
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
OUT=/home/persomy.com/public_html/crm/storage/app/private/cyberpanel-sites.json
U=$(stat -c %U /home/persomy.com/public_html/public/index.php)
cyberpanel listWebsitesJson > "$OUT.sites"
# Sous-domaines (« Child Domains ») : base de CyberPanel, en lecture. Si la lecture échoue, les sites sont exportés seuls.
if ! mysql -u root -p"$(cat /etc/cyberpanel/mysqlPassword)" -N -B cyberpanel \
  -e 'SELECT c.domain, w.domain FROM websiteFunctions_childdomains c JOIN websiteFunctions_websites w ON w.id = c.master_id' > "$OUT.child"; then
  echo "persomy-export-sites : sous-domaines non lus" >&2; : > "$OUT.child"
fi
python3 - "$OUT.sites" "$OUT.child" > "$OUT.tmp" <<'PY'
import json, sys
d = json.load(open(sys.argv[1]))
if isinstance(d, str):
    d = json.loads(d)
out = [{k: s.get(k) for k in ("domain", "admin", "package", "state")} for s in d]
for line in open(sys.argv[2]):
    p = line.rstrip("\n").split("\t")
    if len(p) == 2 and p[0]:
        out.append({"domain": p[0], "parent": p[1]})
json.dump(out, sys.stdout)
PY
rm -f "$OUT.sites" "$OUT.child"
chown "$U:$U" "$OUT.tmp"; chmod 640 "$OUT.tmp"; mv "$OUT.tmp" "$OUT"
FIN
chmod 700 /usr/local/sbin/persomy-export-sites
( crontab -l 2>/dev/null | grep -v persomy-export-sites; echo '50 5 * * * /usr/local/sbin/persomy-export-sites' ) | crontab -
```

## 7. Sauvegardes

- Base MySQL (commune au site et au CRM) : sauvegarde quotidienne (CyberPanel → Backup, ou `mysqldump` en cron) conservée hors du serveur.
- Dossier `public/uploads/` du site : images des réalisations, logos clients, articles et certifications (déposées depuis le CRM).
- Dossier `crm/storage/app/` : logo et surtout `private/invoices/`, **PDF archivés des factures et avoirs émis** (originaux, jamais régénérés ; durée légale de conservation à confirmer avec l'expert-comptable).
- Le fichier `crm/.env` (contient `APP_KEY` : sans elle, les secrets de double authentification chiffrés sont perdus).

## 8. Vérifications après déploiement

- `https://crm.persomy.com/login` s'affiche en HTTPS, en-têtes `Content-Security-Policy` et `Strict-Transport-Security` présents.
- `https://www.persomy.com/crm/.env` → 403.
- `https://crm.persomy.com/.env` → 404.
- Le site `www.persomy.com` répond toujours normalement.
- Journal d'erreurs : `crm/storage/logs/laravel.log`.
