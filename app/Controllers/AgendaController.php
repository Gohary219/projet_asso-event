<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

// L'agenda utilise le fichier de Matthias : index.php (à la racine du projet)
final class AgendaController extends Controller
{
    public function index(): void
    {
        $this->render('agenda/index', [
            'titre'      => 'Agenda',
            'pageActive' => 'agenda',
            'classePage' => 'page-accueil',
        ]);
    }
}
