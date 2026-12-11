# Asso'Event – Site de billetterie

Site web de la billetterie de l'association étudiante : agenda des événements,
inscription en ligne avec liste d'attente, espace organisateur, bilan et contrôle
de cohérence.

Le site repose uniquement sur le dossier [bdd/asso-event/](bdd/asso-event/) :
règles de gestion, modèle de données, script de création, données de test et
les 11 requêtes de [requetes.sql](bdd/asso-event/requetes.sql).

## Équipe

- Enayatullah Gohary
- Ethan Rousseau-Filippini
- Matthias Bruey
- David Moupaya
- Francia Mpemba

## Technologies

- PHP 8 natif, organisé en **MVC**, sans framework ni dépendance externe
- MySQL 8 (base `asso_event`), accès par PDO et requêtes préparées
- HTML5, CSS3 et JavaScript natifs (modules ES), sans bibliothèque
- Polices (Fraunces, Inter) et photos hébergées dans le projet : le site fonctionne sans Internet
- Compatible WampServer (Apache avec `mod_rewrite`)

## Installation

1. Placer le dossier du projet dans `C:\wamp64\www\projet_php` et démarrer WampServer.
2. Dans phpMyAdmin (http://localhost/phpmyadmin), onglet **Importer**, exécuter dans l'ordre :
   1. `bdd/asso-event/creation.sql` : crée la base `asso_event` (la supprime si elle existe) ;
   2. `bdd/asso-event/donnees.sql` : insère le jeu de test.

   Le fichier `requetes.sql` n'a pas besoin d'être importé. Si vous l'importez, sa
   requête 10 inscrit l'utilisateur n° 22 à l'événement n° 6, et sa requête 11 annule
   l'inscription de l'utilisateur n° 10 à l'événement n° 8.
3. Vérifier les paramètres de connexion dans [config/config.php](config/config.php).
   Par défaut : `localhost`, utilisateur `root`, mot de passe vide (WampServer).
4. Ouvrir http://localhost/projet_php/

> Les adresses propres (`/evenement/5`, `/connexion`…) utilisent le module Apache
> `mod_rewrite`, actif par défaut sur WampServer. S'il ne l'est pas : clic gauche
> sur l'icône Wamp → Apache → Modules Apache → cocher `rewrite_module`.

> Les requêtes utilisent `NOW()`. Ce qui s'affiche (événements à venir ou passés)
> dépend donc de la date du jour. Le jeu de test couvre septembre 2026 à juin 2027.

## Comptes de test

Mot de passe de tous les comptes : **`Campus2026!`**

| Rôle | Nom | Email | Utile pour tester |
|---|---|---|---|
| Admin | Claire Lambert | `claire.lambert@etu-assoevent.fr` | Bilan, Administration, liste des inscrits de tous les événements |
| Organisateur | Yanis Benali | `yanis.benali@etu-assoevent.fr` | Organise les n° 1, 8 (complet, avec liste d'attente) et 11 |
| Organisateur | Ines Moreau | `ines.moreau@etu-assoevent.fr` | Organise les n° 3, 5 et 12 (brouillon) |
| Membre | Lea Dupont | `lea.dupont@etu-assoevent.fr` | A 4 inscriptions à venir (n° 5, 6, 8 et 11) |
| Membre | Louise Michel | `louise.michel@etu-assoevent.fr` | En tête de la liste d'attente du n° 8 |
| Membre mineur | Noah Durand | `noah.durand@etu-assoevent.fr` | Inscription refusée aux événements réservés aux majeurs (n° 9 et 11) |
| Membre mineure | Lina Faure | `lina.faure@etu-assoevent.fr` | Même cas que Noah Durand |

Les membres n° 26 à 185 (même mot de passe) servent à remplir les événements de façon réaliste :
entre 66 % et 88 % des places sont prises, et la soirée jeux de société (n° 8, 30 places) est complète.

## L'architecture MVC

Le code est séparé en trois rôles, chacun dans son dossier :

| Rôle | Dossier | Contient | Ne contient jamais |
|---|---|---|---|
| **Modèle** | `app/Models/` | les requêtes SQL (R1 à R11) | de HTML, de redirection |
| **Vue** | `app/Views/` | le HTML et l'affichage des variables | de SQL, de décision |
| **Contrôleur** | `app/Controllers/` | la logique : droits, vérifications, choix de la vue | de SQL, de HTML |

### Le trajet d'une requête

Exemple : un visiteur ouvre `http://localhost/projet_php/evenement/5`.

```
Navigateur
   │  GET /projet_php/evenement/5
   ▼
.htaccess ──────────► public/index.php          (le contrôleur frontal : porte d'entrée unique)
                          │
                          ▼
                     Router  (app/Core/Router.php)
                          │  lit config/routes.php : « GET /evenement/{id} → EvenementController::afficher »
                          ▼
                     EvenementController->afficher(5)   (code : app/Controllers/actions/evenement.php)
                          │  1. demande les données au modèle
                          ▼
                     evenement_details($pdo, 5)   (app/Models/agenda.php) ──► requête 2 (SQL) ──► MySQL
                          │  2. reçoit la ligne de l'événement
                          ▼
                     $this->render('evenement/afficher', [...])
                          │  3. transmet les données à la vue
                          ▼
                     app/Views/evenement/afficher.php   (HTML de la page)
                          │  insérée dans
                          ▼
                     app/Views/layout.php               (en-tête, menu, pied de page)
                          │
                          ▼
                     Page HTML envoyée au navigateur
```

### Le « moteur » (`app/Core/`)

| Fichier | Rôle |
|---|---|
| `Router.php` | associe une URL à un contrôleur (routes déclarées dans `config/routes.php`) |
| `Controller.php` | classe mère des contrôleurs : `render()`, `rediriger()`, `exigerConnexion()`, `exigerRole()` |
| `View.php` | génère une vue puis l'insère dans le layout |
| `Model.php` | classe mère des modèles : fournit `$this->bdd` (PDO) |
| `Database.php` | la connexion PDO unique |
| `Session.php` | utilisateur connecté et messages flash |
| `Csrf.php` | jeton de protection des formulaires |
| `ErrorHandler.php` | page d'erreur claire en cas de problème technique |
| `ClaudeClient.php` | appel de l'API Claude pour l'assistant |
| `Mailer.php` | envoi des emails en SMTP, sans bibliothèque (voir « Emails et assistant ») |

### Où est le code de chacun ?

| Partie | Modèle (`app/Models/`) | Contrôleur (`app/Controllers/actions/`) | Vue (`app/Views/`) |
|---|---|---|---|
| Agenda et fiche – **Matthias** | `agenda.php` | `agenda.php`, `evenement.php` | `agenda/index.php`, `evenement/afficher.php` |
| Inscriptions – **Ethan** | `inscriptions.php` | `inscrire.php`, `annuler.php`, `mes-inscriptions.php` | `inscription/mes-inscriptions.php` |
| Espace organisateur – **David** | `organisateur.php` | `mes-evenements.php`, `creer-evenement.php`, `modifier-evenement.php`, `inscrits.php` | `organisateur/` (4 pages) |
| Administration – **Francia** | `administration.php` | `admin/` (6 pages) | `admin/` (6 pages), `partials/entet.php`, `partials/pied.php` |
| Comptes, assistant, moteur MVC – **Enayatullah** | `Utilisateur.php`, `Assistant.php`… | `CompteController.php`, `AssistantController.php` | `compte/`, `emails/` |

Les classes `…Controller.php` vérifient les droits, puis lancent le fichier du dossier `actions/`.

## Pages du site

| Page | URL | Contrôleur → vue | Accès | Requêtes |
|---|---|---|---|---|
| Agenda | `/` | `AgendaController::index` → `agenda/index` | Tout le monde | R1, R3 |
| Fiche d'un événement | `/evenement/{id}` | `EvenementController::afficher` → `evenement/afficher` | Tout le monde (brouillons invisibles) | R2 |
| Inscription | `/evenement/{id}/inscription` (POST) | `InscriptionController::inscrire` | Utilisateur connecté | R10 (transaction, `SELECT … FOR UPDATE`) |
| Mes inscriptions | `/mes-inscriptions` | `InscriptionController::mesInscriptions` → `inscription/mes-inscriptions` | Utilisateur connecté | R4 |
| Espace organisateur | `/evenement/{id}/inscrits` | `OrganisateurController::inscrits` → `organisateur/inscrits` ou `admin/inscrits` | Organisateur de l'événement, ou admin | R2, R5, R6 |
| Annuler une inscription | `/annuler-inscription` (POST) | `InscriptionController::annuler` | Utilisateur connecté | R11 |
| Mes événements | `/mes-evenements` | `OrganisateurController::mesEvenements` → `organisateur/mes-evenements` | Organisateur, admin | – |
| Créer un événement | `/evenement/creer` | `OrganisateurController::creer` → `organisateur/creer` | Organisateur, admin | – |
| Modifier un événement | `/evenement/{id}/modifier` | `OrganisateurController::modifier` → `organisateur/modifier` | L'organisateur de l'événement | – |
| Bilan | `/bilan` | `AdminController::bilan` → `admin/bilan` | Admin | R7, R8 |
| Administration | `/administration` | `AdminController::controle` → `admin/controle` | Admin | R9 |
| Lieux, catégories, utilisateurs | `/administration/lieux`, `/categories`, `/utilisateurs` | `AdminController` → `admin/` | Admin | – |
| Créer un compte | `/creer-compte` | `CompteController::formulaireCreation` / `creer` → `compte/creer` | Visiteur | `INSERT INTO utilisateur` (mot de passe haché avec `password_hash()`) |
| Connexion | `/connexion` | `CompteController::formulaireConnexion` / `connecter` → `compte/connexion` | Visiteur | recherche par email, puis `password_verify()` |
| Déconnexion | `/deconnexion` (POST) | `CompteController::deconnecter` | Utilisateur connecté | – |
| Assistant (appel JavaScript) | `/assistant` (POST) | `AssistantController::repondre` → réponse JSON | Tout le monde | R1, R2, R3, R4 |

On accède à l'Espace organisateur par le bouton **« Voir la liste des inscrits »**
de la fiche de l'événement. Ce bouton n'apparaît que pour l'organisateur de
l'événement et pour l'admin.

## Arborescence

```
projet_php/
├── .htaccess                     Redirige tout vers public/ (protège app/ et config/)
├── config/
│   ├── config.php                Paramètres (base, emails, erreurs, fuseau horaire)
│   ├── prive.exemple.php         Modèle à copier en prive.php (accès Gmail et clé Claude)
│   ├── bdd.php, groupe.php       Connexion à la base pour le code du groupe
│   └── routes.php                Table des routes : URL → contrôleur
├── app/
│   ├── helpers.php               Fonctions d'affichage : e(), url(), format_date()…
│   ├── Core/                     Le moteur MVC (voir ci-dessus)
│   ├── Models/                   Les requêtes SQL
│   ├── Controllers/              Les droits et la logique
│   │   └── actions/              Le code de chaque page (agenda, inscrire, admin/…)
│   └── Views/
│       ├── layout.php            Structure commune de toutes les pages
│       ├── partials/             En-tête, pied de page, notifications, assistant
│       ├── emails/               Modèles des emails envoyés
│       ├── agenda/  evenement/  inscription/  organisateur/  compte/  admin/  erreurs/
├── public/                       Seul dossier accessible depuis le navigateur
│   ├── index.php                 Contrôleur frontal (porte d'entrée unique)
│   ├── .htaccess                 Envoie toute adresse inconnue vers index.php
│   ├── css/                      base, layout, composants, pages, animations
│   ├── js/app.js                 Point d'entrée JavaScript
│   ├── js/modules/               Un fichier par effet
│   ├── fonts/                    Polices Fraunces et Inter
│   └── img/                      Photos (libres de droits, Unsplash)
├── storage/emails/               Emails enregistrés quand aucun serveur SMTP n'est réglé
└── bdd/asso-event/               Dossier de conception (base de données)
```

## Design et effets

Style clair et raffiné : fond ivoire, accent bleu nuit, touches dorées, titres en
serif (Fraunces). Toutes les couleurs sont des variables CSS en haut de
[public/css/base.css](public/css/base.css) : changer `--accent` change toute l'ambiance.

| Effet | Fichier | Technique |
|---|---|---|
| Rideau d'ouverture (1re visite) | `js/modules/rideau.js` | `sessionStorage`, `clip-path` |
| En-tête en verre dépoli, masqué en descendant | `js/modules/entete.js` | `backdrop-filter`, `requestAnimationFrame` |
| Barre de progression de lecture | `css/layout.css` | CSS `animation-timeline: scroll()` (+ secours JS) |
| Apparition au défilement | `js/modules/revelation.js` | `IntersectionObserver` |
| Titres révélés mot par mot | `js/modules/titre-anime.js` | découpage du DOM + transitions CSS |
| Compteurs animés | `js/modules/compteurs.js` | `requestAnimationFrame`, `Intl.NumberFormat` |
| Parallaxe des photos | `js/modules/parallaxe.js` | `transform` au défilement |
| Cartes inclinées en 3D avec reflet | `js/modules/inclinaison.js` | variables CSS, `perspective` |
| Boutons magnétiques | `js/modules/magnetique.js` | propriété CSS `translate` |
| Curseur personnalisé | `js/modules/curseur.js` | interpolation (`lerp`) |
| Photos chargées en fondu | `js/modules/images.js` | évènement `load` |
| Filtres animés par catégorie | `js/modules/filtres.js` | `document.startViewTransition()` |
| Photo qui « s'envole » de la carte à la fiche | `css/animations.css` | View Transitions entre pages (`@view-transition`) |
| Recherche instantanée dans les inscrits | `js/modules/recherche.js` | normalisation des accents |
| Œil du mot de passe, jauge de solidité | `js/modules/formulaires.js` | – |
| Notifications qui glissent | `js/modules/notifications.js` | animations CSS |
| Assistant (bulle en bas à droite) | `js/modules/assistant.js` | `fetch()`, `sessionStorage` |

Accessibilité : si l'utilisateur a réduit les animations dans les réglages de son
appareil (`prefers-reduced-motion`), tous les mouvements sont désactivés. Sans
JavaScript, tout le contenu reste visible et utilisable.

### Photos

La base n'a pas de colonne image : la photo d'un événement est choisie d'après sa
catégorie, dans `public/img/categories/` (`soiree-1.jpg`, `soiree-2.jpg`…, avec une
version réduite `-800.jpg` pour les cartes). Pour changer une photo, remplacer le
fichier en gardant le même nom ; pour en ajouter une, déposer `soiree-6.jpg` et
`soiree-6-800.jpg`. Photos : [Unsplash](https://unsplash.com/license) (licence libre).

## Emails et assistant

Les accès, facultatifs, se règlent dans `config/prive.php`, à créer en copiant
`config/prive.exemple.php` (ne jamais partager ni publier `prive.php`) :

- **Gmail** : l'adresse et un mot de passe d'application
  (https://myaccount.google.com/apppasswords). À la création d'un compte, un email de
  confirmation est envoyé. Sans ces accès, il est affiché sur la page `/email-confirmation`
  et enregistré dans `storage/emails/`.
- **Claude** : une clé API (https://platform.claude.com, payant). L'assistant discute alors
  librement ; les événements lui sont fournis depuis la base. Le modèle se choisit dans
  `config/config.php` (`CLAUDE_MODELE`). Sans clé, sans Internet ou en cas d'erreur, il
  répond par mots-clés (`app/Models/Assistant.php`).

Les questions des visiteurs et le titre de leurs inscriptions sont envoyés à Anthropic, sans
leur nom ni leur email. Limites : 30 questions par heure et par visiteur, 300 par jour pour
le site (`AssistantController`).

## Sécurité

- Requêtes préparées pour toutes les requêtes SQL.
- `htmlspecialchars()`, via la fonction `e()`, pour tout affichage.
- Seul `public/` est accessible : le code (`app/`) et les réglages (`config/`) ne peuvent pas être ouverts depuis le navigateur.
- Mots de passe vérifiés avec `password_verify()`. L'identifiant de session est renouvelé à la connexion.
- Les actions qui modifient des données (inscription, déconnexion) passent en POST, avec un jeton CSRF.
- Aucune erreur technique n'est affichée : elles sont écrites dans le journal PHP et l'utilisateur voit un message clair.
- Cookie de session `HttpOnly` et `SameSite=Lax`.

## Travail du groupe

- **Matthias** : agenda et fiche d'un événement.
- **Ethan** : inscription, annulation et « Mes inscriptions ».
- **David** : espace organisateur, pour créer, modifier, publier ou annuler un événement.
  Réservé aux organisateurs et aux admins (RG18).
- **Francia** : administration (bilan, contrôle, lieux, catégories, utilisateurs), menu et pied de page.

Le site utilise directement leur code. Ce qui a été ajouté ou corrigé est indiqué en commentaire.
