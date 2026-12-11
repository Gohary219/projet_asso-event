<?php
// Boîte à outils de l'espace organisateur (toutes les requêtes SQL)
// Auteur : David Moupaya
// Complété par : Enayatullah Gohary
//
// Ce qui va  : presque tout, ses requêtes sont préparées et justes
// Complété   : messages du site, contrôles en plus (signalés plus bas)

function ajouterFlash(string $type, string $message): void
{
    // David : $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    // Complété : message affiché avec le design du site
    $types = ['success' => 'succes', 'error' => 'erreur'];
    App\Core\Session::flash($types[$type] ?? 'info', $message);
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
    // Ajouté : le nom du lieu, affiché sur la page des inscrits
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

    return $stmt->rowCount() > 0;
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

// ---------------------------------------------------------------
// Ajouté par Enayatullah
// ---------------------------------------------------------------

// Vérifie le formulaire d'un événement. Les contrôles sont de David :
// ils étaient écrits 2 fois (créer et modifier), les voici au même endroit.
// Renvoie [erreurs, début, fin].
function verifierEvenement(PDO $pdo, array $valeurs): array
{
    $erreurs = [];

    if ($valeurs['titre'] === '' || mb_strlen($valeurs['titre']) > 150) {
        $erreurs[] = 'Le titre est obligatoire (150 caractères maximum).';
    }

    if ($valeurs['description'] === '') {
        $erreurs[] = 'La description est obligatoire.';
    }

    $dtDebut = DateTime::createFromFormat('Y-m-d\TH:i', $valeurs['date_debut']);
    $dtFin   = DateTime::createFromFormat('Y-m-d\TH:i', $valeurs['date_fin']);

    if (!$dtDebut || !$dtFin) {
        $erreurs[] = 'Les dates de début et de fin sont invalides.';
    } elseif ($dtFin <= $dtDebut) {
        $erreurs[] = 'La date de fin doit être strictement supérieure à la date de début.';
    } elseif ($dtDebut <= new DateTime()) {
        // Ajouté : pas d'événement dans le passé
        $erreurs[] = 'La date de début doit être dans le futur.';
    }

    if (!is_numeric($valeurs['prix']) || (float) $valeurs['prix'] < 0 || (float) $valeurs['prix'] > 9999.99) {
        $erreurs[] = 'Le prix doit être un montant positif.';
    }

    if (filter_var($valeurs['nb_places'], FILTER_VALIDATE_INT) === false || (int) $valeurs['nb_places'] < 1) {
        $erreurs[] = 'Le nombre de places doit être au moins égal à 1.';
    }

    // Ajouté : règle RG21, pas plus de places que la capacité du lieu
    $stmt = $pdo->prepare('SELECT capacite FROM lieu WHERE id_lieu = ?');
    $stmt->execute([$valeurs['id_lieu']]);
    $capacite = $stmt->fetchColumn();

    if ($capacite === false) {
        $erreurs[] = 'Veuillez sélectionner un lieu valide.';
    } elseif ((int) $valeurs['nb_places'] > (int) $capacite) {
        $erreurs[] = "Ce lieu accueille $capacite personnes maximum.";
    }

    if ($valeurs['id_categorie'] <= 0) {
        $erreurs[] = 'Veuillez sélectionner une catégorie valide.';
    }

    return [$erreurs, $dtDebut, $dtFin];
}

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
