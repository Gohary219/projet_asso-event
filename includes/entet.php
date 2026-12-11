<?php
require_once __DIR__ . '/config.php';

// À ADAPTER avec le membre 1 (connexion) : clés de session utilisées
$connecte = isset($_SESSION['id_utilisateur']);
$role = $_SESSION['role'] ?? 'membre';
$prenom = $_SESSION['prenom'] ?? '';

$pageTitre = isset($titre) ? $titre . ' – ' . APP_NAME : APP_NAME;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitre, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css">
</head>
<body>
<header class="site-header">
    <a class="logo" href="<?= BASE_URL ?>/index.php"><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></a>
    <nav>
        <a href="<?= BASE_URL ?>/index.php">Agenda</a>
        <?php if ($connecte): ?>
            <a href="<?= BASE_URL ?>/mes_inscriptions.php">Mes inscriptions</a>
            <a href="<?= BASE_URL ?>/historique.php">Historique</a>
            <?php if ($role === 'organisateur'): ?>
                <a href="<?= BASE_URL ?>/mes_evenements.php">Mes événements</a>
            <?php endif; ?>
            <?php if ($role === 'admin'): ?>
                <a href="<?= BASE_URL ?>/includes/bilan.php">Administration</a>
            <?php endif; ?>
        <?php endif; ?>
    </nav>
    <nav>
        <?php if ($connecte): ?>
            <?php if ($prenom !== ''): ?>
                <span><?= htmlspecialchars($prenom, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
            <a href="<?= BASE_URL ?>/mon_compte.php">Mon compte</a>
            <a href="<?= BASE_URL ?>/deconnexion.php">Déconnexion</a>
        <?php else: ?>
            <a href="<?= BASE_URL ?>/connexion.php">Connexion</a>
            <a href="<?= BASE_URL ?>/inscription.php">Créer un compte</a>
        <?php endif; ?>
    </nav>
</header>