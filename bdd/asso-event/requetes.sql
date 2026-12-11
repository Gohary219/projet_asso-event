-- =====================================================================
--  Asso'Event – Requêtes du futur site
--  Auteurs : Francia MPEMBA, Matthias BRUEY, David MOUPAYA,
--            Ethan ROUSSEAU-FILIPINI, Enayatullah GOHARY
--  Les valeurs d'exemple (id d'événement, d'utilisateur…) seront
--  remplacées par des paramètres dans le code PHP.
-- =====================================================================

USE asso_event;

-- ---------------------------------------------------------------------
-- Requête 1 – Page : Agenda
-- Les événements publiés à venir, du plus proche au plus lointain, avec
-- le lieu, la catégorie, le prix et le nombre de places restantes
-- ---------------------------------------------------------------------
SELECT e.id_evenement, e.titre, e.date_debut,
       l.nom_lieu AS lieu, c.nom_categorie AS categorie, e.prix,
       e.nb_places - COUNT(i.id_utilisateur) AS places_restantes
FROM evenement AS e
JOIN lieu      AS l ON l.id_lieu      = e.id_lieu
JOIN categorie AS c ON c.id_categorie = e.id_categorie
LEFT JOIN s_inscrire AS i
       ON i.id_evenement = e.id_evenement
      AND i.statut_inscription = 'confirmee'
WHERE e.statut = 'publie'
  AND e.date_debut > NOW()
GROUP BY e.id_evenement, e.titre, e.date_debut, l.nom_lieu, c.nom_categorie, e.prix, e.nb_places
ORDER BY e.date_debut ASC;

-- ---------------------------------------------------------------------
-- Requête 2 – Page : Page d'un événement (événement n° 8)
-- Toutes les informations de l'événement, le nom et l'adresse complète
-- du lieu, et le prénom, le nom et l'email de l'organisateur.
-- Un brouillon n'est pas visible des membres (RG17).
-- ---------------------------------------------------------------------
SELECT e.id_evenement, e.titre, e.description, e.date_debut, e.date_fin,
       e.prix, e.nb_places, e.reserve_majeurs, e.statut,
       c.nom_categorie AS categorie,
       l.nom_lieu AS lieu, l.adresse, l.ville,
       u.prenom AS organisateur_prenom, u.nom AS organisateur_nom,
       u.email  AS organisateur_email
FROM evenement AS e
JOIN categorie   AS c ON c.id_categorie   = e.id_categorie
JOIN lieu        AS l ON l.id_lieu        = e.id_lieu
JOIN utilisateur AS u ON u.id_utilisateur = e.id_utilisateur
WHERE e.id_evenement = 8
  AND e.statut <> 'brouillon';

-- ---------------------------------------------------------------------
-- Requête 3 – Page : Agenda
-- Les événements publiés à venir qui sont complets
-- ---------------------------------------------------------------------
SELECT e.id_evenement, e.titre, e.date_debut, e.nb_places,
       COUNT(i.id_utilisateur) AS nb_confirmees
FROM evenement AS e
JOIN s_inscrire AS i
  ON i.id_evenement = e.id_evenement
 AND i.statut_inscription = 'confirmee'
WHERE e.statut = 'publie'
  AND e.date_debut > NOW()
GROUP BY e.id_evenement, e.titre, e.date_debut, e.nb_places
HAVING COUNT(i.id_utilisateur) >= e.nb_places
ORDER BY e.date_debut ASC;

-- ---------------------------------------------------------------------
-- Requête 4 – Page : Mes inscriptions (utilisateur n° 7)
-- Les événements à venir auxquels l'utilisateur est inscrit (inscription
-- non annulée), avec le lieu et le statut de son inscription
-- ---------------------------------------------------------------------
SELECT e.id_evenement, e.titre, e.date_debut,
       l.nom_lieu AS lieu, l.ville,
       i.statut_inscription, i.date_inscription
FROM s_inscrire AS i
JOIN evenement AS e ON e.id_evenement = i.id_evenement
JOIN lieu      AS l ON l.id_lieu      = e.id_lieu
WHERE i.id_utilisateur = 7
  AND i.statut_inscription <> 'annulee'
  AND e.date_debut > NOW()
ORDER BY e.date_debut ASC;

-- ---------------------------------------------------------------------
-- Requête 5 – Page : Espace organisateur (événement n° 8)
-- La liste des inscrits : d'abord les confirmés, puis la liste d'attente,
-- puis les annulés, chaque groupe dans l'ordre d'inscription
-- ---------------------------------------------------------------------
SELECT u.nom, u.prenom, u.email, i.statut_inscription, i.date_inscription
FROM s_inscrire AS i
JOIN utilisateur AS u ON u.id_utilisateur = i.id_utilisateur
WHERE i.id_evenement = 8
ORDER BY FIELD(i.statut_inscription, 'confirmee', 'liste_attente', 'annulee'),
         i.date_inscription ASC;

-- ---------------------------------------------------------------------
-- Requête 6 – Page : Espace organisateur (événement n° 8)
-- La personne en tête de la liste d'attente : la première à recevoir
-- une place si quelqu'un se désiste
-- ---------------------------------------------------------------------
SELECT u.id_utilisateur, u.nom, u.prenom, u.email, i.date_inscription
FROM s_inscrire AS i
JOIN utilisateur AS u ON u.id_utilisateur = i.id_utilisateur
WHERE i.id_evenement = 8
  AND i.statut_inscription = 'liste_attente'
ORDER BY i.date_inscription ASC
LIMIT 1;

-- ---------------------------------------------------------------------
-- Requête 7 – Page : Bilan
-- La recette de chaque événement publié déjà passé
-- (prix × nombre d'inscriptions confirmées), de la plus élevée à la plus faible
-- ---------------------------------------------------------------------
SELECT e.id_evenement, e.titre, e.date_debut, e.prix,
       COUNT(i.id_utilisateur)          AS nb_confirmees,
       e.prix * COUNT(i.id_utilisateur) AS recette
FROM evenement AS e
LEFT JOIN s_inscrire AS i
       ON i.id_evenement = e.id_evenement
      AND i.statut_inscription = 'confirmee'
WHERE e.statut = 'publie'
  AND e.date_fin < NOW()
GROUP BY e.id_evenement, e.titre, e.date_debut, e.prix
ORDER BY recette DESC;

-- ---------------------------------------------------------------------
-- Requête 8 – Page : Bilan
-- Le taux de remplissage de chaque catégorie, en pourcentage
-- (inscriptions confirmées / places proposées, événements publiés).
-- La sous-requête compte d'abord les confirmées par événement, pour ne
-- pas additionner plusieurs fois les places d'un même événement.
-- ---------------------------------------------------------------------
SELECT c.nom_categorie AS categorie,
       SUM(t.nb_confirmees) AS inscriptions_confirmees,
       SUM(t.nb_places)     AS places_proposees,
       ROUND(100 * SUM(t.nb_confirmees) / SUM(t.nb_places), 1) AS taux_remplissage
FROM (
    SELECT e.id_evenement, e.id_categorie, e.nb_places,
           COUNT(i.id_utilisateur) AS nb_confirmees
    FROM evenement AS e
    LEFT JOIN s_inscrire AS i
           ON i.id_evenement = e.id_evenement
          AND i.statut_inscription = 'confirmee'
    WHERE e.statut = 'publie'
    GROUP BY e.id_evenement, e.id_categorie, e.nb_places
) AS t
JOIN categorie AS c ON c.id_categorie = t.id_categorie
GROUP BY c.id_categorie, c.nom_categorie
ORDER BY taux_remplissage DESC;

-- ---------------------------------------------------------------------
-- Requête 9 – Page : Administration (contrôle de cohérence)
-- Les inscriptions non annulées de personnes mineures à la date de
-- l'événement à des événements réservés aux majeurs.
-- Résultat attendu sur le jeu de test : aucune ligne.
-- ---------------------------------------------------------------------
SELECT u.id_utilisateur, u.nom, u.prenom, u.date_naissance,
       e.id_evenement, e.titre, e.date_debut,
       TIMESTAMPDIFF(YEAR, u.date_naissance, e.date_debut) AS age_le_jour_j,
       i.statut_inscription
FROM s_inscrire AS i
JOIN utilisateur AS u ON u.id_utilisateur = i.id_utilisateur
JOIN evenement   AS e ON e.id_evenement   = i.id_evenement
WHERE e.reserve_majeurs = TRUE
  AND i.statut_inscription <> 'annulee'
  AND TIMESTAMPDIFF(YEAR, u.date_naissance, e.date_debut) < 18;

-- ---------------------------------------------------------------------
-- Requête 10 – Page : Inscription (utilisateur n° 22, événement n° 6)
-- Inscrit l'utilisateur : « confirmee » s'il reste des places,
-- « liste_attente » sinon.
--
-- Sûreté si deux personnes s'inscrivent au même moment :
--  1. la transaction pose un verrou (SELECT … FOR UPDATE) sur la ligne de
--     l'événement : une 2e inscription au même événement attend la fin
--     de la 1re avant de compter les places ;
--  2. le comptage et l'insertion se font dans la même transaction, donc
--     le nombre de places lu ne peut pas changer entre les deux ;
--  3. l'insertion ne se fait que si l'événement est publié, à venir, et,
--     s'il est réservé aux majeurs, si la personne est majeure ce jour-là ;
--  4. une personne déjà inscrite n'est pas réinscrite (NOT EXISTS) ;
--     la clé primaire (id_utilisateur, id_evenement) reste la sécurité
--     finale contre une double inscription.
-- Si aucune ligne n'est insérée (0 ligne affectée), l'inscription est
-- refusée : le PHP l'indique à l'utilisateur.
-- ---------------------------------------------------------------------
START TRANSACTION;

SELECT id_evenement, nb_places
FROM evenement
WHERE id_evenement = 6
FOR UPDATE;

INSERT INTO s_inscrire (id_utilisateur, id_evenement, date_inscription, statut_inscription)
SELECT u.id_utilisateur, e.id_evenement, NOW(),
       CASE
           WHEN (SELECT COUNT(*)
                 FROM s_inscrire AS i
                 WHERE i.id_evenement = e.id_evenement
                   AND i.statut_inscription = 'confirmee') < e.nb_places
           THEN 'confirmee'
           ELSE 'liste_attente'
       END
FROM evenement AS e
CROSS JOIN utilisateur AS u
WHERE e.id_evenement = 6
  AND u.id_utilisateur = 22
  AND e.statut = 'publie'
  AND e.date_debut > NOW()
  AND (e.reserve_majeurs = FALSE
       OR TIMESTAMPDIFF(YEAR, u.date_naissance, e.date_debut) >= 18)
  AND NOT EXISTS (SELECT 1
                  FROM s_inscrire AS d
                  WHERE d.id_utilisateur = u.id_utilisateur
                    AND d.id_evenement   = e.id_evenement);

COMMIT;

-- ---------------------------------------------------------------------
-- Requête 11 – Page : Mes inscriptions (utilisateur n° 10, événement n° 8)
-- Annule une inscription confirmée et donne la place à la première
-- personne de la liste d'attente (celle de la requête 6) : elle passe
-- de « liste_attente » à « confirmee » (RG36).
-- La transaction fait tout ou rien, et le verrou évite qu'une autre
-- inscription prenne la place en même temps.
-- ---------------------------------------------------------------------
START TRANSACTION;

-- 1. Bloquer l'événement le temps du changement
SELECT id_evenement
FROM evenement
WHERE id_evenement = 8
FOR UPDATE;

-- 2. Annuler l'inscription confirmée, si l'événement n'a pas commencé
UPDATE s_inscrire
SET statut_inscription = 'annulee'
WHERE id_utilisateur = 10
  AND id_evenement = 8
  AND statut_inscription = 'confirmee'
  AND (SELECT e.date_debut FROM evenement AS e WHERE e.id_evenement = 8) > NOW();

-- 3. Compter les places libres de l'événement
SELECT e.nb_places - COUNT(i.id_utilisateur) INTO @places_libres
FROM evenement AS e
LEFT JOIN s_inscrire AS i
       ON i.id_evenement = e.id_evenement
      AND i.statut_inscription = 'confirmee'
WHERE e.id_evenement = 8
GROUP BY e.id_evenement, e.nb_places;

-- 4. S'il y a une place, confirmer la première personne en attente
UPDATE s_inscrire
SET statut_inscription = 'confirmee'
WHERE id_evenement = 8
  AND statut_inscription = 'liste_attente'
  AND @places_libres > 0
ORDER BY date_inscription ASC, id_utilisateur ASC
LIMIT 1;

COMMIT;
