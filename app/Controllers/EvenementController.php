<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class EvenementController extends Controller
{
    public function afficher(int $id): void
    {
        // Fichier de Matthias : evenement.php (à la racine du projet)
        $_GET['id'] = $id; // l'adresse /evenement/5 devient ?id=5, lu par son code
        ob_start();
        require RACINE . '/evenement.php';
        $fiche = ob_get_clean();

        $this->render('evenement/afficher', [
            'titre'      => $titrePage,
            'classePage' => 'page-evenement',
            'fiche'      => $fiche,
        ]);
    }

    // Admin, ou organisateur de cet événement (reconnu par son email, unique d'après RG2)
    private function peutGerer(?array $utilisateur, array $evenement): bool
    {
        if ($utilisateur === null) {
            return false;
        }
        return $utilisateur['role'] === 'admin'
            || ($utilisateur['role'] === 'organisateur'
                && $utilisateur['email'] === $evenement['organisateur_email']);
    }
}
