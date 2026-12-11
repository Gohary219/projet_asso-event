<?php
// Contrôleur : lieux (ajouter, modifier, supprimer)
// Code de Francia Mpemba, complété par Enayatullah Gohary
require_once RACINE . '/app/Core/administration.php';
require_once RACINE . '/app/Models/administration.php';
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

admin_afficher_flash();
$this->render('admin/lieux', [
    'titre'      => $titre,
    'pageActive' => 'admin',
    'classePage' => 'page-admin',
] + compact('erreurs', 'valeurs', 'idModif', 'lieux'));
