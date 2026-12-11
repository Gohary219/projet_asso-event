<?php

declare(strict_types=1);

namespace App\Core;

// Erreur imprévue : détail dans le journal PHP, page claire pour le visiteur
final class ErrorHandler
{
    public static function installer(): void
    {
        set_exception_handler([self::class, 'gerer']);
    }

    public static function gerer(\Throwable $erreur): void
    {
        error_log(sprintf(
            "[Asso'Event] %s dans %s:%d",
            $erreur->getMessage(),
            $erreur->getFile(),
            $erreur->getLine()
        ));

        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        if (!headers_sent()) {
            http_response_code(500);
        }

        try {
            View::render('erreurs/500', [
                'titre'               => 'Service indisponible',
                'pageActive'          => '',
                'classePage'          => 'page-erreur',
                'utilisateurConnecte' => Session::utilisateur(),
                'messages'            => [],
                'csrf'                => Csrf::jeton(),
            ]);
        } catch (\Throwable) {
            echo 'Le service est momentanément indisponible. Merci de réessayer dans quelques instants.';
        }
    }
}
