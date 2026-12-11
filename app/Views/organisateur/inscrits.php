<?php
// Vue : liste des inscrits
// Code de David Moupaya, complété par Enayatullah Gohary
?>
<section class="conteneur page-entete">
    <a class="retour retour--sombre" href="<?= e(url('/mes-evenements')) ?>"><?= icone('fleche-gauche') ?> Retour à mes événements</a>
    <p class="surtitre" data-reveal>Inscrits</p>
    <h1 class="titre-page" data-titre-anime><?= e($evenement['titre'] ?? '') ?></h1>
    <p class="intro" data-reveal>
        Début : <?= e(format_date_courte($evenement['date_debut'])) ?> —
        Fin : <?= e(format_date_courte($evenement['date_fin'])) ?> —
        Lieu : <?= e($evenement['nom_lieu']) ?> —
        Statut : <?= e($evenement['statut'] ?? '') ?>
    </p>
</section>

<div class="conteneur">

    <div class="tuiles">
        <?php foreach ([
            ["Confirmés sur " . (int) ($evenement['nb_places'] ?? 0), $nbConfirmes, "coche"],
            ["Liste d'attente", count($attente), "sablier"],
            ["Annulés", $compteurs["annulee"] ?? 0, "croix"],
            ["Places restantes", max(0, $evenement["nb_places"] - $nbConfirmes), "billet"],
        ] as $rang => [$nom, $valeur, $dessin]): ?>
            <div class="tuile" data-reveal style="--delai: <?= $rang ?>">
                <span class="tuile__icone"><?= icone($dessin) ?></span>
                <p class="tuile__libelle"><?= e($nom) ?></p>
                <p class="tuile__valeur" data-compteur="<?= e($valeur) ?>"><?= e($valeur) ?></p>
            </div>
        <?php endforeach; ?>
    </div>

    <?php // Ajouté : la prochaine personne à recevoir une place ?>
    <?php if ($premier): ?>
        <section class="vedette" data-reveal>
            <span class="avatar avatar--grand" aria-hidden="true"><?= e(initiales($premier['prenom'], $premier['nom'])) ?></span>
            <div>
                <p class="surtitre">En tête de la liste d'attente</p>
                <h2 class="vedette__titre"><?= e($premier['prenom'] . ' ' . $premier['nom']) ?></h2>
                <p>Cette personne aura la prochaine place libre.</p>
            </div>
        </section>
    <?php endif; ?>

    <?php if (empty($inscrits)): ?>
        <div class="vide"><h2>Aucun inscrit pour cet événement pour le moment.</h2></div>
    <?php else: ?>
        <section class="panneau" data-reveal>
        <div class="panneau__entete">
            <h2 class="panneau__titre">Liste des inscrits <span class="pastille"><?= count($inscrits) ?></span></h2>
            <label class="recherche">
                <?= icone('recherche') ?>
                <span class="sr-only">Rechercher un inscrit</span>
                <input type="search" placeholder="Rechercher un nom, un email…" data-recherche="#table-inscrits">
            </label>
        </div>
        <div class="tableau-conteneur">
        <table class="tableau" id="table-inscrits">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Prénom</th>
                    <th>Email</th>
                    <th>Date d'inscription</th>
                    <th>Statut</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inscrits as $inscrit): ?>
                    <tr class="<?= $inscrit['statut_inscription'] === 'annulee' ? 'ligne--annulee' : '' ?>">
                        <td><?= e($inscrit['nom'] ?? '') ?></td>
                        <td><?= e($inscrit['prenom'] ?? '') ?></td>
                        <td><?= e($inscrit['email'] ?? '') ?></td>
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
