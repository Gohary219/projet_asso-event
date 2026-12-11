<?php
// Contrôleur : page « Mes événements »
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

$organisateur_id = (int) $utilisateur['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ajouté : refuse un formulaire envoyé par un autre site (CSRF)
    if (!$this->csrfValide()) {
        ajouterFlash('error', 'Votre session a expiré. Merci de réessayer.');
        $this->rediriger('/mes-evenements');
    }

    $action = $_POST['action'] ?? '';
    $id_evenement = filter_input(INPUT_POST, 'id_evenement', FILTER_VALIDATE_INT) ?: 0;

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

    if ($action === 'publier') {
        if (publierEvenement($pdo, $id_evenement)) {
            ajouterFlash('success', 'L\'événement a été publié.');
        } else {
            ajouterFlash('error', 'Impossible de publier l\'événement.');
        }
    } elseif ($action === 'annuler') {
        // Ajouté : seulement un événement publié qui n'a pas commencé
        $peutAnnuler = $evenement['statut'] === 'publie' && strtotime($evenement['date_debut']) > time();
        if ($peutAnnuler && annulerEvenementEtInscriptions($pdo, $id_evenement)) {
            ajouterFlash('success', 'L\'événement et ses inscriptions ont été annulés.');
        } else {
            ajouterFlash('error', 'Impossible d\'annuler l\'événement.');
        }
    } elseif ($action === 'supprimer') {
        if (($evenement['statut'] ?? '') !== 'brouillon') {
            ajouterFlash('error', 'Seul un brouillon peut être supprimé.');
        } elseif (supprimerBrouillon($pdo, $id_evenement)) {
            ajouterFlash('success', 'Le brouillon a été supprimé.');
        } else {
            ajouterFlash('error', 'Impossible de supprimer ce brouillon.');
        }
    } else {
        ajouterFlash('error', 'Action non reconnue.');
    }

    header('Location: ' . url('/mes-evenements'));
    exit;
}

$evenements = listerEvenementsOrganisateur($pdo, $organisateur_id);
foreach (consommerFlash() as $flash) {
    App\Core\Session::flash($flash['type'] === 'success' ? 'succes' : 'erreur', $flash['message']);
}

$badges = ['brouillon' => 'badge--attente', 'publie' => 'badge--succes', 'annule' => 'badge--danger'];
$noms = ['brouillon' => 'Brouillon', 'publie' => 'Publié', 'annule' => 'Annulé'];

$this->render('organisateur/mes-evenements', [
    'titre'      => "Mes événements",
    'pageActive' => 'mes-evenements',
    'classePage' => 'page-organisateur',
] + compact('evenements', 'badges', 'noms'));
