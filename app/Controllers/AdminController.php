<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;

// L'administration utilise les fichiers de Francia (dossier includes/)
final class AdminController extends Controller
{
    public function bilan(): void
    {
        $this->page('bilan.php', 'Bilan', '/bilan', 'bilan');
    }

    public function controle(): void
    {
        $this->page('controle.php', 'Administration', '/administration');
    }

    public function lieux(): void
    {
        $this->page('lieux.php', 'Lieux', '/administration/lieux');
    }

    public function categories(): void
    {
        $this->page('categories.php', 'Catégories', '/administration/categories');
    }

    public function utilisateurs(): void
    {
        $this->page('utilisateurs.php', 'Utilisateurs', '/administration/utilisateurs');
    }

    /** Charge un fichier de Francia, puis l'affiche dans le design du site */
    private function page(string $fichier, string $titre, string $adresse, string $pageActive = 'admin'): void
    {
        $this->exigerRole('admin');

        // Tous les formulaires de l'administration sont protégés ici (CSRF)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$this->csrfValide()) {
            Session::flash('erreur', 'Votre session a expiré. Merci de réessayer.');
            $this->rediriger($adresse);
        }

        ob_start();
        require RACINE . '/includes/' . $fichier;
        $page = ob_get_clean();

        $this->render('organisateur/page', [
            'titre'      => $titre,
            'pageActive' => $pageActive,
            'classePage' => 'page-admin',
            'page'       => $page,
        ]);
    }
}
