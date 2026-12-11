<?php
require_once __DIR__ . '/admin_garde.php';
require_once __DIR__ . '/admin_repo.php';
exiger_admin();

$lignes = admin_controle_mineurs();

$titre = 'Contrôle';
require __DIR__ . '/entet.php';
?>
<main class="container">
    <h1>Contrôle des mineurs</h1>
    <?php admin_afficher_flash(); admin_menu(); ?>
    <p>Inscriptions non annulées de personnes mineures à la date de l'événement, sur des événements réservés aux majeurs.</p>
    <?php if (!$lignes): ?>
        <p>Aucune anomalie.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Personne</th><th>Naissance</th><th>Événement</th><th>Date</th><th>Âge ce jour-là</th><th>Statut</th></tr></thead>
        <tbody>
        <?php foreach ($lignes as $l): ?>
            <tr>
                <td><?= admin_e($l['prenom'] . ' ' . $l['nom']) ?></td>
                <td><?= admin_e((new DateTime($l['date_naissance']))->format('d/m/Y')) ?></td>
                <td><?= admin_e($l['titre']) ?></td>
                <td><?= admin_e(admin_date($l['date_debut'])) ?></td>
                <td><?= (int) $l['age_evenement'] ?> ans</td>
                <td><?= $l['statut'] === 'attente' ? 'Liste d\'attente' : 'Confirmée' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/pied.php'; ?>
