<?php 
if(session_status() !== PHP_SESSION_ACTIVE ) {
session_start()
 ;}

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/espaceorganisateur.php';
$utilisateur = $_SESSION['utilisateur'] ?? null;
if (!$utilisateur || ($utilisateur['role'] ?? '') !== 'organisateur') {
    http_response_code(403);
    echo '<h1>403 - Accès interdit</h1>';
    exit;}
$organisateur_id = (int) $utilisateur['id'];
$id_evenement = filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT) ?: 0;
if($id_evenement <= 0){
    http_response_code(404);
    echo  '<h1>404 - évènement introuvable</h1>';
    exit;
}
$evenement = evenementparid($pdo,$id_evenement);
if(!$evenement){
    http_response_code(404);
    echo '<h1>404 - évènement introuvable</h1>';
    exit; 
    }
if((int)$evenement['organisateur_id'] !== $organisateur_id){
     http_response_code(403);
    echo '<h1>403 - l\'évenment appartient a un autre organisateur</h1>'; 
    exit;
}?>
<?php $flashes = consommerFlash(); ?>
<?php if (!empty($flashes)): ?>
    <div class="messages-flash">
        <?php foreach ($flashes as $flash): ?>
            <p class="flash-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/espaceorganisateur.php';

$utilisateur = $_SESSION['utilisateur'] ?? null;

if (!$utilisateur || ($utilisateur['role'] ?? '') !== 'organisateur') {
    http_response_code(403);
    echo '<h1>403 - Accès interdit</h1>';
    exit;
}

$organisateur_id = (int) ($utilisateur['id_utilisateur'] ?? $utilisateur['id'] ?? 0);
$id_evenement = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

if ($id_evenement <= 0) {
    http_response_code(404);
    echo '<h1>404 - Événement introuvable</h1>';
    exit;
}

$evenement = evenementparid($pdo, $id_evenement);

if (!$evenement) {
    http_response_code(404);
    echo '<h1>404 - Événement introuvable</h1>';
    exit;
}

if ((int) $evenement['id_utilisateur'] !== $organisateur_id) {
    http_response_code(403);
    echo '<h1>403 - Accès interdit</h1>';
    exit;
}

$inscrits = listerInscritsEvenement($pdo, $id_evenement);
$flashes = consommerFlash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des inscrits - Asso'Event</title>
</head>
<body>
    <h1>Inscrits : <?= $evenement['titre'] ?? '' ?></h1>
    <p><a href="mes-evenements.php">Retour à mes événements</a></p>

    <?php if (!empty($flashes)): ?>
        <div class="messages-flash">
            <?php foreach ($flashes as $flash): ?>
                <p class="flash-<?= $flash['type'] ?>">
                    <?= $flash['message'] ?>
                </p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p>
        Début : <?= $evenement['date_debut'] ?? '' ?> —
        Fin : <?= $evenement['date_fin'] ?? '' ?> —
        Statut : <?= $evenement['statut'] ?? '' ?> —
        Places prévues : <?= (int) ($evenement['nb_places'] ?? 0) ?>
    </p>

    <?php if (empty($inscrits)): ?>
        <p>Aucun inscrit pour cet événement pour le moment.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Prénom</th>
                    <th>Email</th>
                    <th>Date d'inscription</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inscrits as $inscrit): ?>
                    <tr>
                        <td><?= $inscrit['nom'] ?? '' ?></td>
                        <td><?= $inscrit['prenom'] ?? '' ?></td>
                        <td><?= $inscrit['email'] ?? '' ?></td>
                        <td><?= $inscrit['date_inscription'] ?? '' ?></td>
                        <td><?= $inscrit['statut_inscription'] ?? '' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>