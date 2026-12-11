<?php
// Contrôleur : le bilan
// Code de Francia Mpemba, complété par Enayatullah Gohary
require_once RACINE . '/app/Core/administration.php';
require_once RACINE . '/app/Models/administration.php';
exiger_admin();

$recettes = admin_recettes_evenements_passes();
$taux = admin_taux_remplissage_categories();

// Ajouté : les totaux, et on cache les catégories sans événement publié
$totalRecette = array_sum(array_column($recettes, 'recette'));
$totalInscrits = array_sum(array_column($recettes, 'nb_confirmes'));
$taux = array_filter($taux, fn($t) => $t['places'] > 0);

$titre = 'Bilan';

admin_afficher_flash();
$this->render('admin/bilan', [
    'titre'      => $titre,
    'pageActive' => 'bilan',
    'classePage' => 'page-admin',
] + compact('recettes', 'taux', 'totalRecette', 'totalInscrits'));
