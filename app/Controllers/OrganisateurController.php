<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

// L'espace organisateur (code de David dans le dossier actions/)
// RG18 : seuls un organisateur ou un admin peuvent créer ou modifier un événement
final class OrganisateurController extends Controller
{
    public function mesEvenements(): void
    {
        $this->exigerRole('organisateur', 'admin');
        require __DIR__ . '/actions/mes-evenements.php';
    }

    public function creer(): void
    {
        $this->exigerRole('organisateur', 'admin');
        require __DIR__ . '/actions/creer-evenement.php';
    }

    public function modifier(int $id): void
    {
        $this->exigerRole('organisateur', 'admin');
        $_GET['id'] = $id; // l'adresse /evenement/5/modifier devient ?id=5, lu par son code
        require __DIR__ . '/actions/modifier-evenement.php';
    }

    public function inscrits(int $id): void
    {
        $utilisateur = $this->exigerRole('organisateur', 'admin');
        $_GET['id'] = $id;

        // L'admin voit la page de Francia, l'organisateur celle de David
        if ($utilisateur['role'] === 'admin') {
            require __DIR__ . '/actions/admin/inscrits.php';
        } else {
            require __DIR__ . '/actions/inscrits.php';
        }
    }
}
