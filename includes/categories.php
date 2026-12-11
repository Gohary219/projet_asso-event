<?php
// Page « Catégories » : ajouter, renommer, supprimer
// Auteur : Francia Mpemba
// Complété par : Enayatullah Gohary
//
// Ce qui va  : tout, avec de bons contrôles (nom unique, catégorie déjà utilisée)
// Complété   : sécurité CSRF, adresses et design du site
// Son code d'origine est gardé en bas de ce fichier

require_once __DIR__ . '/admin_garde.php';
require_once __DIR__ . '/admin_repo.php';
exiger_admin(); // Code de Francia : réservé aux administrateurs

// Code de Francia : lit le formulaire, vérifie, enregistre
// (le jeton CSRF est vérifié avant, dans AdminController)

$erreurs = [];
$nom = '';
$idModif = isset($_GET['modifier']) ? (int) $_GET['modifier'] : null;

if ($idModif !== null) {
    $cat = admin_categorie_trouver($idModif);
    if (!$cat) {
        admin_erreur(404);
    }
    $nom = $cat['nom'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'supprimer') {
        $id = (int) ($_POST['id'] ?? 0);
        if (!admin_categorie_trouver($id)) {
            admin_erreur(404);
        }
        if (admin_categorie_nb_evenements($id) > 0) {
            admin_flash('erreur', 'Cette catégorie est utilisée par au moins un événement : suppression impossible.');
        } else {
            try {
                admin_categorie_supprimer($id);
                admin_flash('succes', 'La catégorie a été supprimée.');
            } catch (PDOException $ex) {
                admin_flash('erreur', 'Cette catégorie est utilisée par un événement : suppression impossible.');
            }
        }
        admin_rediriger('/administration/categories');
    }

    $nom = trim($_POST['nom'] ?? '');
    $id = $action === 'renommer' ? (int) ($_POST['id'] ?? 0) : null;
    if ($id !== null && !admin_categorie_trouver($id)) {
        admin_erreur(404);
    }
    $erreurs = admin_valider_categorie($nom, $id);
    if (!$erreurs) {
        try {
            if ($id === null) {
                admin_categorie_creer($nom);
                admin_flash('succes', 'La catégorie a été ajoutée.');
            } else {
                admin_categorie_renommer($id, $nom);
                admin_flash('succes', 'La catégorie a été renommée.');
            }
            admin_rediriger('/administration/categories');
        } catch (PDOException $ex) {
            $erreurs['nom'] = 'Une catégorie porte déjà ce nom.';
        }
    }
    $idModif = $id;
}

$categories = admin_categories_liste();
$titre = 'Catégories';
// Francia : require entet.php (en haut) et pied.php (en bas)
// Complété : le site ajoute déjà son en-tête et son pied de page
?>
<section class="conteneur page-entete">
    <p class="surtitre">Administration</p>
    <h1 class="titre-page">Les <em>catégories</em></h1>
</section>

<div class="conteneur">
    <?php admin_menu('/administration/categories'); ?>

    <section class="panneau">
        <div class="tableau-conteneur">
        <table class="tableau">
            <thead><tr><th>Nom</th><th class="nombre">Événements</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><strong><?= admin_e($c['nom']) ?></strong></td>
                    <td class="nombre"><?= (int) $c['nb_evenements'] ?></td>
                    <td>
                        <div class="actions">
                            <a class="lien-souligne" href="<?= admin_e(url('/administration/categories?modifier=' . (int) $c['id_categorie'] . '#formulaire')) ?>">Renommer</a>
                            <form method="post" action="<?= admin_e(url('/administration/categories')) ?>"
                                  onsubmit="return confirm('Supprimer cette catégorie ?');">
                                <?= admin_csrf() ?>
                                <input type="hidden" name="action" value="supprimer">
                                <input type="hidden" name="id" value="<?= (int) $c['id_categorie'] ?>">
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
          action="<?= admin_e(url('/administration/categories' . ($idModif !== null ? '?modifier=' . (int) $idModif : ''))) ?>">
        <h2 class="formulaire__titre"><?= $idModif !== null ? 'Renommer la catégorie' : 'Ajouter une catégorie' ?></h2>
        <?php if (isset($erreurs['nom'])): ?>
            <div class="alerte alerte--erreur" role="alert"><?= icone('alerte') ?><p><?= admin_e($erreurs['nom']) ?></p></div>
        <?php endif; ?>

        <?= admin_csrf() ?>
        <input type="hidden" name="action" value="<?= $idModif !== null ? 'renommer' : 'ajouter' ?>">
        <?php if ($idModif !== null): ?><input type="hidden" name="id" value="<?= (int) $idModif ?>"><?php endif; ?>
        <div class="champ">
            <input class="champ__saisie" id="nom" name="nom" type="text" value="<?= admin_e($nom) ?>" placeholder=" " required maxlength="50">
            <label class="champ__label" for="nom">Nom</label>
        </div>
        <button type="submit" class="bouton bouton--principal"><?= $idModif !== null ? 'Enregistrer' : 'Ajouter' ?></button>
        <?php if ($idModif !== null): ?><a class="lien-souligne" href="<?= admin_e(url('/administration/categories')) ?>">Ne pas renommer</a><?php endif; ?>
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
$nom = '';
$idModif = isset($_GET['modifier']) ? (int) $_GET['modifier'] : null;

if ($idModif !== null) {
    $cat = admin_categorie_trouver($idModif);
    if (!$cat) {
        admin_erreur(404);
    }
    $nom = $cat['nom'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'supprimer') {
        $id = (int) ($_POST['id'] ?? 0);
        if (!admin_categorie_trouver($id)) {
            admin_erreur(404);
        }
        if (admin_categorie_nb_evenements($id) > 0) {
            admin_flash('erreur', 'Cette catégorie est utilisée par au moins un événement : suppression impossible.');
        } else {
            try {
                admin_categorie_supprimer($id);
                admin_flash('succes', 'La catégorie a été supprimée.');
            } catch (PDOException $ex) {
                admin_flash('erreur', 'Cette catégorie est utilisée par un événement : suppression impossible.');
            }
        }
        admin_rediriger('categories.php');
    }

    $nom = trim($_POST['nom'] ?? '');
    $id = $action === 'renommer' ? (int) ($_POST['id'] ?? 0) : null;
    if ($id !== null && !admin_categorie_trouver($id)) {
        admin_erreur(404);
    }
    $erreurs = admin_valider_categorie($nom, $id);
    if (!$erreurs) {
        try {
            if ($id === null) {
                admin_categorie_creer($nom);
                admin_flash('succes', 'La catégorie a été ajoutée.');
            } else {
                admin_categorie_renommer($id, $nom);
                admin_flash('succes', 'La catégorie a été renommée.');
            }
            admin_rediriger('categories.php');
        } catch (PDOException $ex) {
            $erreurs['nom'] = 'Une catégorie porte déjà ce nom.';
        }
    }
    $idModif = $id;
}

$categories = admin_categories_liste();
$titre = 'Catégories';
require __DIR__ . '/entet.php';
?>
<main class="container">
    <h1>Catégories</h1>
    <?php admin_afficher_flash(); admin_menu(); ?>

    <table>
        <thead><tr><th>Nom</th><th>Événements</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($categories as $c): ?>
            <tr>
                <td><?= admin_e($c['nom']) ?></td>
                <td><?= (int) $c['nb_evenements'] ?></td>
                <td>
                    <a href="categories.php?modifier=<?= (int) $c['id_categorie'] ?>">Renommer</a>
                    <form method="post" action="categories.php" style="display:inline"
                          onsubmit="return confirm('Supprimer cette catégorie ?');">
                        <input type="hidden" name="action" value="supprimer">
                        <input type="hidden" name="id" value="<?= (int) $c['id_categorie'] ?>">
                        <button type="submit">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h2><?= $idModif !== null ? 'Renommer la catégorie' : 'Ajouter une catégorie' ?></h2>
    <form method="post" action="categories.php<?= $idModif !== null ? '?modifier=' . (int) $idModif : '' ?>">
        <input type="hidden" name="action" value="<?= $idModif !== null ? 'renommer' : 'ajouter' ?>">
        <?php if ($idModif !== null): ?><input type="hidden" name="id" value="<?= (int) $idModif ?>"><?php endif; ?>
        <p>
            <label for="nom">Nom</label><br>
            <input id="nom" name="nom" type="text" value="<?= admin_e($nom) ?>">
            <?php if (isset($erreurs['nom'])): ?><br><span class="erreur"><?= admin_e($erreurs['nom']) ?></span><?php endif; ?>
        </p>
        <button type="submit"><?= $idModif !== null ? 'Enregistrer' : 'Ajouter' ?></button>
        <?php if ($idModif !== null): ?><a href="categories.php">Annuler</a><?php endif; ?>
    </form>
</main>
<?php require __DIR__ . '/pied.php'; ?>
