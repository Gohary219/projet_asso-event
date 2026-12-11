<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    private const DOSSIER = RACINE . '/app/Views/';

    /** Génère la vue de la page, puis le layout qui l'affiche dans $contenu. */
    public static function render(string $vue, array $donnees = []): void
    {
        $donnees['contenu'] = self::generer($vue, $donnees);
        echo self::generer('layout', $donnees);
    }

    public static function generer(string $vue, array $donnees = []): string
    {
        $fichier = self::DOSSIER . $vue . '.php';
        if (!is_file($fichier)) {
            throw new \RuntimeException("Vue introuvable : $vue");
        }

        ob_start();
        try {
            // Fonction isolée : la vue ne voit que ses propres variables
            (static function (string $__fichier, array $__donnees): void {
                extract($__donnees);
                require $__fichier;
            })($fichier, $donnees);
        } catch (\Throwable $erreur) {
            ob_end_clean();
            throw $erreur;
        }
        return (string) ob_get_clean();
    }
}
