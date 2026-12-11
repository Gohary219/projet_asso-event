<?php
// Page « Lieux » : ajouter, modifier, supprimer
// Auteur : Francia Mpemba
// Complété par : Enayatullah Gohary
//
// Ce qui va  : tout, avec de bons contrôles (capacité, lieu déjà utilisé)
// Complété   : sécurité CSRF, adresses et design du site
// Son code d'origine est gardé en bas de ce fichier

require_once __DIR__ . '/admin_garde.php';
require_once __DIR__ . '/admin_repo.php';
exiger_admin(); // Code de Francia : réservé aux administrateurs

// Code de Francia : lit le formulaire, vérifie, enregistre
// (le jeton CSRF est vérifié avant, dans AdminController)

$erreurs = [];
$valeurs = ['nom' => '', 'adresse' => '', 'ville' => '', 'capacite' => ''];
$idModif = isset($_GET['modifier']) ? (int) $_GET['modifier'] : null;

if ($idModif !== null) {
    $lieu = admin_lieu_trouver($idModif);
    if (!$lieu) {
        admin_erreur(404);
    }
    $valeurs = ['nom' => $lieu['nom'], 'adresse' => $lieu['adresse'], 'ville' => $lieu['ville'], 'capacite' => $lieu['capacite']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'supprimer') {
        $id = (int) ($_POST['id'] ?? 0);
        if (!admin_lieu_trouver($id)) {
            admin_erreur(404);
        }
        if (admin_lieu_nb_evenements($id) > 0) {
            admin_flash('erreur', 'Ce lieu est utilisé par au moins un événement : suppression impossible.');
        } else {
            try {
                admin_lieu_supprimer($id);
                admin_flash('succes', 'Le lieu a été supprimé.');
            } catch (PDOException $ex) {
                admin_flash('erreur', 'Ce lieu est utilisé par un événement : suppression impossible.');
            }
        }
        admin_rediriger('/administration/lieux');
    }

    // Ajout ou modification
    $valeurs = [
        'nom' => trim($_POST['nom'] ?? ''),
        'adresse' => trim($_POST['adresse'] ?? ''),
        'ville' => trim($_POST['ville'] ?? ''),
        'capacite' => trim($_POST['capacite'] ?? ''),
    ];
    $id = $action === 'modifier' ? (int) ($_POST['id'] ?? 0) : null;
    if ($id !== null && !admin_lieu_trouver($id)) {
        admin_erreur(404);
    }
    $erreurs = admin_valider_lieu($valeurs, $id);
    if (!$erreurs) {
        try {
            if ($id === null) {
                admin_lieu_creer($valeurs);
                admin_flash('succes', 'Le lieu a été ajouté.');
            } else {
                admin_lieu_modifier($id, $valeurs);
                admin_flash('succes', 'Le lieu a été modifié.');
            }
            admin_rediriger('/administration/lieux');
        } catch (PDOException $ex) {
            $erreurs['general'] = 'Enregistrement impossible, vérifiez les valeurs saisies.';
        }
    }
    $idModif = $id; // on réaffiche le formulaire avec les erreurs et les valeurs saisies
}

$lieux = admin_lieux_liste();
$titre = 'Lieux';
// Francia : require entet.php (en haut) et pied.php (en bas)
// Complété : le site ajoute déjà son en-tête et son pied de page
?>
<section class="conteneur page-entete">
    <p class="surtitre">Administration</p>
    <h1 class="titre-page">Les <em>lieux</em></h1>
</section>

<div class="conteneur">
    <?php admin_menu('/administration/lieux'); ?>

    <section class="panneau">
        <div class="tableau-conteneur">
        <table class="tableau">
            <thead><tr><th>Nom</th><th>Adresse</th><th>Ville</th><th class="nombre">Capacité</th><th class="nombre">Événements</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($lieux as $l): ?>
                <tr>
                    <td><strong><?= admin_e($l['nom']) ?></strong></td>
                    <td><?= admin_e($l['adresse']) ?></td>
                    <td><?= admin_e($l['ville']) ?></td>
                    <td class="nombre"><?= (int) $l['capacite'] ?></td>
                    <td class="nombre"><?= (int) $l['nb_evenements'] ?></td>
                    <td>
                        <div class="actions">
                            <a class="lien-souligne" href="<?= admin_e(url('/administration/lieux?modifier=' . (int) $l['id_lieu'] . '#formulaire')) ?>">Modifier</a>
                            <form method="post" action="<?= admin_e(url('/administration/lieux')) ?>"
                                  onsubmit="return confirm('Supprimer ce lieu ?');">
                                <?= admin_csrf() ?>
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="id" value="<?= (int) $l['id_lieu'] ?>">
                                <button type="submit" class="bouton bouton--secondaire bouton--petit">Supprimer</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    </section>

    <form id="formulaire" class="formulaire formulaire--large" method="post"
          action="<?= admin_e(url('/administration/lieux' . ($idModif !== null ? '?modifier=' . (int) $idModif : ''))) ?>">
        <h2 class="formulaire__titre"><?= $idModif !== null ? 'Modifier le lieu' : 'Ajouter un lieu' ?></h2>
        <?php if ($erreurs): ?>
            <div class="alerte alerte--erreur" role="alert">
                <?= icone('alerte') ?>
                <ul><?php foreach ($erreurs as $erreur): ?><li><?= admin_e($erreur) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <?= admin_csrf() ?>
        <input type="hidden" name="action" value="<?= $idModif !== null ? 'modifier' : 'ajouter' ?>">
        <?php if ($idModif !== null): ?><input type="hidden" name="id" value="<?= (int) $idModif ?>"><?php endif; ?>

        <?php // Code de Francia : une boucle qui affiche les 4 champs ?>
        <?php foreach (['nom' => 'Nom', 'adresse' => 'Adresse', 'ville' => 'Ville', 'capacite' => 'Capacité'] as $champ => $libelle): ?>
            <div class="champ">
                <input class="champ__saisie" id="<?= $champ ?>" name="<?= $champ ?>" type="<?= $champ === 'capacite' ? 'number' : 'text' ?>"
                       value="<?= admin_e($valeurs[$champ]) ?>" placeholder=" " required>
                <label class="champ__label" for="<?= $champ ?>"><?= $libelle ?></label>
            </div>
        <?php endforeach; ?>

        <button type="submit" class="bouton bouton--principal"><?= $idModif !== null ? 'Enregistrer' : 'Ajouter' ?></button>
        <?php if ($idModif !== null): ?><a class="lien-souligne" href="<?= admin_e(url('/administration/lieux')) ?>">Ne pas modifier</a><?php endif; ?>
    </form>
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

$erreurs = [];
$valeurs = ['nom' => '', 'adresse' => '', 'ville' => '', 'capacite' => ''];
$idModif = isset($_GET['modifier']) ? (int) $_GET['modifier'] : null;

if ($idModif !== null) {
    $lieu = admin_lieu_trouver($idModif);
    if (!$lieu) {
        admin_erreur(404);
    }
    $valeurs = ['nom' => $lieu['nom'], 'adresse' => $lieu['adresse'], 'ville' => $lieu['ville'], 'capacite' => $lieu['capacite']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'supprimer') {
        $id = (int) ($_POST['id'] ?? 0);
        if (!admin_lieu_trouver($id)) {
            admin_erreur(404);
        }
        if (admin_lieu_nb_evenements($id) > 0) {
            admin_flash('erreur', 'Ce lieu est utilisé par au moins un événement : suppression impossible.');
        } else {
            try {
                admin_lieu_supprimer($id);
                admin_flash('succes', 'Le lieu a été supprimé.');
            } catch (PDOException $ex) {
                admin_flash('erreur', 'Ce lieu est utilisé par un événement : suppression impossible.');
            }
        }
        admin_rediriger('lieux.php');
    }

    // Ajout ou modification
    $valeurs = [
        'nom' => trim($_POST['nom'] ?? ''),
        'adresse' => trim($_POST['adresse'] ?? ''),
        'ville' => trim($_POST['ville'] ?? ''),
        'capacite' => trim($_POST['capacite'] ?? ''),
    ];
    $id = $action === 'modifier' ? (int) ($_POST['id'] ?? 0) : null;
    if ($id !== null && !admin_lieu_trouver($id)) {
        admin_erreur(404);
    }
    $erreurs = admin_valider_lieu($valeurs, $id);
    if (!$erreurs) {
        try {
            if ($id === null) {
                admin_lieu_creer($valeurs);
                admin_flash('succes', 'Le lieu a été ajouté.');
            } else {
                admin_lieu_modifier($id, $valeurs);
                admin_flash('succes', 'Le lieu a été modifié.');
            }
            admin_rediriger('lieux.php');
        } catch (PDOException $ex) {
            $erreurs['general'] = 'Enregistrement impossible, vérifiez les valeurs saisies.';
        }
    }
    $idModif = $id; // on réaffiche le formulaire avec les erreurs et les valeurs saisies
}

$lieux = admin_lieux_liste();
$titre = 'Lieux';
require __DIR__ . '/entet.php';
?>
<main class="container">
    <h1>Lieux</h1>
    <?php admin_afficher_flash(); admin_menu(); ?>

    <table>
        <thead><tr><th>Nom</th><th>Adresse</th><th>Ville</th><th>Capacité</th><th>Événements</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($lieux as $l): ?>
            <tr>
                <td><?= admin_e($l['nom']) ?></td>
                <td><?= admin_e($l['adresse']) ?></td>
                <td><?= admin_e($l['ville']) ?></td>
                <td><?= (int) $l['capacite'] ?></td>
                <td><?= (int) $l['nb_evenements'] ?></td>
                <td>
                    <a href="lieux.php?modifier=<?= (int) $l['id_lieu'] ?>">Modifier</a>
                    <form method="post" action="lieux.php" style="display:inline"
                          onsubmit="return confirm('Supprimer ce lieu ?');">
                        <input type="hidden" name="action" value="supprimer">
                        <input type="hidden" name="id" value="<?= (int) $l['id_lieu'] ?>">
                        <button type="submit">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h2><?= $idModif !== null ? 'Modifier le lieu' : 'Ajouter un lieu' ?></h2>
    <?php if (isset($erreurs['general'])): ?><p class="erreur"><?= admin_e($erreurs['general']) ?></p><?php endif; ?>
    <form method="post" action="lieux.php<?= $idModif !== null ? '?modifier=' . (int) $idModif : '' ?>">
        <input type="hidden" name="action" value="<?= $idModif !== null ? 'modifier' : 'ajouter' ?>">
        <?php if ($idModif !== null): ?><input type="hidden" name="id" value="<?= (int) $idModif ?>"><?php endif; ?>

        <?php foreach (['nom' => 'Nom', 'adresse' => 'Adresse', 'ville' => 'Ville', 'capacite' => 'Capacité'] as $champ => $libelle): ?>
            <p>
                <label for="<?= $champ ?>"><?= $libelle ?></label><br>
                <input id="<?= $champ ?>" name="<?= $champ ?>" type="<?= $champ === 'capacite' ? 'number' : 'text' ?>"
                       value="<?= admin_e($valeurs[$champ]) ?>">
                <?php if (isset($erreurs[$champ])): ?><br><span class="erreur"><?= admin_e($erreurs[$champ]) ?></span><?php endif; ?>
            </p>
        <?php endforeach; ?>

        <button type="submit"><?= $idModif !== null ? 'Enregistrer' : 'Ajouter' ?></button>
        <?php if ($idModif !== null): ?><a href="lieux.php">Annuler</a><?php endif; ?>
    </form>
</main>
<?php require __DIR__ . '/pied.php'; ?>
