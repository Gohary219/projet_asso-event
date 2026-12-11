<?php
// Garde de l'administration + utilitaires (membre 5)

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/bdd.php'; // définit $pdo

function admin_pdo(): PDO
{
    global $pdo;
    return $pdo;
}

// À ADAPTER : clé de session qui contient l'id de l'utilisateur connecté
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
    header('Location: ' . $url);
    exit;
}

function admin_erreur(int $code)
{
    http_response_code($code);
    require __DIR__ . '/entet.php';
    echo '<main class="container"><h1>' . $code . ' – '
        . ($code === 404 ? 'Page introuvable' : 'Accès interdit') . '</h1>';
    echo $code === 404
        ? '<p>La ressource demandée n\'existe pas.</p>'
        : '<p>Cet espace est réservé aux administrateurs.</p>';
    echo '</main>';
    require __DIR__ . '/pied.php';
    exit;
}

function exiger_admin(): void
{
    $id = admin_id_connecte();
    if ($id === null) {
        admin_rediriger('../connexion.php'); // À ADAPTER : page de connexion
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
        echo '<div class="flash flash-' . admin_e($f['type']) . '">' . admin_e($f['message']) . '</div>';
    }
    unset($_SESSION['admin_flash']);
}

function admin_menu(): void
{
    echo '<nav class="admin-menu">'
        . '<a href="bilan.php">Bilan</a> · <a href="controle.php">Contrôle</a> · '
        . '<a href="lieux.php">Lieux</a> · <a href="categories.php">Catégories</a> · '
        . '<a href="utilisateurs.php">Utilisateurs</a></nav>';
}

function admin_argent($montant): string
{
    return number_format((float) $montant, 2, ',', ' ') . ' €';
}

function admin_date(string $dateSql): string
{
    return (new DateTime($dateSql))->format('d/m/Y H:i');
}