<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;

// L'agenda (code de Matthias dans actions/agenda.php)
final class AgendaController extends Controller
{
    public function index(): void
    {
        require __DIR__ . '/actions/agenda.php';
    }
}
