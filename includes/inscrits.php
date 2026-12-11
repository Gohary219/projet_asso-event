<?php
// Page « Inscrits » vue par l'administrateur
// Auteur : Francia Mpemba
// Complété par : Enayatullah Gohary
//
// Ce qui va  : les inscrits de tous les événements, en 3 groupes
// Complété   : design du site
// Son code d'origine est gardé en bas de ce fichier

require_once __DIR__ . '/admin_garde.php';
require_once __DIR__ . '/admin_repo.php';
exiger_admin(); // Code de Francia : réservé aux administrateurs

// Francia : $id = (int) ($_GET['id'] ?? 0);
// Complété : l'adresse est /evenement/5/inscrits, le site donne $id_evenement
$id = $id_evenement;
$evenement = admin_evenement_pour_inscrits($id);
if (!$evenement) {
    admin_erreur(404);
}
$inscrits = admin_inscrits_evenement($id);

// Corrigé : « attente » s'écrit « liste_attente » dans notre base
$groupes = ['confirmee' => 'Confirmés', 'liste_attente' => 'Liste d\'attente', 'annulee' => 'Annulés'];

$titre = 'Inscrits – ' . $evenement['titre'];

// Francia : require entet.php (en haut) et pied.php (en bas)
// Complété : le site ajoute déjà son en-tête et son pied de page
?>
<section class="conteneur page-entete">
    <p class="surtitre">Administration</p>
    <h1 class="titre-page"><?= admin_e($evenement['titre']) ?></h1>
</section>

<div class="conteneur">
    <?php admin_menu(''); // '' : pas un onglet du menu ?>

    <p class="intro" style="margin-bottom: 2rem">
        <?= admin_e(admin_date($evenement['date_debut'])) ?> · <?= admin_e($evenement['lieu']) ?>
        · <?= admin_e($evenement['categorie']) ?> · Organisateur : <?= admin_e($evenement['organisateur']) ?>
        · <?= (int) $evenement['nb_places'] ?> places
    </p>

    <?php foreach ($groupes as $statut => $libelle):
        $liste = array_filter($inscrits, fn($i) => $i['statut'] === $statut); ?>
        <section class="panneau">
            <div class="panneau__entete">
                <h2 class="panneau__titre"><?= $libelle ?> <span class="pastille"><?= count($liste) ?></span></h2>
            </div>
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

<?php
// ---------------------------------------------------------------
// CODE D'ORIGINE DE FRANCIA : gardé pour montrer son travail
// return = le site s'arrête ici, la suite ne s'exécute pas
// ---------------------------------------------------------------
return;
?>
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

