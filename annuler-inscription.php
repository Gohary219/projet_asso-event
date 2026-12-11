<?php
// Annuler une inscription
// Code d'Ethan Rousseau-Filippini, complété par Enayatullah Gohary
require_once __DIR__ . "/includes/config.php";
require_once __DIR__ . "/includes/bdd.php";

// Corrigé : la session est déjà ouverte par le site (session_start() retiré)

if ($_SERVER["REQUEST_METHOD"] !== "POST") { http_response_code(405); exit; }
if (!isset($_SESSION["id_utilisateur"])) { header("Location: " . url("/connexion")); exit; } // Corrigé : adresse du site

$idUtilisateur = $_SESSION["id_utilisateur"];
$idEvenement   = filter_var($_POST["id_evenement"] ?? "", FILTER_VALIDATE_INT);

// Ajouté : refuse un formulaire envoyé par un autre site (CSRF)
if (!App\Core\Csrf::estValide($_POST["csrf"] ?? null)) {
    $_SESSION["flash"] = "Votre session a expiré. Merci de réessayer.";
    $_SESSION["flash_type"] = "erreur";
    header("Location: " . url("/mes-inscriptions"));
    exit;
}

$pdo->beginTransaction();

$requete = $pdo->prepare("SELECT date_debut FROM evenement WHERE id_evenement = ? FOR UPDATE");
$requete->execute([$idEvenement]);
$dateDebut = $requete->fetchColumn();

// Impossible d'annuler si évènement déjà commencé :
if ($dateDebut === false || new DateTime($dateDebut) <= new DateTime()) {
    $pdo->rollBack();
    $_SESSION["flash"] = "Impossible d'annuler : l'évènement a déjà commencé.";
    $_SESSION["flash_type"] = "erreur"; // Ajouté : couleur du message
    header("Location: " . url("/mes-inscriptions")); // Corrigé : adresse du site
    exit;
}

// Corrigé : la table s'appelle s_inscrire, et la colonne statut_inscription
$requete = $pdo->prepare("
    SELECT statut_inscription AS statut FROM s_inscrire
    WHERE id_utilisateur = ? AND id_evenement = ? AND statut_inscription <> 'annulee'
");
$requete->execute([$idUtilisateur, $idEvenement]);
$inscription = $requete->fetch();

if ($inscription === false) {
    $pdo->rollBack();
    $_SESSION["flash"] = "Inscription introuvable.";
    $_SESSION["flash_type"] = "erreur";
    header("Location: " . url("/mes-inscriptions"));
    exit;
}

$requete = $pdo->prepare("UPDATE s_inscrire SET statut_inscription = 'annulee' WHERE id_utilisateur = ? AND id_evenement = ?");
$requete->execute([$idUtilisateur, $idEvenement]);

// La place libérée va au premier de la liste d'attente (règle RG36, requête 11)
if ($inscription["statut"] === "confirmee") {
    $requete = $pdo->prepare("
        SELECT id_utilisateur FROM s_inscrire
        WHERE id_evenement = ? AND statut_inscription = 'liste_attente'
        ORDER BY date_inscription ASC, id_utilisateur ASC
        LIMIT 1
    ");
    $requete->execute([$idEvenement]);
    $suivant = $requete->fetchColumn();

    if ($suivant !== false) {
        $requete = $pdo->prepare("
            UPDATE s_inscrire SET statut_inscription = 'confirmee'
            WHERE id_utilisateur = ? AND id_evenement = ?
        ");
        $requete->execute([$suivant, $idEvenement]);
    }
}

$pdo->commit();
$_SESSION["flash"] = "Inscription annulée.";
$_SESSION["flash_type"] = "succes";
header("Location: " . url("/mes-inscriptions"));
exit;