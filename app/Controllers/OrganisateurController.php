<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

// L'espace organisateur utilise les 5 fichiers de David (dossier includes/)
final class OrganisateurController extends Controller
{
    // RG18 : seuls un organisateur ou un admin peuvent créer ou modifier un événement
    // exigerRole() refuse tous les autres
    public function mesEvenements(): void
    {
        $this->exigerRole('organisateur', 'admin');
        $this->page('mesevenement.php', 'Mes événements');
    }

    public function creer(): void
    {
        $this->exigerRole('organisateur', 'admin');
        $this->page('creerunevenement.php', 'Créer un événement');
    }

    public function modifier(int $id): void
    {
        $this->exigerRole('organisateur', 'admin');
        $this->page('modifierevenement.php', "Modifier l'événement", $id);
    }

    public function inscrits(int $id): void
    {
        $utilisateur = $this->exigerRole('organisateur', 'admin');

        // L'admin voit la page de Francia, l'organisateur celle de David
        $fichier = $utilisateur['role'] === 'admin' ? 'inscrits.php' : 'inscription.php';
        $this->page($fichier, 'Inscrits', $id);
    }

    /** Charge un fichier de David, puis l'affiche dans le design du site */
    private function page(string $fichier, string $titre, int $id = 0): void
    {
        $_GET['id'] = $id; // l'adresse /evenement/5/modifier devient ?id=5, lu par leur code

        ob_start();
        require RACINE . '/includes/' . $fichier;
        $page = ob_get_clean();

        $this->render('organisateur/page', [
            'titre'      => $titre,
            'pageActive' => 'mes-evenements',
            'classePage' => 'page-organisateur',
            'page'       => $page,
        ]);
    }
}
