<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Evenement;

final class AgendaController extends Controller
{
    public function index(): void
    {
        $modele = new Evenement();

        $evenements = $modele->aVenir();     // R1
        $complets   = $modele->complets();   // R3

        $idsComplets = array_map('intval', array_column($complets, 'id_evenement'));

        foreach ($evenements as &$evenement) {
            $evenement['est_complet']      = in_array((int) $evenement['id_evenement'], $idsComplets, true);
            $evenement['places_restantes'] = max(0, (int) $evenement['places_restantes']);
        }
        unset($evenement);

        // Nombre d'événements par catégorie, pour les filtres : ['Culture' => 2, ...]
        $categories = array_count_values(array_column($evenements, 'categorie'));
        ksort($categories);

        $nbGratuits = count(array_filter($evenements, fn(array $ev) => (float) $ev['prix'] == 0));

        $this->render('agenda/index', [
            'titre'      => 'Agenda',
            'pageActive' => 'agenda',
            'classePage' => 'page-accueil',
            'evenements' => $evenements,
            'complets'   => $complets,
            'categories' => $categories,
            'nbGratuits' => $nbGratuits,
        ]);
    }
}
