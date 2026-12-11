<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

// Les inscriptions utilisent les 3 fichiers d'Ethan (à la racine du projet)
final class InscriptionController extends Controller
{
    /** S'inscrire : fichier d'Ethan */
    public function inscrire(int $id): void
    {
        $this->exigerConnexion();
        require RACINE . '/inscription-event.php';
    }

    /** Annuler : fichier d'Ethan */
    public function annuler(): void
    {
        $this->exigerConnexion();
        require RACINE . '/annuler-inscription.php';
    }

    /** Mes inscriptions : la vue charge le fichier d'Ethan */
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
