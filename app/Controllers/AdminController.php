<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Statistique;

final class AdminController extends Controller
{
    public function bilan(): void
    {
        $this->exigerRole('admin');

        $modele   = new Statistique();
        $recettes = $modele->recettes();          // R7
        $taux     = $modele->tauxRemplissage();   // R8

        $totalRecette  = array_sum(array_map(fn(array $r) => (float) $r['recette'], $recettes));
        $totalInscrits = array_sum(array_map(fn(array $r) => (int) $r['nb_confirmees'], $recettes));

        $this->render('admin/bilan', [
            'titre'         => 'Bilan',
            'pageActive'    => 'bilan',
            'classePage'    => 'page-admin',
            'recettes'      => $recettes,
            'taux'          => $taux,
            'totalRecette'  => $totalRecette,
            'totalInscrits' => $totalInscrits,
        ]);
    }

    public function controle(): void
    {
        $this->exigerRole('admin');

        $this->render('admin/controle', [
            'titre'      => 'Administration',
            'pageActive' => 'admin',
            'classePage' => 'page-admin',
            'anomalies'  => (new Statistique())->mineursAuxEvenementsMajeurs(),   // R9
        ]);
    }
}
