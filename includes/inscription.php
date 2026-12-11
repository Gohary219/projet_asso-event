<?php
// Page « Liste des inscrits » d'un événement
// Auteur : David Moupaya
// Complété par : Enayatullah Gohary
//
// Ce qui va  : la liste, triée : confirmés, en attente, annulés
// Complété   : connexion du site, design, chiffres en haut de page
// Son code d'origine est gardé en bas de ce fichier

// David : session_start(), require config.php, contrôle du rôle (écrits 2 fois)
// Complété : OrganisateurController s'en charge et donne
//            $pdo, $utilisateur et $id_evenement

$organisateur_id = (int) $utilisateur['id'];

// Code de David : l'événement doit exister et appartenir à l'organisateur
$evenement = evenementparid($pdo, $id_evenement);
if (!$evenement) {
    $this->introuvable("Cet événement n'existe pas.");
}
// Corrigé : la colonne s'appelle id_utilisateur (et pas organisateur_id)
// Ajouté : l'admin peut aussi voir la liste
if ((int) $evenement['id_utilisateur'] !== $organisateur_id && $utilisateur['role'] !== 'admin') {
    ajouterFlash('error', "Seul l'organisateur de cet événement peut consulter la liste des inscrits.");
    $this->rediriger('/');
}

// Code de David : la liste des inscrits
$inscrits = listerInscritsEvenement($pdo, $id_evenement);

// Ajouté : les chiffres, et la première personne en attente
$compteurs   = ['confirmee' => 0, 'liste_attente' => 0, 'annulee' => 0];
$teteAttente = null;
foreach ($inscrits as $inscrit) {
    $compteurs[$inscrit['statut_inscription']]++;
    if ($teteAttente === null && $inscrit['statut_inscription'] === 'liste_attente') {
        $teteAttente = $inscrit;
    }
}
$placesRestantes = max(0, (int) $evenement['nb_places'] - $compteurs['confirmee']);
$titre = 'Inscrits – ' . $evenement['titre'];

// Ci-dessous : le design du site. Ajouté : e(), qui protège les textes affichés
?>
<section class="conteneur page-entete">
    <a class="retour retour--sombre" href="<?= e(url($utilisateur['role'] === 'organisateur' ? '/mes-evenements' : '/evenement/' . $id_evenement)) ?>">
        <?= icone('fleche-gauche') ?> Retour
    </a>
    <p class="surtitre" data-reveal>Espace organisateur</p>
    <h1 class="titre-page" data-titre-anime><?= e($evenement['titre']) ?></h1>
    <p class="intro" data-reveal>
        <?= e(format_date($evenement['date_debut'])) ?> · <?= e($evenement['nom_lieu']) ?>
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

<?php
// ---------------------------------------------------------------
// CODE D'ORIGINE DE DAVID : gardé pour montrer son travail
// return = le site s'arrête ici, la suite ne s'exécute pas
// ---------------------------------------------------------------
return;
?>
<?php 
if(session_status() !== PHP_SESSION_ACTIVE ) {
session_start()
 ;}

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/espaceorganisateur.php';
$utilisateur = $_SESSION['utilisateur'] ?? null;
if (!$utilisateur || ($utilisateur['role'] ?? '') !== 'organisateur') {
    http_response_code(403);
    echo '<h1>403 - Accès interdit</h1>';
    exit;}
$organisateur_id = (int) $utilisateur['id'];
$id_evenement = filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT) ?: 0;
if($id_evenement <= 0){
    http_response_code(404);
    echo  '<h1>404 - évènement introuvable</h1>';
    exit;
}
$evenement = evenementparid($pdo,$id_evenement);
if(!$evenement){
    http_response_code(404);
    echo '<h1>404 - évènement introuvable</h1>';
    exit; 
    }
if((int)$evenement['organisateur_id'] !== $organisateur_id){
     http_response_code(403);
    echo '<h1>403 - l\'évenment appartient a un autre organisateur</h1>'; 
    exit;
}?>
<?php $flashes = consommerFlash(); ?>
<?php if (!empty($flashes)): ?>
    <div class="messages-flash">
        <?php foreach ($flashes as $flash): ?>
            <p class="flash-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/espaceorganisateur.php';

$utilisateur = $_SESSION['utilisateur'] ?? null;

if (!$utilisateur || ($utilisateur['role'] ?? '') !== 'organisateur') {
    http_response_code(403);
    echo '<h1>403 - Accès interdit</h1>';
    exit;
}

$organisateur_id = (int) ($utilisateur['id_utilisateur'] ?? $utilisateur['id'] ?? 0);
$id_evenement = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;

if ($id_evenement <= 0) {
    http_response_code(404);
    echo '<h1>404 - Événement introuvable</h1>';
    exit;
}

$evenement = evenementparid($pdo, $id_evenement);

if (!$evenement) {
    http_response_code(404);
    echo '<h1>404 - Événement introuvable</h1>';
    exit;
}

if ((int) $evenement['id_utilisateur'] !== $organisateur_id) {
    http_response_code(403);
    echo '<h1>403 - Accès interdit</h1>';
    exit;
}

$inscrits = listerInscritsEvenement($pdo, $id_evenement);
$flashes = consommerFlash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des inscrits - Asso'Event</title>
</head>
<body>
    <h1>Inscrits : <?= $evenement['titre'] ?? '' ?></h1>
    <p><a href="mes-evenements.php">Retour à mes événements</a></p>

    <?php if (!empty($flashes)): ?>
        <div class="messages-flash">
            <?php foreach ($flashes as $flash): ?>
                <p class="flash-<?= $flash['type'] ?>">
                    <?= $flash['message'] ?>
                </p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <p>
        Début : <?= $evenement['date_debut'] ?? '' ?> —
        Fin : <?= $evenement['date_fin'] ?? '' ?> —
        Statut : <?= $evenement['statut'] ?? '' ?> —
        Places prévues : <?= (int) ($evenement['nb_places'] ?? 0) ?>
    </p>

    <?php if (empty($inscrits)): ?>
        <p>Aucun inscrit pour cet événement pour le moment.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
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
                    <tr>
                        <td><?= $inscrit['nom'] ?? '' ?></td>
                        <td><?= $inscrit['prenom'] ?? '' ?></td>
                        <td><?= $inscrit['email'] ?? '' ?></td>
                        <td><?= $inscrit['date_inscription'] ?? '' ?></td>
                        <td><?= $inscrit['statut_inscription'] ?? '' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
