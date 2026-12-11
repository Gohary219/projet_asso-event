<?php
// Routes du site : méthode HTTP + chemin => [contrôleur, méthode]
// {id} correspond à un nombre (ex : /evenement/5)

use App\Controllers\AdminController;
use App\Controllers\AgendaController;
use App\Controllers\AssistantController;
use App\Controllers\CompteController;
use App\Controllers\EvenementController;
use App\Controllers\InscriptionController;
use App\Controllers\OrganisateurController;

/** @var \App\Core\Router $router */

$router->get('/',               [AgendaController::class,    'index']);
$router->get('/evenement/{id}', [EvenementController::class, 'afficher']);

$router->get('/connexion',      [CompteController::class, 'formulaireConnexion']);
$router->post('/connexion',     [CompteController::class, 'connecter']);
$router->get('/creer-compte',   [CompteController::class, 'formulaireCreation']);
$router->post('/creer-compte',  [CompteController::class, 'creer']);
$router->get('/email-confirmation', [CompteController::class, 'emailConfirmation']);
$router->post('/deconnexion',   [CompteController::class, 'deconnecter']);

$router->post('/evenement/{id}/inscription', [InscriptionController::class, 'inscrire']);
$router->get('/mes-inscriptions',            [InscriptionController::class, 'mesInscriptions']);
$router->post('/annuler-inscription',          [InscriptionController::class, 'annuler']);

$router->get('/evenement/{id}/inscrits', [OrganisateurController::class, 'inscrits']);

// Espace organisateur (fichiers de David)
$router->get('/mes-evenements',           [OrganisateurController::class, 'mesEvenements']);
$router->post('/mes-evenements',          [OrganisateurController::class, 'mesEvenements']);
$router->get('/evenement/creer',          [OrganisateurController::class, 'creer']);
$router->post('/evenement/creer',         [OrganisateurController::class, 'creer']);
$router->get('/evenement/{id}/modifier',  [OrganisateurController::class, 'modifier']);
$router->post('/evenement/{id}/modifier', [OrganisateurController::class, 'modifier']);

$router->post('/assistant', [AssistantController::class, 'repondre']);

$router->get('/bilan',          [AdminController::class, 'bilan']);
$router->get('/administration', [AdminController::class, 'controle']);

// Administration (fichiers de Francia)
foreach (['lieux', 'categories', 'utilisateurs'] as $page) {
    $router->get('/administration/' . $page,  [AdminController::class, $page]);
    $router->post('/administration/' . $page, [AdminController::class, $page]);
}
