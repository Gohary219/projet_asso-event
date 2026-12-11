<?php
// Boîte à outils de l'administration (toutes les requêtes SQL)
// Auteur : Francia Mpemba
// Complété par : Enayatullah Gohary
//
// Ce qui va  : toutes ses requêtes, bien rangées et préparées
// Corrigé    : les noms, pour qu'ils soient ceux de notre base :
//   Francia            Notre base
//   inscription        s_inscrire
//   statut             statut_inscription (pour une inscription)
//   attente            liste_attente
//   nom (lieu)         nom_lieu
//   nom (catégorie)    nom_categorie
//   id_organisateur    id_utilisateur

// Accès aux données de l'administration (membre 5).
// Aucune requête SQL dans les pages : tout passe par ces fonctions.
// Dates : comparaisons avec « maintenant » faites en SQL (NOW()).
// Corrigé : « Passé » = l'événement est terminé (date_fin < NOW()), comme dans requetes.sql

const ADMIN_ROLES = ['membre', 'organisateur', 'admin'];

// ======================= BILAN =======================

function admin_recettes_evenements_passes(): array
{
    $sql = "SELECT e.id_evenement, e.titre, e.date_debut, e.prix,
                   COUNT(i.id_utilisateur) AS nb_confirmes,
                   e.prix * COUNT(i.id_utilisateur) AS recette
            FROM evenement e
            LEFT JOIN s_inscrire i
                   ON i.id_evenement = e.id_evenement AND i.statut_inscription = 'confirmee'
            WHERE e.statut = 'publie' AND e.date_fin < NOW()
            GROUP BY e.id_evenement, e.titre, e.date_debut, e.prix
            ORDER BY recette DESC, e.titre";
    return admin_pdo()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

// Taux = inscriptions confirmées / places proposées, sur les événements publiés.
function admin_taux_remplissage_categories(): array
{
    $sql = "SELECT c.id_categorie, c.nom_categorie AS nom,
                   COALESCE(SUM(t.nb_places), 0)    AS places,
                   COALESCE(SUM(t.nb_confirmes), 0) AS confirmes,
                   COALESCE(ROUND(100 * SUM(t.nb_confirmes) / NULLIF(SUM(t.nb_places), 0), 1), 0) AS taux
            FROM categorie c
            LEFT JOIN (
                SELECT e.id_categorie, e.nb_places,
                       (SELECT COUNT(*) FROM s_inscrire i
                         WHERE i.id_evenement = e.id_evenement AND i.statut_inscription = 'confirmee') AS nb_confirmes
                FROM evenement e
                WHERE e.statut = 'publie'
            ) t ON t.id_categorie = c.id_categorie
            GROUP BY c.id_categorie, c.nom_categorie
            ORDER BY taux DESC, c.nom_categorie";
    return admin_pdo()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}
// ======================= CONTRÔLE =======================

// Inscriptions non annulées de mineurs (à la date de l'événement)
// à des événements réservés aux majeurs.
function admin_controle_mineurs(): array
{
    $sql = "SELECT u.id_utilisateur, u.nom, u.prenom, u.date_naissance,
                   e.id_evenement, e.titre, e.date_debut,
                   i.statut_inscription AS statut,
                   TIMESTAMPDIFF(YEAR, u.date_naissance, DATE(e.date_debut)) AS age_evenement
            FROM s_inscrire i
            JOIN utilisateur u ON u.id_utilisateur = i.id_utilisateur
            JOIN evenement e   ON e.id_evenement   = i.id_evenement
            WHERE e.reserve_majeurs = 1
              AND i.statut_inscription <> 'annulee'
              AND TIMESTAMPDIFF(YEAR, u.date_naissance, DATE(e.date_debut)) < 18
            ORDER BY e.date_debut, u.nom, u.prenom";
    return admin_pdo()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}
// ======================= LIEUX =======================

function admin_lieux_liste(): array
{
    $sql = "SELECT l.id_lieu, l.nom_lieu AS nom, l.adresse, l.ville, l.capacite,
                   (SELECT COUNT(*) FROM evenement e WHERE e.id_lieu = l.id_lieu) AS nb_evenements
            FROM lieu l ORDER BY l.nom_lieu";
    return admin_pdo()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function admin_lieu_trouver(int $id): ?array
{
    $st = admin_pdo()->prepare('SELECT *, nom_lieu AS nom FROM lieu WHERE id_lieu = :id');
    $st->execute([':id' => $id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function admin_lieu_nb_evenements(int $id): int
{
    $st = admin_pdo()->prepare('SELECT COUNT(*) FROM evenement WHERE id_lieu = :id');
    $st->execute([':id' => $id]);
    return (int) $st->fetchColumn();
}

// L'événement du lieu qui a le plus de places (pour la règle sur la capacité).
function admin_lieu_evenement_plus_grand(int $id): ?array
{
    $st = admin_pdo()->prepare(
        'SELECT titre, nb_places FROM evenement WHERE id_lieu = :id ORDER BY nb_places DESC LIMIT 1'
    );
    $st->execute([':id' => $id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function admin_valider_lieu(array $d, ?int $idLieu): array
{
    $erreurs = [];
    if ($d['nom'] === '' || mb_strlen($d['nom']) > 100) {
        $erreurs['nom'] = 'Le nom est obligatoire (100 caractères maximum).';
    }
    if ($d['adresse'] === '' || mb_strlen($d['adresse']) > 255) {
        $erreurs['adresse'] = 'L\'adresse est obligatoire (255 caractères maximum).';
    }
    if ($d['ville'] === '' || mb_strlen($d['ville']) > 50) {
        $erreurs['ville'] = 'La ville est obligatoire (50 caractères maximum).';
    }
    $cap = filter_var($d['capacite'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    if ($cap === false) {
        $erreurs['capacite'] = 'La capacité doit être un entier entre 1 et 65535.';
    } elseif ($idLieu !== null) {
        $max = admin_lieu_evenement_plus_grand($idLieu);
        if ($max !== null && $cap < (int) $max['nb_places']) {
            $erreurs['capacite'] = 'La capacité ne peut pas être inférieure à ' . (int) $max['nb_places']
                . ' places (événement « ' . $max['titre'] . ' » prévu dans ce lieu).';
        }
    }
    return $erreurs;
}

function admin_lieu_creer(array $d): void
{
    $st = admin_pdo()->prepare(
        'INSERT INTO lieu (nom_lieu, adresse, ville, capacite) VALUES (:nom, :adresse, :ville, :capacite)'
    );
    $st->execute([':nom' => $d['nom'], ':adresse' => $d['adresse'], ':ville' => $d['ville'], ':capacite' => (int) $d['capacite']]);
}

function admin_lieu_modifier(int $id, array $d): void
{
    $st = admin_pdo()->prepare(
        'UPDATE lieu SET nom_lieu = :nom, adresse = :adresse, ville = :ville, capacite = :capacite WHERE id_lieu = :id'
    );
    $st->execute([':nom' => $d['nom'], ':adresse' => $d['adresse'], ':ville' => $d['ville'],
                  ':capacite' => (int) $d['capacite'], ':id' => $id]);
}

function admin_lieu_supprimer(int $id): void
{
    $st = admin_pdo()->prepare('DELETE FROM lieu WHERE id_lieu = :id');
    $st->execute([':id' => $id]);
}
// ======================= CATÉGORIES =======================

function admin_categories_liste(): array
{
    $sql = "SELECT c.id_categorie, c.nom_categorie AS nom,
                   (SELECT COUNT(*) FROM evenement e WHERE e.id_categorie = c.id_categorie) AS nb_evenements
            FROM categorie c ORDER BY c.nom_categorie";
    return admin_pdo()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function admin_categorie_trouver(int $id): ?array
{
    $st = admin_pdo()->prepare('SELECT *, nom_categorie AS nom FROM categorie WHERE id_categorie = :id');
    $st->execute([':id' => $id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function admin_categorie_nb_evenements(int $id): int
{
    $st = admin_pdo()->prepare('SELECT COUNT(*) FROM evenement WHERE id_categorie = :id');
    $st->execute([':id' => $id]);
    return (int) $st->fetchColumn();
}

// Nom unique (la collation de la base ignore la casse et les accents).
function admin_valider_categorie(string $nom, ?int $idCategorie): array
{
    if ($nom === '' || mb_strlen($nom) > 50) {
        return ['nom' => 'Le nom est obligatoire (50 caractères maximum).'];
    }
    $st = admin_pdo()->prepare(
        'SELECT COUNT(*) FROM categorie WHERE nom_categorie = :nom AND id_categorie <> :id'
    );
    $st->execute([':nom' => $nom, ':id' => $idCategorie ?? 0]);
    if ((int) $st->fetchColumn() > 0) {
        return ['nom' => 'Une catégorie porte déjà ce nom.'];
    }
    return [];
}

function admin_categorie_creer(string $nom): void
{
    $st = admin_pdo()->prepare('INSERT INTO categorie (nom_categorie) VALUES (:nom)');
    $st->execute([':nom' => $nom]);
}

function admin_categorie_renommer(int $id, string $nom): void
{
    $st = admin_pdo()->prepare('UPDATE categorie SET nom_categorie = :nom WHERE id_categorie = :id');
    $st->execute([':nom' => $nom, ':id' => $id]);
}

function admin_categorie_supprimer(int $id): void
{
    $st = admin_pdo()->prepare('DELETE FROM categorie WHERE id_categorie = :id');
    $st->execute([':id' => $id]);
}
// ======================= UTILISATEURS =======================

function admin_utilisateurs_liste(): array
{
    $sql = "SELECT u.id_utilisateur, u.nom, u.prenom, u.email, u.date_naissance, u.role,
                   (SELECT COUNT(*) FROM evenement e WHERE e.id_utilisateur = u.id_utilisateur) AS nb_evenements
            FROM utilisateur u ORDER BY u.nom, u.prenom";
    return admin_pdo()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
}

function admin_utilisateur_trouver(int $id): ?array
{
    $st = admin_pdo()->prepare('SELECT id_utilisateur, nom, prenom, role FROM utilisateur WHERE id_utilisateur = :id');
    $st->execute([':id' => $id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function admin_utilisateur_nb_evenements(int $id): int
{
    $st = admin_pdo()->prepare('SELECT COUNT(*) FROM evenement WHERE id_utilisateur = :id');
    $st->execute([':id' => $id]);
    return (int) $st->fetchColumn();
}

function admin_utilisateur_changer_role(int $id, string $role): void
{
    $st = admin_pdo()->prepare('UPDATE utilisateur SET role = :role WHERE id_utilisateur = :id');
    $st->execute([':role' => $role, ':id' => $id]);
}
// ======================= INSCRITS (tout événement) =======================

function admin_evenement_pour_inscrits(int $id): ?array
{
    $sql = "SELECT e.id_evenement, e.titre, e.date_debut, e.statut, e.nb_places,
                   l.nom_lieu AS lieu, c.nom_categorie AS categorie,
                   CONCAT(o.prenom, ' ', o.nom) AS organisateur
            FROM evenement e
            JOIN lieu l ON l.id_lieu = e.id_lieu
            JOIN categorie c ON c.id_categorie = e.id_categorie
            JOIN utilisateur o ON o.id_utilisateur = e.id_utilisateur
            WHERE e.id_evenement = :id";
    $st = admin_pdo()->prepare($sql);
    $st->execute([':id' => $id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

// Confirmés, puis liste d'attente, puis annulés ; chaque groupe dans l'ordre d'inscription.
function admin_inscrits_evenement(int $id): array
{
    $sql = "SELECT u.id_utilisateur, u.nom, u.prenom, u.email, i.date_inscription, i.statut_inscription AS statut
            FROM s_inscrire i
            JOIN utilisateur u ON u.id_utilisateur = i.id_utilisateur
            WHERE i.id_evenement = :id
            ORDER BY FIELD(i.statut_inscription, 'confirmee', 'liste_attente', 'annulee'), i.date_inscription, u.nom";
    $st = admin_pdo()->prepare($sql);
    $st->execute([':id' => $id]);
    return $st->fetchAll(PDO::FETCH_ASSOC);
}
