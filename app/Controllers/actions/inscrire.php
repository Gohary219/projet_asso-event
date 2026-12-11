<?php
// Contrôleur : s'inscrire à un événement
// Code d'Ethan Rousseau-Filippini, complété par Enayatullah Gohary
require_once RACINE . '/config/bdd.php';
require_once RACINE . '/app/Models/inscriptions.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") { http_response_code(405); exit; }
if (!isset($_SESSION["id_utilisateur"])) { header("Location: " . url("/connexion")); exit; }

$idUtilisateur = $_SESSION["id_utilisateur"];
$idEvenement   = filter_var($_POST["id_evenement"] ?? "", FILTER_VALIDATE_INT);

// Ajouté : refuse un formulaire envoyé par un autre site (CSRF)
if (!App\Core\Csrf::estValide($_POST["csrf"] ?? null)) {
    $_SESSION["flash"] = "Votre session a expiré. Merci de réessayer.";
    $_SESSION["flash_type"] = "erreur";
    header("Location: " . url("/evenement/" . (int) $idEvenement));
    exit;
}

try {
    $statut = inscrire_utilisateur($pdo, $idUtilisateur, (int) $idEvenement);
    $message = $statut === "confirmee"
        ? "Inscription confirmée."
        : "L'évènement est complet : vous êtes en liste d'attente.";
    $type = $statut === "confirmee" ? "succes" : "info";

// Corrigé : PDOException doit être avant RuntimeException,
// sinon le visiteur voyait le message technique de la base
} catch (PDOException $e) {
    if ((int) $e->errorInfo[1] === 1062) {
        $message = "Vous êtes déjà inscrit à cet évènement.";
        $type = "erreur";
    } else {
        throw $e;
    }
} catch (RuntimeException $e) {
    $message = $e->getMessage();
    $type = "erreur";
}

$_SESSION["flash"] = $message;
$_SESSION["flash_type"] = $type;
header("Location: " . url("/evenement/" . (int) $idEvenement));
exit;
