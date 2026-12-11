<?php
// Contrôleur : page « Mes inscriptions »
// Code d'Ethan Rousseau-Filippini, complété par Enayatullah Gohary
require_once RACINE . '/config/bdd.php';
require_once RACINE . '/app/Models/inscriptions.php';

if (!isset($_SESSION["id_utilisateur"])) { header("Location: " . url("/connexion")); exit;}

$inscriptions = mes_inscriptions($pdo, $_SESSION["id_utilisateur"]);

// Ajouté : sépare les inscriptions à venir de l'historique
$aVenir = [];
$historique = [];
foreach ($inscriptions as $i) {
    if ($i["statut"] !== "annulee" && strtotime($i["date_debut"]) > time()) {
        array_unshift($aVenir, $i); // la plus proche en premier
    } else {
        $historique[] = $i;
    }
}

// Ajouté : les chiffres en haut de la page
$nbConfirmees = count(array_filter($aVenir, fn($i) => $i["statut"] === "confirmee"));
$nbAttente = count($aVenir) - $nbConfirmees;

$this->render('inscription/mes-inscriptions', [
    'titre'      => 'Mes inscriptions',
    'pageActive' => 'mes-inscriptions',
    'classePage' => 'page-billets',
] + compact('inscriptions', 'aVenir', 'historique', 'nbConfirmees', 'nbAttente'));
