<?php
// Contrôleur : page d'accueil, l'agenda
// Code de Matthias Bruey, complété par Enayatullah Gohary
require_once RACINE . '/config/bdd.php';
require_once RACINE . '/app/Models/agenda.php';

    $filter = filter_var($_GET['filter'] ?? '', FILTER_VALIDATE_INT);

$tous = evenements_a_venir($pdo);
    $complets = array_filter($tous, fn($ev) => $ev['places_restantes'] <= 0);
    $nbGratuits = count(array_filter($tous, fn($ev) => $ev['prix'] == 0));
    $nbParCategorie = array_count_values(array_column($tous, 'id_categorie'));
    $placesRestantes = array_column($tous, 'places_restantes', 'id_evenement');

$categories = categories_agenda($pdo);
$roleCompte = role_compte($pdo, $_SESSION['email'] ?? '');
$evenements = evenements_agenda($pdo, $filter);
foreach ($evenements as $rang => $evenement) {
    $evenements[$rang]['lieu'] = lieu_evenement($pdo, $evenement['id_lieu']);
}

$this->render('agenda/index', [
    'titre'      => 'Agenda',
    'pageActive' => 'agenda',
    'classePage' => 'page-accueil',
] + compact('filter', 'tous', 'complets', 'nbGratuits', 'nbParCategorie', 'placesRestantes', 'categories', 'roleCompte', 'evenements'));
