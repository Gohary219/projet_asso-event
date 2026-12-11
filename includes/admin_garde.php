<?php
// Garde de l'administration + utilitaires (membre 5)
// Code de Francia Mpemba, complété par Enayatullah Gohary

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/bdd.php'; // définit $pdo

function admin_pdo(): PDO
{
    global $pdo;
    return $pdo;
}

// id de l'utilisateur connecté
function admin_id_connecte(): ?int
{
    return isset($_SESSION['id_utilisateur']) ? (int) $_SESSION['id_utilisateur'] : null;
}

function admin_e($valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES, 'UTF-8');
}

function admin_rediriger(string $url)
{
    header('Location: ' . url($url)); // Complété : url() donne l'adresse du site
    exit;
}

function admin_erreur(int $code)
{
    // Complété : la page 404 du site, ou un message et retour à l'accueil
    if ($code === 404) {
        (new App\Controllers\ErreurController())->pageIntrouvable();
        exit;
    }
    App\Core\Session::flash('erreur', 'Cet espace est réservé aux administrateurs.');
    admin_rediriger('/');
}

function exiger_admin(): void
{
    $id = admin_id_connecte();
    if ($id === null) {
        admin_rediriger('/connexion'); // Corrigé : page de connexion du site
    }
    $st = admin_pdo()->prepare('SELECT role FROM utilisateur WHERE id_utilisateur = :id');
    $st->execute([':id' => $id]);
    if ($st->fetchColumn() !== 'admin') {
        admin_erreur(403);
    }
}

function admin_flash(string $type, string $message): void
{
    $_SESSION['admin_flash'][] = ['type' => $type, 'message' => $message];
}

function admin_afficher_flash(): void
{
    foreach ($_SESSION['admin_flash'] ?? [] as $f) {
        App\Core\Session::flash($f['type'], $f['message']); // Complété : notification du site
    }
    unset($_SESSION['admin_flash']);
}

function admin_menu(): void
{
    // Corrigé : les adresses du site. Ajouté : l'onglet de la page ouverte est en bleu
    $page = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $lien = fn($adresse, $nom) => '<a class="filtre" href="' . admin_e(url($adresse)) . '" aria-pressed="'
        . ($page === url($adresse) ? 'true' : 'false') . '">' . $nom . '</a>';
    echo '<nav class="filtres admin-menu" aria-label="Menu administration">'
        . $lien('/bilan', 'Bilan') . $lien('/administration', 'Contrôle')
        . $lien('/administration/lieux', 'Lieux') . $lien('/administration/categories', 'Catégories')
        . $lien('/administration/utilisateurs', 'Utilisateurs') . '</nav>';
}

// Ajouté : le champ caché qui protège les formulaires (CSRF)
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