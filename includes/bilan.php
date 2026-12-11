<?php
// Page « Bilan »
// Auteur : Francia Mpemba
// Complété par : Enayatullah Gohary
//
// Ce qui va  : les recettes et le taux de remplissage par catégorie
// Complété   : design du site, totaux, jauges
// Son code d'origine est gardé en bas de ce fichier

require_once __DIR__ . '/admin_garde.php';
require_once __DIR__ . '/admin_repo.php';
exiger_admin(); // Code de Francia : réservé aux administrateurs

// Code de Francia : les deux calculs du bilan
$recettes = admin_recettes_evenements_passes();
$taux = admin_taux_remplissage_categories();

// Ajouté : on cache les catégories sans événement publié
$taux = array_filter($taux, fn($t) => $t['places'] > 0);

// Ajouté : les totaux, affichés en haut de la page
$totalRecette  = array_sum(array_column($recettes, 'recette'));
$totalInscrits = array_sum(array_column($recettes, 'nb_confirmes'));
?>
<section class="conteneur page-entete">
    <p class="surtitre" data-reveal>Administration</p>
    <h1 class="titre-page" data-titre-anime>Le <em>bilan</em> de l'asso</h1>
    <p class="intro" data-reveal>Recettes des événements terminés et remplissage des événements publiés, par catégorie.</p>
</section>

<div class="conteneur">
    <?php admin_menu('/bilan'); ?>

    <div class="tuiles">
        <div class="tuile tuile--accent" data-reveal style="--delai: 0">
            <span class="tuile__icone"><?= icone('graphique') ?></span>
            <p class="tuile__libelle">Recette totale</p>
            <p class="tuile__valeur" data-compteur="<?= e($totalRecette) ?>" data-decimales="2" data-suffixe=" €"><?= e(format_euros($totalRecette)) ?></p>
        </div>
        <div class="tuile" data-reveal style="--delai: 1">
            <span class="tuile__icone"><?= icone('calendrier') ?></span>
            <p class="tuile__libelle">Événements terminés</p>
            <p class="tuile__valeur" data-compteur="<?= e(count($recettes)) ?>"><?= e(count($recettes)) ?></p>
        </div>
        <div class="tuile" data-reveal style="--delai: 2">
            <span class="tuile__icone"><?= icone('utilisateurs') ?></span>
            <p class="tuile__libelle">Participants confirmés</p>
            <p class="tuile__valeur" data-compteur="<?= e($totalInscrits) ?>"><?= e($totalInscrits) ?></p>
        </div>
    </div>

    <div class="bilan">
        <section class="panneau" data-reveal aria-labelledby="titre-recettes">
            <div class="panneau__entete">
                <h2 class="panneau__titre" id="titre-recettes">Recette des événements passés</h2>
            </div>
            <div class="tableau-conteneur">
                <table class="tableau">
                    <caption class="sr-only">Recette de chaque événement terminé, de la plus élevée à la plus faible</caption>
                    <thead>
                        <tr>
                            <th scope="col">Événement</th>
                            <th scope="col">Date</th>
                            <th scope="col" class="nombre">Prix</th>
                            <th scope="col" class="nombre">Confirmés</th>
                            <th scope="col" class="nombre">Recette</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($recettes) === 0): ?>
                            <tr><td colspan="5" class="tableau__vide">Aucun événement terminé pour le moment.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($recettes as $ligne): ?>
                            <tr>
                                <td><strong><?= e($ligne['titre']) ?></strong></td>
                                <td><?= e(format_date_courte($ligne['date_debut'], false)) ?></td>
                                <td class="nombre"><?= e(format_prix($ligne['prix'])) ?></td>
                                <td class="nombre"><?= e($ligne['nb_confirmes']) ?></td>
                                <td class="nombre"><strong><?= e(format_euros($ligne['recette'])) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <?php if (count($recettes) > 0): ?>
                        <tfoot>
                            <tr>
                                <th scope="row" colspan="3">Total</th>
                                <td class="nombre"><?= e($totalInscrits) ?></td>
                                <td class="nombre"><?= e(format_euros($totalRecette)) ?></td>
                            </tr>
                        </tfoot>
                    <?php endif; ?>
                </table>
            </div>
        </section>

        <section class="panneau" data-reveal aria-labelledby="titre-taux">
            <div class="panneau__entete">
                <h2 class="panneau__titre" id="titre-taux">Taux de remplissage par catégorie</h2>
            </div>

            <?php if (count($taux) === 0): ?>
                <p class="tableau__vide">Aucun événement publié.</p>
            <?php else: ?>
                <ul class="jauges">
                    <?php foreach ($taux as $rang => $ligne):
                        $valeur = (float) $ligne['taux'];
                    ?>
                        <li class="jauge" data-reveal style="--delai: <?= e($rang) ?>">
                            <div class="jauge__entete">
                                <span class="jauge__nom"><?= e($ligne['nom']) ?></span>
                                <strong class="jauge__valeur"><?= e(number_format($valeur, 1, ',', ' ')) ?> %</strong>
                            </div>
                            <div class="jauge__piste" role="progressbar"
                                 aria-label="Taux de remplissage : <?= e($ligne['nom']) ?>"
                                 aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= e($valeur) ?>">
                                <span class="jauge__barre" style="--valeur: <?= e(min(100, $valeur)) ?>%"></span>
                            </div>
                            <p class="jauge__detail">
                                <?= e($ligne['confirmes']) ?> inscriptions confirmées
                                sur <?= e($ligne['places']) ?> places proposées
                            </p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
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

