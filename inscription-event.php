<?php
// S'inscrire à un événement
// Auteur : Ethan Rousseau-Filippini
// Complété par : Enayatullah Gohary
//
// Ce qui va  : toutes les vérifications (places, âge, date, déjà inscrit)
// Complété   : noms de la base, connexion du site, sécurité CSRF

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;

// Ethan : require "/includes/config.php" et "/includes/bdd.php"
// Complété : le site a déjà sa connexion à la base
$pdo = Database::connexion();

// Ethan : session_start();
// Complété : la session est déjà ouverte par le site

if ($_SERVER["REQUEST_METHOD"] !== "POST") { http_response_code(405); exit; }

// Ethan : if (!isset($_SESSION["id_utilisateur"])) { header("Location: connexion.php"); exit; }
// Corrigé : connexion.php n'existe pas, on utilise la connexion du site
$membre = Session::utilisateur();
if ($membre === null) { header("Location: " . url("/connexion")); exit; }

$idUtilisateur = $membre["id"];
$idEvenement   = filter_var($_POST["id_evenement"] ?? "", FILTER_VALIDATE_INT);

// Ajouté : refuse un formulaire envoyé par un autre site (CSRF)
if (!Csrf::estValide($_POST["csrf"] ?? null)) {
    Session::flash("erreur", "Votre session a expiré. Merci de réessayer.");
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
    // Ethan : SELECT statut FROM inscription
    // Corrigé : dans notre base, c'est statut_inscription et s_inscrire
    $requete = $pdo->prepare("SELECT statut_inscription AS statut FROM s_inscrire WHERE id_utilisateur = ? AND id_evenement = ?");
    $requete->execute([$idUtilisateur, $idEvenement]);
    $existante = $requete->fetch();

    if ($existante !== false && $existante["statut"] !== "annulee") {
        throw new RuntimeException("Vous êtes déjà inscrit à cet évènement.");
    }

    // Ajouté : règle RG23, pas de réinscription après une annulation
    // (remplace le UPDATE d'Ethan qui réinscrivait la personne)
    // Ethan : UPDATE inscription SET statut = ?, date_inscription = NOW()
    //         WHERE id_utilisateur = ? AND id_evenement = ?
    if ($existante !== false) {
        throw new RuntimeException("Vous avez annulé cette inscription : elle ne peut pas être refaite.");
    }

    // Si il reste des places : confirmee, sinon : attente
    // Corrigé : "attente" s'écrit "liste_attente" dans notre base
    $requete = $pdo->prepare("SELECT COUNT(*) FROM s_inscrire WHERE id_evenement = ? AND statut_inscription = 'confirmee'");
    $requete->execute([$idEvenement]);
    $statut = ((int) $requete->fetchColumn() < $evenement["nb_places"]) ? "confirmee" : "liste_attente";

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

// Corrigé : PDOException passe en premier, sinon le visiteur
// voyait le message technique de la base
} catch (PDOException $e) {
    $pdo->rollBack();
    if ((int) $e->errorInfo[1] === 1062) {
        $message = "Vous êtes déjà inscrit à cet évènement.";
        $type    = "erreur";
    } else {
        throw $e;
    }
} catch (RuntimeException $e) {
    $pdo->rollBack();
    $message = $e->getMessage();
    $type    = "erreur";
}

// Ethan : $_SESSION["flash"] = $message;
// Complété : message affiché avec le design du site
Session::flash($type, $message);
header("Location: " . url("/evenement/" . (int) $idEvenement));
exit;
