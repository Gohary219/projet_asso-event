<?php
/** @var string $prenom */
/** @var array  $inscriptions  lignes de la requête 4 */
/** @var int    $nbConfirmees */
/** @var int    $nbAttente */
?>
<section class="conteneur page-entete">
    <p class="surtitre" data-reveal>Mon espace</p>
    <h1 class="titre-page" data-titre-anime>Mes <em>billets</em></h1>
    <p class="intro" data-reveal>
        Vos prochains événements, <?= e($prenom) ?>. Les inscriptions annulées et les événements passés n'apparaissent pas.
    </p>
</section>

<div class="conteneur">
    <?php if (count($inscriptions) === 0): ?>
        <div class="vide" data-reveal>
            <span class="vide__icone"><?= icone('billet') ?></span>
            <h2>Aucune inscription à venir</h2>
            <p>Parcourez l'agenda et réservez votre place pour le prochain événement !</p>
            <a class="bouton bouton--principal" href="<?= e(url('/#agenda')) ?>" data-magnetique>
                Découvrir l'agenda
            </a>
        </div>
    <?php else: ?>
        <div class="tuiles">
            <div class="tuile" data-reveal style="--delai: 0">
                <span class="tuile__icone"><?= icone('calendrier') ?></span>
                <p class="tuile__libelle">Événements à venir</p>
                <p class="tuile__valeur" data-compteur="<?= e(count($inscriptions)) ?>"><?= e(count($inscriptions)) ?></p>
            </div>
            <div class="tuile" data-reveal style="--delai: 1">
                <span class="tuile__icone"><?= icone('coche') ?></span>
                <p class="tuile__libelle">Confirmées</p>
                <p class="tuile__valeur" data-compteur="<?= e($nbConfirmees) ?>"><?= e($nbConfirmees) ?></p>
            </div>
            <div class="tuile" data-reveal style="--delai: 2">
                <span class="tuile__icone"><?= icone('sablier') ?></span>
                <p class="tuile__libelle">En liste d'attente</p>
                <p class="tuile__valeur" data-compteur="<?= e($nbAttente) ?>"><?= e($nbAttente) ?></p>
            </div>
        </div>

        <ol class="billets">
            <?php foreach ($inscriptions as $rang => $inscription):
                $date = morceaux_date($inscription['date_debut']);
            ?>
                <li class="ticket" data-reveal style="--delai: <?= e($rang % 4) ?>">
                    <div class="ticket__date" aria-hidden="true">
                        <span><?= e(mb_substr($date['jourSemaine'], 0, 3)) ?>.</span>
                        <strong><?= e($date['jour']) ?></strong>
                        <span><?= e($date['mois']) ?></span>
                    </div>

                    <div class="ticket__corps">
                        <h2 class="ticket__titre">
                            <a class="ticket__lien" href="<?= e(url('/evenement/' . $inscription['id_evenement'])) ?>">
                                <?= e($inscription['titre']) ?>
                            </a>
                        </h2>
                        <p class="ticket__infos">
                            <span><?= icone('horloge') ?><?= e(format_date($inscription['date_debut'])) ?></span>
                            <span><?= icone('lieu') ?><?= e($inscription['lieu']) ?> (<?= e($inscription['ville']) ?>)</span>
                        </p>
                        <p class="ticket__meta">Inscrit(e) le <?= e(format_date_courte($inscription['date_inscription'])) ?></p>
                    </div>

                    <div class="ticket__talon">
                        <span class="badge <?= e(classe_statut($inscription['statut_inscription'])) ?>">
                            <?= e(libelle_statut($inscription['statut_inscription'])) ?>
                        </span>
                        <?= icone('fleche-droite', 'icone ticket__fleche') ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</div>
