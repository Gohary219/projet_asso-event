<?php
/** @var array      $evenement           ligne de la requête 2 */
/** @var bool       $estAnnule */
/** @var bool       $estPasse */
/** @var bool       $inscriptionOuverte  publié et à venir (RG26) */
/** @var bool       $peutGerer           organisateur de l'événement ou admin */
/** @var array|null $utilisateurConnecte */
/** @var string     $csrf */

$id = (int) $evenement['id_evenement'];
?>
<article>

    <header class="banniere">
        <div class="banniere__media" data-parallaxe="0.25">
            <img src="<?= e(photo_evenement($evenement['categorie'], $id, true)) ?>"
                 alt="" width="1800" height="1200" fetchpriority="high"
                 style="view-transition-name: photo-<?= e($id) ?>">
        </div>
        <div class="banniere__voile" aria-hidden="true"></div>

        <div class="conteneur banniere__contenu">
            <a class="retour" href="<?= e(url('/#agenda')) ?>">
                <?= icone('fleche-gauche') ?> Retour à l'agenda
            </a>

            <div class="banniere__badges">
                <span class="badge badge--verre"><?= e($evenement['categorie']) ?></span>
                <?php if ((int) $evenement['reserve_majeurs'] === 1): ?>
                    <span class="badge badge--verre">Réservé aux 18 ans et plus</span>
                <?php endif; ?>
                <?php if ($estAnnule): ?>
                    <span class="badge badge--danger">Annulé</span>
                <?php elseif ($estPasse): ?>
                    <span class="badge badge--neutre">Terminé</span>
                <?php endif; ?>
            </div>

            <h1 class="banniere__titre" data-titre-anime><?= e($evenement['titre']) ?></h1>

            <p class="banniere__meta">
                <span><?= icone('calendrier') ?><?= e(format_date($evenement['date_debut'])) ?></span>
                <span><?= icone('lieu') ?><?= e($evenement['lieu']) ?>, <?= e($evenement['ville']) ?></span>
            </p>
        </div>
    </header>

    <div class="conteneur fiche">
        <div class="fiche__principal">

            <?php if ($estAnnule): ?>
                <div class="alerte alerte--erreur" role="alert" data-reveal>
                    <?= icone('alerte') ?>
                    <p>Cet événement a été annulé : les inscriptions sont closes et toutes les inscriptions ont été annulées.</p>
                </div>
            <?php endif; ?>

            <section data-reveal>
                <p class="surtitre">L'événement</p>
                <h2 class="fiche__titre">Présentation</h2>
                <p class="fiche__description"><?= e($evenement['description']) ?></p>
            </section>

            <section data-reveal>
                <p class="surtitre">L'équipe</p>
                <h2 class="fiche__titre">Organisation</h2>
                <div class="personne">
                    <span class="avatar avatar--grand" aria-hidden="true">
                        <?= e(initiales($evenement['organisateur_prenom'], $evenement['organisateur_nom'])) ?>
                    </span>
                    <div>
                        <p class="personne__nom"><?= e($evenement['organisateur_prenom'] . ' ' . $evenement['organisateur_nom']) ?></p>
                        <a class="lien-souligne" href="mailto:<?= e($evenement['organisateur_email']) ?>">
                            <?= icone('mail') ?><?= e($evenement['organisateur_email']) ?>
                        </a>
                    </div>
                </div>

                <?php if ($peutGerer): ?>
                    <a class="bouton bouton--secondaire" href="<?= e(url('/evenement/' . $id . '/inscrits')) ?>">
                        <?= icone('utilisateurs') ?> Voir la liste des inscrits
                    </a>
                <?php endif; ?>
            </section>
        </div>

        <aside class="fiche__cote">
            <div class="billet" data-reveal>
                <div class="billet__haut">
                    <p class="billet__etiquette">Tarif</p>
                    <p class="billet__prix"><?= e(format_prix($evenement['prix'])) ?></p>
                </div>

                <dl class="billet__infos">
                    <div>
                        <dt><?= icone('calendrier') ?>Début</dt>
                        <dd><?= e(format_date($evenement['date_debut'])) ?></dd>
                    </div>
                    <div>
                        <dt><?= icone('horloge') ?>Fin</dt>
                        <dd><?= e(format_date($evenement['date_fin'])) ?></dd>
                    </div>
                    <div>
                        <dt><?= icone('lieu') ?>Lieu</dt>
                        <dd>
                            <?= e($evenement['lieu']) ?><br>
                            <span class="texte-doux"><?= e($evenement['adresse']) ?>, <?= e($evenement['ville']) ?></span>
                        </dd>
                    </div>
                    <div>
                        <dt><?= icone('billet') ?>Places</dt>
                        <dd><?= e($evenement['nb_places']) ?> <?= e(pluriel((int) $evenement['nb_places'], 'place')) ?> au total</dd>
                    </div>
                </dl>

                <div class="billet__perforation" aria-hidden="true"></div>

                <div class="billet__action">
                    <?php if (!$inscriptionOuverte): ?>
                        <p class="billet__note"><?= icone('info') ?>Les inscriptions sont fermées pour cet événement.</p>

                    <?php elseif ($utilisateurConnecte === null): ?>
                        <p class="billet__note">Connectez-vous pour réserver votre place.</p>
                        <a class="bouton bouton--principal bouton--large" href="<?= e(url('/connexion')) ?>" data-magnetique>
                            Se connecter
                        </a>

                    <?php else: ?>
                        <p class="billet__note">
                            S'il reste des places, votre inscription est confirmée ;
                            sinon vous êtes placé(e) en liste d'attente.
                        </p>
                        <form method="post" action="<?= e(url('/evenement/' . $id . '/inscription')) ?>">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <input type="hidden" name="id_evenement" value="<?= e($id) ?>">
                            <button type="submit" class="bouton bouton--principal bouton--large" data-magnetique>
                                <?= icone('billet') ?> Je m'inscris
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </div>
</article>
