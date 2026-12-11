<?php
// Fonctions de l'espace organisateur (requêtes SQL)
// Code de David Moupaya, complété par Enayatullah Gohary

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
    // Ajouté : le nom du lieu
    $sql = 'SELECT e.*, l.nom_lieu FROM evenement e
            JOIN lieu l ON l.id_lieu = e.id_lieu
            WHERE e.id_evenement = :id_evenement';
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
    // Ajouté : seulement un brouillon à venir (un événement annulé ne revient pas)
    $sql = 'UPDATE evenement SET statut = \'publie\' WHERE id_evenement = :id_evenement
            AND statut = \'brouillon\' AND date_debut > NOW()';
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id_evenement' => $id_evenement]);

    return $stmt->rowCount() > 0; // Corrigé : vrai seulement si l'événement a été publié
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

// ----- Ajouté par Enayatullah -----

// Vérifie que la modification respecte les inscriptions déjà faites
function verifierInscriptions(PDO $pdo, int $id_evenement, array $valeurs, DateTime $dtDebut): array
{
    $erreurs = [];

    // Règle RG28 : jamais moins de places que de personnes confirmées
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM s_inscrire WHERE id_evenement = ? AND statut_inscription = 'confirmee'");
    $stmt->execute([$id_evenement]);
    $nbConfirmes = (int) $stmt->fetchColumn();
    if ((int) $valeurs['nb_places'] < $nbConfirmes) {
        $erreurs[] = "Il y a déjà $nbConfirmes inscrits confirmés : gardez au moins $nbConfirmes places.";
    }

    // Règle RG32 : pas de mineur inscrit à un événement réservé aux majeurs
    if ($valeurs['reserve_majeurs']) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM s_inscrire s
            JOIN utilisateur u ON u.id_utilisateur = s.id_utilisateur
            WHERE s.id_evenement = ? AND s.statut_inscription <> 'annulee'
              AND TIMESTAMPDIFF(YEAR, u.date_naissance, ?) < 18");
        $stmt->execute([$id_evenement, $dtDebut->format('Y-m-d H:i:s')]);
        if ((int) $stmt->fetchColumn() > 0) {
            $erreurs[] = 'Des mineurs sont déjà inscrits : impossible de réserver aux majeurs.';
        }
    }

    return $erreurs;
}

// S'il y a plus de places qu'avant, les premiers en attente sont confirmés
function placerListeAttente(PDO $pdo, int $id_evenement): void
{
    $stmt = $pdo->prepare("SELECT nb_places FROM evenement WHERE id_evenement = ?");
    $stmt->execute([$id_evenement]);
    $nbPlaces = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM s_inscrire WHERE id_evenement = ? AND statut_inscription = 'confirmee'");
    $stmt->execute([$id_evenement]);
    $placesLibres = $nbPlaces - (int) $stmt->fetchColumn();

    if ($placesLibres > 0) {
        $stmt = $pdo->prepare("UPDATE s_inscrire SET statut_inscription = 'confirmee'
            WHERE id_evenement = ? AND statut_inscription = 'liste_attente'
            ORDER BY date_inscription ASC, id_utilisateur ASC LIMIT $placesLibres");
        $stmt->execute([$id_evenement]);
    }
}
