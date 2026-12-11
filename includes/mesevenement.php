<?php
// Page « Mes événements »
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

$organisateur_id = (int) $utilisateur['id']; // Corrigé : id, dans la session du site

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ajouté : refuse un formulaire envoyé par un autre site (CSRF)
    if (!$this->csrfValide()) {
        ajouterFlash('error', 'Votre session a expiré. Merci de réessayer.');
        $this->rediriger('/mes-evenements');
    }

    $action = $_POST['action'] ?? '';
    $id_evenement = filter_input(INPUT_POST, 'id_evenement', FILTER_VALIDATE_INT) ?: 0;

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

    if ($action === 'publier') {
        if (publierEvenement($pdo, $id_evenement)) {
            ajouterFlash('success', 'L\'événement a été publié.');
        } else {
            ajouterFlash('error', 'Impossible de publier l\'événement.');
        }
    } elseif ($action === 'annuler') {
        // Ajouté : seulement un événement publié qui n'a pas commencé
        $peutAnnuler = $evenement['statut'] === 'publie' && strtotime($evenement['date_debut']) > time();
        if ($peutAnnuler && annulerEvenementEtInscriptions($pdo, $id_evenement)) {
            ajouterFlash('success', 'L\'événement et ses inscriptions ont été annulés.');
        } else {
            ajouterFlash('error', 'Impossible d\'annuler l\'événement.');
        }
    } elseif ($action === 'supprimer') {
        if (($evenement['statut'] ?? '') !== 'brouillon') {
            ajouterFlash('error', 'Seul un brouillon peut être supprimé.');
        } elseif (supprimerBrouillon($pdo, $id_evenement)) {
            ajouterFlash('success', 'Le brouillon a été supprimé.');
        } else {
            ajouterFlash('error', 'Impossible de supprimer ce brouillon.');
        }
    } else {
        ajouterFlash('error', 'Action non reconnue.');
    }

    header('Location: ' . url('/mes-evenements')); // Corrigé : adresse du site
    exit;
}

$evenements = listerEvenementsOrganisateur($pdo, $organisateur_id);
$flashes = consommerFlash();

// Ajouté : couleur et nom de chaque statut
$badges = ['brouillon' => 'badge--attente', 'publie' => 'badge--succes', 'annule' => 'badge--danger'];
$noms = ['brouillon' => 'Brouillon', 'publie' => 'Publié', 'annule' => 'Annulé'];
?>
<?php // Ajouté : le design du site (classes CSS), et e() qui protège les textes affichés ?>
<section class="conteneur page-entete">
    <p class="surtitre" data-reveal>Espace organisateur</p>
    <h1 class="titre-page" data-titre-anime>Mes <em>événements</em></h1>
    <p data-reveal><a class="bouton bouton--principal" href="<?= e(url('/evenement/creer')) ?>">Créer un événement</a></p>
</section>

<div class="conteneur">

    <?php // Complété : les messages s'affichent dans les notifications du site ?>
    <?php if (!empty($flashes)): ?>
            <?php foreach ($flashes as $flash): ?>
                    <?php App\Core\Session::flash($flash['type'] === 'success' ? 'succes' : 'erreur', $flash['message']); ?>
            <?php endforeach; ?>
    <?php endif; ?>

    <?php if (empty($evenements)): ?>
        <div class="vide">
            <span class="vide__icone"><?= icone('calendrier') ?></span>
            <h2>Vous n'avez créé aucun événement pour le moment.</h2>
        </div>
    <?php else: ?>
        <section class="panneau" data-reveal><div class="tableau-conteneur">
        <table class="tableau">
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Début</th>
                    <th>Statut</th>
                    <th class="nombre">Confirmés</th>
                    <th class="nombre">En attente</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($evenements as $evt): ?>
                    <?php $statut = $evt['statut'] ?? ''; ?>
                    <?php $estPasse = strtotime($evt['date_debut']) <= time(); // Ajouté ?>
                    <tr>
                        <td><strong><?= e($evt['titre'] ?? '') ?></strong></td>
                        <td><?= e(format_date_courte($evt['date_debut'])) ?></td>
                        <td><span class="badge <?= e($badges[$statut] ?? '') ?>"><?= e($noms[$statut] ?? $statut) ?></span></td>
                        <td class="nombre"><?= (int) ($evt['nb_confirmes'] ?? 0) ?></td>
                        <td class="nombre"><?= (int) ($evt['nb_attente'] ?? 0) ?></td>
                        <td>
                            <div class="actions">
                            <?php // Corrigé : un événement passé ou annulé ne se modifie plus ?>
                            <?php if ($statut === 'brouillon' || ($statut === 'publie' && !$estPasse)): ?>
                            <a class="lien-souligne" href="<?= e(url('/evenement/' . (int) $evt['id_evenement'] . '/modifier')) ?>">Modifier</a>
                            <?php endif; ?>
                            <a class="lien-souligne" href="<?= e(url('/evenement/' . (int) $evt['id_evenement'] . '/inscrits')) ?>">Inscrits</a>

                            <?php if ($statut === 'brouillon'): ?>
                                <form method="post" action="<?= e(url('/mes-evenements')) ?>"
                                      onsubmit="return confirm('Publier cet événement ?')">
                                    <input type="hidden" name="csrf" value="<?= e(App\Core\Csrf::jeton()) ?>">
                                    <input type="hidden" name="id_evenement" value="<?= (int) $evt['id_evenement'] ?>">
                                    <input type="hidden" name="action" value="publier">
                                    <button type="submit" class="bouton bouton--secondaire bouton--petit">Publier</button>
                                </form>

                                <form method="post" action="<?= e(url('/mes-evenements')) ?>"
                                      onsubmit="return confirm('Supprimer cet événement ?')">
                                    <input type="hidden" name="csrf" value="<?= e(App\Core\Csrf::jeton()) ?>">
                                    <input type="hidden" name="id_evenement" value="<?= (int) $evt['id_evenement'] ?>">
                                    <input type="hidden" name="action" value="supprimer">
                                    <button type="submit" class="bouton bouton--secondaire bouton--petit">Supprimer</button>
                                </form>
                            <?php endif; ?>

                            <?php // Corrigé : Annuler seulement si l'événement est publié et à venir ?>
                            <?php if ($statut === 'publie' && !$estPasse): ?>
                                <form method="post" action="<?= e(url('/mes-evenements')) ?>"
                                      onsubmit="return confirm('Annuler cet événement ?')">
                                    <input type="hidden" name="csrf" value="<?= e(App\Core\Csrf::jeton()) ?>">
                                    <input type="hidden" name="id_evenement" value="<?= (int) $evt['id_evenement'] ?>">
                                    <input type="hidden" name="action" value="annuler">
                                    <button type="submit" class="bouton bouton--secondaire bouton--petit">Annuler</button>
                                </form>
                            <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div></section>
    <?php endif; ?>
</div>
