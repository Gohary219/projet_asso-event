<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Mailer;
use App\Core\Session;
use App\Core\View;
use App\Models\Utilisateur;
use DateTime;
use PDOException;

final class CompteController extends Controller
{
    // --- Connexion ---

    public function formulaireConnexion(): void
    {
        $this->redirigerSiConnecte();
        $this->afficherConnexion();
    }

    public function connecter(): void
    {
        $this->redirigerSiConnecte();

        $email = trim((string) ($_POST['email'] ?? ''));
        $mdp   = (string) ($_POST['mot_de_passe'] ?? '');

        if (!$this->csrfValide()) {
            $this->afficherConnexion($email, 'Votre session a expiré. Merci de renvoyer le formulaire.');
            return;
        }
        if ($email === '' || $mdp === '') {
            $this->afficherConnexion($email, 'Merci de saisir votre adresse email et votre mot de passe.');
            return;
        }

        $compte = (new Utilisateur())->trouverParEmail($email);

        // Même message dans les deux cas : on ne révèle pas quels emails existent
        if ($compte === null || !password_verify($mdp, $compte['mot_de_passe'])) {
            $this->afficherConnexion($email, 'Adresse email ou mot de passe incorrect.');
            return;
        }

        Session::connecter(['id' => $compte['id_utilisateur']] + $compte);
        Session::flash('succes', 'Bonjour ' . $compte['prenom'] . ', vous êtes connecté(e) !');
        $this->rediriger('/');
    }

    // --- Création de compte ---

    public function formulaireCreation(): void
    {
        $this->redirigerSiConnecte();
        $this->afficherCreation();
    }

    // RG1 champs obligatoires, RG2 email unique, RG3 mot de passe haché
    public function creer(): void
    {
        $this->redirigerSiConnecte();

        // Réaffichées en cas d'erreur (sauf les mots de passe)
        $saisie = [];
        foreach (['nom', 'prenom', 'email', 'date_naissance'] as $champ) {
            $saisie[$champ] = trim((string) ($_POST[$champ] ?? ''));
        }
        $mdp          = (string) ($_POST['mot_de_passe'] ?? '');
        $confirmation = (string) ($_POST['confirmation'] ?? '');

        $erreurs = $this->validerCreation($saisie, $mdp, $confirmation);

        if (count($erreurs) === 0) {
            try {
                $id = (new Utilisateur())->creer(
                    $saisie['nom'], $saisie['prenom'], $saisie['email'], $mdp, $saisie['date_naissance']
                );

                Session::connecter([
                    'id'     => $id,
                    'nom'    => $saisie['nom'],
                    'prenom' => $saisie['prenom'],
                    'email'  => $saisie['email'],
                    'role'   => 'membre',
                ]);
                $envoye = $this->envoyerEmailBienvenue($saisie);

                Session::flash('succes', 'Bienvenue ' . $saisie['prenom'] . ' ! Votre compte est créé.'
                    . ($envoye ? ' Un email de confirmation vous a été envoyé (pensez à regarder dans les spams).' : ''));
                $this->rediriger($envoye ? '/' : '/email-confirmation');
            } catch (PDOException $erreur) {
                if ($erreur->getCode() === '23000') {
                    $erreurs[] = 'Un compte existe déjà avec cette adresse email. Connectez-vous ou utilisez une autre adresse.';
                } else {
                    error_log("[Asso'Event] Création de compte : " . $erreur->getMessage());
                    $erreurs[] = "Le compte n'a pas pu être créé suite à un problème technique. Merci de réessayer plus tard.";
                }
            }
        }

        $this->afficherCreation($saisie, $erreurs);
    }

    /** Email de confirmation : un échec d'envoi n'empêche pas la création du compte */
    private function envoyerEmailBienvenue(array $saisie): bool
    {
        $html = View::generer('emails/bienvenue', $saisie);
        $texte = "Bienvenue {$saisie['prenom']} !\n\n"
            . 'Votre compte ' . NOM_SITE . " est prêt. Vous pouvez dès maintenant vous inscrire aux événements.\n\n"
            . "Identifiant de connexion : {$saisie['email']}\n"
            . 'Agenda : ' . url_absolue('/') . "\n";

        return Mailer::envoyer($saisie['email'], 'Bienvenue sur ' . NOM_SITE . ' : votre compte est créé', $html, $texte);
    }

    /** Sans serveur d'envoi, l'utilisateur lit son email sur le site */
    public function emailConfirmation(): void
    {
        $utilisateur = $this->exigerConnexion();

        $this->render('compte/email', [
            'titre'  => 'Email de confirmation',
            'email'  => $utilisateur['email'],
            'apercu' => View::generer('emails/bienvenue', $utilisateur),
        ]);
    }

    // --- Déconnexion (en POST car elle modifie la session) ---

    public function deconnecter(): void
    {
        if (!$this->csrfValide()) {
            Session::flash('erreur', 'La déconnexion a échoué. Merci de réessayer avec le bouton « Déconnexion ».');
            $this->rediriger('/');
        }

        Session::deconnecter();
        Session::flash('succes', 'Vous êtes déconnecté(e). À bientôt !');
        $this->rediriger('/');
    }


    private function redirigerSiConnecte(): void
    {
        if (Session::utilisateur() !== null) {
            $this->rediriger('/');
        }
    }

    private function afficherConnexion(string $email = '', string $erreur = ''): void
    {
        $this->render('compte/connexion', [
            'titre'      => 'Connexion',
            'pageActive' => 'connexion',
            'classePage' => 'page-auth',
            'email'      => $email,
            'erreur'     => $erreur,
        ], $erreur === '' ? 200 : 422);
    }

    private function afficherCreation(array $saisie = [], array $erreurs = []): void
    {
        $saisie += ['nom' => '', 'prenom' => '', 'email' => '', 'date_naissance' => ''];

        $this->render('compte/creer', [
            'titre'      => 'Créer un compte',
            'pageActive' => 'creer-compte',
            'classePage' => 'page-auth',
            'saisie'     => $saisie,
            'erreurs'    => $erreurs,
            'aujourdhui' => date('Y-m-d'),
        ], count($erreurs) === 0 ? 200 : 422);
    }

    private function validerCreation(array $saisie, string $mdp, string $confirmation): array
    {
        $erreurs = [];

        if (!$this->csrfValide()) {
            $erreurs[] = 'Votre session a expiré. Merci de renvoyer le formulaire.';
        }

        // 50 caractères maximum (dictionnaire de données)
        if ($saisie['nom'] === '' || mb_strlen($saisie['nom']) > 50) {
            $erreurs[] = 'Le nom est obligatoire (50 caractères au maximum).';
        }
        if ($saisie['prenom'] === '' || mb_strlen($saisie['prenom']) > 50) {
            $erreurs[] = 'Le prénom est obligatoire (50 caractères au maximum).';
        }

        if (filter_var($saisie['email'], FILTER_VALIDATE_EMAIL) === false || mb_strlen($saisie['email']) > 255) {
            $erreurs[] = "L'adresse email n'est pas valide.";
        }

        $naissance = DateTime::createFromFormat('!Y-m-d', $saisie['date_naissance']);
        if ($naissance === false || $naissance->format('Y-m-d') !== $saisie['date_naissance']) {
            $erreurs[] = 'La date de naissance est obligatoire et doit être une date valide.';
        } elseif ($naissance >= new DateTime('today') || $naissance < new DateTime('-120 years')) {
            $erreurs[] = "La date de naissance n'est pas plausible.";
        }

        if (mb_strlen($mdp) < 8) {
            $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères.';
        } elseif ($mdp !== $confirmation) {
            $erreurs[] = 'Les deux mots de passe ne sont pas identiques.';
        }

        return $erreurs;
    }
}
