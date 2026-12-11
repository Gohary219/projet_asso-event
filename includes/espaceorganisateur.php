<?php

function ajouterFlash(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $_SESSION['_flash'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function consommerFlash(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);

    return $messages;
}

function evenementparid(PDO $pdo, int $id_evenement): array|false
{
    $sql = 'SELECT * FROM evenement WHERE id_evenement = :id_evenement';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id_evenement' => $id_evenement]);

    return $stmt->fetch();
}

function listerEvenementsOrganisateur(PDO $pdo, int $id_utilisateur): array
{
    $sql = 'SELECT e.*,
            COALESCE(SUM(CASE WHEN s.statut_inscription = \'confirmee\' THEN 1 ELSE 0 END), 0) AS nb_confirmes,
            COALESCE(SUM(CASE WHEN s.statut_inscription = \'liste_attente\' THEN 1 ELSE 0 END), 0) AS nb_attente
            FROM evenement e
            LEFT JOIN s_inscrire s ON s.id_evenement = e.id_evenement
            WHERE e.id_utilisateur = :id_utilisateur
            GROUP BY e.id_evenement
            ORDER BY e.date_debut DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id_utilisateur' => $id_utilisateur]);

    return $stmt->fetchAll();
}

function publierEvenement(PDO $pdo, int $id_evenement): bool
{
    $sql = 'UPDATE evenement SET statut = \'publie\' WHERE id_evenement = :id_evenement';
    $stmt = $pdo->prepare($sql);

    return $stmt->execute(['id_evenement' => $id_evenement]);
}

function annulerEvenementEtInscriptions(PDO $pdo, int $id_evenement): bool
{
    try {
        $pdo->beginTransaction();

        $sqlEvt = 'UPDATE evenement SET statut = \'annule\' WHERE id_evenement = :id_evenement';
        $stmtEvt = $pdo->prepare($sqlEvt);
        $stmtEvt->execute(['id_evenement' => $id_evenement]);

        $sqlIns = 'UPDATE s_inscrire
                   SET statut_inscription = \'annulee\'
                   WHERE id_evenement = :id_evenement
                     AND statut_inscription != \'annulee\'';
        $stmtIns = $pdo->prepare($sqlIns);
        $stmtIns->execute(['id_evenement' => $id_evenement]);

        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return false;
    }
}

function supprimerBrouillon(PDO $pdo, int $id_evenement): bool
{
    $sql = 'DELETE FROM evenement WHERE id_evenement = :id_evenement AND statut = \'brouillon\'';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id_evenement' => $id_evenement]);

    return $stmt->rowCount() > 0;
}
function listerLieux(PDO $pdo): array
{
    $sql = 'SELECT id_lieu, nom_lieu, adresse, ville, capacite
            FROM lieu
            ORDER BY nom_lieu ASC';
    $stmt = $pdo->query($sql);

    return $stmt->fetchAll();
}

function listerCategories(PDO $pdo): array
{
    $sql = 'SELECT id_categorie, nom_categorie
            FROM categorie
            ORDER BY nom_categorie ASC';
    $stmt = $pdo->query($sql);

    return $stmt->fetchAll();
}

function creerEvenementBrouillon(PDO $pdo, array $donnees): int
{
    $sql = 'INSERT INTO evenement (
                titre,
                description,
                date_debut,
                date_fin,
                prix,
                nb_places,
                reserve_majeurs,
                statut,
                id_utilisateur,
                id_lieu,
                id_categorie
            ) VALUES (
                :titre,
                :description,
                :date_debut,
                :date_fin,
                :prix,
                :nb_places,
                :reserve_majeurs,
                \'brouillon\',
                :id_utilisateur,
                :id_lieu,
                :id_categorie
            )';

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        'titre' => $donnees['titre'],
        'description' => $donnees['description'],
        'date_debut' => $donnees['date_debut'],
        'date_fin' => $donnees['date_fin'],
        'prix' => $donnees['prix'],
        'nb_places' => $donnees['nb_places'],
        'reserve_majeurs' => $donnees['reserve_majeurs'],
        'id_utilisateur' => $donnees['id_utilisateur'],
        'id_lieu' => $donnees['id_lieu'],
        'id_categorie' => $donnees['id_categorie'],
    ]);

    return (int) $pdo->lastInsertId();
}

function modifierEvenement(PDO $pdo, int $id_evenement, array $donnees): bool
{
    $sql = 'UPDATE evenement
            SET titre = :titre,
                description = :description,
                date_debut = :date_debut,
                date_fin = :date_fin,
                prix = :prix,
                nb_places = :nb_places,
                reserve_majeurs = :reserve_majeurs,
                id_lieu = :id_lieu,
                id_categorie = :id_categorie
            WHERE id_evenement = :id_evenement';

    $stmt = $pdo->prepare($sql);

    return $stmt->execute([
        'titre' => $donnees['titre'],
        'description' => $donnees['description'],
        'date_debut' => $donnees['date_debut'],
        'date_fin' => $donnees['date_fin'],
        'prix' => $donnees['prix'],
        'nb_places' => $donnees['nb_places'],
        'reserve_majeurs' => $donnees['reserve_majeurs'],
        'id_lieu' => $donnees['id_lieu'],
        'id_categorie' => $donnees['id_categorie'],
        'id_evenement' => $id_evenement,
    ]);
}
function listerInscritsEvenement(PDO $pdo, int $id_evenement): array
{
    $sql = 'SELECT u.id_utilisateur,
                   u.nom,
                   u.prenom,
                   u.email,
                   s.date_inscription,
                   s.statut_inscription
            FROM s_inscrire s
            INNER JOIN utilisateur u ON u.id_utilisateur = s.id_utilisateur
            WHERE s.id_evenement = :id_evenement
            ORDER BY CASE s.statut_inscription
                        WHEN \'confirmee\' THEN 1
                        WHEN \'liste_attente\' THEN 2
                        WHEN \'annulee\' THEN 3
                        ELSE 4
                     END ASC,
                     s.date_inscription ASC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id_evenement' => $id_evenement]);

    return $stmt->fetchAll();
}