<?php
/** @var array $anomalies  lignes de la requête 9 */

$nb = count($anomalies);
?>
<section class="conteneur page-entete">
    <p class="surtitre" data-reveal>Administration</p>
    <h1 class="titre-page" data-titre-anime>Contrôle de <em>cohérence</em></h1>
    <p class="intro" data-reveal>
        Un mineur (âge calculé à la date de l'événement) ne doit pas être inscrit
        à un événement réservé aux majeurs (RG32).
    </p>
</section>

<div class="conteneur">
    <?php if ($nb === 0): ?>
        <div class="vide vide--succes" data-reveal>
            <span class="vide__icone"><?= icone('bouclier') ?></span>
            <h2>Aucune anomalie détectée</h2>
            <p>Aucune personne mineure n'est inscrite à un événement réservé aux majeurs.</p>
        </div>
    <?php else: ?>
        <div class="alerte alerte--erreur" role="alert" data-reveal>
            <?= icone('alerte') ?>
            <p><?= e($nb) ?> <?= e(pluriel($nb, 'inscription')) ?> ne <?= $nb > 1 ? 'respectent' : 'respecte' ?> pas la règle de majorité.</p>
        </div>

        <section class="panneau" data-reveal>
            <div class="tableau-conteneur">
                <table class="tableau">
                    <caption class="sr-only">Inscriptions de mineurs à des événements réservés aux majeurs</caption>
                    <thead>
                        <tr>
                            <th scope="col">Personne</th>
                            <th scope="col">Date de naissance</th>
                            <th scope="col">Événement</th>
                            <th scope="col">Date de l'événement</th>
                            <th scope="col" class="nombre">Âge le jour J</th>
                            <th scope="col">Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($anomalies as $ligne): ?>
                            <tr>
                                <td><strong><?= e($ligne['prenom'] . ' ' . $ligne['nom']) ?></strong> <span class="texte-doux">n° <?= e($ligne['id_utilisateur']) ?></span></td>
                                <td><?= e(format_date_courte($ligne['date_naissance'], false)) ?></td>
                                <td><?= e($ligne['titre']) ?> <span class="texte-doux">n° <?= e($ligne['id_evenement']) ?></span></td>
                                <td><?= e(format_date_courte($ligne['date_debut'])) ?></td>
                                <td class="nombre"><?= e($ligne['age_le_jour_j']) ?> ans</td>
                                <td><span class="badge <?= e(classe_statut($ligne['statut_inscription'])) ?>"><?= e(libelle_statut($ligne['statut_inscription'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>
