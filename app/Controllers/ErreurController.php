<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

// Appelé par le routeur quand aucune route ne correspond
final class ErreurController extends Controller
{
    public function pageIntrouvable(): void
    {
        $this->introuvable();
    }
}
