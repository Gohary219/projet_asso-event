<?php
// Vue : fiche d'un événement
// Code de Matthias Bruey, complété par Enayatullah Gohary
?>
    <article>
        <header class="banniere">
            <div class="banniere__media" data-parallaxe="0.25">
                <img src="<?= e(photo_evenement($evenement['nom_categorie'], $id, true)) ?>"
                     alt="" width="1800" height="1200" fetchpriority="high"
                     style="view-transition-name: photo-<?= $id ?>">
            </div>
            <div class="banniere__voile" aria-hidden="true"></div>

            <div class="conteneur banniere__contenu">
            <a class="retour" href="<?= e(url('/#agenda')) ?>"><?= icone('fleche-gauche') ?> Retour à l'agenda</a>
            <div class="banniere__badges">
                <span class="badge badge--verre"><?= htmlspecialchars($evenement['nom_categorie']) ?></span>
                <?php if ($evenement['reserve_majeurs'] == 1): ?>
                    <span class="badge badge--verre">Réservé aux majeurs</span>
                <?php endif; ?>
                <?php if ($estAnnule): ?>
                    <span class="badge badge--danger">Annulé</span>
                <?php elseif ($estPasse): ?>
                    <span class="badge badge--neutre">Terminé</span>
                <?php endif; ?>
            </div>
            <h1 class="banniere__titre" data-titre-anime><?= htmlspecialchars($evenement['titre']) ?></h1>
            <p class="banniere__meta">
                <span><?= icone('calendrier') ?><?= $dateTexte ?></span>
                <span><?= icone('lieu') ?><?= e($evenement['nom_lieu']) ?>, <?= e($evenement['ville']) ?></span>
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
            <h2 class="fiche__titre">Description</h2>
            <p class="fiche__description"><?= htmlspecialchars($evenement['description']) ?></p>
        </section>

        <section data-reveal>
            <p class="surtitre">L'équipe</p>
            <h2 class="fiche__titre">Organisation</h2>
            <div class="personne">
                <span class="avatar avatar--grand" aria-hidden="true"><?= e(initiales($evenement['prenomOrganisateur'], $evenement['nomOrganisateur'])) ?></span>
                <div>
                    <p class="personne__nom"><?= e($evenement['prenomOrganisateur'] . ' ' . $evenement['nomOrganisateur']) ?></p>
                    <a class="lien-souligne" href="mailto:<?= e($evenement['organisateur_email']) ?>"><?= icone('mail') ?><?= e($evenement['organisateur_email']) ?></a>
                </div>
            </div>
            <?php if ($peutGerer): ?>
                <a class="bouton bouton--secondaire" href="<?= e(url('/evenement/' . $id . '/inscrits')) ?>"><?= icone('utilisateurs') ?> Voir la liste des inscrits</a>
            <?php endif; ?>
        </section>
        </div>

        <aside class="fiche__cote">
            <div class="billet" data-reveal>
            <div class="billet__haut">
                <p class="billet__etiquette">Tarif</p>
                <p class="billet__prix"><?= $prix ?></p>
            </div>
            <dl class="billet__infos">
                <div>
                <dt><?= icone('calendrier') ?>Début</dt>
                <dd><?= $dateTexte ?></dd>
                </div>
                <div>
                <dt><?= icone('horloge') ?>Fin</dt>
                <dd><?= $dateFin ?></dd>
                </div>
                <div>
                <dt><?= icone('lieu') ?>Lieu</dt>
                <dd>
                    <?= htmlspecialchars($evenement['nom_lieu']) ?><br>
                    <span class="texte-doux"><?= e($evenement['adresse']) ?>, <?= e($evenement['ville']) ?></span>
                </dd>
                </div>
                <div>
                <dt><?= icone('billet') ?>Places</dt>
                <dd><?= $placesRestantes > 0 ? $placesRestantes . ' restantes sur ' . (int) $evenement['nb_places'] : "Complet : liste d'attente" ?></dd>
                </div>
            </dl>
            <div class="billet__perforation" aria-hidden="true"></div>

            <div class="billet__action">
            <?php if (!$inscriptionOuverte): ?>
                <p class="billet__note"><?= icone('info') ?>Les inscriptions sont fermées pour cet événement.</p>
            <?php elseif ($utilisateurConnecte === null): ?>
                <p class="billet__note">Connectez-vous pour réserver votre place.</p>
                <a class="bouton bouton--principal bouton--large" href="<?= e(url('/connexion')) ?>" data-magnetique>Se connecter</a>
            <?php else: ?>
                <p class="billet__note">
                    S'il reste des places, votre inscription est confirmée ;
                    sinon vous êtes placé(e) en liste d'attente.
                </p>
                <?php // Corrigé : le lien S'inscrire devient un formulaire, reçu par le code d'Ethan ?>
                <form method="post" action="<?= e(url('/evenement/' . $id . '/inscription')) ?>">
                    <input type="hidden" name="csrf" value="<?= e(App\Core\Csrf::jeton()) ?>">
                    <input type="hidden" name="id_evenement" value="<?= (int) $evenement['id_evenement'] ?>">
                    <button type="submit" class="bouton bouton--principal bouton--large" data-magnetique><?= icone('billet') ?> Je m'inscris</button>
                </form>
            <?php endif; ?>
            </div>
            </div>
        </aside>
    </div>
    </article>
