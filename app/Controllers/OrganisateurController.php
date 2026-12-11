<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

// L'espace organisateur utilise les 5 fichiers de David (dossier includes/)
final class OrganisateurController extends Controller
{
    // RG18 : seuls un organisateur ou un admin peuvent créer ou modifier un événement
    // exigerRole() refuse tous les autres
    public function mesEvenements(): void
    {
        $this->page('mesevenement.php', 'Mes événements', $this->exigerRole('organisateur', 'admin'));
    }

    public function creer(): void
    {
        $this->page('creerunevenement.php', 'Créer un événement', $this->exigerRole('organisateur', 'admin'));
    }

    public function modifier(int $id): void
    {
        $this->page('modifierevenement.php', "Modifier l'événement", $this->exigerRole('organisateur', 'admin'), $id);
    }

    public function inscrits(int $id): void
    {
        $utilisateur = $this->exigerRole('organisateur', 'admin');

        // L'admin voit la page de Francia, l'organisateur celle de David
        $fichier = $utilisateur['role'] === 'admin' ? 'inscrits.php' : 'inscription.php';
        $this->page($fichier, 'Inscrits', $utilisateur, $id);
    }

    /** Charge un fichier de David, puis l'affiche dans le design du site */
    private function page(string $fichier, string $titre, array $utilisateur, int $id_evenement = 0): void
    {
        $pdo = Database::connexion();
        require_once RACINE . '/includes/espaceorganisateur.php';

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
