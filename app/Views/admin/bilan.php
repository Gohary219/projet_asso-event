<?php
/** @var array $recettes       lignes de la requête 7 */
/** @var array $taux           lignes de la requête 8 */
/** @var float $totalRecette */
/** @var int   $totalInscrits */
?>
<section class="conteneur page-entete">
    <p class="surtitre" data-reveal>Administration</p>
    <h1 class="titre-page" data-titre-anime>Le <em>bilan</em> de l'asso</h1>
    <p class="intro" data-reveal>Recettes des événements terminés et remplissage des événements publiés, par catégorie.</p>
</section>

<div class="conteneur">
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
                                <td class="nombre"><?= e($ligne['nb_confirmees']) ?></td>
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
                        $valeur = (float) $ligne['taux_remplissage'];
                    ?>
                        <li class="jauge" data-reveal style="--delai: <?= e($rang) ?>">
                            <div class="jauge__entete">
                                <span class="jauge__nom"><?= e($ligne['categorie']) ?></span>
                                <strong class="jauge__valeur"><?= e(number_format($valeur, 1, ',', ' ')) ?> %</strong>
                            </div>
                            <div class="jauge__piste" role="progressbar"
                                 aria-label="Taux de remplissage : <?= e($ligne['categorie']) ?>"
                                 aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= e($valeur) ?>">
                                <span class="jauge__barre" style="--valeur: <?= e(min(100, $valeur)) ?>%"></span>
                            </div>
                            <p class="jauge__detail">
                                <?= e($ligne['inscriptions_confirmees']) ?> inscriptions confirmées
                                sur <?= e($ligne['places_proposees']) ?> places proposées
                            </p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>
</div>
