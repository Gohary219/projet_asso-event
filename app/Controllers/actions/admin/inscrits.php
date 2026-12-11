<?php
// Contrôleur : liste des inscrits vue par l'administrateur
// Code de Francia Mpemba, complété par Enayatullah Gohary
require_once RACINE . '/app/Core/administration.php';
require_once RACINE . '/app/Models/administration.php';
exiger_admin();

$id = (int) ($_GET['id'] ?? 0);
$evenement = admin_evenement_pour_inscrits($id);
if (!$evenement) {
    admin_erreur(404);
}
$inscrits = admin_inscrits_evenement($id);

$groupes = ['confirmee' => 'Confirmés', 'liste_attente' => 'Liste d\'attente', 'annulee' => 'Annulés'];

$titre = 'Inscrits';

admin_afficher_flash();
$this->render('admin/inscrits', [
    'titre'      => $titre,
    'pageActive' => 'mes-evenements',
    'classePage' => 'page-organisateur',
] + compact('evenement', 'inscrits', 'groupes'));
