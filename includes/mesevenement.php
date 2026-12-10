<?php 
if(session_status() !== PHP_SESSION_ACTIVE ) {
session_start()
 ;}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/espaceorganisateur.php';
$utilisateur = $_SESSION['utilisateur'] ?? null;
if(!$utilisateur || $utilisateur['role'] ?? null !== 'organisateur'){
    http_response_code(403);
    echo '<h1>403 - accès interdit</h1>'; 
    exit;
    } 
$organisateurid = (int) $utilisateur['id']; ?>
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

$organisateur_id = (int) $utilisateur['id_utilisateur'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id_evenement = filter_input(INPUT_POST, 'id_evenement', FILTER_VALIDATE_INT) ?: 0;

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

    if ($action === 'publier') {
        if (publierEvenement($pdo, $id_evenement)) {
            ajouterFlash('success', 'L\'événement a été publié.');
        } else {
            ajouterFlash('error', 'Impossible de publier l\'événement.');
        }
    } elseif ($action === 'annuler') {
        if (annulerEvenementEtInscriptions($pdo, $id_evenement)) {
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

    header('Location: mes-evenements.php');
    exit;
}

$evenements = listerEvenementsOrganisateur($pdo, $organisateur_id);
$flashes = consommerFlash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes événements - Asso'Event</title>
</head>
<body>
    <h1>Mes événements</h1>
    <p><a href="creer-evenement.php">Créer un événement</a></p>

    <?php if (!empty($flashes)): ?>
        <div class="messages-flash">
            <?php foreach ($flashes as $flash): ?>
                <p class="flash-<?= $flash['type'] ?>">
                    <?= $flash['message'] ?>
                </p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($evenements)): ?>
        <p>Vous n'avez créé aucun événement pour le moment.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Début</th>
                    <th>Fin</th>
                    <th>Statut</th>
                    <th>Confirmés</th>
                    <th>En attente</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($evenements as $evt): ?>
                    <?php $statut = $evt['statut'] ?? ''; ?>
                    <tr>
                        <td><?= $evt['titre'] ?? '' ?></td>
                        <td><?= $evt['date_debut'] ?? '' ?></td>
                        <td><?= $evt['date_fin'] ?? '' ?></td>
                        <td><?= $statut ?></td>
                        <td><?= (int) ($evt['nb_confirmes'] ?? 0) ?></td>
                        <td><?= (int) ($evt['nb_attente'] ?? 0) ?></td>
                        <td>
                            <a href="modifier-evenement.php?id=<?= (int) $evt['id_evenement'] ?>">Modifier</a>
                            <a href="inscrits.php?id=<?= (int) $evt['id_evenement'] ?>">Liste des inscrits</a>

                            <?php if ($statut === 'brouillon'): ?>
                                <form method="post" action="mes-evenements.php" style="display:inline;">
                                    <input type="hidden" name="id_evenement" value="<?= (int) $evt['id_evenement'] ?>">
                                    <input type="hidden" name="action" value="publier">
                                    <button type="submit">Publier</button>
                                </form>

                                <form method="post" action="mes-evenements.php" style="display:inline;">
                                    <input type="hidden" name="id_evenement" value="<?= (int) $evt['id_evenement'] ?>">
                                    <input type="hidden" name="action" value="supprimer">
                                    <button type="submit">Supprimer</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($statut !== 'annule'): ?>
                                <form method="post" action="mes-evenements.php" style="display:inline;">
                                    <input type="hidden" name="id_evenement" value="<?= (int) $evt['id_evenement'] ?>">
                                    <input type="hidden" name="action" value="annuler">
                                    <button type="submit">Annuler</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
