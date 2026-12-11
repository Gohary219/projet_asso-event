<?php
/** @var array      $evenements */
/** @var array      $complets */
/** @var array      $categories */
/** @var int        $nbGratuits */
/** @var array|null $utilisateurConnecte */
?>

<section class="heros">
    <div class="heros__fond" aria-hidden="true">
        <span class="tache tache--1"></span>
        <span class="tache tache--2"></span>
        <span class="tache tache--3"></span>
    </div>

    <div class="conteneur heros__grille">
        <div>
            <p class="surtitre" data-reveal>Billetterie de l'association étudiante</p>

            <h1 class="heros__titre" data-titre-anime>
                Vivez l'année <em>autrement</em>.
            </h1>

            <p class="heros__intro" data-reveal style="--delai: 3">
                Soirées, tournois, conférences et sorties : choisissez votre prochain
                événement et réservez votre place en un clic.
            </p>

            <div class="heros__actions" data-reveal style="--delai: 4">
                <a class="bouton bouton--principal" href="#agenda" data-magnetique>
                    Découvrir l'agenda
                </a>
                <?php if ($utilisateurConnecte === null): ?>
                    <a class="bouton bouton--fantome" href="<?= e(url('/creer-compte')) ?>">Rejoindre l'asso</a>
                <?php else: ?>
                    <a class="bouton bouton--fantome" href="<?= e(url('/mes-inscriptions')) ?>">Mes inscriptions</a>
                <?php endif; ?>
            </div>

            <dl class="heros__chiffres" data-reveal style="--delai: 5">
                <div class="chiffre">
                    <dt>À venir</dt>
                    <dd data-compteur="<?= e(count($evenements)) ?>"><?= e(count($evenements)) ?></dd>
                </div>
                <div class="chiffre">
                    <dt><?= e(ucfirst(pluriel($nbGratuits, 'gratuit'))) ?></dt>
                    <dd data-compteur="<?= e($nbGratuits) ?>"><?= e($nbGratuits) ?></dd>
                </div>
                <div class="chiffre">
                    <dt><?= e(ucfirst(pluriel(count($complets), 'complet'))) ?></dt>
                    <dd data-compteur="<?= e(count($complets)) ?>"><?= e(count($complets)) ?></dd>
                </div>
            </dl>
        </div>

        <div class="heros__visuel" aria-hidden="true">
            <figure class="heros__photo heros__photo--1" data-parallaxe="-0.06">
                <img src="<?= e(asset('img/categories/soiree-1-800.jpg')) ?>" alt="" width="800" height="560" fetchpriority="high">
            </figure>
            <figure class="heros__photo heros__photo--2" data-parallaxe="0.08">
                <img src="<?= e(asset('img/categories/culture-1-800.jpg')) ?>" alt="" width="800" height="560">
            </figure>
            <figure class="heros__photo heros__photo--3" data-parallaxe="-0.12">
                <img src="<?= e(asset('img/categories/sport-3-800.jpg')) ?>" alt="" width="800" height="560">
            </figure>

            <div class="macaron">
                <svg viewBox="0 0 200 200" class="macaron__texte">
                    <defs><path id="cercle-macaron" d="M100,100 m-75,0 a75,75 0 1,1 150,0 a75,75 0 1,1 -150,0"/></defs>
                    <text><textPath href="#cercle-macaron">réservez votre place · places limitées · </textPath></text>
                </svg>
                <?= icone('billet', 'macaron__icone') ?>
            </div>
        </div>
    </div>
</section>

<div class="defilant" aria-hidden="true">
    <div class="defilant__piste">
        <?php for ($i = 0; $i < 2; $i++): /* doublé pour que la boucle soit continue */ ?>
            <span>Soirées</span><?= icone('eclat') ?>
            <span>Sport</span><?= icone('eclat') ?>
            <span>Culture</span><?= icone('eclat') ?>
            <span>Conférences</span><?= icone('eclat') ?>
            <span>Sorties</span><?= icone('eclat') ?>
        <?php endfor; ?>
    </div>
</div>

<?php if (count($complets) > 0): ?>
    <section class="conteneur complets" aria-labelledby="titre-complets" data-reveal>
        <div class="complets__entete">
            <span class="point-pulse" aria-hidden="true"></span>
            <div>
                <h2 id="titre-complets" class="complets__titre">Victimes de leur succès</h2>
                <p>Plus de place disponible : une nouvelle inscription vous place en liste d'attente, dans l'ordre d'arrivée.</p>
            </div>
        </div>
        <ul class="complets__liste">
            <?php foreach ($complets as $complet): ?>
                <li>
                    <a class="complets__lien" href="<?= e(url('/evenement/' . $complet['id_evenement'])) ?>">
                        <span class="complets__nom"><?= e($complet['titre']) ?></span>
                        <span class="complets__date"><?= e(format_date($complet['date_debut'], false)) ?></span>
                        <span class="complets__jauge"><?= e($complet['nb_confirmees']) ?>/<?= e($complet['nb_places']) ?> places</span>
                        <?= icone('fleche-droite') ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<section class="conteneur agenda" id="agenda" aria-labelledby="titre-agenda">
    <header class="section-entete">
        <div>
            <p class="surtitre" data-reveal>L'agenda</p>
            <h2 class="titre-section" id="titre-agenda" data-titre-anime>Les prochains <em>rendez-vous</em></h2>
        </div>
        <p class="section-entete__texte" data-reveal>Du plus proche au plus lointain. Filtrez par envie.</p>
    </header>

    <?php if (count($evenements) === 0): ?>
        <div class="vide" data-reveal>
            <span class="vide__icone"><?= icone('calendrier') ?></span>
            <h3>Aucun événement à venir</h3>
            <p>L'équipe prépare la suite : revenez bientôt !</p>
        </div>
    <?php else: ?>

        <div class="filtres" role="group" aria-label="Filtrer par catégorie" data-reveal>
            <button type="button" class="filtre" data-filtre="tous" aria-pressed="true">
                Tous <span class="filtre__nombre"><?= e(count($evenements)) ?></span>
            </button>
            <?php foreach ($categories as $categorie => $nb): ?>
                <button type="button" class="filtre" data-filtre="<?= e(slug($categorie)) ?>" aria-pressed="false">
                    <?= e($categorie) ?> <span class="filtre__nombre"><?= e($nb) ?></span>
                </button>
            <?php endforeach; ?>
        </div>

        <div class="grille-cartes" data-grille>
            <?php foreach ($evenements as $rang => $ev):
                $date = morceaux_date($ev['date_debut']);
                $lien = url('/evenement/' . $ev['id_evenement']);
            ?>
                <article class="carte" data-categorie="<?= e(slug($ev['categorie'])) ?>"
                         data-inclinaison data-reveal style="--delai: <?= e($rang % 3) ?>">
                    <div class="carte__media">
                        <img src="<?= e(photo_evenement($ev['categorie'], (int) $ev['id_evenement'])) ?>"
                             alt="" width="800" height="560" loading="lazy" decoding="async"
                             style="view-transition-name: photo-<?= e($ev['id_evenement']) ?>">
                        <span class="carte__categorie"><?= e($ev['categorie']) ?></span>
                        <span class="carte__date" aria-hidden="true">
                            <strong><?= e($date['jour']) ?></strong><?= e($date['mois']) ?>
                        </span>
                    </div>

                    <div class="carte__corps">
                        <h3 class="carte__titre">
                            <a class="carte__lien" href="<?= e($lien) ?>"><?= e($ev['titre']) ?></a>
                        </h3>
                        <ul class="carte__infos">
                            <li><?= icone('calendrier') ?><?= e(ucfirst($date['jourSemaine'])) ?> <?= e($date['jour']) ?> <?= e($date['mois']) ?> · <?= e($date['heure']) ?></li>
                            <li><?= icone('lieu') ?><?= e($ev['lieu']) ?></li>
                        </ul>
                        <div class="carte__pied">
                            <span class="carte__prix"><?= e(format_prix($ev['prix'])) ?></span>
                            <?php if ($ev['est_complet']): ?>
                                <span class="badge badge--complet">Complet</span>
                            <?php else: ?>
                                <span class="badge badge--succes">
                                    <?= e($ev['places_restantes']) ?> <?= e(pluriel($ev['places_restantes'], 'place')) ?>
                                    <?= e(pluriel($ev['places_restantes'], 'restante')) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <span class="carte__reflet" aria-hidden="true"></span>
                </article>
            <?php endforeach; ?>
        </div>

        <p class="filtres__vide" data-filtres-vide hidden>Aucun événement dans cette catégorie pour le moment.</p>
    <?php endif; ?>
</section>
