<?php
require_once __DIR__ . "/includes/config.php";
require_once __DIR__ . "/includes/bdd.php";

session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST") { http_response_code(405); exit; }
if (!isset($_SESSION["id_utilisateur"])) { header("Location: connexion.php"); exit; }

$idUtilisateur = $_SESSION["id_utilisateur"];
$idEvenement   = filter_var($_POST["id_evenement"] ?? "", FILTER_VALIDATE_INT);

try {
    $pdo->beginTransaction();

    $requete = $pdo->prepare("
        SELECT nb_places, statut, date_debut, reserve_majeurs
        FROM evenement WHERE id_evenement = ? FOR UPDATE
    ");
    $requete->execute([$idEvenement]);
    $evenement = $requete->fetch();

    // Si l'évènement n'est pas publique :
    if ($evenement === false || $evenement["statut"] !== "publie") {
        throw new RuntimeException("Cet évènement n'est pas ouvert aux inscriptions.");
    }

    // Si l'évènement a déjà commencé :
    $debut = new DateTime($evenement["date_debut"]);
    if ($debut <= new DateTime()) {
        throw new RuntimeException("Cet évènement a déjà commencé.");
    }

    // Si mineur à la date de l'évnènement :
    if ($evenement["reserve_majeurs"]) {
        $requete = $pdo->prepare("SELECT date_naissance FROM utilisateur WHERE id_utilisateur = ?");
        $requete->execute([$idUtilisateur]);
        $naissance = $requete->fetchColumn();

        if ($naissance === false || (new DateTime($naissance))->diff($debut)->y < 18) {
            throw new RuntimeException("Cet évènement est réservé aux personnes majeures.");
        }
    }

    // Si déjà inscrit (hors annulation) :
    $requete = $pdo->prepare("SELECT statut FROM inscription WHERE id_utilisateur = ? AND id_evenement = ?");
    $requete->execute([$idUtilisateur, $idEvenement]);
    $existante = $requete->fetch();

    if ($existante !== false && $existante["statut"] !== "annulee") {
        throw new RuntimeException("Vous êtes déjà inscrit à cet évènement.");
    }

    // Si il reste des places : confirmee, sinon : attente
    $requete = $pdo->prepare("SELECT COUNT(*) FROM inscription WHERE id_evenement = ? AND statut = 'confirmee'");
    $requete->execute([$idEvenement]);
    $statut = ((int) $requete->fetchColumn() < $evenement["nb_places"]) ? "confirmee" : "attente";

    // Réinscription avec UPDATE ou première inscription avec INSERT
    if ($existante !== false) {
        $requete = $pdo->prepare("
            UPDATE inscription SET statut = ?, date_inscription = NOW()
            WHERE id_utilisateur = ? AND id_evenement = ?
        ");
        $requete->execute([$statut, $idUtilisateur, $idEvenement]);
    } else {
        $requete = $pdo->prepare("
            INSERT INTO inscription (id_utilisateur, id_evenement, date_inscription, statut)
            VALUES (?, ?, NOW(), ?)
        ");
        $requete->execute([$idUtilisateur, $idEvenement, $statut]);
    }

    $pdo->commit();
    $message = $statut === "confirmee"
        ? "Inscription confirmée."
        : "L'évènement est complet : vous êtes en liste d'attente.";

} catch (RuntimeException $e) {
    $pdo->rollBack();
    $message = $e->getMessage();
} catch (PDOException $e) {
    $pdo->rollBack();
    if ((int) $e->errorInfo[1] === 1062) {
        $message = "Vous êtes déjà inscrit à cet évènement.";
    } else {
        throw $e;
    }
}

$_SESSION["flash"] = $message;
header("Location: evenement.php?id=" . (int) $idEvenement);
exit;