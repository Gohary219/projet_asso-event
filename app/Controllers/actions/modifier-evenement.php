<?php
// Contrôleur : modifier un événement
// Code de David Moupaya, complété par Enayatullah Gohary
// Réservé à l'organisateur et à l'administrateur (règle RG18)
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once RACINE . '/config/bdd.php';
require_once RACINE . '/app/Core/messages.php';
require_once RACINE . '/app/Models/organisateur.php';

$utilisateur = $_SESSION['utilisateur'] ?? null;

if (!$utilisateur || !in_array($utilisateur['role'] ?? '', ['organisateur', 'admin'], true)) {
    http_response_code(403);
    echo '<h1>403 - Accès interdit</h1>';
    exit;
}

$organisateur_id = (int) ($utilisateur['id_utilisateur'] ?? $utilisateur['id'] ?? 0);
$id_evenement = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0;

if ($id_evenement <= 0) {
    $this->introuvable('Événement introuvable.');
}

$evenement = evenementparid($pdo, $id_evenement);

if (!$evenement) {
    $this->introuvable('Événement introuvable.');
}

if ((int) $evenement['id_utilisateur'] !== $organisateur_id) {
    ajouterFlash('error', 'Cet événement appartient à un autre organisateur.');
    $this->rediriger('/mes-evenements');
}

// Ajouté : un événement passé ou annulé ne se modifie plus
$estPasse = strtotime($evenement['date_debut']) <= time();
if ($evenement['statut'] === 'annule' || ($evenement['statut'] === 'publie' && $estPasse)) {
    ajouterFlash('error', 'Cet événement est passé ou annulé : il ne peut plus être modifié.');
    $this->rediriger('/mes-evenements');
}

$lieux = listerLieux($pdo);
$categories = listerCategories($pdo);
$erreurs = [];

$dtInitDebut = DateTime::createFromFormat('Y-m-d H:i:s', (string) ($evenement['date_debut'] ?? ''));
$dtInitFin = DateTime::createFromFormat('Y-m-d H:i:s', (string) ($evenement['date_fin'] ?? ''));

$valeurs = [
    'titre' => (string) ($evenement['titre'] ?? ''),
    'description' => (string) ($evenement['description'] ?? ''),
    'date_debut' => $dtInitDebut ? $dtInitDebut->format('Y-m-d\TH:i') : (string) ($evenement['date_debut'] ?? ''),
    'date_fin' => $dtInitFin ? $dtInitFin->format('Y-m-d\TH:i') : (string) ($evenement['date_fin'] ?? ''),
    'prix' => (string) ($evenement['prix'] ?? '0.00'),
    'nb_places' => (string) ($evenement['nb_places'] ?? '1'),
    'reserve_majeurs' => !empty($evenement['reserve_majeurs']) ? 1 : 0,
    'id_lieu' => (int) ($evenement['id_lieu'] ?? 0),
    'id_categorie' => (int) ($evenement['id_categorie'] ?? 0),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valeurs['titre'] = trim((string) ($_POST['titre'] ?? ''));
    $valeurs['description'] = trim((string) ($_POST['description'] ?? ''));
    $valeurs['date_debut'] = trim((string) ($_POST['date_debut'] ?? ''));
    $valeurs['date_fin'] = trim((string) ($_POST['date_fin'] ?? ''));
    $valeurs['prix'] = trim((string) ($_POST['prix'] ?? '0'));
    $valeurs['nb_places'] = trim((string) ($_POST['nb_places'] ?? '0'));
    $valeurs['reserve_majeurs'] = isset($_POST['reserve_majeurs']) ? 1 : 0;
    $valeurs['id_lieu'] = (int) ($_POST['id_lieu'] ?? 0);
    $valeurs['id_categorie'] = (int) ($_POST['id_categorie'] ?? 0);

    if ($valeurs['titre'] === '' || mb_strlen($valeurs['titre']) > 150) {
        $erreurs[] = 'Le titre est obligatoire (150 caractères maximum).';
    }

    if ($valeurs['description'] === '') {
        $erreurs[] = 'La description est obligatoire.';
    }

    $dtDebut = DateTime::createFromFormat('Y-m-d\TH:i', $valeurs['date_debut'])
        ?: DateTime::createFromFormat('Y-m-d H:i:s', $valeurs['date_debut']);
    $dtFin = DateTime::createFromFormat('Y-m-d\TH:i', $valeurs['date_fin'])
        ?: DateTime::createFromFormat('Y-m-d H:i:s', $valeurs['date_fin']);

    if (!$dtDebut || !$dtFin) {
        $erreurs[] = 'Les dates de début et de fin sont invalides.';
    } elseif ($dtFin <= $dtDebut) {
        $erreurs[] = 'La date de fin doit être strictement supérieure à la date de début.';
    } elseif ($dtDebut <= new DateTime()) { // Ajouté : pas d'événement dans le passé
        $erreurs[] = 'La date de début doit être dans le futur.';
    }

    if (!is_numeric($valeurs['prix']) || (float) $valeurs['prix'] < 0 || (float) $valeurs['prix'] > 9999.99) {
        $erreurs[] = 'Le prix doit être un montant positif.';
    }

    if (filter_var($valeurs['nb_places'], FILTER_VALIDATE_INT) === false || (int) $valeurs['nb_places'] < 1) {
        $erreurs[] = 'Le nombre de places doit être au moins égal à 1.';
    }

    $capacites = array_column($lieux, 'capacite', 'id_lieu');
    if (!isset($capacites[$valeurs['id_lieu']])) {
        $erreurs[] = 'Veuillez sélectionner un lieu valide.';
    // Ajouté : règle RG21, pas plus de places que la capacité du lieu
    } elseif ((int) $valeurs['nb_places'] > $capacites[$valeurs['id_lieu']]) {
        $erreurs[] = 'Ce lieu accueille ' . $capacites[$valeurs['id_lieu']] . ' personnes maximum.';
    }

    if ($valeurs['id_categorie'] <= 0) {
        $erreurs[] = 'Veuillez sélectionner une catégorie valide.';
    }

    // Ajouté : refuse un formulaire envoyé par un autre site (CSRF)
    if (!$this->csrfValide()) {
        $erreurs[] = 'Votre session a expiré. Merci de renvoyer le formulaire.';
    }

    if (empty($erreurs)) {
        try {
            // Ajouté : transaction (tout est enregistré, ou rien)
            $pdo->beginTransaction();
            verrouillerEvenement($pdo, $id_evenement);
            // Ajouté : règles RG28 et RG32, on respecte les inscriptions déjà faites
            $erreurs = verifierInscriptions($pdo, $id_evenement, $valeurs, $dtDebut);

            if (empty($erreurs)) {
            modifierEvenement($pdo, $id_evenement, [
                'titre' => $valeurs['titre'],
                'description' => $valeurs['description'],
                'date_debut' => $dtDebut->format('Y-m-d H:i:s'),
                'date_fin' => $dtFin->format('Y-m-d H:i:s'),
                'prix' => number_format((float) $valeurs['prix'], 2, '.', ''),
                'nb_places' => (int) $valeurs['nb_places'],
                'reserve_majeurs' => $valeurs['reserve_majeurs'],
                'id_lieu' => $valeurs['id_lieu'],
                'id_categorie' => $valeurs['id_categorie'],
            ]);

            // Ajouté : s'il y a plus de places, les premiers en attente sont confirmés
            placerListeAttente($pdo, $id_evenement);
            $pdo->commit();

            ajouterFlash('success', 'L\'événement a été mis à jour.');
            header('Location: ' . url('/mes-evenements'));
            exit;
            }
            $pdo->rollBack();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $erreurs[] = 'Erreur lors de la mise à jour (vérifiez le lieu et la catégorie sélectionnés).';
        }
    }
}

$this->render('organisateur/modifier', [
    'titre'      => "Modifier l'événement",
    'pageActive' => 'mes-evenements',
    'classePage' => 'page-organisateur',
] + compact('id_evenement', 'valeurs', 'erreurs', 'lieux', 'categories'));
