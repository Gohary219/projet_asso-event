# Asso'Event – Modèle logique de données (MLD)

**Notation** : clé primaire en **gras**, clé étrangère précédée de `#`.

- **utilisateur** (**id_utilisateur**, nom, prenom, email, mot_de_passe, date_naissance, role, date_creation)
- **lieu** (**id_lieu**, nom_lieu, adresse, ville, capacite)
- **categorie** (**id_categorie**, nom_categorie)
- **evenement** (**id_evenement**, titre, description, date_debut, date_fin, prix, nb_places, reserve_majeurs, statut, #id_utilisateur, #id_lieu, #id_categorie)
- **s_inscrire** (**#id_utilisateur**, **#id_evenement**, date_inscription, statut_inscription)

```
utilisateur ( id_utilisateur, nom, prenom, email, mot_de_passe, date_naissance, role, date_creation )
    PK : id_utilisateur
    UNIQUE : email

lieu ( id_lieu, nom_lieu, adresse, ville, capacite )
    PK : id_lieu

categorie ( id_categorie, nom_categorie )
    PK : id_categorie
    UNIQUE : nom_categorie

evenement ( id_evenement, titre, description, date_debut, date_fin, prix, nb_places,
            reserve_majeurs, statut, #id_utilisateur, #id_lieu, #id_categorie )
    PK : id_evenement
    FK : id_utilisateur → utilisateur(id_utilisateur)    NOT NULL   (l'organisateur)
    FK : id_lieu        → lieu(id_lieu)                  NOT NULL
    FK : id_categorie   → categorie(id_categorie)        NOT NULL

s_inscrire ( #id_utilisateur, #id_evenement, date_inscription, statut_inscription )
    PK : (id_utilisateur, id_evenement)
    FK : id_utilisateur → utilisateur(id_utilisateur)    NOT NULL
    FK : id_evenement   → evenement(id_evenement)        NOT NULL
```

## Clés étrangères : NULL et suppression

| Table | Clé étrangère | Référence | NULL ? | ON DELETE | Justification |
|---|---|---|---|---|---|
| evenement | id_utilisateur | utilisateur | Non | RESTRICT | Un organisateur référencé par un événement ne peut pas être supprimé |
| evenement | id_lieu | lieu | Non | RESTRICT | Un lieu référencé par un événement ne peut pas être supprimé |
| evenement | id_categorie | categorie | Non | RESTRICT | Une catégorie référencée par un événement ne peut pas être supprimée |
| s_inscrire | id_utilisateur | utilisateur | Non | CASCADE | Un compte supprimé emporte ses inscriptions |
| s_inscrire | id_evenement | evenement | Non | CASCADE | Un événement supprimé emporte ses inscriptions |

## Passage MCD → MLD

- **organiser** (utilisateur 0,n – evenement 1,1) → `id_utilisateur` (l'organisateur) migre dans `evenement`.
- **se_deroule** (lieu 0,n – evenement 1,1) → `id_lieu` migre dans `evenement`.
- **appartenir** (categorie 0,n – evenement 1,1) → `id_categorie` migre dans `evenement`.
- **s_inscrire** (utilisateur 0,n – evenement 0,n, porteuse de `date_inscription` et `statut_inscription`) → devient la table `s_inscrire`, dont la clé primaire composée garantit une seule inscription par utilisateur et par événement.
