<?php
require_once __DIR__ . '/admin_garde.php';
require_once __DIR__ . '/admin_repo.php';
exiger_admin();

$id = (int) ($_GET['id'] ?? 0);
$evenement = admin_evenement_pour_inscrits($id);
if (!$evenement) {
    admin_erreur(404);
}
$inscrits = admin_inscrits_evenement($id);

$groupes = ['confirmee' => 'Confirmés', 'attente' => 'Liste d\'attente', 'annulee' => 'Annulés'];

$titre = 'Inscrits';
require __DIR__ . '/entet.php';
?>
<main class="container">
    <h1>Inscrits : <?= admin_e($evenement['titre']) ?></h1>
    <?php admin_afficher_flash(); admin_menu(); ?>
    <p>
        <?= admin_e(admin_date($evenement['date_debut'])) ?> · <?= admin_e($evenement['lieu']) ?>
        · <?= admin_e($evenement['categorie']) ?> · Organisateur : <?= admin_e($evenement['organisateur']) ?>
        · Statut : <?= admin_e($evenement['statut']) ?> · <?= (int) $evenement['nb_places'] ?> places
    </p>

    <?php foreach ($groupes as $statut => $libelle):
        $liste = array_filter($inscrits, fn($i) => $i['statut'] === $statut); ?>
        <h2><?= $libelle ?> (<?= count($liste) ?>)</h2>
        <?php if (!$liste): ?>
            <p>Aucune inscription.</p>
        <?php else: ?>
        <table>
            <thead><tr><th>#</th><th>Nom</th><th>Email</th><th>Inscrit le</th></tr></thead>
            <tbody>
            <?php $n = 0; foreach ($liste as $i): $n++; ?>
                <tr>
                    <td><?= $n ?></td>
                    <td><?= admin_e($i['prenom'] . ' ' . $i['nom']) ?></td>
                    <td><?= admin_e($i['email']) ?></td>
                    <td><?= admin_e(admin_date($i['date_inscription'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    <?php endforeach; ?>
</main>
<?php require __DIR__ . '/pied.php'; ?>
