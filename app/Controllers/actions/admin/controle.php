<?php
// Contrôleur : contrôle des mineurs
// Code de Francia Mpemba, complété par Enayatullah Gohary
require_once RACINE . '/app/Core/administration.php';
require_once RACINE . '/app/Models/administration.php';
exiger_admin();

$lignes = admin_controle_mineurs();

$titre = 'Contrôle';

admin_afficher_flash();
$this->render('admin/controle', [
    'titre'      => $titre,
    'pageActive' => 'admin',
    'classePage' => 'page-admin',
] + compact('lignes'));
