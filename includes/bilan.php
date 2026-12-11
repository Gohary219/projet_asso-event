<?php
// Page « Bilan »
// Code de Francia Mpemba, complété par Enayatullah Gohary
require_once __DIR__ . '/admin_garde.php';
require_once __DIR__ . '/admin_repo.php';
exiger_admin();

$recettes = admin_recettes_evenements_passes();
$taux = admin_taux_remplissage_categories();

// Ajouté : les totaux, et on cache les catégories sans événement publié
$totalRecette = array_sum(array_column($recettes, 'recette'));
$totalInscrits = array_sum(array_column($recettes, 'nb_confirmes'));
$taux = array_filter($taux, fn($t) => $t['places'] > 0);

$titre = 'Bilan';
// Complété : entet.php et pied.php sont ajoutés par le site sur toutes les pages
?>
<?php // Ajouté : le design du site (classes CSS) ?>
<section class="conteneur page-entete">
    <p class="surtitre" data-reveal>Administration</p>
    <h1 class="titre-page" data-titre-anime>Le <em>bilan</em> de l'asso</h1>
    <p class="intro" data-reveal>Recettes des événements terminés et remplissage des événements publiés, par catégorie.</p>
</section>

<div class="conteneur">
    <?php admin_afficher_flash(); admin_menu(); ?>

    <?php // Ajouté : les 3 chiffres ?>
    <div class="tuiles">
        <div class="tuile tuile--accent" data-reveal style="--delai: 0">
            <span class="tuile__icone"><?= icone('graphique') ?></span>
            <p class="tuile__libelle">Recette totale</p>
            <p class="tuile__valeur" data-compteur="<?= e($totalRecette) ?>" data-decimales="2" data-suffixe=" €"><?= admin_e(admin_argent($totalRecette)) ?></p>
        </div>
        <div class="tuile" data-reveal style="--delai: 1">
            <span class="tuile__icone"><?= icone('calendrier') ?></span>
            <p class="tuile__libelle">Événements terminés</p>
            <p class="tuile__valeur" data-compteur="<?= count($recettes) ?>"><?= count($recettes) ?></p>
        </div>
        <div class="tuile" data-reveal style="--delai: 2">
            <span class="tuile__icone"><?= icone('utilisateurs') ?></span>
            <p class="tuile__libelle">Participants confirmés</p>
            <p class="tuile__valeur" data-compteur="<?= e($totalInscrits) ?>"><?= e($totalInscrits) ?></p>
        </div>
    </div>

    <div class="bilan">
    <section class="panneau" data-reveal>
    <div class="panneau__entete"><h2 class="panneau__titre">Recette des événements publiés passés</h2></div>
    <?php if (!$recettes): ?>
        <p class="tableau__vide">Aucun événement publié passé.</p>
    <?php else: ?>
    <div class="tableau-conteneur">
    <table class="tableau">
        <thead><tr><th>Événement</th><th>Date</th><th class="nombre">Prix</th><th class="nombre">Confirmés</th><th class="nombre">Recette</th></tr></thead>
        <tbody>
        <?php foreach ($recettes as $r): ?>
            <tr>
                <td><?= admin_e($r['titre']) ?></td>
                <td><?= admin_e(admin_date($r['date_debut'])) ?></td>
                <td class="nombre"><?= (float) $r['prix'] == 0 ? 'Gratuit' : admin_e(admin_argent($r['prix'])) ?></td>
                <td class="nombre"><?= (int) $r['nb_confirmes'] ?></td>
                <td class="nombre"><strong><?= admin_e(admin_argent($r['recette'])) ?></strong></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <?php // Ajouté : la ligne du total ?>
        <tfoot><tr><th colspan="3">Total</th><td class="nombre"><?= e($totalInscrits) ?></td><td class="nombre"><?= admin_e(admin_argent($totalRecette)) ?></td></tr></tfoot>
    </table>
    </div>
    <?php endif; ?>
    </section>

    <section class="panneau" data-reveal>
    <div class="panneau__entete"><h2 class="panneau__titre">Taux de remplissage par catégorie</h2></div>
    <?php // Complété : le tableau devient des jauges ?>
    <ul class="jauges">
        <?php foreach ($taux as $t): ?>
            <li class="jauge" data-reveal>
                <div class="jauge__entete">
                <span class="jauge__nom"><?= admin_e($t['nom']) ?></span>
                <strong class="jauge__valeur"><?= admin_e(number_format((float) $t['taux'], 1, ',', ' ')) ?> %</strong>
                </div>
                <div class="jauge__piste" role="progressbar" aria-label="Taux de remplissage : <?= admin_e($t['nom']) ?>"
                     aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (float) $t['taux'] ?>">
                    <span class="jauge__barre" style="--valeur: <?= min(100, (float) $t['taux']) ?>%"></span>
                </div>
                <p class="jauge__detail">
                <?= (int) $t['confirmes'] ?> inscriptions confirmées sur
                <?= (int) $t['places'] ?> places proposées
                </p>
            </li>
        <?php endforeach; ?>
    </ul>
    </section>
    </div>
</div>
