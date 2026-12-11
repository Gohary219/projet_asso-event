-- =====================================================================
--  Asso'Event – Script de création de la base
--  Auteurs : Francia MPEMBA, Matthias BRUEY, David MOUPAYA,
--            Ethan ROUSSEAU-FILIPINI, Enayatullah GOHARY
--  SGBD : MySQL 8 – Encodage : utf8mb4 – Interclassement : utf8mb4_0900_ai_ci
--  Le script peut être relancé : il supprime la base si elle existe.
--
--  Convention de nommage des contraintes :
--    pk_<table>            clé primaire
--    uq_<table>_<colonne>  unicité
--    chk_<table>_<regle>   vérification
--    fk_<table>_<cible>    clé étrangère
--    idx_<table>_<usage>   index
--
--  Les COMMENT des tables et des colonnes s'affichent dans l'onglet
--  « Structure » de phpMyAdmin.
-- =====================================================================

SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci;

DROP DATABASE IF EXISTS asso_event;
CREATE DATABASE asso_event
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_0900_ai_ci;
USE asso_event;

-- ---------------------------------------------------------------------
--  Table utilisateur
-- ---------------------------------------------------------------------
CREATE TABLE utilisateur (
    id_utilisateur INT UNSIGNED NOT NULL AUTO_INCREMENT                    COMMENT 'Identifiant',
    nom            VARCHAR(50)  NOT NULL                                   COMMENT 'Nom de famille',
    prenom         VARCHAR(50)  NOT NULL                                   COMMENT 'Prénom',
    email          VARCHAR(255) NOT NULL                                   COMMENT 'Email, sert d''identifiant de connexion',
    mot_de_passe   CHAR(60)     NOT NULL                                   COMMENT 'Hash bcrypt (password_hash PHP)',
    date_naissance DATE         NOT NULL                                   COMMENT 'Sert au contrôle de la majorité',
    role           ENUM('membre','organisateur','admin') NOT NULL DEFAULT 'membre' COMMENT 'Droits sur le site',
    date_creation  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP         COMMENT 'Date de création du compte',
    CONSTRAINT pk_utilisateur         PRIMARY KEY (id_utilisateur),
    CONSTRAINT uq_utilisateur_email   UNIQUE (email),
    CONSTRAINT chk_utilisateur_email  CHECK (email LIKE '%_@_%._%'),
    CONSTRAINT chk_utilisateur_mdp    CHECK (CHAR_LENGTH(mot_de_passe) = 60),
    CONSTRAINT chk_utilisateur_nom    CHECK (CHAR_LENGTH(TRIM(nom)) > 0),
    CONSTRAINT chk_utilisateur_prenom CHECK (CHAR_LENGTH(TRIM(prenom)) > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'Comptes du site : membres, organisateurs et administrateurs';

-- ---------------------------------------------------------------------
--  Table lieu
-- ---------------------------------------------------------------------
CREATE TABLE lieu (
    id_lieu  INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identifiant',
    nom_lieu VARCHAR(100) NOT NULL                COMMENT 'Nom du lieu',
    adresse  VARCHAR(255) NOT NULL                COMMENT 'Numéro et rue',
    ville    VARCHAR(100) NOT NULL                COMMENT 'Ville',
    capacite INT UNSIGNED NOT NULL                COMMENT 'Nombre maximal de personnes accueillies',
    CONSTRAINT pk_lieu           PRIMARY KEY (id_lieu),
    CONSTRAINT chk_lieu_capacite CHECK (capacite >= 1),
    CONSTRAINT chk_lieu_nom_lieu CHECK (CHAR_LENGTH(TRIM(nom_lieu)) > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'Lieux où se déroulent les événements';

-- ---------------------------------------------------------------------
--  Table categorie
-- ---------------------------------------------------------------------
CREATE TABLE categorie (
    id_categorie  INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT 'Identifiant',
    nom_categorie VARCHAR(50)  NOT NULL                COMMENT 'Nom de la catégorie',
    CONSTRAINT pk_categorie                PRIMARY KEY (id_categorie),
    CONSTRAINT uq_categorie_nom_categorie  UNIQUE (nom_categorie),
    CONSTRAINT chk_categorie_nom_categorie CHECK (CHAR_LENGTH(TRIM(nom_categorie)) > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'Types d''événements (soirée, sport, culture…)';

-- ---------------------------------------------------------------------
--  Table evenement
-- ---------------------------------------------------------------------
CREATE TABLE evenement (
    id_evenement    INT UNSIGNED NOT NULL AUTO_INCREMENT              COMMENT 'Identifiant',
    titre           VARCHAR(150) NOT NULL                             COMMENT 'Titre affiché dans l''agenda',
    description     TEXT         NOT NULL                             COMMENT 'Présentation détaillée',
    date_debut      DATETIME     NOT NULL                             COMMENT 'Début de l''événement',
    date_fin        DATETIME     NOT NULL                             COMMENT 'Fin de l''événement',
    prix            DECIMAL(6,2) NOT NULL DEFAULT 0.00                COMMENT 'Prix en euros, 0 = gratuit',
    nb_places       INT UNSIGNED NOT NULL                             COMMENT 'Nombre de places proposées',
    reserve_majeurs BOOLEAN      NOT NULL DEFAULT FALSE               COMMENT '1 = réservé aux 18 ans et plus',
    statut          ENUM('brouillon','publie','annule') NOT NULL DEFAULT 'brouillon' COMMENT 'Un brouillon n''est pas visible des membres',
    id_utilisateur  INT UNSIGNED NOT NULL                             COMMENT 'Organisateur (utilisateur.id_utilisateur)',
    id_lieu         INT UNSIGNED NOT NULL                             COMMENT 'Lieu (lieu.id_lieu)',
    id_categorie    INT UNSIGNED NOT NULL                             COMMENT 'Catégorie (categorie.id_categorie)',
    CONSTRAINT pk_evenement            PRIMARY KEY (id_evenement),
    CONSTRAINT chk_evenement_dates     CHECK (date_fin > date_debut),
    CONSTRAINT chk_evenement_prix      CHECK (prix >= 0),
    CONSTRAINT chk_evenement_nb_places CHECK (nb_places >= 1),
    CONSTRAINT chk_evenement_titre     CHECK (CHAR_LENGTH(TRIM(titre)) > 0),
    -- RESTRICT : un organisateur, un lieu ou une catégorie encore utilisé
    -- par un événement ne peut pas être supprimé.
    CONSTRAINT fk_evenement_utilisateur FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateur (id_utilisateur)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_evenement_lieu FOREIGN KEY (id_lieu)
        REFERENCES lieu (id_lieu)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_evenement_categorie FOREIGN KEY (id_categorie)
        REFERENCES categorie (id_categorie)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'Événements proposés par l''association';

-- ---------------------------------------------------------------------
--  Table s_inscrire (association utilisateur <-> evenement)
-- ---------------------------------------------------------------------
CREATE TABLE s_inscrire (
    id_utilisateur     INT UNSIGNED NOT NULL                     COMMENT 'Inscrit (utilisateur.id_utilisateur)',
    id_evenement       INT UNSIGNED NOT NULL                     COMMENT 'Événement (evenement.id_evenement)',
    date_inscription   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fixe l''ordre de la liste d''attente',
    statut_inscription ENUM('confirmee','liste_attente','annulee') NOT NULL DEFAULT 'confirmee' COMMENT 'État de l''inscription',
    -- La clé primaire composée empêche une double inscription.
    CONSTRAINT pk_s_inscrire PRIMARY KEY (id_utilisateur, id_evenement),
    -- Accélère le comptage des places et l'ordre de la liste d'attente ;
    -- sert aussi d'index à la clé étrangère vers evenement.
    INDEX idx_s_inscrire_evenement (id_evenement, statut_inscription, date_inscription),
    -- CASCADE : un compte ou un événement supprimé emporte ses inscriptions.
    CONSTRAINT fk_s_inscrire_utilisateur FOREIGN KEY (id_utilisateur)
        REFERENCES utilisateur (id_utilisateur)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_s_inscrire_evenement FOREIGN KEY (id_evenement)
        REFERENCES evenement (id_evenement)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_0900_ai_ci
  COMMENT = 'Inscriptions des utilisateurs aux événements';
