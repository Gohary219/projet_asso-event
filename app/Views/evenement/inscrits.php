<?php
/** @var array      $evenement        ligne de la requête 2 */
/** @var array      $inscrits         lignes de la requête 5 */
/** @var array|null $teteAttente      ligne de la requête 6 */
/** @var array      $compteurs        ['confirmee' => n, 'liste_attente' => n, 'annulee' => n] */
/** @var int        $placesRestantes */
?>
<section class="conteneur page-entete">
    <a class="retour retour--sombre" href="<?= e(url('/evenement/' . $evenement['id_evenement'])) ?>">
        <?= icone('fleche-gauche') ?> Retour à l'événement
    </a>
    <p class="surtitre" data-reveal>Espace organisateur</p>
    <h1 class="titre-page" data-titre-anime><?= e($evenement['titre']) ?></h1>
    <p class="intro" data-reveal>
        <?= e(format_date($evenement['date_debut'])) ?> · <?= e($evenement['lieu']) ?>
    </p>
</section>

<div class="conteneur">
    <div class="tuiles">
        <div class="tuile" data-reveal style="--delai: 0">
            <span class="tuile__icone"><?= icone('coche') ?></span>
            <p class="tuile__libelle">Confirmés</p>
            <p class="tuile__valeur">
                <span data-compteur="<?= e($compteurs['confirmee']) ?>"><?= e($compteurs['confirmee']) ?></span>
                <small>/ <?= e($evenement['nb_places']) ?></small>
            </p>
        </div>
        <div class="tuile" data-reveal style="--delai: 1">
            <span class="tuile__icone"><?= icone('sablier') ?></span>
            <p class="tuile__libelle">Liste d'attente</p>
            <p class="tuile__valeur" data-compteur="<?= e($compteurs['liste_attente']) ?>"><?= e($compteurs['liste_attente']) ?></p>
        </div>
        <div class="tuile" data-reveal style="--delai: 2">
            <span class="tuile__icone"><?= icone('croix') ?></span>
            <p class="tuile__libelle">Annulés</p>
            <p class="tuile__valeur" data-compteur="<?= e($compteurs['annulee']) ?>"><?= e($compteurs['annulee']) ?></p>
        </div>
        <div class="tuile tuile--accent" data-reveal style="--delai: 3">
            <span class="tuile__icone"><?= icone('billet') ?></span>
            <p class="tuile__libelle">Places restantes</p>
            <p class="tuile__valeur" data-compteur="<?= e($placesRestantes) ?>"><?= e($placesRestantes) ?></p>
        </div>
    </div>

    <?php if ($teteAttente !== null): ?>
        <section class="vedette" aria-labelledby="titre-tete" data-reveal>
            <span class="avatar avatar--grand" aria-hidden="true"><?= e(initiales($teteAttente['prenom'], $teteAttente['nom'])) ?></span>
            <div>
                <p class="surtitre">En tête de la liste d'attente</p>
                <h2 id="titre-tete" class="vedette__titre">Prochaine personne à recevoir une place</h2>
                <p>
                    <strong><?= e($teteAttente['prenom'] . ' ' . $teteAttente['nom']) ?></strong>
                    · <a class="lien-souligne" href="mailto:<?= e($teteAttente['email']) ?>"><?= e($teteAttente['email']) ?></a>
                    · en attente depuis le <?= e(format_date_courte($teteAttente['date_inscription'])) ?>
                </p>
            </div>
        </section>
    <?php endif; ?>

    <?php if (count($inscrits) === 0): ?>
        <div class="vide" data-reveal>
            <span class="vide__icone"><?= icone('utilisateurs') ?></span>
            <h2>Aucun inscrit pour le moment</h2>
            <p>Les inscriptions apparaîtront ici dès qu'un membre réservera sa place.</p>
        </div>
    <?php else: ?>
        <section class="panneau" data-reveal>
            <div class="panneau__entete">
                <h2 class="panneau__titre">Liste des inscrits <span class="pastille"><?= e(count($inscrits)) ?></span></h2>
                <label class="recherche">
                    <?= icone('recherche') ?>
                    <span class="sr-only">Rechercher un inscrit</span>
                    <input type="search" placeholder="Rechercher un nom, un email…" data-recherche="#table-inscrits">
                </label>
            </div>

            <div class="tableau-conteneur">
                <table class="tableau" id="table-inscrits">
                    <caption class="sr-only">Inscrits : confirmés, puis liste d'attente, puis annulés, dans l'ordre d'inscription</caption>
                    <thead>
                        <tr>
                            <th scope="col" class="nombre">N°</th>
                            <th scope="col">Personne</th>
                            <th scope="col">Email</th>
                            <th scope="col">Inscrit(e) le</th>
                            <th scope="col">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($inscrits as $rang => $inscrit): ?>
                            <tr class="<?= $inscrit['statut_inscription'] === 'annulee' ? 'ligne--annulee' : '' ?>">
                                <td class="nombre"><?= e($rang + 1) ?></td>
                                <td>
                                    <span class="cellule-personne">
                                        <span class="avatar avatar--petit" aria-hidden="true"><?= e(initiales($inscrit['prenom'], $inscrit['nom'])) ?></span>
                                        <?= e($inscrit['prenom']) ?> <strong><?= e($inscrit['nom']) ?></strong>
                                    </span>
                                </td>
                                <td><a class="lien-souligne" href="mailto:<?= e($inscrit['email']) ?>"><?= e($inscrit['email']) ?></a></td>
                                <td><?= e(format_date_courte($inscrit['date_inscription'])) ?></td>
                                <td><span class="badge <?= e(classe_statut($inscrit['statut_inscription'])) ?>"><?= e(libelle_statut($inscrit['statut_inscription'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="tableau__vide" data-recherche-vide hidden>Aucun inscrit ne correspond à votre recherche.</p>
            </div>
        </section>
    <?php endif; ?>
</div>
