# Asso'Event – Base de données

Base de données d'un site de gestion d'événements associatifs :
comptes, lieux, catégories, événements et inscriptions avec liste d'attente.

## Membres du groupe

- Francia MPEMBA
- Matthias BRUEY
- David MOUPAYA
- Ethan ROUSSEAU-FILIPINI
- Enayatullah GOHARY

## Contenu du dossier 

| Fichier | Contenu |
|---|---|
| `regles-de-gestion.md` | Règles de gestion et dictionnaire de données |
| `MCD_asso.png` | Modèle conceptuel de données (image) |
| `mcd_asso.loo` | MCD, fichier source Looping |
| `mld.md` | Modèle logique de données et choix des clés étrangères |
| `mld_asso.loo` | MLD, fichier source Looping |
| `creation.sql` | Création de la base, des tables et des contraintes |
| `donnees.sql` | Jeu de données de test |
| `requetes.sql` | Les 10 requêtes du futur site |

## Installation (phpMyAdmin)

Environnement : MySQL 8, interclassement `utf8mb4_0900_ai_ci`.

Dans l'onglet **Importer**, exécuter les fichiers dans cet ordre :

1. `creation.sql` : crée la base `asso_event` (la supprime si elle existe déjà) ;
2. `donnees.sql` : insère le jeu de test ;
3. `requetes.sql` : exécute les requêtes.

Mot de passe de tous les comptes de test : `Campus2026!`
