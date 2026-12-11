<?php
require_once __DIR__ . "/includes/config.php";
require_once __DIR__ . "/includes/bdd.php";

session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST") { http_response_code(405); exit; }
if (!isset($_SESSION["id_utilisateur"])) { header("Location: connexion.php"); exit; }

$idUtilisateur = $_SESSION["id_utilisateur"];
$idEvenement   = filter_var($_POST["id_evenement"] ?? "", FILTER_VALIDATE_INT);

$pdo->beginTransaction();

$requete = $pdo->prepare("SELECT date_debut FROM evenement WHERE id_evenement = ? FOR UPDATE");
$requete->execute([$idEvenement]);
$dateDebut = $requete->fetchColumn();

// Impossible d'annuler si évènement déjà commencé :
if ($dateDebut === false || new DateTime($dateDebut) <= new DateTime()) {
    $pdo->rollBack();
    $_SESSION["flash"] = "Impossible d'annuler : l'évnèment a déjà commencé.";
    header("Location: inscription-utilisateur.php");
    exit;
}

$requete = $pdo->prepare("
    SELECT statut FROM inscription
    WHERE id_utilisateur = ? AND id_evenement = ? AND statut <> 'annulee'
");
$requete->execute([$idUtilisateur, $idEvenement]);
$inscription = $requete->fetch();

if ($inscription === false) {
    $pdo->rollBack();
    $_SESSION["flash"] = "Inscription introuvable.";
    header("Location: inscription-utilisateur");
    exit;
}

$requete = $pdo->prepare("UPDATE inscription SET statut = 'annulee' WHERE id_utilisateur = ? AND id_evenement = ?");
$requete->execute([$idUtilisateur, $idEvenement]);

if ($inscription["statut"] === "confirmee") {
    $requete = $pdo->prepare("
        SELECT id_utilisateur FROM inscription
        WHERE id_evenement = ? AND statut = 'attente'
        ORDER BY date_inscription ASC, id_utilisateur ASC
        LIMIT 1
    ");
    $requete->execute([$idEvenement]);
    $suivant = $requete->fetchColumn();

    if ($suivant !== false) {
        $requete = $pdo->prepare("
            UPDATE inscription SET statut = 'confirmee'
            WHERE id_utilisateur = ? AND id_evenement = ?
        ");
        $requete->execute([$suivant, $idEvenement]);
    }
}

$pdo->commit();
$_SESSION["flash"] = "Inscription annulée.";
header("Location: inscription-utilisateur.php");
exit;