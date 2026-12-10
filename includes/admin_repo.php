<?php
// Accès aux données de l'administration (membre 5).
// Aucune requête SQL dans les pages : tout passe par ces fonctions.
// Dates : comparaisons avec « maintenant » faites en SQL (NOW()).
// « Passé » = l'événement a commencé (date_debut < NOW()).

const ADMIN_ROLES = ['membre', 'organisateur', 'admin'];

// ======================= BILAN =======================

function admin_recettes_evenements_passes(): array
{
    $sql = "SELECT e.id_evenement, e.titre, e.date_debut, e.prix,
                   COUNT(i.id_utilisateur) AS nb_confirmes,
                   e.prix * COUNT(i.id_utilisateur) AS recette
            FROM evenement e
            LEFT JOIN inscription i
                   ON i.id_evenement = e.id_evenement AND i.statut = 'confirmee'
            WHERE e.statut = 'publie' AND e.date_debut < NOW()
            GROUP BY e.id_evenement, e.titre, e.date_debut, e.prix
            ORDER BY recette DESC, e.titre";
    return admin_pdo()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

// Taux = inscriptions confirmées / places proposées, sur les événements publiés.
function admin_taux_remplissage_categories(): array
{
    $sql = "SELECT c.id_categorie, c.nom,
                   COALESCE(SUM(t.nb_places), 0)    AS places,
                   COALESCE(SUM(t.nb_confirmes), 0) AS confirmes,
                   COALESCE(ROUND(100 * SUM(t.nb_confirmes) / NULLIF(SUM(t.nb_places), 0), 1), 0) AS taux
            FROM categorie c
            LEFT JOIN (
                SELECT e.id_categorie, e.nb_places,
                       (SELECT COUNT(*) FROM inscription i
                         WHERE i.id_evenement = e.id_evenement AND i.statut = 'confirmee') AS nb_confirmes
                FROM evenement e
                WHERE e.statut = 'publie'
            ) t ON t.id_categorie = c.id_categorie
            GROUP BY c.id_categorie, c.nom
            ORDER BY taux DESC, c.nom";
    return admin_pdo()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}
// ======================= CONTRÔLE =======================

// Inscriptions non annulées de mineurs (à la date de l'événement)
// à des événements réservés aux majeurs.
function admin_controle_mineurs(): array
{
    $sql = "SELECT u.id_utilisateur, u.nom, u.prenom, u.date_naissance,
                   e.id_evenement, e.titre, e.date_debut,
                   i.statut,
                   TIMESTAMPDIFF(YEAR, u.date_naissance, DATE(e.date_debut)) AS age_evenement
            FROM inscription i
            JOIN utilisateur u ON u.id_utilisateur = i.id_utilisateur
            JOIN evenement e   ON e.id_evenement   = i.id_evenement
            WHERE e.reserve_majeurs = 1
              AND i.statut <> 'annulee'
              AND TIMESTAMPDIFF(YEAR, u.date_naissance, DATE(e.date_debut)) < 18
            ORDER BY e.date_debut, u.nom, u.prenom";
    return admin_pdo()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}