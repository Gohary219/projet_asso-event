<?php
// Modèle : requêtes SQL de l'agenda et de la fiche d'un événement
// Code de Matthias Bruey, complété par Enayatullah Gohary

// Les événements à venir, avec les places restantes
function evenements_a_venir(PDO $pdo): array
{
    $requete = $pdo->prepare("SELECT e.*, e.nb_places - (SELECT COUNT(*) FROM s_inscrire i
                                  WHERE i.id_evenement = e.id_evenement
                                    AND i.statut_inscription = 'confirmee') AS places_restantes
                              FROM evenement e
                              WHERE e.statut = 'publie' AND e.date_debut > NOW()
                              ORDER BY e.date_debut ASC");
    $requete->execute();
    return $requete->fetchAll();
}

// Les événements affichés, filtrés ou non par catégorie
function evenements_agenda(PDO $pdo, int|false $filter): array
{
            // Corrigé : seulement les événements publiés et à venir (pas les brouillons)
            if ($filter != '') {
                $requete = $pdo -> prepare("SELECT * FROM evenement WHERE id_categorie = ? AND statut = 'publie' AND date_debut > NOW() ORDER BY date_debut ASC ");
                $requete->execute([$filter]);
                $evenements = $requete->fetchAll();
            } else {
                $requete = $pdo -> prepare("SELECT * FROM evenement WHERE statut = 'publie' AND date_debut > NOW() ORDER BY date_debut ASC");
                $requete->execute();
                $evenements = $requete->fetchAll();
            };
    return $evenements;
}

function categories_agenda(PDO $pdo): array
{
    $requete = $pdo->prepare('SELECT nom_categorie, id_categorie FROM categorie ORDER BY nom_categorie');
            $requete->execute();
    return $requete->fetchAll();
}

function lieu_evenement(PDO $pdo, int $idLieu): array
{
                $requete = $pdo -> prepare('SELECT * FROM lieu WHERE id_lieu = ?');
                $requete -> execute([$idLieu]);
                return $requete->fetch();
}

function role_compte(PDO $pdo, string $email): string|false
{
            $requete = $pdo->prepare('SELECT role FROM utilisateur WHERE email = ?');
            $requete->execute([$email]);
            return $requete->fetchColumn();
}

function evenement_details(PDO $pdo, int $id): array|false
{
        $requete = $pdo->prepare("SELECT e.*, l.nom_lieu, l.adresse, l.ville, c.nom_categorie, u.prenom AS prenomOrganisateur, u.nom AS nomOrganisateur, u.email AS organisateur_email
        FROM evenement e
        JOIN lieu l ON l.id_lieu = e.id_lieu
        JOIN categorie c ON c.id_categorie = e.id_categorie
        JOIN utilisateur u ON u.id_utilisateur = e.id_utilisateur
        WHERE e.id_evenement = ? AND e.statut <> 'brouillon'"); // Ajouté : les brouillons sont cachés
        $requete->execute([$id]);
        return $requete->fetch();
}

function nombre_confirmes(PDO $pdo, int $id): int
{
        $requete = $pdo->prepare("SELECT COUNT(*) FROM s_inscrire WHERE id_evenement = ? AND statut_inscription = 'confirmee'");
        $requete->execute([$id]);
        return $requete->fetchColumn();
}
