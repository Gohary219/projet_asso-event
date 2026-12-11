<?php
// Contrôleur : catégories (ajouter, renommer, supprimer)
// Code de Francia Mpemba, complété par Enayatullah Gohary
require_once RACINE . '/app/Core/administration.php';
require_once RACINE . '/app/Models/administration.php';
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

admin_afficher_flash();
$this->render('admin/categories', [
    'titre'      => $titre,
    'pageActive' => 'admin',
    'classePage' => 'page-admin',
] + compact('erreurs', 'nom', 'idModif', 'categories'));
