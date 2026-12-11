<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Utilisateur;

abstract class Controller
{
    /**
     * Affiche une vue dans le layout.
     * Ex : $this->render('agenda/index', ['evenements' => $evenements]);
     */
    protected function render(string $vue, array $donnees = [], int $statut = 200): void
    {
        http_response_code($statut);

        $donnees += [
            'titre'      => NOM_SITE,
            'pageActive' => '',
            'classePage' => '',
        ];

        // Données utilisées par le layout sur toutes les pages
        $donnees['utilisateurConnecte'] = Session::utilisateur();
        $donnees['messages']            = Session::lireMessages();
        $donnees['csrf']                = Csrf::jeton();

        View::render($vue, $donnees);
    }

    protected function rediriger(string $chemin): never
    {
        header('Location: ' . url($chemin));
        exit;
    }

    protected function exigerConnexion(): array
    {
        $utilisateur = Session::utilisateur();
        if ($utilisateur === null) {
            Session::flash('info', 'Connectez-vous pour accéder à cette page.');
            $this->rediriger('/connexion');
        }
        return $utilisateur;
    }

    protected function exigerRole(string ...$roles): array
    {
        $utilisateur = $this->exigerConnexion();

        // On relit le rôle dans la base : si un admin vient de le changer, c'est immédiat
        $utilisateur['role'] = (new Utilisateur())->role($utilisateur['id']) ?? '';
        $_SESSION['utilisateur']['role'] = $utilisateur['role'];

        if (!in_array($utilisateur['role'], $roles, true)) {
            Session::flash('erreur', "Vous n'avez pas les droits nécessaires pour accéder à cette page.");
            $this->rediriger('/');
        }
        return $utilisateur;
    }

    protected function csrfValide(): bool
    {
        return Csrf::estValide($_POST['csrf'] ?? null);
    }

    protected function introuvable(string $message = "Cette page n'existe pas ou a été déplacée."): never
    {
        $this->render('erreurs/404', [
            'titre'      => 'Page introuvable',
            'message'    => $message,
            'classePage' => 'page-erreur',
        ], 404);
        exit;
    }
}
