<?php
// Protège l'administration + petites fonctions utiles
// Auteur : Francia Mpemba
// Complété par : Enayatullah Gohary
//
// Ce qui va  : exiger_admin() vérifie le rôle dans la base à chaque page
// Complété   : connexion, messages et adresses du site

use App\Controllers\ErreurController;
use App\Core\Database;
use App\Core\Session;

// Francia : session_start() et require 'bdd.php'
// Complété : le site a déjà ouvert la session et la connexion

function admin_pdo(): PDO
{
    // Francia : global $pdo; return $pdo;
    return Database::connexion();
}

// Francia : « À ADAPTER », elle lisait $_SESSION['id_utilisateur']
// Complété : l'utilisateur connecté de notre site
function admin_id_connecte(): ?int
{
    return Session::utilisateur()['id'] ?? null;
}

function admin_e($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

function admin_rediriger(string $url)
{
    // Complété : url() ajoute le dossier du site (/projet_php)
    header('Location: ' . url($url));
    exit;
}

function admin_erreur(int $code)
{
    // Francia : affichait sa propre page d'erreur
    // Complété : la page 404 du site, ou un message si l'accès est interdit
    if ($code === 404) {
        (new ErreurController())->pageIntrouvable();
        exit;
    }
    admin_flash('erreur', 'Cet espace est réservé aux administrateurs.');
    admin_rediriger('/');
}

function exiger_admin(): void
{
    $id = admin_id_connecte();
    if ($id === null) {
        admin_rediriger('/connexion'); // Corrigé : connexion.php n'existe pas
    }
    $st = admin_pdo()->prepare('SELECT role FROM utilisateur WHERE id_utilisateur = :id');
    $st->execute([':id' => $id]);
    if ($st->fetchColumn() !== 'admin') {
        admin_erreur(403);
    }
}

function admin_flash(string $type, string $message): void
{
    // Francia : $_SESSION['admin_flash'][] = ['type' => $type, 'message' => $message];
    // Complété : message affiché avec le design du site
    Session::flash($type, $message);
}

function admin_afficher_flash(): void
{
    foreach ($_SESSION['admin_flash'] ?? [] as $f) {
        echo '<div class="flash flash-' . admin_e($f['type']) . '">' . admin_e($f['message']) . '</div>';
    }
    unset($_SESSION['admin_flash']);
}

// Corrigé : les adresses du site. Ajouté : l'onglet de la page ouverte en surbrillance
function admin_menu(string $page): void
{
    $liens = [
        '/bilan'                       => 'Bilan',
        '/administration'              => 'Contrôle',
        '/administration/lieux'        => 'Lieux',
        '/administration/categories'   => 'Catégories',
        '/administration/utilisateurs' => 'Utilisateurs',
    ];
    echo '<nav class="filtres admin-menu" aria-label="Menu administration">';
    foreach ($liens as $adresse => $nom) {
        echo '<a class="filtre" href="' . admin_e(url($adresse)) . '" aria-pressed="'
            . ($adresse === $page ? 'true' : 'false') . '">' . $nom . '</a>';
    }
    echo '</nav>';
}

// Ajouté : le champ caché qui protège chaque formulaire (CSRF)
function admin_csrf(): string
{
    return '<input type="hidden" name="csrf" value="' . admin_e(App\Core\Csrf::jeton()) . '">';
}

function admin_argent($montant): string
{
    return number_format((float) $montant, 2, ',', ' ') . ' €';
}

function admin_date(string $dateSql): string
{
    return (new DateTime($dateSql))->format('d/m/Y H:i');
}
