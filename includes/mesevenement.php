<?php
// Page « Mes événements » de l'organisateur
// Auteur : David Moupaya
// Complété par : Enayatullah Gohary
//
// Ce qui va  : la liste, publier, annuler, supprimer un brouillon
// Complété   : connexion du site, sécurité CSRF, design
// Son code d'origine est gardé en bas de ce fichier

// David : session_start(), require config.php, contrôle du rôle (écrits 2 fois)
// Complété : OrganisateurController s'en charge et donne
//            $pdo, $utilisateur et $id_evenement

$organisateur_id = (int) $utilisateur['id'];

// Corrigé : sans parenthèses, ce test de David bloquait tout le monde :
//   $utilisateur['role'] ?? null !== 'organisateur'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ajouté : refuse un formulaire envoyé par un autre site (CSRF)
    if (!$this->csrfValide()) {
        ajouterFlash('error', 'Votre session a expiré. Merci de réessayer.');
        $this->rediriger('/mes-evenements');
    }

    // Code de David : lit le bouton cliqué
    $action = $_POST['action'] ?? '';
    $id_evenement = filter_input(INPUT_POST, 'id_evenement', FILTER_VALIDATE_INT) ?: 0;
    $evenement = evenementparid($pdo, $id_evenement);

    // Code de David : on ne touche qu'à ses propres événements
    if (!$evenement || (int) $evenement['id_utilisateur'] !== $organisateur_id) {
        ajouterFlash('error', 'Cet événement ne fait pas partie des vôtres.');
        $this->rediriger('/mes-evenements');
    }

    // Ajouté : un événement déjà commencé ne peut plus être annulé
    $estPasse = strtotime($evenement['date_debut']) <= time();

    if ($action === 'publier') {
        if (publierEvenement($pdo, $id_evenement)) {
            ajouterFlash('success', 'L\'événement a été publié.');
        } else {
            ajouterFlash('error', 'Impossible de publier l\'événement.');
        }
    } elseif ($action === 'annuler') {
        if (!$estPasse && $evenement['statut'] === 'publie' && annulerEvenementEtInscriptions($pdo, $id_evenement)) {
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

    // David : header('Location: mes-evenements.php');
    // Corrigé : ce fichier n'existe pas
    $this->rediriger('/mes-evenements');
}

$evenements = listerEvenementsOrganisateur($pdo, $organisateur_id);
$csrf       = App\Core\Csrf::jeton();

// Ajouté : couleur et nom de chaque statut
$badges = ['brouillon' => 'badge--attente', 'publie' => 'badge--succes', 'annule' => 'badge--danger'];
$noms   = ['brouillon' => 'Brouillon', 'publie' => 'Publié', 'annule' => 'Annulé'];

// Ci-dessous : le design du site. Ajouté : e(), qui protège les textes affichés
?>
<section class="conteneur page-entete">
    <p class="surtitre" data-reveal>Espace organisateur</p>
    <h1 class="titre-page" data-titre-anime>Mes <em>événements</em></h1>
    <p data-reveal><a class="bouton bouton--principal" href="<?= e(url('/evenement/creer')) ?>">Créer un événement</a></p>
</section>

<div class="conteneur">
    <?php if (empty($evenements)): ?>
        <div class="vide">
            <span class="vide__icone"><?= icone('calendrier') ?></span>
            <h2>Vous n'avez créé aucun événement pour le moment.</h2>
        </div>
    <?php else: ?>
        <section class="panneau" data-reveal>
            <div class="tableau-conteneur">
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
                            <?php
                            $statut   = $evt['statut'] ?? '';
                            $id       = (int) $evt['id_evenement'];
                            $estPasse = strtotime($evt['date_debut']) <= time();
                            ?>
                            <tr>
                                <td>
                                    <?php if ($statut === 'brouillon'): // un brouillon n'a pas de page publique ?>
                                        <strong><?= e($evt['titre']) ?></strong>
                                    <?php else: ?>
                                        <a class="lien-souligne" href="<?= e(url('/evenement/' . $id)) ?>"><?= e($evt['titre']) ?></a>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(format_date_courte($evt['date_debut'])) ?></td>
                                <td><span class="badge <?= e($badges[$statut] ?? '') ?>"><?= e($noms[$statut] ?? $statut) ?></span></td>
                                <td class="nombre"><?= (int) ($evt['nb_confirmes'] ?? 0) ?></td>
                                <td class="nombre"><?= (int) ($evt['nb_attente'] ?? 0) ?></td>
                                <td>
                                    <div class="actions">
                                        <?php // Corrigé : pas de modification si l'événement est passé ou annulé ?>
                                        <?php if ($statut !== 'annule' && !($statut === 'publie' && $estPasse)): ?>
                                            <a class="lien-souligne" href="<?= e(url("/evenement/$id/modifier")) ?>">Modifier</a>
                                        <?php endif; ?>
                                        <a class="lien-souligne" href="<?= e(url("/evenement/$id/inscrits")) ?>">Inscrits</a>

                                        <?php
                                        // Code de David : les boutons dépendent du statut
                                        $boutons = [];
                                        if ($statut === 'brouillon') {
                                            $boutons = ['publier' => 'Publier', 'supprimer' => 'Supprimer'];
                                        } elseif ($statut === 'publie' && !$estPasse) {
                                            $boutons = ['annuler' => 'Annuler'];
                                        }
                                        ?>
                                        <?php foreach ($boutons as $action => $texte): ?>
                                            <form method="post" action="<?= e(url('/mes-evenements')) ?>"
                                                  onsubmit="return confirm('<?= e($texte) ?> cet événement ?')">
                                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="id_evenement" value="<?= $id ?>">
                                                <input type="hidden" name="action" value="<?= e($action) ?>">
                                                <button type="submit" class="bouton bouton--secondaire bouton--petit"><?= e($texte) ?></button>
                                            </form>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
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
// CODE D'ORIGINE DE DAVID : gardé pour montrer son travail
// return = le site s'arrête ici, la suite ne s'exécute pas
// ---------------------------------------------------------------
return;
?>
<?php 
if(session_status() !== PHP_SESSION_ACTIVE ) {
session_start()
 ;}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/espaceorganisateur.php';
$utilisateur = $_SESSION['utilisateur'] ?? null;
if(!$utilisateur || $utilisateur['role'] ?? null !== 'organisateur'){
    http_response_code(403);
    echo '<h1>403 - accès interdit</h1>'; 
    exit;
    } 
$organisateurid = (int) $utilisateur['id']; ?>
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

$organisateur_id = (int) $utilisateur['id_utilisateur'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id_evenement = filter_input(INPUT_POST, 'id_evenement', FILTER_VALIDATE_INT) ?: 0;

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

    if ($action === 'publier') {
        if (publierEvenement($pdo, $id_evenement)) {
            ajouterFlash('success', 'L\'événement a été publié.');
        } else {
            ajouterFlash('error', 'Impossible de publier l\'événement.');
        }
    } elseif ($action === 'annuler') {
        if (annulerEvenementEtInscriptions($pdo, $id_evenement)) {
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

    header('Location: mes-evenements.php');
    exit;
}

$evenements = listerEvenementsOrganisateur($pdo, $organisateur_id);
$flashes = consommerFlash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes événements - Asso'Event</title>
</head>
<body>
    <h1>Mes événements</h1>
    <p><a href="creer-evenement.php">Créer un événement</a></p>

    <?php if (!empty($flashes)): ?>
        <div class="messages-flash">
            <?php foreach ($flashes as $flash): ?>
                <p class="flash-<?= $flash['type'] ?>">
                    <?= $flash['message'] ?>
                </p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (empty($evenements)): ?>
        <p>Vous n'avez créé aucun événement pour le moment.</p>
    <?php else: ?>
        <table border="1" cellpadding="6">
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Début</th>
                    <th>Fin</th>
                    <th>Statut</th>
                    <th>Confirmés</th>
                    <th>En attente</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($evenements as $evt): ?>
                    <?php $statut = $evt['statut'] ?? ''; ?>
                    <tr>
                        <td><?= $evt['titre'] ?? '' ?></td>
                        <td><?= $evt['date_debut'] ?? '' ?></td>
                        <td><?= $evt['date_fin'] ?? '' ?></td>
                        <td><?= $statut ?></td>
                        <td><?= (int) ($evt['nb_confirmes'] ?? 0) ?></td>
                        <td><?= (int) ($evt['nb_attente'] ?? 0) ?></td>
                        <td>
                            <a href="modifier-evenement.php?id=<?= (int) $evt['id_evenement'] ?>">Modifier</a>
                            <a href="inscrits.php?id=<?= (int) $evt['id_evenement'] ?>">Liste des inscrits</a>

                            <?php if ($statut === 'brouillon'): ?>
                                <form method="post" action="mes-evenements.php" style="display:inline;">
                                    <input type="hidden" name="id_evenement" value="<?= (int) $evt['id_evenement'] ?>">
                                    <input type="hidden" name="action" value="publier">
                                    <button type="submit">Publier</button>
                                </form>

                                <form method="post" action="mes-evenements.php" style="display:inline;">
                                    <input type="hidden" name="id_evenement" value="<?= (int) $evt['id_evenement'] ?>">
                                    <input type="hidden" name="action" value="supprimer">
                                    <button type="submit">Supprimer</button>
                                </form>
                            <?php endif; ?>

                            <?php if ($statut !== 'annule'): ?>
                                <form method="post" action="mes-evenements.php" style="display:inline;">
                                    <input type="hidden" name="id_evenement" value="<?= (int) $evt['id_evenement'] ?>">
                                    <input type="hidden" name="action" value="annuler">
                                    <button type="submit">Annuler</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>

