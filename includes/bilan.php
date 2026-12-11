<?php
require_once __DIR__ . '/admin_garde.php';
require_once __DIR__ . '/admin_repo.php';
exiger_admin();

$recettes = admin_recettes_evenements_passes();
$taux = admin_taux_remplissage_categories();

$titre = 'Bilan';
require __DIR__ . '/entet.php';
?>
<main class="container">
    <h1>Bilan</h1>
    <?php admin_afficher_flash(); admin_menu(); ?>

    <h2>Recette des événements publiés passés</h2>
    <?php if (!$recettes): ?>
        <p>Aucun événement publié passé.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Événement</th><th>Date</th><th>Prix</th><th>Confirmés</th><th>Recette</th></tr></thead>
        <tbody>
        <?php foreach ($recettes as $r): ?>
            <tr>
                <td><?= admin_e($r['titre']) ?></td>
                <td><?= admin_e(admin_date($r['date_debut'])) ?></td>
                <td><?= (float) $r['prix'] == 0 ? 'Gratuit' : admin_e(admin_argent($r['prix'])) ?></td>
                <td><?= (int) $r['nb_confirmes'] ?></td>
                <td><strong><?= admin_e(admin_argent($r['recette'])) ?></strong></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <h2>Taux de remplissage par catégorie</h2>
    <table>
        <thead><tr><th>Catégorie</th><th>Inscrits confirmés</th><th>Places proposées</th><th>Taux</th></tr></thead>
        <tbody>
        <?php foreach ($taux as $t): ?>
            <tr>
                <td><?= admin_e($t['nom']) ?></td>
                <td><?= (int) $t['confirmes'] ?></td>
                <td><?= (int) $t['places'] ?></td>
                <td><?= admin_e(number_format((float) $t['taux'], 1, ',', ' ')) ?> %</td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</main>
<?php require __DIR__ . '/pied.php'; ?>
