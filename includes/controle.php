<?php
// Page « Contrôle des mineurs »
// Auteur : Francia Mpemba
// Complété par : Enayatullah Gohary
//
// Ce qui va  : la recherche des mineurs inscrits à un événement pour majeurs
// Complété   : design du site
// Son code d'origine est gardé en bas de ce fichier

require_once __DIR__ . '/admin_garde.php';
require_once __DIR__ . '/admin_repo.php';
exiger_admin(); // Code de Francia : réservé aux administrateurs

// Code de Francia : la liste des anomalies
$anomalies = admin_controle_mineurs();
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
    <?php admin_menu('/administration'); ?>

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
                                <td class="nombre"><?= e($ligne['age_evenement']) ?> ans</td>
                                <td><span class="badge <?= e(classe_statut($ligne['statut'])) ?>"><?= e(libelle_statut($ligne['statut'])) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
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

$lignes = admin_controle_mineurs();

$titre = 'Contrôle';
require __DIR__ . '/entet.php';
?>
<main class="container">
    <h1>Contrôle des mineurs</h1>
    <?php admin_afficher_flash(); admin_menu(); ?>
    <p>Inscriptions non annulées de personnes mineures à la date de l'événement, sur des événements réservés aux majeurs.</p>
    <?php if (!$lignes): ?>
        <p>Aucune anomalie.</p>
    <?php else: ?>
    <table>
        <thead><tr><th>Personne</th><th>Naissance</th><th>Événement</th><th>Date</th><th>Âge ce jour-là</th><th>Statut</th></tr></thead>
        <tbody>
        <?php foreach ($lignes as $l): ?>
            <tr>
                <td><?= admin_e($l['prenom'] . ' ' . $l['nom']) ?></td>
                <td><?= admin_e((new DateTime($l['date_naissance']))->format('d/m/Y')) ?></td>
                <td><?= admin_e($l['titre']) ?></td>
                <td><?= admin_e(admin_date($l['date_debut'])) ?></td>
                <td><?= (int) $l['age_evenement'] ?> ans</td>
                <td><?= $l['statut'] === 'attente' ? 'Liste d\'attente' : 'Confirmée' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/pied.php'; ?>

