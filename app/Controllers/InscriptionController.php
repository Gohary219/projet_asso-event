<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

// Les inscriptions utilisent les 3 fichiers d'Ethan (à la racine du projet)
final class InscriptionController extends Controller
{
    public function inscrire(int $id): void
    {
        $this->exigerConnexion();
        require RACINE . '/inscription-event.php';
    }

    public function annuler(): void
    {
        $this->exigerConnexion();
        require RACINE . '/annuler-inscription.php';
    }

    public function mesInscriptions(): void
    {
        $this->exigerConnexion();

        $this->render('inscription/mes-inscriptions', [
            'titre'      => 'Mes inscriptions',
            'pageActive' => 'mes-inscriptions',
            'classePage' => 'page-billets',
        ]);
    }
}
