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
        return $messages;
    }
}
