<?php
// Contrôleur : liste des inscrits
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

$inscrits = listerInscritsEvenement($pdo, $id_evenement);
foreach (consommerFlash() as $flash) {
    App\Core\Session::flash($flash['type'] === 'success' ? 'succes' : 'erreur', $flash['message']);
}

// Ajouté : combien de personnes par statut, et la première en attente
$compteurs = array_count_values(array_column($inscrits, 'statut_inscription'));
$nbConfirmes = $compteurs['confirmee'] ?? 0;
$attente = array_filter($inscrits, fn($i) => $i['statut_inscription'] === 'liste_attente');
$premier = reset($attente);

$this->render('organisateur/inscrits', [
    'titre'      => "Inscrits",
    'pageActive' => 'mes-evenements',
    'classePage' => 'page-organisateur',
] + compact('evenement', 'inscrits', 'compteurs', 'nbConfirmes', 'attente', 'premier'));
