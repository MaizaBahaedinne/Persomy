# Persomy CRM — spécification (phases 0 à 2)

Statut : **validée** (phases 0 à 2) · Branche : `feat/crm` · Version : 2 (2026-12-29)

Objectif : un système de gestion complet pour Persomy (une seule société) : clients et espace client,
calendrier, devis, factures (dont périodiques), achats, gestion de projets. Ce document détaille
les phases 0 à 2 (socle, CRM, ventes) et résume les phases suivantes.

---

## 1. Décisions prises

| Sujet | Décision |
|---|---|
| Approche | Développement sur mesure |
| Société | Une seule entité, **tunisienne** (devise de base TND) ; identité légale et règles fiscales **paramétrables** |
| Utilisateurs | 2 au démarrage (une personne peut cumuler plusieurs rôles) |
| Rôles | Super admin, Admin, Responsable achats, Responsable finance, Responsable marketing, Chef de projet |
| Validations | Oui : achats et devis au-delà de seuils **paramétrables** |
| Espace client | Oui : devis (acceptation), factures, avancement projet, demandes |
| Paiement | Virement et autres modes **saisis à la main** ; paiement en ligne plus tard (pas de compte PayPal) |
| Factures périodiques | Créées en **brouillon**, validées par la Finance avant envoi |
| E-mail | OVH MX Plan (SMTP) |
| Calendrier | Interne + flux iCal par utilisateur (abonnement depuis téléphone / Outlook) |
| Langues | Interface et documents en **français, anglais, arabe** (RTL) |
| Facturation électronique | Non : **PDF uniquement** (voir § 9, risque légal) |
| Hébergement | Même serveur CyberPanel que le site |
| Reprise | Aucune reprise de données ; numérotation démarrant au numéro paramétré |

## 2. Architecture

```
Persomy/                 (dépôt unique)
├── app/, public/ …      site vitrine actuel (inchangé)
└── crm/                 application Laravel
    ├── app/ …
    └── public/          racine web de crm.persomy.com
```

- **Laravel** (dernière version stable, PHP 8.3 du serveur), dans `crm/`, servi par un vHost CyberPanel
  dédié `crm.persomy.com` dont la racine est `crm/public`. Le site vitrine n'est pas modifié.
- **Une seule base** : la base MySQL existante du site. Toutes les tables du CRM sont préfixées `crm_`
  (`DB_PREFIX`), ce qui évite tout conflit (le site a déjà une table `migrations`, par exemple).
- **Lien site → CRM** : le CRM lit directement la table `contact_submissions` du site et transforme les
  demandes en prospects toutes les 5 minutes. Le CRM n'écrit jamais dans les tables du site.
- **Tâches planifiées** : une entrée cron par minute (`php artisan schedule:run`) : factures périodiques,
  relances, rappels de calendrier, import des prospects, sauvegardes.
- **File d'attente** : pilote `database` (pas de Redis requis), traitée par le planificateur.
- **Interface** : Blade + Livewire (formulaires dynamiques : lignes de devis, Kanban), CSS compilé en local
  et versionné (aucun Node.js requis sur le serveur). CSP stricte, comme le site.
- **Dépendances prévues** (chacune justifiée) :
  - `spatie/laravel-permission` : rôles et permissions ;
  - `mpdf/mpdf` : PDF **avec arabe** (mise en forme RTL et liaison des lettres, que dompdf ne gère pas) ;
  - `pragmarx/google2fa` : double authentification (TOTP) ;
  - `livewire/livewire` : interactions sans écrire d'API.

## 3. Rôles et permissions

L : lecture · E : écriture · V : validation · — : aucun accès

| Module | Super admin | Admin | Finance | Achats | Marketing | Chef de projet |
|---|---|---|---|---|---|---|
| Paramètres, utilisateurs, journal d'audit | E | — | — | — | — | — |
| Clients, contacts | E | E | L | L | E | L (ses projets) |
| Prospects, pipeline | E | E | L | — | E | — |
| Calendrier | E | E | E (le sien) | E (le sien) | E (le sien) | E (le sien) |
| Catalogue produits / services | E | E | E | L | L | L |
| Devis | E + V | E + V | E | — | L (sans marges) | L (ses clients) |
| Factures, avoirs, paiements | E | E | E + V | — | — | — |
| Factures périodiques | E | E | E + V | — | — | — |
| Fournisseurs, bons de commande | E | E | L + V | E | — | L |
| Factures fournisseurs | E | E | E + V | E | — | — |
| Projets, tâches | E | E | L | L | — | E |
| Tableaux de bord | tout | tout | finances | achats | marketing | projets |

- Double authentification **obligatoire** pour Super admin, Admin et Finance.
- L'espace client utilise une authentification **séparée** (garde `client`) : un client ne voit que ses
  propres documents et projets.

## 4. Modèle de données (phases 0 à 2)

Toutes les tables ci-dessous sont préfixées `crm_` dans la base commune.

### Données partagées avec le site vitrine (décision du 29/12/2026)

Le CRM réutilise directement les données du site au lieu d'en tenir une copie :

| Données du site | Usage dans le CRM | Écrit par le CRM ? |
|---|---|---|
| `admins` | **Comptes** : connexion au CRM avec le même e-mail et le même mot de passe que l'administration du site. `crm_users` ne garde que l'accès CRM, les rôles, la langue et la 2FA | Oui : création d'un compte, nom, e-mail, mot de passe (hash `password_hash()` lisible par le site) |
| `site_settings` | **Coordonnées société** : e-mail (`contact_email`), téléphone (`contact_phone`), adresse légale (`address_tunis`) sur les devis et factures | Non : modifiées dans l'administration du site |
| `projects`, `project_translations` | **Projets** : chaque projet du CRM est une ligne `projects` du site (titre FR/EN/AR, client, logo, site web). `crm_projects` (clé `project_id`) ajoute client CRM, tâches, avancement, budget, temps | Oui, uniquement pour créer un projet (statut `draft`, donc invisible en ligne) et mettre à jour titre / client. La publication sur le site reste une décision prise dans l'administration du site |
| `projects.client_name`, `projects.client_logo` | **Clients** : la liste des clients du CRM est initialisée à partir des clients des projets ; le logo du site est réutilisé. `crm_companies` ajoute les données légales et commerciales (matricule fiscal, adresse de facturation, conditions de paiement…) | Le nom et le logo du client d'un projet restent synchronisés avec la société liée |
| `services`, `service_translations` | **Catalogue** : un article de type service peut être rattaché à un service du site, dont il reprend le titre et le résumé FR/EN/AR. `crm_products` ajoute prix, unité, TVA | Non : services modifiés dans l'administration du site |
| `contact_submissions` | **Prospects** : chaque demande du formulaire devient un prospect (`crm_leads.submission_id`) | Non |

Conséquences :
- Le site n'a pas de rôle restreint : tout compte créé depuis le CRM a aussi un accès complet à l'administration du site.
- Les tests et le développement local recréent une copie minimale de ces tables (`App\Support\SiteSchema`, `php artisan crm:dev-site-tables`).
- Toute évolution du schéma de ces tables côté site doit être vérifiée contre le CRM.

### Socle
- `users` (compte du site `admin_id`, langue, 2FA, accès CRM actif, dernière connexion) — nom, e-mail et mot de passe : table `admins` du site
- `roles`, `permissions`, tables de liaison (spatie)
- `settings` (clé / valeur, typées) — identité légale, coordonnées, IBAN/BIC, logo, pays, devise de base,
  mentions légales des documents, conditions de paiement par défaut, seuils de validation, préfixes et
  prochains numéros, **montant du droit de timbre**, taux de retenue à la source, SMTP
- `tax_rates` (nom, taux, par défaut, actif, **mention légale** affichée sur le document) — ex. TVA à taux
  normal et réduits, « exonéré — export de services » avec sa mention ; valeurs **à faire confirmer**
- `currencies` (code ISO, symbole, **décimales** : TND = 3, EUR / USD = 2) — devise de base TND + devises autorisées
- `exchange_rates` (devise, date, taux vers TND) — pour les documents en devise étrangère (déclarations en TND)
- `number_sequences` (type de document, préfixe, année, prochain numéro) — verrouillage en écriture
- `audit_logs` (utilisateur, action, entité, avant / après, IP, date)
- `attachments` (fichiers liés à n'importe quelle entité, stockés hors racine web)

### CRM
- `companies` (raison sociale, **matricule fiscal**, type : entreprise / particulier / étranger, adresse de
  facturation, pays, langue des documents, devise, conditions de paiement, **soumis à retenue à la source**,
  notes, source)
- `contacts` (société, nom, fonction, e-mail, téléphone, langue, principal)
- `client_accounts` (accès à l'espace client : contact, e-mail, mot de passe, 2FA facultative, actif)
- `leads` (source : site / manuel / import, société et contact potentiels, besoin, budget annoncé,
  étape, responsable, probabilité, date de relance, motif de perte, lien vers le message d'origine)
- `pipeline_stages` (nom traduit, ordre, probabilité par défaut, gagné / perdu)
- `activities` (appel, e-mail, réunion, note ; liée à société / contact / prospect ; date, auteur)
- `events` (calendrier : titre, début, fin, lieu, participants internes, lié à une entité, rappel)

### Ventes
- `products` (référence, nom et description **traduits FR/EN/AR**, type produit / service, unité,
  prix HT, taux de TVA par défaut, prix d'achat facultatif, actif)
- `quotes` (numéro, société, contact, langue, devise, dates d'émission et de validité, statut, version,
  remise globale, totaux, conditions, notes, validé par, accepté le / par / IP)
- `quote_lines` (produit facultatif, désignation, quantité, unité, prix unitaire HT, remise %, TVA,
  total ; ordre ; ligne de titre ou de sous-total)
- `invoices` (numéro, type : facture / acompte / avoir, société, devis d'origine, facture d'origine pour
  un avoir, langue, devise, dates d'émission et d'échéance, statut, totaux, mentions, émise le / par,
  PDF figé)
- `invoice_lines` (comme `quote_lines`)
- `payments` (facture, date, montant reçu, **retenue à la source** (taux, montant, n° de certificat),
  mode : virement / chèque / espèces / autre, référence, saisi par)
- `recurring_invoices` (société, modèle de lignes, périodicité, prochaine date, date de fin, nombre
  d'occurrences, actif)
- `reminders` (facture, niveau, date prévue, envoyée le)

## 5. Règles de gestion

### Numérotation
- Une séquence par type : devis `DEV-2027-0001`, facture `FAC-2027-0001`, avoir `AV-2027-0001`
  (préfixes et format paramétrables).
- Les factures et avoirs reçoivent leur numéro **à l'émission**, jamais en brouillon : la séquence est
  continue, sans trou. Attribution sous verrou en base (pas de doublon possible).
- À la mise en service, « prochain numéro » est saisi d'après le dernier numéro de l'ancien outil.

### Cycle de vie
- **Devis** : brouillon → en attente de validation (si montant > seuil) → envoyé → accepté / refusé /
  expiré. Une modification après envoi crée une **nouvelle version** (v2, v3…).
- **Facture** : brouillon (modifiable) → **émise** (figée : numéro, PDF archivé, aucune modification
  possible) → partiellement payée → payée. Une erreur se corrige **uniquement par un avoir**.
- **Acompte** : facture d'acompte liée au devis, déduite de la facture de solde.
- **Conversion** : devis accepté → facture (totale ou par acomptes) en un clic.

### Montants
- Calcul par ligne : quantité × prix unitaire × (1 − remise), arrondi au **nombre de décimales de la
  devise** (3 pour le TND) ; TVA calculée par taux et totalisée ; remise globale répartie avant TVA.
- **Droit de timbre** : montant fixe paramétrable ajouté au total TTC de chaque facture (désactivable
  par client ou par document si un cas d'exonération s'applique) ; non appliqué aux devis.
- **Retenue à la source** : pour un client soumis, le paiement attendu = TTC − retenue ; la retenue est
  enregistrée avec le numéro du certificat remis par le client, la facture est soldée quand
  encaissement + retenue = TTC.
- **Client étranger** (export de services) : taux « exonéré » avec sa mention légale ; devise du client
  (EUR…) et contre-valeur en TND au taux du jour d'émission, conservée sur la facture.
- Une seule devise par document ; devise par défaut celle du client.
- Les mentions légales (TVA, pénalités de retard, indemnité forfaitaire, etc.) sont des **paramètres**
  à faire valider par l'expert-comptable selon le pays de la société.

### Factures périodiques
- Périodicités : mensuelle, trimestrielle, semestrielle, annuelle, ou tous les N jours / mois.
- Le planificateur crée une facture **brouillon** à chaque échéance et prévient la Finance par e-mail ;
  rien n'est envoyé au client sans validation.

### Relances
- Scénario paramétrable (par défaut : J+7, J+15, J+30 après échéance). Chaque relance est préparée en
  brouillon d'e-mail, envoyée après validation (ou automatiquement si l'option est activée).

### Validations
- Devis au-delà du seuil A → validation Admin avant envoi.
- Bon de commande au-delà du seuil B → validation Finance (phase 4).
- Chaque validation est tracée (qui, quand, commentaire).

### Paiements
- Saisie manuelle (date, montant, mode, référence, retenue à la source), paiements partiels possibles.
- Paiement en ligne : **reporté** (pas de compte PayPal ; PayPal ne permet en général pas de recevoir des
  paiements depuis la Tunisie). Piste future : passerelle de paiement tunisienne ou Stripe via une
  structure étrangère.

## 6. Documents PDF multilingues

- Gabarits devis, facture, avoir et relance en FR / EN / AR ; l'arabe en mise en page RTL.
- Langue du document = langue du client (modifiable par document).
- Libellés traduits (fichiers de langue) ; désignations des produits traduites dans le catalogue ;
  lignes libres saisies dans la langue du document.
- Le PDF d'une facture émise est **généré une fois et archivé** : il n'est jamais régénéré.

## 7. Calendrier

- Vues jour / semaine / mois / liste ; événements liés à un client, un prospect ou un projet.
- Rappels par e-mail (15 min, 1 h, 1 jour, paramétrables).
- Flux **iCal privé par utilisateur** (URL secrète, révocable) : abonnement depuis téléphone, Outlook
  ou Thunderbird (lecture seule).
- Échéances de devis, factures et tâches affichées automatiquement.

## 8. Reprise des données

Aucune reprise : la base démarre vide. Le premier numéro de chaque séquence est saisi dans les paramètres.

## 9. Sécurité, conformité, exploitation

- Mots de passe hachés, 2FA, verrouillage après échecs, sessions limitées, CSRF, en-têtes de sécurité.
- Journal d'audit sur toutes les écritures des documents financiers.
- Sauvegarde quotidienne de la base et des fichiers, conservée 30 jours ; test de restauration documenté.
- RGPD : registre des données clients, export et suppression sur demande (hors pièces comptables, qui
  doivent être conservées).
- **Facturation électronique (Tunisie)** : la facture électronique via la plateforme TTN (El Fatoora) est
  obligatoire pour certaines activités et certains clients (notamment publics) ; son périmètre évolue avec
  les lois de finances. Le choix « PDF uniquement » doit être **confirmé par un expert-comptable** ; le
  modèle de données garde ce qu'il faut pour ajouter un connecteur plus tard.
- **Règles fiscales** (taux de TVA, droit de timbre, retenue à la source, mentions obligatoires,
  exonération à l'export) : toutes paramétrables, **aucune valeur n'est figée dans le code**. Les valeurs
  par défaut proposées à l'installation devront être vérifiées par un expert-comptable avant la première
  facture.
- E-mail OVH MX Plan : l'offre limite les envois ; les envois groupés (relances, factures périodiques)
  passent par la file d'attente, à débit limité.

## 10. Phases et livrables

| Phase | Contenu | Critère de fin |
|---|---|---|
| **0. Socle** | Projet Laravel dans `crm/`, vHost, base, connexion + 2FA, rôles, paramètres société, taxes, devises, séquences, journal d'audit, sauvegardes, déploiement documenté | Un utilisateur se connecte avec 2FA ; les paramètres sont modifiables ; tests verts |
| **1. CRM** ✅ | Sociétés, contacts, prospects + pipeline (Kanban), activités, calendrier + iCal, import des demandes du site, espace client (connexion) | Une demande du site devient un prospect, converti en client |
| **2. Ventes** (2a ✅, 2b ✅) | Catalogue, devis (versions, validation, PDF FR/EN/AR, acceptation dans l'espace client), factures, acomptes, avoirs, droit de timbre, paiements et retenue à la source, périodiques, relances, export comptable CSV | Cycle complet devis → facture → paiement, numérotation continue vérifiée par des tests |
| **3. Projets** ✅ | Projets liés au client et au devis, tâches (Kanban / liste), jalons, avancement, temps passé, budget, visibilité client | |
| **4. Achats** ✅ | Fournisseurs, produits et services achetés, bons de commande avec validation, factures fournisseurs, coûts récurrents, coûts imputés aux projets | |
| 5. Espace client complet (✅ sauf documents) | Barre avec notifications et menu du compte (mot de passe, langue) ; tableau de bord (projets en cours, devis à valider, reste à payer, demandes) ; projets visibles (statut, dates, avancement, étapes ; jamais les tâches, le temps ni le budget) ; demandes au fil de messages (CRM › Demandes clients, permission « requests.manage ») ; avis sur un projet terminé, publié sur le site après relecture (CRM › Site web › Avis clients). Reste : documents partagés, e-mails de notification (SMTP à configurer) | |
| 6. Pilotage | CA, encaissements, impayés, pipeline, rentabilité par projet, charge | |

Chaque phase : tests automatisés (règles de calcul, numérotation, permissions), revue, déploiement sur
`crm.persomy.com` après sauvegarde.

### Phase 1 — livré le 30/12/2026, et reste à faire

Livré : clients (import des clients des projets du site, avec logo), contacts, prospects (import automatique des
demandes du site toutes les 5 minutes, pipeline en colonnes, « gagné » = conversion en client, « perdu » avec
motif), historique des échanges, calendrier mensuel avec échéances des prospects et flux iCal privé, invitation
à l'espace client par lien personnel (7 jours), connexion client séparée.

Reporté : rappels de rendez-vous par e-mail (attend la configuration SMTP), vues jour / semaine du calendrier,
modification des étapes du pipeline depuis l'interface (étapes par défaut créées à l'installation),
glisser-déposer dans le pipeline.

### Phase 2a — catalogue et devis, livré le 29/12/2026

Livré : catalogue (articles propres au CRM ou reliés aux services du site, dont ils reprennent titre et résumé
dans les trois langues ; import des services du site, prix à compléter), devis avec titres de section, remise
par ligne et remise globale, TVA ventilée par taux (calcul arrondi aux décimales de la devise, 3 pour le TND),
validation par un responsable au-delà du seuil défini dans les paramètres, numéro attribué à l'envoi
(`DEV-AAAA-NNNN`), nouvelles versions (même numéro, v2, v3…) et duplication, PDF en français, anglais ou arabe
(mise en page de droite à gauche), marge estimée si les coûts d'achat sont connus, passage automatique à
« expiré » chaque nuit, et dans l'espace client : liste des devis envoyés, PDF, acceptation (nom du signataire
+ case à cocher, date et adresse IP enregistrées) ou refus.

Reporté : envoi du devis par e-mail depuis le CRM (attend la configuration SMTP : pour l'instant, le PDF est
téléchargé puis envoyé par l'équipe), mentions légales des taux de TVA dans les trois langues (une seule mention
par taux aujourd'hui).

### Phase 2b — factures, acomptes, avoirs, paiements, livré le 29/12/2026

Livré : factures en brouillon puis émises (numéro `FAC-AAAA-NNNN` continu, date jamais antérieure à la dernière
pièce émise ni future, montants figés, PDF archivé dans `storage/app/private/invoices/` avec son empreinte
SHA-256 et toujours servi depuis l'archive, suppression et modification impossibles), factures d'acompte en %
d'un devis accepté (une ligne par taux de TVA), facture finale du devis avec acomptes émis déduits par taux,
avoirs (`AV-AAAA-NNNN`, totaux ou partiels, plafonnés au montant restant de la facture, sans droit de timbre),
droit de timbre ajouté aux factures et acomptes en devise de base (paramètre), encaissements (virement,
chèque, espèces, carte, PayPal, autre) avec retenue à la source et n° de certificat, reste dû, statuts
partiellement payée / payée / annulée par avoir, retard calculé à l'échéance, factures visibles et
téléchargeables dans l'espace client.

Garde-fous : l'émission est **bloquée** tant que « Paramètres fiscaux validés par l'expert-comptable » n'est pas
coché et que le nom et le matricule fiscal de la société ne sont pas renseignés. Le taux de retenue proposé
à l'encaissement est un paramètre vide par défaut (aucun taux supposé).

À faire valider par l'expert-comptable avant la première facture réelle : taux de TVA et leurs mentions, droit
de timbre (montant, application aux acomptes, non-application aux factures en devise et aux avoirs), taux de
retenue, mention de l'arrêté en toutes lettres (non imprimée aujourd'hui), facture électronique TTN.

### Phase 2c — factures périodiques, relances, export comptable, livré le 29/12/2026

Livré : modèles de factures périodiques (mensuelle, trimestrielle, semestrielle, annuelle ou tous les N jours / mois ;
date de fin ou nombre de factures facultatifs ; pause / reprise), calendrier ancré sur la première échéance (un
départ le 31 donne le 28 février puis le 31 mars), `{period}` et `{month}` remplacés dans l'objet, les notes et les
désignations ; chaque matin à 6 h, le planificateur crée un **brouillon** par échéance arrivée (échéances manquées
rattrapées) et prévient par e-mail les utilisateurs qui émettent les factures ; rien n'est émis ni envoyé au client.
Relances : scénario en jours de retard après l'échéance (paramètre, 7, 15, 30 par défaut), préparées chaque matin
à 8 h ; une relance non envoyée est remplacée par le niveau atteint ; celles des factures réglées entre-temps sont
retirées ; lettre de relance PDF FR/EN/AR (3 niveaux de ton, aucune pénalité mentionnée), envoi par e-mail avec la
lettre et la facture archivée en pièces jointes, ou « faite hors du CRM » / « ignorée » ; envoi automatique en option
(désactivé par défaut). Export comptable CSV (point-virgule, virgule décimale, UTF-8 avec BOM) : journal des ventes
(pièces émises, une ligne par taux de TVA, avoirs en négatif) et journal des encaissements (avec retenue et n° de
certificat).

Tant que le SMTP n'est pas configuré, aucun e-mail ne part : la page Relances le signale et propose la lettre PDF à
envoyer soi-même. Les textes des relances sont à faire relire (et validés par l'expert-comptable s'il souhaite des
mentions de pénalités de retard).

### Phase 3 — projets, livré le 29/12/2026

Livré : projets (`PRJ-AAAA-NNNN`, client, devis d'origine, chef de projet, statut planifié / en cours / en pause /
terminé / annulé, dates, budget HT et heures prévues, case « visible dans l'espace client » pour la phase 5),
création en un clic depuis un devis accepté (titres de section → jalons, articles → tâches, heures reprises quand
l'unité est l'heure, budget = montant HT du devis ; un seul projet par devis), tableau en colonnes (à faire, en
cours, à valider, terminé) avec glisser-déposer et boutons ← → utilisables au clavier, liste, jalons (atteint /
rouvert), temps passé par personne et par tâche, synthèse (facturé HT depuis les pièces émises du devis, heures
prévues / estimées / passées, dépassement signalé), « Mes tâches » (en retard, aujourd'hui, à venir), échéances
des tâches et des jalons dans le calendrier, tâches dues dans la cloche. Avancement = tâches terminées, pondérées
par l'estimation quand toutes en ont une.

Droits : « projects.view » consulte, saisit son temps et avance les tâches qui lui sont attribuées ;
« projects.edit » (chef de projet, admin) crée et modifie projets, tâches et jalons.

Reporté : vue client de l'avancement (phase 5), rentabilité (phase 6).

### Phase 4 — achats, livré le 29/12/2026

Livré :
- **Fournisseurs** : identité, matricule fiscal, coordonnées, catégorie, devise, délai de paiement, banque (RIB,
  IBAN), case « retenue à la source à opérer », actif / inactif. Un fournisseur utilisé ne se supprime pas, il se
  désactive.
- **Bons de commande** (`BC-AAAA-NNNN`) : lignes et catalogue comme les devis (prix d'achat proposé), projet
  facultatif, livraison souhaitée, PDF aux couleurs Persomy avec filigrane « brouillon » tant que la commande
  n'est pas validée. Le numéro n'est attribué qu'à la validation.
- **Validation** : au-dessus du seuil `approval.purchase_threshold` (HT), la commande passe « à valider » ; seul
  « purchases.approve » (finance, admin) valide ou refuse avec un motif, et un refus la renvoie en brouillon.
  Ensuite : envoyée, reçue, ou annulée tant qu'aucune facture n'y est rattachée.
- **Factures fournisseurs** : n° du fournisseur (unique par fournisseur), une base HT par taux de TVA, droit de
  timbre, échéance par défaut égale à la date plus le délai du fournisseur. La pièce jointe (PDF ou image, 10 Mo)
  est conservée hors du dossier public et n'est servie qu'aux personnes autorisées. Les règlements gèrent la
  retenue à la source et le n° de certificat. Les états sont : à vérifier, à payer, payée en partie, payée, en
  retard.
- **Coûts récurrents** : abonnements et hébergement, même périodicité que les factures périodiques. Chaque matin à
  6 h 10 (`crm:recurring-costs`), une facture « à vérifier » est créée par échéance passée, avec le montant prévu
  et la période dans le libellé ; on la confirme après comparaison avec la facture reçue. Une facture « à
  vérifier » n'est ni payable ni comptée.
- **Projets** : la synthèse affiche les factures fournisseurs HT, les commandes validées non facturées et la
  marge (facturé − coûts), dans la devise du projet.
- **Cloche** : commandes à valider, factures à payer sous 7 jours ou en retard, factures à vérifier.
- **Export comptable** : journal des achats (une ligne par taux) et journal des décaissements (avec la retenue),
  réservés à « supplier-invoices.edit ».

Droits :
- « suppliers.view » consulte (achats, finance, chef de projet) ;
- « suppliers.edit » crée les fournisseurs et les commandes (achats, admin) ;
- « supplier-invoices.edit » saisit les factures, les règlements et les coûts récurrents (achats, finance, admin) ;
- « purchases.approve » valide (finance, admin).

À faire valider par l'expert-comptable : taux de retenue à la source sur les achats et forme des journaux d'achats.

### Site web — administration du site intégrée au CRM, livrée le 29/12/2026

Le CRM remplace l'ancien `/admin` du site : section **Site web** (permission « site.manage » : super admin,
admin, responsable marketing) avec réalisations et leurs catégories, services, certifications, articles et
catégories du blog, pages fixes, messages du formulaire de contact et réglages du site. Le CRM écrit directement
dans les tables du site (même base) : une modification est en ligne immédiatement, sans synchronisation. Les
règles de l'ancien `/admin` sont reprises à l'identique (longueurs, identifiants d'URL, liens en https://, années,
au moins une langue, champ principal obligatoire dès qu'une langue est remplie ; images JPEG, PNG ou WebP de 5 Mo
et 6000 px au plus, enregistrées dans `public/uploads` du site sous un nom aléatoire, l'ancienne supprimée après
enregistrement). Les coordonnées (e-mail, téléphone, adresse de Tunis) se modifient dans Site web › Réglages du
site et servent aussi aux devis et factures.

Réalisations ↔ projets : « Importer les réalisations du site » crée un projet **terminé** par réalisation (hors
démonstration), rattaché à son client (créé au besoin) ; une réalisation sans client n'est pas importée. Depuis un
projet, « Créer la réalisation sur le site » crée la fiche en **brouillon** (titre, client), à compléter avant
publication. Le lien est conservé (`projects.site_project_id`).

Services et sous-services (un seul niveau) : un service peut être rattaché à un service parent. Le
sous-service a sa page `/{langue}/services/{parent}/{identifiant}`, figure sur la page et sur la carte de son parent, et
un service qui a des sous-services ne se supprime pas. Le catalogue reprend la même liste : « Importer les
services du site » crée un article par service et par sous-service actif, l'article affiche « Service ›
Sous-service » et le catalogue se filtre par service principal (migration du site `007_sub_services.sql` ;
l'identifiant d'URL d'un sous-service est unique sous son parent).

Grille de prix : `php artisan crm:import-pricing fichier` (simulation) puis `--apply`. Une ligne par service ou
sous-service, séparée par des tabulations ou des points-virgules : service, sous-service, prix HT, unité (an, mois, forfait, h, j), marché
min, marché max, base (Votre prix actuel, Marché, Estimation), référence, note, titre EN, titre AR. Les sous-services
manquants sont créés **masqués** sur le site ; un article existant n'est jamais modifié, sauf le prix d'un service
principal dont la base n'est pas « Votre prix actuel ». Fourchette de marché, base du prix et note sont des repères
internes de l'article, jamais imprimés. La grille n'est pas versionnée dans Git.

Mise en service : une fois la section validée, `ADMIN_MOVED=true` et `CRM_URL=https://crm.persomy.com` dans le
`.env` du **site** : toute adresse `/admin…` renvoie vers l'écran équivalent du CRM. Le code de l'ancien `/admin`
sera supprimé ensuite.

### Hébergement — suivi des sites du serveur, livré le 30/12/2026

Ventes › **Hébergement** (permission « hosting.manage » : admin, finance) : sites du serveur relevés chaque nuit depuis
CyberPanel par un export root en lecture seule (le CRM ne détient aucun accès à CyberPanel ; les e-mails ne sont pas
repris), certificat SSL de chaque site (alerte dans la cloche 21 jours avant l'expiration ou s'il est expiré), client,
mode de facturation (à classer, facturé, site interne, offert) et facture périodique qui facture l'hébergement. Sont
signalés : les sites à classer, les sites « facturés » sans facture périodique active, et les factures périodiques
actives contenant un article d'hébergement (`HOSTING_SKUS`) rattachées à aucun site. Un site qui disparaît de l'export
reste affiché comme « absent du serveur ». L'échéance des noms de domaine n'est pas suivie (pas de source publique
fiable pour les .tn).

## 11. Points ouverts

1. **Expert-comptable** : à désigner pour valider taux de TVA, droit de timbre, retenue à la source,
   mentions obligatoires, exonération à l'export et obligation éventuelle de facture électronique TTN.
   Tant que ce n'est pas fait, le module Ventes peut être développé et testé, mais aucune facture réelle ne
   doit être émise.
2. Paiement en ligne : à choisir plus tard (passerelle tunisienne ou autre).
