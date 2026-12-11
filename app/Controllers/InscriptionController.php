<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Inscription;
use PDOException;

final class InscriptionController extends Controller
{
    public function inscrire(int $id): void
    {
        $utilisateur = $this->exigerConnexion();
        $retour      = '/evenement/' . $id;

        if (!$this->csrfValide()) {
            Session::flash('erreur', "Votre session a expiré. Merci de cliquer à nouveau sur « Je m'inscris ».");
            $this->rediriger($retour);
        }

        try {
            $statut = (new Inscription())->inscrire($utilisateur['id'], $id);   // R10
        } catch (PDOException $erreur) {
            error_log("[Asso'Event] Inscription : " . $erreur->getMessage());
            Session::flash('erreur', "L'inscription n'a pas pu être enregistrée suite à un problème technique. Merci de réessayer dans quelques instants.");
            $this->rediriger($retour);
        }

        if ($statut === null) {
            Session::flash('erreur',
                "Inscription impossible. Causes possibles : vous êtes déjà inscrit(e) à cet événement "
                . "(une inscription annulée ne peut pas être refaite), l'événement est réservé aux personnes "
                . "majeures le jour J, ou il n'est plus ouvert aux inscriptions."
            );
        } elseif ($statut === 'liste_attente') {
            Session::flash('info', "L'événement est complet : vous êtes inscrit(e) sur la liste d'attente. Si une place se libère, elle est proposée dans l'ordre d'inscription.");
        } else {
            Session::flash('succes', "C'est réservé ! Votre inscription est confirmée. Retrouvez-la dans « Mes inscriptions ».");
        }

        $this->rediriger($retour);
    }

    public function mesInscriptions(): void
    {
        $utilisateur  = $this->exigerConnexion();
        $inscriptions = (new Inscription())->duUtilisateur($utilisateur['id']);   // R4

        $nbConfirmees = count(array_filter(
            $inscriptions,
            fn(array $i) => $i['statut_inscription'] === 'confirmee'
        ));

        $this->render('inscription/mes-inscriptions', [
            'titre'        => 'Mes inscriptions',
            'pageActive'   => 'mes-inscriptions',
            'classePage'   => 'page-billets',
            'prenom'       => $utilisateur['prenom'],
            'inscriptions' => $inscriptions,
            'nbConfirmees' => $nbConfirmees,
            'nbAttente'    => count($inscriptions) - $nbConfirmees,
        ]);
    }
}
