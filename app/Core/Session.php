<?php

declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function demarrer(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }

        // Les fichiers d'Ethan, Matthias et Francia lisent ces noms dans la session
        foreach (['id' => 'id_utilisateur', 'email' => 'email', 'prenom' => 'prenom', 'role' => 'role'] as $cle => $nom) {
            if (isset($_SESSION['utilisateur'][$cle])) {
                $_SESSION[$nom] = $_SESSION['utilisateur'][$cle];
            }
        }
    }

    public static function utilisateur(): ?array
    {
        return $_SESSION['utilisateur'] ?? null;
    }

    public static function connecter(array $utilisateur): void
    {
        // Nouvel identifiant de session à la connexion (fixation de session)
        session_regenerate_id(true);
        $_SESSION['utilisateur'] = [
            'id'     => (int) $utilisateur['id'],
            'nom'    => $utilisateur['nom'],
            'prenom' => $utilisateur['prenom'],
            'email'  => $utilisateur['email'],
            'role'   => $utilisateur['role'],
        ];
    }

    public static function deconnecter(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    /** Message affiché une seule fois, sur la page suivante. $type : succes, erreur ou info */
    public static function flash(string $type, string $texte): void
    {
        $_SESSION['messages'][] = ['type' => $type, 'texte' => $texte];
    }

    public static function lireMessages(): array
    {
        $messages = $_SESSION['messages'] ?? [];
        unset($_SESSION['messages']);

        // Messages du code d'Ethan : $_SESSION['flash']
        if (isset($_SESSION['flash'])) {
            $messages[] = ['type' => $_SESSION['flash_type'] ?? 'info', 'texte' => $_SESSION['flash']];
            unset($_SESSION['flash'], $_SESSION['flash_type']);
        }
        return $messages;
    }
}
