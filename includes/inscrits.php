<?php
// Page « Inscrits » vue par l'administrateur
// Code de Francia Mpemba, complété par Enayatullah Gohary
require_once __DIR__ . '/admin_garde.php';
require_once __DIR__ . '/admin_repo.php';
exiger_admin();

$id = (int) ($_GET['id'] ?? 0);
$evenement = admin_evenement_pour_inscrits($id);
if (!$evenement) {
    admin_erreur(404);
}
$inscrits = admin_inscrits_evenement($id);

// Corrigé : « attente » s'écrit « liste_attente » dans notre base
$groupes = ['confirmee' => 'Confirmés', 'liste_attente' => 'Liste d\'attente', 'annulee' => 'Annulés'];

$titre = 'Inscrits';
// Complété : entet.php et pied.php sont ajoutés par le site sur toutes les pages
?>
<?php // Ajouté : le design du site (classes CSS) ?>
<section class="conteneur page-entete">
    <p class="surtitre">Inscrits</p>
    <h1 class="titre-page"><?= admin_e($evenement['titre']) ?></h1>
</section>

<div class="conteneur">
    <?php admin_afficher_flash(); admin_menu(); ?>
    <p class="intro" style="margin-bottom: 2rem">
        <?= admin_e(admin_date($evenement['date_debut'])) ?> · <?= admin_e($evenement['lieu']) ?>
        · <?= admin_e($evenement['categorie']) ?> · Organisateur : <?= admin_e($evenement['organisateur']) ?>
        · Statut : <?= admin_e($evenement['statut']) ?> · <?= (int) $evenement['nb_places'] ?> places
    </p>

    <?php foreach ($groupes as $statut => $libelle):
        $liste = array_filter($inscrits, fn($i) => $i['statut'] === $statut); ?>
        <section class="panneau">
        <div class="panneau__entete"><h2 class="panneau__titre"><?= $libelle ?> <span class="pastille"><?= count($liste) ?></span></h2></div>
        <?php if (!$liste): ?>
            <p class="tableau__vide">Aucune inscription.</p>
        <?php else: ?>
        <div class="tableau-conteneur">
        <table class="tableau">
            <thead><tr><th class="nombre">N°</th><th>Nom</th><th>Email</th><th>Inscrit le</th></tr></thead>
            <tbody>
            <?php $n = 0; foreach ($liste as $i): $n++; ?>
                <tr>
                    <td class="nombre"><?= $n ?></td>
                    <td><?= admin_e($i['prenom'] . ' ' . $i['nom']) ?></td>
                    <td><?= admin_e($i['email']) ?></td>
                    <td><?= admin_e(admin_date($i['date_inscription'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
