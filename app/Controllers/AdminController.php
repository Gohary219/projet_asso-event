<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;

// L'administration (code de Francia dans le dossier actions/admin/)
final class AdminController extends Controller
{
    public function bilan(): void
    {
        $this->verifierAcces('/bilan');
        require __DIR__ . '/actions/admin/bilan.php';
    }

    public function controle(): void
    {
        $this->verifierAcces('/administration');
        require __DIR__ . '/actions/admin/controle.php';
    }

    public function lieux(): void
    {
        $this->verifierAcces('/administration/lieux');
        require __DIR__ . '/actions/admin/lieux.php';
    }

    public function categories(): void
    {
        $this->verifierAcces('/administration/categories');
        require __DIR__ . '/actions/admin/categories.php';
    }

    public function utilisateurs(): void
    {
        $this->verifierAcces('/administration/utilisateurs');
        require __DIR__ . '/actions/admin/utilisateurs.php';
    }

    /** Réservé à l'admin, avec des formulaires protégés (CSRF) */
    private function verifierAcces(string $adresse): void
    {
        $this->exigerRole('admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$this->csrfValide()) {
            Session::flash('erreur', 'Votre session a expiré. Merci de réessayer.');
            $this->rediriger($adresse);
        }
    }
}
