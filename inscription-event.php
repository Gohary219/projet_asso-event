<?php
// S'inscrire à un événement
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
    header("Location: " . url("/evenement/" . (int) $idEvenement));
    exit;
}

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
    // Corrigé : la table s'appelle s_inscrire, et la colonne statut_inscription
    $requete = $pdo->prepare("SELECT statut_inscription AS statut FROM s_inscrire WHERE id_utilisateur = ? AND id_evenement = ?");
    $requete->execute([$idUtilisateur, $idEvenement]);
    $existante = $requete->fetch();

    if ($existante !== false && $existante["statut"] !== "annulee") {
        throw new RuntimeException("Vous êtes déjà inscrit à cet évènement.");
    }

    // Ajouté : règle RG23, pas de réinscription après une annulation
    if ($existante !== false) {
        throw new RuntimeException("Vous avez annulé cette inscription : elle ne peut pas être refaite.");
    }

    // Si il reste des places : confirmee, sinon : attente
    $requete = $pdo->prepare("SELECT COUNT(*) FROM s_inscrire WHERE id_evenement = ? AND statut_inscription = 'confirmee'");
    $requete->execute([$idEvenement]);
    $statut = ((int) $requete->fetchColumn() < $evenement["nb_places"]) ? "confirmee" : "liste_attente"; // Corrigé : nom dans la base

    // Première inscription avec INSERT (le UPDATE est retiré à cause de RG23)
        $requete = $pdo->prepare("
            INSERT INTO s_inscrire (id_utilisateur, id_evenement, date_inscription, statut_inscription)
            VALUES (?, ?, NOW(), ?)
        ");
        $requete->execute([$idUtilisateur, $idEvenement, $statut]);

    $pdo->commit();
    $message = $statut === "confirmee"
        ? "Inscription confirmée."
        : "L'évènement est complet : vous êtes en liste d'attente.";
    $type = $statut === "confirmee" ? "succes" : "info"; // Ajouté : couleur du message

// Corrigé : PDOException doit être avant RuntimeException,
// sinon le visiteur voyait le message technique de la base
} catch (PDOException $e) {
    $pdo->rollBack();
    if ((int) $e->errorInfo[1] === 1062) {
        $message = "Vous êtes déjà inscrit à cet évènement.";
        $type = "erreur";
    } else {
        throw $e;
    }
} catch (RuntimeException $e) {
    $pdo->rollBack();
    $message = $e->getMessage();
    $type = "erreur";
}

$_SESSION["flash"] = $message;
$_SESSION["flash_type"] = $type;
header("Location: " . url("/evenement/" . (int) $idEvenement)); // Corrigé : adresse du site
exit;