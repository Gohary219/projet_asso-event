<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Evenement;
use App\Models\Inscription;

final class EvenementController extends Controller
{
    public function afficher(int $id): void
    {
        $evenement = (new Evenement())->trouver($id);   // R2

        if ($evenement === null) {
            $this->introuvable("Cet événement n'existe pas ou n'est pas encore publié.");
        }

        $utilisateur = Session::utilisateur();
        $estAnnule   = $evenement['statut'] === 'annule';
        $estPasse    = strtotime($evenement['date_debut']) <= time();

        $this->render('evenement/afficher', [
            'titre'      => $evenement['titre'],
            'classePage' => 'page-evenement',
            'evenement'  => $evenement,
            'estAnnule'  => $estAnnule,
            'estPasse'   => $estPasse,
            // Inscriptions ouvertes seulement pour un événement publié à venir (RG26)
            'inscriptionOuverte' => $evenement['statut'] === 'publie' && !$estPasse,
            'peutGerer'          => $this->peutGerer($utilisateur, $evenement),
        ]);
    }

    /** Liste des inscrits : organisateur de l'événement ou admin. */
    public function inscrits(int $id): void
    {
        $utilisateur = $this->exigerRole('organisateur', 'admin');
        $evenement   = (new Evenement())->trouver($id);   // R2

        if ($evenement === null) {
            Session::flash('erreur', "L'événement demandé est introuvable.");
            $this->rediriger('/');
        }
        if (!$this->peutGerer($utilisateur, $evenement)) {
            Session::flash('erreur', "Seul l'organisateur de cet événement peut consulter la liste des inscrits.");
            $this->rediriger('/evenement/' . $id);
        }

        $modele      = new Inscription();
        $inscrits    = $modele->inscritsA($id);          // R5
        $teteAttente = $modele->teteListeAttente($id);   // R6

        $compteurs = ['confirmee' => 0, 'liste_attente' => 0, 'annulee' => 0];
        foreach ($inscrits as $inscrit) {
            $compteurs[$inscrit['statut_inscription']]++;
        }

        $this->render('evenement/inscrits', [
            'titre'       => 'Inscrits – ' . $evenement['titre'],
            'classePage'  => 'page-organisateur',
            'evenement'   => $evenement,
            'inscrits'    => $inscrits,
            'teteAttente' => $teteAttente,
            'compteurs'   => $compteurs,
            'placesRestantes' => max(0, (int) $evenement['nb_places'] - $compteurs['confirmee']),
        ]);
    }

    // Admin, ou organisateur de cet événement (reconnu par son email, unique d'après RG2)
    private function peutGerer(?array $utilisateur, array $evenement): bool
    {
        if ($utilisateur === null) {
            return false;
        }
        return $utilisateur['role'] === 'admin'
            || ($utilisateur['role'] === 'organisateur'
                && $utilisateur['email'] === $evenement['organisateur_email']);
    }
}
