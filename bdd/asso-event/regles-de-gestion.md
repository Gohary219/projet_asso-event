# Asso'Event – Règles de gestion et dictionnaire de données

## 1. Règles de gestion

### Utilisateurs
- **RG1** – Un utilisateur possède un nom, un prénom, une adresse email, un mot de passe, une date de naissance et une date de création de compte.
- **RG2** – L'adresse email sert d'identifiant de connexion : elle est unique (un seul compte par email).
- **RG3** – Le mot de passe n'est jamais stocké en clair : on stocke son hash (`password_hash()`, 60 caractères).
- **RG4** – La date de naissance permet de savoir si l'utilisateur est majeur à la date d'un événement.
- **RG5** – La date de création du compte est renseignée automatiquement.
- **RG6** – Un utilisateur a un rôle : `membre` (par défaut), `organisateur` (crée et gère ses événements) ou `admin` (gère le site, crée et gère ses événements).

### Lieux
- **RG7** – Un lieu possède un nom, une adresse, une ville et une capacité maximale d'accueil (au moins 1).
- **RG8** – Un lieu peut accueillir zéro, un ou plusieurs événements.

### Catégories
- **RG9** – Une catégorie possède un nom unique.
- **RG10** – La liste des catégories est stockée dans une table, pour pouvoir évoluer.
- **RG11** – Une catégorie peut contenir zéro, un ou plusieurs événements.

### Événements
- **RG12** – Un événement possède un titre, une description, une date et heure de début, une date et heure de fin, un prix et un nombre de places.
- **RG13** – La fin d'un événement est forcément postérieure à son début.
- **RG14** – Le prix est positif ou nul ; 0 correspond à un événement gratuit.
- **RG15** – Le nombre de places est d'au moins 1.
- **RG16** – Un événement peut être réservé aux personnes majeures (par défaut : non).
- **RG17** – Un événement a un statut : `brouillon` (par défaut, invisible des membres), `publie` ou `annule`.
- **RG18** – Seul un organisateur ou un admin peut créer ou modifier un événement. Un événement est créé par un et un seul utilisateur, qui est le seul à pouvoir le modifier ; un organisateur ou un admin peut créer zéro, un ou plusieurs événements.
- **RG19** – Un événement se déroule dans un et un seul lieu.
- **RG20** – Un événement appartient à une et une seule catégorie.
- **RG21** – Le nombre de places d'un événement ne dépasse pas la capacité du lieu *(règle respectée dans les données)*.

### Inscriptions
- **RG22** – Un utilisateur peut s'inscrire à zéro, un ou plusieurs événements ; un événement peut recevoir zéro, une ou plusieurs inscriptions.
- **RG23** – Un utilisateur ne peut s'inscrire qu'une seule fois à un même événement. Une inscription annulée étant conservée (RG30), il ne peut pas se réinscrire ensuite à cet événement.
- **RG24** – On enregistre la date et l'heure de l'inscription (automatique).
- **RG25** – Une inscription a un statut : `confirmee`, `liste_attente` ou `annulee`.
- **RG26** – On ne s'inscrit qu'à un événement publié ; un brouillon n'a aucune inscription *(règle respectée dans les données)*.
- **RG27** – Tant qu'il reste des places, l'inscription est confirmée ; quand l'événement est complet, les nouveaux inscrits sont placés en liste d'attente, dans l'ordre d'inscription *(script de la requête 10)*.
- **RG28** – Le nombre d'inscriptions confirmées ne dépasse pas le nombre de places ; il n'y a de liste d'attente que pour un événement complet, et les personnes en attente se sont inscrites après les confirmées *(règle respectée dans les données)*.
- **RG29** – Une inscription est antérieure à la date de début de l'événement *(règle respectée dans les données)*.
- **RG30** – Une annulation ne supprime pas l'inscription : elle passe au statut `annulee`, pour garder l'historique.
- **RG31** – Les inscriptions à un événement annulé sont annulées *(règle respectée dans les données)*.
- **RG32** – Un mineur (âge calculé à la date de l'événement) n'est pas inscrit à un événement réservé aux majeurs *(règle respectée dans les données, contrôlée par la requête 9)*.
- **RG36** – Quand une place confirmée se libère (annulation ou ajout de places), la première personne de la liste d'attente passe automatiquement au statut `confirmee` *(requête 11)*.

### Suppression
- **RG33** – La suppression d'un compte supprime ses inscriptions.
- **RG34** – La suppression d'un événement supprime ses inscriptions.
- **RG35** – On ne peut pas supprimer un organisateur, un lieu ou une catégorie tant qu'un événement y fait référence.

---

## 2. Dictionnaire de données

| Code | Libellé | Type | Taille | Contraintes | Table |
|---|---|---|---|---|---|
| id_utilisateur | Identifiant de l'utilisateur | INT UNSIGNED | – | PK, auto-incrément | utilisateur |
| nom | Nom de famille | VARCHAR | 50 | NOT NULL, CHECK non vide | utilisateur |
| prenom | Prénom | VARCHAR | 50 | NOT NULL, CHECK non vide | utilisateur |
| email | Adresse email (identifiant) | VARCHAR | 255 | NOT NULL, UNIQUE, CHECK format (x@y.z) | utilisateur |
| mot_de_passe | Hash du mot de passe | CHAR | 60 | NOT NULL, CHECK longueur = 60 | utilisateur |
| date_naissance | Date de naissance | DATE | – | NOT NULL | utilisateur |
| role | Rôle | ENUM('membre','organisateur','admin') | – | NOT NULL, DEFAULT 'membre' | utilisateur |
| date_creation | Date de création du compte | DATETIME | – | NOT NULL, DEFAULT CURRENT_TIMESTAMP | utilisateur |
| id_lieu | Identifiant du lieu | INT UNSIGNED | – | PK, auto-incrément | lieu |
| nom_lieu | Nom du lieu | VARCHAR | 100 | NOT NULL, CHECK non vide | lieu |
| adresse | Adresse | VARCHAR | 255 | NOT NULL | lieu |
| ville | Ville | VARCHAR | 100 | NOT NULL | lieu |
| capacite | Capacité maximale d'accueil | INT UNSIGNED | – | NOT NULL, CHECK ≥ 1 | lieu |
| id_categorie | Identifiant de la catégorie | INT UNSIGNED | – | PK, auto-incrément | categorie |
| nom_categorie | Nom de la catégorie | VARCHAR | 50 | NOT NULL, UNIQUE, CHECK non vide | categorie |
| id_evenement | Identifiant de l'événement | INT UNSIGNED | – | PK, auto-incrément | evenement |
| titre | Titre | VARCHAR | 150 | NOT NULL, CHECK non vide | evenement |
| description | Description | TEXT | – | NOT NULL | evenement |
| date_debut | Date et heure de début | DATETIME | – | NOT NULL | evenement |
| date_fin | Date et heure de fin | DATETIME | – | NOT NULL, CHECK > date_debut | evenement |
| prix | Prix en euros | DECIMAL | 6,2 | NOT NULL, DEFAULT 0, CHECK ≥ 0 | evenement |
| nb_places | Nombre de places | INT UNSIGNED | – | NOT NULL, CHECK ≥ 1 | evenement |
| reserve_majeurs | Réservé aux majeurs | BOOLEAN | – | NOT NULL, DEFAULT FALSE | evenement |
| statut | Statut de l'événement | ENUM('brouillon','publie','annule') | – | NOT NULL, DEFAULT 'brouillon' | evenement |
| date_inscription | Date et heure d'inscription | DATETIME | – | NOT NULL, DEFAULT CURRENT_TIMESTAMP | s_inscrire |
| statut_inscription | Statut de l'inscription | ENUM('confirmee','liste_attente','annulee') | – | NOT NULL, DEFAULT 'confirmee' | s_inscrire |

**Clés étrangères** (ajoutées au MLD) :

| Code | Table | Référence | NULL ? |
|---|---|---|---|
| id_utilisateur (l'organisateur) | evenement | utilisateur | NON |
| id_lieu | evenement | lieu | NON |
| id_categorie | evenement | categorie | NON |
| id_utilisateur, id_evenement | s_inscrire | utilisateur, evenement (PK composée) | NON |
