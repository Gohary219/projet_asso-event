<?php

declare(strict_types=1);

namespace App\Core;

// Jeton secret ajouté à chaque formulaire POST : un autre site ne peut pas
// envoyer de formulaire à notre place sans le connaître.
final class Csrf
{
    public static function jeton(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    public static function estValide(mixed $jetonRecu): bool
    {
        return is_string($jetonRecu)
            && !empty($_SESSION['csrf'])
            && hash_equals($_SESSION['csrf'], $jetonRecu);
    }
}
