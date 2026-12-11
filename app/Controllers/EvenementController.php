<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

final class EvenementController extends Controller
{
    public function afficher(int $id): void
    {
        $_GET['id'] = $id; // l'adresse /evenement/5 devient ?id=5, lu par son code
        require __DIR__ . '/actions/evenement.php'; // code de Matthias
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
