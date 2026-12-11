<?php
// Page « Liste des inscrits »
// Code de David Moupaya, complété par Enayatullah Gohary
// Réservé à l'organisateur et à l'administrateur (règle RG18)
// Corrigé : le contrôle d'accès était écrit 2 fois, il n'y est plus qu'une fois
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/bdd.php'; // Ajouté : la connexion $pdo
require_once __DIR__ . '/espaceorganisateur.php';

$utilisateur = $_SESSION['utilisateur'] ?? null;

// Ajouté : l'administrateur
if (!$utilisateur || !in_array($utilisateur['role'] ?? '', ['organisateur', 'admin'], true)) {
    http_response_code(403);
    echo '<h1>403 - Accès interdit</h1>';
    exit;
}

$organisateur_id = (int) ($utilisateur['id_utilisateur'] ?? $utilisateur['id'] ?? 0);
$id_evenement = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0; // Corrigé : lit l'adresse /evenement/5

if ($id_evenement <= 0) {
    $this->introuvable('Événement introuvable.'); // Complété : page 404 du site
}

$evenement = evenementparid($pdo, $id_evenement);

if (!$evenement) {
    $this->introuvable('Événement introuvable.'); // Complété : page 404 du site
}

if ((int) $evenement['id_utilisateur'] !== $organisateur_id) {
    // Complété : message et retour à la liste
    ajouterFlash('error', 'Cet événement appartient à un autre organisateur.');
    $this->rediriger('/mes-evenements');
}

$inscrits = listerInscritsEvenement($pdo, $id_evenement);
$flashes = consommerFlash();
?>
<?php
// Ajouté : combien de personnes par statut, et la première en attente
$compteurs = array_count_values(array_column($inscrits, 'statut_inscription'));
$nbConfirmes = $compteurs['confirmee'] ?? 0;
$attente = array_filter($inscrits, fn($i) => $i['statut_inscription'] === 'liste_attente');
$premier = reset($attente);
?>
<?php // Ajouté : le design du site (classes CSS), et e() qui protège les textes affichés ?>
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

    <?php // Complété : les messages s'affichent dans les notifications du site ?>
    <?php if (!empty($flashes)): ?>
            <?php foreach ($flashes as $flash): ?>
                    <?php App\Core\Session::flash($flash['type'] === 'success' ? 'succes' : 'erreur', $flash['message']); ?>
            <?php endforeach; ?>
    <?php endif; ?>

    <?php // Ajouté : les 4 chiffres ?>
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
            <?php // Ajouté : la recherche ?>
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
