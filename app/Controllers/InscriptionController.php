<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

// Les inscriptions (code d'Ethan dans le dossier actions/)
final class InscriptionController extends Controller
{
    public function inscrire(int $id): void
    {
        $this->exigerConnexion();
        require __DIR__ . '/actions/inscrire.php';
    }

    public function annuler(): void
    {
        $this->exigerConnexion();
        require __DIR__ . '/actions/annuler.php';
    }

    public function mesInscriptions(): void
    {
        $this->exigerConnexion();
        require __DIR__ . '/actions/mes-inscriptions.php';
    }
}
