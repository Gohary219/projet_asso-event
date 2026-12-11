<?php
// Page « Contrôle des mineurs »
// Code de Francia Mpemba, complété par Enayatullah Gohary
require_once __DIR__ . '/admin_garde.php';
require_once __DIR__ . '/admin_repo.php';
exiger_admin();

$lignes = admin_controle_mineurs();

$titre = 'Contrôle';
// Complété : entet.php et pied.php sont ajoutés par le site sur toutes les pages
?>
<?php // Ajouté : le design du site (classes CSS) ?>
<section class="conteneur page-entete">
    <p class="surtitre" data-reveal>Administration</p>
    <h1 class="titre-page" data-titre-anime>Contrôle des <em>mineurs</em></h1>
    <p class="intro" data-reveal>Inscriptions non annulées de personnes mineures à la date de l'événement, sur des événements réservés aux majeurs.</p>
</section>

<div class="conteneur">
    <?php admin_afficher_flash(); admin_menu(); ?>
    <?php if (!$lignes): ?>
        <div class="vide vide--succes" data-reveal>
            <span class="vide__icone"><?= icone('bouclier') ?></span>
            <h2>Aucune anomalie.</h2>
        </div>
    <?php else: ?>
    <section class="panneau"><div class="tableau-conteneur">
    <table class="tableau">
        <thead><tr><th>Personne</th><th>Naissance</th><th>Événement</th><th>Date</th><th>Âge ce jour-là</th><th>Statut</th></tr></thead>
        <tbody>
        <?php foreach ($lignes as $l): ?>
            <tr>
                <td><?= admin_e($l['prenom'] . ' ' . $l['nom']) ?></td>
                <td><?= admin_e((new DateTime($l['date_naissance']))->format('d/m/Y')) ?></td>
                <td><?= admin_e($l['titre']) ?></td>
                <td><?= admin_e(admin_date($l['date_debut'])) ?></td>
                <td><?= (int) $l['age_evenement'] ?> ans</td>
                <td><?= $l['statut'] === 'liste_attente' ? 'Liste d\'attente' : 'Confirmée' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div></section>
    <?php endif; ?>
</div>
