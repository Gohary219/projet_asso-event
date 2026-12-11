<?php
// Annuler une inscription
// Auteur : Ethan Rousseau-Filippini
// Complété par : Enayatullah Gohary
//
// Ce qui va  : l'annulation, et la place donnée au premier en attente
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
    Session::flash("erreur", "Impossible d'annuler : l'évènement a déjà commencé ou n'existe pas.");
    header("Location: " . url("/mes-inscriptions"));
    exit;
}

// Ethan : SELECT statut FROM inscription
// Corrigé : dans notre base, c'est statut_inscription et s_inscrire
$requete = $pdo->prepare("
    SELECT statut_inscription AS statut FROM s_inscrire
    WHERE id_utilisateur = ? AND id_evenement = ? AND statut_inscription <> 'annulee'
");
$requete->execute([$idUtilisateur, $idEvenement]);
$inscription = $requete->fetch();

if ($inscription === false) {
    $pdo->rollBack();
    Session::flash("erreur", "Inscription introuvable.");
    // Ethan : header("Location: inscription-utilisateur");
    // Corrigé : il manquait .php, la page était introuvable
    header("Location: " . url("/mes-inscriptions"));
    exit;
}

$requete = $pdo->prepare("UPDATE s_inscrire SET statut_inscription = 'annulee' WHERE id_utilisateur = ? AND id_evenement = ?");
$requete->execute([$idUtilisateur, $idEvenement]);

// Une place se libère : elle va au premier de la liste d'attente
// Corrigé : "attente" s'écrit "liste_attente" dans notre base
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

// Ethan : $_SESSION["flash"] = "Inscription annulée.";
// Complété : message affiché avec le design du site
Session::flash("succes", "Inscription annulée.");
header("Location: " . url("/mes-inscriptions"));
exit;
