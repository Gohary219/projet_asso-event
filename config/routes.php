<?php
// Routes du site : méthode HTTP + chemin => [contrôleur, méthode]
// {id} correspond à un nombre (ex : /evenement/5)

use App\Controllers\AdminController;
use App\Controllers\AgendaController;
use App\Controllers\AssistantController;
use App\Controllers\CompteController;
use App\Controllers\EvenementController;
use App\Controllers\InscriptionController;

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

$router->get('/evenement/{id}/inscrits', [EvenementController::class, 'inscrits']);

$router->post('/assistant', [AssistantController::class, 'repondre']);

$router->get('/bilan',          [AdminController::class, 'bilan']);
$router->get('/administration', [AdminController::class, 'controle']);
