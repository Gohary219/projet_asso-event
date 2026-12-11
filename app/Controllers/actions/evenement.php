<?php
// Contrôleur : fiche d'un événement
// Code de Matthias Bruey, complété par Enayatullah Gohary
require_once RACINE . '/config/bdd.php';
require_once RACINE . '/app/Models/agenda.php';

        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

        if ($id === false) {
            http_response_code(400);
            die("Identifiant d'événement invalide.");
        };

$evenement = evenement_details($pdo, $id);
        if (!$evenement) {
            $this->introuvable('Événement introuvable.');
        };

        /* Variables pour séparer le jour, le mois, l'année et l'heure de la date */
        $mois = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
         'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
 
        $debut = new DateTime($evenement['date_debut']);
        $dateTexte = $debut->format('j') . ' ' . $mois[(int) $debut->format('n')] . ' ' . $debut->format('Y') . ' à ' . $debut->format('H\hi');
        $fin = new DateTime($evenement['date_fin']);
        $dateFin = $fin->format('j') . ' ' . $mois[(int) $fin->format('n')] . ' ' . $fin->format('Y') . ' à ' . $fin->format('H\hi');

        // Corrigé : on compte seulement les inscriptions confirmées
$nbInscrits = nombre_confirmes($pdo, $id);
        $placesRestantes = $evenement['nb_places'] - $nbInscrits;

        $prix = htmlspecialchars(number_format((float) $evenement['prix'], 2, ',', ' '));
        $prix = ($evenement['prix'] > 0) ? $prix . " €" : "Gratuit";

        $titrePage = $evenement['titre'];

        // Ajouté : qui regarde la page, et l'inscription est-elle encore possible ?
        $utilisateurConnecte = $_SESSION['utilisateur'] ?? null;
        $estAnnule = $evenement['statut'] === 'annule';
        $estPasse = $debut <= new DateTime();
        $inscriptionOuverte = $evenement['statut'] === 'publie' && !$estPasse;
$peutGerer = $this->peutGerer($utilisateurConnecte, $evenement);

$this->render('evenement/afficher', [
    'titre'      => $titrePage,
    'classePage' => 'page-evenement',
] + compact('id', 'evenement', 'dateTexte', 'dateFin', 'placesRestantes', 'prix', 'estAnnule', 'estPasse', 'inscriptionOuverte', 'peutGerer'));
