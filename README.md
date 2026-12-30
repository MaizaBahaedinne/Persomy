# Persomy — site vitrine (PHP natif, CyberPanel)

Site vitrine premium multilingue (FR / EN / AR en RTL) avec portfolio, formulaire de contact et administration.
PHP 8.2+, MySQL/MariaDB, PDO, architecture MVC légère, aucune dépendance Node.js ni Composer en production.

Le développement s'est fait **sans serveur local** : le code est vérifié par `php -l` et `php tests/run.php` (logique pure, sans base).
Le premier vrai test se fait sur le VPS (voir la checklist de recette).

## Contenu du dépôt

```
app/            Controllers, Models, Services, Middleware, Core, Languages (fr/en/ar), Views
bin/            Scripts SSH : migrate, create-admin, check, purge-submissions
config/         app.php (lit .env)
database/       migrations/ (schéma), seeders/ (contenu initial FR/EN/AR), demo/ (projets fictifs, optionnel)
public/         Seule racine web : index.php, assets/, uploads/
routes/         web.php
storage/        logs, sessions, cache (jamais publics)
tests/          run.php (tests essentiels sans base)
.env.example    Modèle de configuration (aucun secret)
.htaccess       Repli si le document root ne peut pas pointer vers public/
```

## Prérequis serveur

- PHP **8.2 ou plus** (vérifier : `php -v`), extensions : `pdo_mysql`, `mbstring`, `fileinfo`, `openssl` (requises) ; `intl`, `gd` (recommandées).
- MySQL 5.7+/8 ou MariaDB 10.4+, encodage `utf8mb4`.
- OpenLiteSpeed fourni par CyberPanel, HTTPS actif sur le domaine.

Aucune supposition n'est faite sur SMTP, cron ou les extensions : `php bin/check.php` vérifie tout.

## Déploiement CyberPanel (pas à pas)

### 1. Créer le site et la base
1. CyberPanel > **Websites > Create Website** : domaine, version PHP 8.2+ (ou plus), cocher SSL si proposé.
2. **Databases > Create Database** : nom, utilisateur, mot de passe fort. Notez-les pour le `.env`.
3. **SSL > Issue SSL** pour le domaine (Let's Encrypt), puis forcez la redirection HTTP vers HTTPS (vHost Conf ou règle de réécriture).

### 2. Envoyer le code
Par SSH (recommandé) depuis le dossier du site, par exemple `/home/votre-domaine.com/` :

```bash
cd /home/votre-domaine.com
git clone <url-du-depot> persomy      # ou envoi SFTP du dossier
```

La structure finale attendue : `/home/votre-domaine.com/persomy/` (code) avec `public/` comme racine web.

### 3. Document root vers `public/` (configuration recommandée)
CyberPanel > **Websites > List Websites > Manage > vHost Conf** (ou *Websites > Modify Website*) et définir :

```
docRoot   /home/votre-domaine.com/persomy/public
```

Redémarrez OpenLiteSpeed si nécessaire. Ainsi `.env`, `app/`, `storage/`, `database/` ne sont **jamais** accessibles par le web.

#### Réécriture d'URL (OpenLiteSpeed)
Le fichier `public/.htaccess` est lu par OpenLiteSpeed si l'option « Auto Load from .htaccess » est active. Sinon, dans **vHost Conf > Rewrite** :

```
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [L]
```

(Activer « Enable Rewrite » dans le contexte.)

#### Repli sécurisé si le document root ne peut pas pointer vers `public/`
Placez **le contenu du dépôt** directement dans le document root du domaine (ex. `public_html/`). Le `.htaccess` à la racine redirige tout vers `public/` et ne sert jamais `.env`, `app/`, `storage/`, etc.
Vérifiez impérativement (voir checklist) que ces URL renvoient 403/404 : `/.env`, `/app/bootstrap.php`, `/storage/logs/`, `/database/migrations/001_create_schema.sql`, `/bin/check.php`.
Si l'un d'eux répond 200, **n'ouvrez pas le site** : ajoutez des contextes d'interdiction dans vHost Conf ou changez le document root.

### 4. Configuration (`.env`)
```bash
cd /home/votre-domaine.com/persomy
cp .env.example .env
nano .env
```
- `APP_URL=https://votre-domaine.com`, `APP_ENV=production`, `APP_DEBUG=false`
- `APP_KEY` : `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"`
- `DB_*` : valeurs de l'étape 1
- `SMTP_*`, `MAIL_FROM_ADDRESS`, `MAIL_TO` (voir ci-dessous)

Protégez le fichier : `chmod 640 .env`. Il n'est jamais versionné (`.gitignore`).

### 5. Droits des fichiers
L'utilisateur du site (celui du vhost) doit pouvoir écrire dans :
```bash
chmod -R u+rwX,g+rX,o-rwx storage
chmod -R u+rwX public/uploads/projects public/uploads/blog
```
Les téléversements ne sont jamais exécutés (`public/uploads/.htaccess` ; vérifier aussi la checklist).

### 6. Installer la base
```bash
php bin/migrate.php --seed          # schéma + contenu initial FR/EN/AR
php bin/create-admin.php vous@exemple.com "Votre Nom"   # mot de passe demandé (non affiché, 12 car. min.)
php bin/check.php                   # diagnostic complet
```
- `--demo` (facultatif) ajoute 3 projets **fictifs** (badge « démonstration ») pour voir le rendu ; à supprimer avant la mise en ligne (Administration > Projets).
- Alternative sans SSH : importez `database/migrations/001_create_schema.sql` puis `database/seeders/001_base_content.sql` dans phpMyAdmin, puis créez l'admin avec `bin/create-admin.php` (SSH requis pour ce script).

### 7. SMTP
Renseignez `SMTP_HOST`, `SMTP_PORT` (587 + `tls`, ou 465 + `ssl`), `SMTP_USERNAME`, `SMTP_PASSWORD`, `MAIL_FROM_ADDRESS`.
Test : `php bin/check.php --smtp-test=adresse@exemple.com`.
Si le port sortant est bloqué par l'hébergeur, le test échoue clairement et le formulaire fonctionne quand même en mode « enregistré sans e-mail » (message honnête au visiteur et statut visible en administration).
Le destinataire des demandes se règle dans **Administration > Réglages** (à défaut `MAIL_TO`).

### 8. Cron (optionnel)
Aucun cron n'est nécessaire. Si disponible, la purge des demandes expirées peut être planifiée :
`0 3 * * * php /home/votre-domaine.com/persomy/bin/purge-submissions.php`.
Sinon : bouton « Purger » dans Administration > Messages.

## Administration

`https://votre-domaine.com/admin` : projets (publication / brouillon, image, traductions FR/EN/AR), catégories, **blog** (articles, catégories du blog), services, textes des pages, réglages (nom, coordonnées, destinataire, langue par défaut, conservation), messages reçus (statuts, suppression, purge), changement de mot de passe.

### Blog
Administration > **Blog** : articles multilingues (titre, chapeau, contenu, SEO, image de couverture), brouillon / publié, **publication programmée** (date future, statut « Publié »), catégories. Public : `/{langue}/blog` (filtre par catégorie, pagination), `/{langue}/blog/{slug}`, flux RSS `/{langue}/blog/rss.xml`, entrées du sitemap, données structurées `BlogPosting`. Mise en forme du contenu : `## Titre`, `### Sous-titre`, `- liste`, `**gras**`, `[texte](https://…)` ou `[texte](/fr/contact)` (tout le reste est échappé, aucun HTML brut). Après mise à jour : `php bin/migrate.php --seed` (applique `002_create_blog.sql` et la page « Blog »), puis `chown` sur `public/uploads/blog` pour l'utilisateur du site.
Tant que le blog compte **moins de 3 articles publiés**, il est automatiquement retiré du menu, du pied de page, du flux RSS annoncé, de l'accueil et du sitemap, et sa page est en `noindex` (constante `BLOG_MIN_POSTS`, fonction `blog_enabled()`).

Les contenus visibles (coordonnées, textes, services…) sont en base et modifiables sans toucher au code. Le `.env` ne contient que l'infrastructure et les secrets.

### Page « À propos »
Contenu modifiable dans Administration > Pages > À propos (FR/EN/AR), mis en page dans le style de l'accueil d'après sa structure : paragraphes avant le premier `##` = approche (phrase forte + texte) ; 1re section `##` sans puces = bandeau sombre « manifeste » ; 1re liste à puces (`- **Titre** — texte`) = frise des étapes ; 2e section sans puces = Paris – Tunis (panneau des bureaux et langues FR/EN/AR) ; 2e liste = réalisations, affichées en **cartes des projets publiés réels** (les puces servent de repli s'il n'y en a aucun) ; dernière section sans puces = appel à l'action. Un titre `# …` en tête est ignoré et les libellés entre crochets sans lien sont retirés (`clean_markup()`).

### Pages services
Chaque service a sa page `/{langue}/services/{identifiant}` (identifiants : `sites-web`, `logiciels-sur-mesure`, `plateformes-saas`, `intelligence-artificielle`, `automatisation`, `conseil-integration`). Administration > Services : titre (H1), description courte, titre et description SEO, **contenu** (définition de 40 à 60 mots, puis `## Problèmes résolus`, `## Livrables`, `## Déroulement`), **FAQ** (une question par bloc séparé d'une ligne vide : 1re ligne = question, la suite = réponse) et **projet lié**. La page n'est publiée (cartes cliquables vers elle, sitemap) que si le contenu est rempli et ne contient aucun marqueur de brouillon (« à compléter », « à valider »…) ; sinon elle renvoie 404 et la carte pointe vers la liste des services. Migration `005_service_pages.sql`.

**Sous-services** (un seul niveau) : un service peut avoir un service parent (CRM › Site web › Services › « Service parent »). Sa page est `/{langue}/services/{parent}/{identifiant}` (mêmes règles de publication ; masquée si le parent est masqué) ; il est listé sur la carte du parent dans « Services » et sur la page du parent, avec fil d'Ariane à trois niveaux. L'ancienne adresse `/services/{identifiant}` d'un service devenu sous-service redirige (301) vers la nouvelle. Le catalogue du CRM reprend la même liste. Migration `007_sub_services.sql` (`php bin/migrate.php`).

**Avis clients** : un client dépose son avis (note sur 5, texte, nom et fonction affichés) depuis l'espace client du CRM sur un projet terminé, avec son accord explicite pour la publication. L'avis n'apparaît sur le site qu'après relecture et publication dans CRM › Site web › Avis clients : section « Avis clients » de l'accueil (masquée s'il n'y en a aucun) et page de la réalisation liée. Le texte reste dans la langue du client et n'est jamais modifié. Migration `008_testimonials.sql` (`php bin/migrate.php`).

### Certifications
Administration > **Certifications** : nom et organisme (FR/EN/AR), logo ou badge (upload, dossier `public/uploads/certifications`), année d'obtention, fin de validité, lien de vérification (https://), ordre, actif. Affichées en **tuiles carrées** (logo, nom, organisme · année ; tuile cliquable vers le lien de vérification) sur l'accueil (après les projets) et sur « À propos ». Une certification expirée disparaît automatiquement ; sans certification active, la section est masquée. Migration `006_certifications.sql` ; après mise à jour, `chown` sur `public/uploads/certifications` pour l'utilisateur du site.

### Contact
Coordonnées affichées seulement si elles sont renseignées dans Réglages : e-mail, téléphone, **WhatsApp** (numéro international, lien `wa.me`), adresses. Le bouton d'envoi passe en état « Envoi en cours… » (désactivé) pour éviter les doubles envois ; succès et erreurs sont affichés après l'envoi.

### Projets : lien du site
Champ **Lien du site réalisé** (https://, facultatif) dans la fiche projet : bouton « Voir le site » sur la page du projet (migration `004_project_website.sql`). Les vignettes du portfolio reprennent le texte alternatif de l'image (à défaut, le titre du projet).

### Logos clients (accueil)
Affichés en **carrousel continu de tuiles carrées** (pause au survol ou au focus, logo en couleur au survol ; immobile et sans doublons si l’utilisateur réduit les animations). La série est répétée pour remplir la largeur ; seule la première est lue par les lecteurs d’écran.
Administration > **Projets** > fiche d'un projet > « Logo du client » (nom + image PNG/WebP/JPEG). Les logos des projets **publiés** s'affichent dans la grille « Ils nous font confiance » de la page d'accueil (gris par défaut, en couleur au survol, un seul logo par client ; la section est masquée tant qu'aucun logo n'existe). Après mise à jour : `php bin/migrate.php` (applique `003_project_client_logo.sql`), puis `chown` sur `public/uploads/clients` pour l'utilisateur du site si le dossier existe déjà avec un autre propriétaire.
Un projet coché **Démonstration (fictif)** n'apparaît jamais dans les logos clients ni dans les projets à la une de l'accueil : décochez la case seulement pour un client réel qui accepte d'être cité.

### SEO et GEO (moteurs de réponse IA)
Fichiers générés automatiquement (aucun fichier statique à maintenir, à partir de `APP_URL` et de la base) :
- `/robots.txt` : `/admin` interdit, lien vers le sitemap et `llms.txt`. La politique des robots IA (GPTBot, ClaudeBot, OAI-SearchBot, ChatGPT-User, PerplexityBot, Google-Extended…) se règle dans **Administration > Réglages > Robots IA** : autoriser tout (défaut), assistants seulement (entraînement bloqué) ou tout bloquer.
- `/sitemap.xml` : pages, pages services publiées, projets, articles, avec `hreflang` FR/EN/AR, `x-default` et `lastmod` réel (date de dernière modification enregistrée en administration).
- **Titres** : un seul suffixe « | Persomy » (nom du réglage « Nom du site »), omis si le titre contient déjà le nom. Saisir les titres SEO sans suffixe.
- **Identité** : « Persomy » est le nom unique (réglage « Nom du site », seeder `007_correction_lot4.sql`). Phrase de définition (clé `brand.definition`, FR/EN/AR) sur l'accueil et « À propos ». Réglages facultatifs **Raison sociale**, **Fondateur**, **Année de création** : ajoutés aux données `Organization` seulement s'ils sont renseignés.
- **Données structurées** : `Organization` (`@id` = `https://www.persomy.com/#organization`) et `WebSite` sur l'accueil ; `Service` (fournisseur relié à l'organisation) et `FAQPage` sur chaque page service, construite à partir du même texte que la FAQ affichée ; `CreativeWork` sur les fiches projets (créateur, image, site réalisé si renseigné) ; `BlogPosting` (auteur nommé, dates) sur les articles.
- **llms.txt** : chaque service pointe vers sa propre page dès qu'elle est publiée (sinon vers `/services`) ; fiches projets réelles incluses (démonstrations exclues).
- **Image de partage** : `public/assets/img/og-default.png` (1200 × 630) par défaut, image propre à chaque fiche projet ou article ; `twitter:card` = `summary_large_image`.
- `/llms.txt` (résumé et liens) et `/llms-full.txt` (contenu complet en Markdown) : langue par défaut ; les contenus « à compléter » et les projets de démonstration en sont exclus.
- `/site.webmanifest` (statique) et `/{langue}/blog/rss.xml`.
- Dans chaque page : `canonical`, `hreflang`, Open Graph, Twitter Card, `robots` (`max-image-preview:large`), et données structurées JSON-LD (`Organization` + `WebSite` sur l'accueil, `BreadcrumbList` partout, `Service` sur Services, `BlogPosting` sur les articles).

Après mise en ligne : soumettre `https://votre-domaine.com/sitemap.xml` dans Google Search Console et Bing Webmaster Tools.

### Correctifs de contenu en base (plan de correction)
`database/seeders/004_correction_lot1.sql` (notes internes retirées de « À propos ») `005_correction_lot2.sql` (texte fixe de l'accueil FR/EN/AR, icône `web` du service « Sites web », catégorie « Sites web » avec Tunivisions) `006_correction_lot3.sql` (H1, titres et descriptions SEO des pages principales en FR/EN/AR, identifiants des services) , `007_correction_lot4.sql` (nom du site « Persomy ») et `008_about_page_v2.sql` (nouvelle page « À propos » FR/EN/AR : rôle, méthode, Paris–Tunis, réalisations). Chaque fichier n'est appliqué qu'une fois. **Sauvegarder la base avant**, puis `php bin/migrate.php --seed`.

### Marqueurs « à compléter »
Les informations officielles manquantes (e-mail, adresses Paris/Tunis, mission, valeurs, mentions légales, confidentialité) sont initialisées avec `[À COMPLÉTER …]`, `[TO BE COMPLETED …]`, `[يُستكمل لاحقًا …]`.
Mentions légales et confidentialité : tant que leur contenu est vide ou contient un marqueur, la page affiche un message neutre (aucun crochet visible), est en `noindex` et sort du sitemap.
Les coordonnées contenant un marqueur ne sont pas affichées publiquement ; les pages en contiennent encore tant qu'elles ne sont pas rédigées : le tableau de bord et la liste des pages les signalent. **Ne mettez pas en ligne avec des marqueurs restants** (en particulier mentions légales et confidentialité).

### Logo
Déposez le logo officiel dans `public/assets/img/logo.webp` (ou `logo.svg` / `logo.png`) : il remplace automatiquement le texte provisoire. Le logo doit être **sur fond transparent**, rogné au plus près (hauteur affichée : 34 px). L'en-tête et le pied de page étant sombres, ils utilisent en priorité `public/assets/img/logo-light.webp` (ou `.svg` / `.png`) : version **blanche** du logo, où le « P » est découpé (transparent). Le fichier fourni a été dérivé automatiquement de `logo.webp` (violet → blanc, blanc → transparent) ; remplacez-le par la version officielle « négatif » si elle existe. Sans `logo-light.*`, le logo standard est affiché sur une pastille blanche. Couleur de marque : violet `#402371` (`--brand` dans `public/assets/css/app.css` ; `admin.css` garde ses propres variables). Favicons (`favicon-32.png`, `icon-192.png`, `icon-512.png`, `apple-touch-icon.png`) : tirés du pictogramme « P » du logo, ils sont indispensables (références dans les gabarits, le manifest et les données structurées).

### Thème visuel (site public)
Thème « tech futuriste » **mixte** : zones vitrine sombres (navigation, hero, bandeaux de titre, méthode, appel à l'action, pied de page — noir `#05040b`, néon violet `#9d6bff` et cyan `#38e1ff`) et zones de contenu claires (clients, expertises, projets, blog, contenu des pages, formulaires). Les couleurs passent par des variables CSS redéfinies dans les zones sombres (bloc « Zones sombres » en tête de `app.css` ; ajouter la classe `section-dark` à une section pour l'assombrir). Le tout est entièrement dans `public/assets/css/app.css` et `public/assets/js/app.js` (aucun style ni script en ligne, CSP inchangée).
- **Polices auto-hébergées** (`public/assets/fonts/`, licence OFL, voir `LICENSE.txt`) : Unbounded (titres), Geist (texte), Geist Mono (libellés techniques), IBM Plex Sans Arabic (arabe, chargée seulement si la page contient de l'arabe grâce à `unicode-range`).
- **Barre de navigation** : capsule fixée en haut, bordure lumineuse animée ; elle se resserre au défilement.
- **Haut de l'accueil (message fixe)** : titre (H1) et sous-titre = titre et introduction de la page « Accueil » (Administration > Pages), boutons « Parler de mon projet » (contact) et « Voir les projets » (portfolio), un seul visuel animé décoratif (noyau orbital). Plus de carrousel ni de bandeau défilant.
- **Services** : six cartes de même taille (3 × 2 sur ordinateur, 2 colonnes sur tablette, 1 sur mobile), entièrement cliquables sur l'accueil. Icônes disponibles : `web` (sites web), `code` (logiciels), `cloud`, `ai`, `automation`, `consulting`.
- **Accessibilité** : les ancres tiennent compte de la barre fixe (`scroll-margin-top`), liens du pied de page d'au moins 24 px de haut (44 px sur mobile), contrastes du texte ≥ 4,5:1 (tokens `--muted` / `--dim` vérifiés sur fonds clairs et sombres).
- **Curseur personnalisé** : point + anneau, uniquement à la souris (désactivé sur écran tactile) ; l'anneau affiche « Voir » sur les cartes projet et article.
- Toutes les animations sont coupées avec `prefers-reduced-motion`.

## Langues et RTL

- URLs `/fr/`, `/en/`, `/ar/` ; la racine `/` redirige vers la langue par défaut (réglage admin).
- L'arabe utilise `lang="ar" dir="rtl"` sur toute la page (navigation, formulaires, alignements via propriétés CSS logiques).
- Une traduction absente n'est jamais présentée comme complète : le contenu s'affiche dans la langue par défaut (puis une autre langue), avec un bandeau explicite et des attributs `lang`/`dir` corrects sur le bloc concerné. Une page sans aucune traduction renvoie 404.
- Interface (menus, libellés) : `app/Languages/*.php` (un test vérifie la parité des clés).

## Sécurité (résumé)
- **Google Analytics** n'est chargé qu'après acceptation explicite du bandeau (aucune requête Google avant, ni après un refus). L'ancien mode « avancé » a été retiré.
- **Domaine nu → www** : `public/.htaccess` (et le repli `.htaccess`) redirigent `persomy.com/*` en 301 vers `https://www.persomy.com/*` avant toute autre règle, sans toucher aux sous-domaines. Sous OpenLiteSpeed, si `.htaccess` n'est pas relu, recopier la règle dans *vHost Conf > Rewrite* puis redémarrer ; contrôle : `curl -I https://persomy.com/fr/services` doit renvoyer une seule 301 vers la même page en www.
- `sitemap.xml`, `robots.txt` et `llms.txt` sont **générés par l'application** : ne pas recréer de fichiers statiques du même nom dans `public/`, ils masqueraient les versions dynamiques.

PDO + requêtes préparées ; échappement HTML systématique (`e()`), contenus administrables en texte simple (aucun HTML brut) ; mots de passe `password_hash` ; CSRF sur tous les POST ; sessions `HttpOnly`/`SameSite`/`Secure` (HTTPS), ID régénéré à la connexion ; limitation des tentatives de connexion (IP et compte) et du formulaire de contact (en base, sans cron) ; champ piège + délai minimal anti-spam ; uploads : MIME réel, dimensions, taille, nom aléatoire, exécution interdite ; CSP stricte (aucun script/style en ligne), HSTS, `X-Frame-Options`, etc. ; erreurs centralisées, journaux dans `storage/logs` sans secrets ni contenu de messages, debug impossible en production ; IP stockée uniquement sous forme d'empreinte HMAC.

`TRUST_PROXY_HEADERS` reste `false` sauf derrière un proxy/CDN de confiance.

## Mise à jour, sauvegarde, restauration

```bash
# Sauvegarde (avant toute mise à jour)
mysqldump -u USER -p NOM_BASE > ~/backup-$(date +%F).sql      # hors du dossier public
tar czf ~/uploads-$(date +%F).tgz public/uploads/projects

# Mise à jour
git pull
php bin/migrate.php          # applique les nouvelles migrations seulement
php bin/check.php

# Restauration
mysql -u USER -p NOM_BASE < ~/backup-YYYY-MM-DD.sql
tar xzf ~/uploads-YYYY-MM-DD.tgz
```
Ne stockez jamais les sauvegardes dans `public/`.

## Dépannage

| Symptôme | Piste |
|---|---|
| Page blanche / erreur 500 | `storage/logs/app-AAAA-MM-JJ.log` et `storage/logs/php-error.log` ; `php bin/check.php` |
| 404 sur toutes les pages sauf `/` | Réécriture non active (voir étape 3) |
| « Service momentanément indisponible » au login | Base inaccessible ou migrations non appliquées |
| Demande enregistrée mais pas d'e-mail | `php bin/check.php --smtp-test=...`, port sortant bloqué, identifiants SMTP |
| Impossible de téléverser une image | Droits sur `public/uploads/projects`, `upload_max_filesize`/`post_max_size` PHP ≥ 5 Mo |
| Déconnexion immédiate | `storage/sessions` non inscriptible ; HTTPS mal détecté derrière un proxy (`TRUST_PROXY_HEADERS`) |

## Tests

```bash
php tests/run.php        # 51 tests de logique pure : routeur, échappement, e-mails, langues, SQL, CSP...
```
Les tests nécessitant la base et le serveur web (parcours complet) sont décrits dans la checklist ci-dessous et se font sur le VPS.

## Checklist de recette (à faire sur le VPS, préproduction d'abord)

**Installation**
- [ ] `php bin/check.php` sans point bloquant
- [ ] `/.env`, `/app/bootstrap.php`, `/storage/`, `/database/`, `/bin/check.php`, `/public/index.php` (via `/public/`) : inaccessibles (403/404)
- [ ] `/uploads/projects/` : pas de listage ; un fichier `.php` déposé dans uploads n'est pas exécuté

**Public**
- [ ] `/`, `/fr/`, `/en/`, `/ar/` répondent ; l'arabe est en RTL (menu, formulaire, alignements)
- [ ] Pages Accueil, À propos, Services, Portfolio, Contact lisibles sur mobile, tablette et ordinateur
- [ ] Projet publié visible ; brouillon introuvable (404) ; filtre par catégorie OK
- [ ] Projet sans traduction arabe : bandeau de repli visible sur `/ar/portfolio/...`
- [ ] 404 propre dans chaque langue ; aucune trace d'erreur PHP/SQL visible
- [ ] `/sitemap.xml`, `/robots.txt` et `/llms.txt` corrects (URL en https), balises canonical/hreflang présentes, JSON-LD valide (validator.schema.org)

**Contact**
- [ ] Champs invalides refusés avec messages clairs ; valeurs conservées
- [ ] Soumission sans jeton CSRF : refusée (419)
- [ ] 6 envois consécutifs : le 6e est refusé (429)
- [ ] SMTP valide : message reçu, confirmation « envoyé »
- [ ] SMTP coupé : confirmation « enregistré, e-mail non envoyé » ; jamais « envoyé »
- [ ] Demande visible en administration avec son statut de notification

**Administration**
- [ ] `/admin` redirige vers la connexion si non connecté ; toutes les routes `/admin/...` protégées
- [ ] 5 mauvais mots de passe : blocage temporaire
- [ ] Création / modification / publication / dépublication / suppression (avec confirmation) d'un projet
- [ ] Upload : refus d'un `.php` renommé en `.jpg`, d'un fichier trop lourd ; image valide acceptée
- [ ] Modification des textes de pages et des réglages sans toucher au code
- [ ] Aucun marqueur `[À COMPLÉTER …]` restant ; projets de démonstration supprimés

## Informations à fournir avant la mise en production

Domaine et configuration CyberPanel (version PHP, accès SSH/FTP) ; logo ; e-mails officiels, serveur SMTP et destinataire ; coordonnées vérifiées Paris et Tunis ; projets réellement publiables avec visuels et autorisations ; mentions légales, politique de confidentialité, cookies (le site n'utilise qu'un cookie de session technique) et responsable du traitement.
