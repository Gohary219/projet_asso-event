<?php
// En-tête et menu de toutes les pages (chargé par app/Views/layout.php)
// Code de Francia Mpemba, complété par Enayatullah Gohary
require_once __DIR__ . '/config.php';

// Clés de session : remplies par app/Core/Session.php
$connecte = isset($_SESSION['id_utilisateur']);
$role = $_SESSION['role'] ?? 'membre';
$prenom = $_SESSION['prenom'] ?? '';
$nom = $_SESSION['utilisateur']['nom'] ?? ''; // Ajouté

// Ajouté : souligne le lien de la page ouverte
$actif = fn(string $page): string => $page === $pageActive ? ' aria-current="page"' : '';

$pageTitre = isset($titre) ? $titre . ' – ' . APP_NAME : APP_NAME;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Billetterie de l'association étudiante : agenda des événements et inscriptions en ligne.">
    <meta name="theme-color" content="#faf8f4">
    <title><?= htmlspecialchars($pageTitre, ENT_QUOTES, 'UTF-8') ?></title>
    <?php // Ajouté : icône, polices, styles et JavaScript du site ?>
    <link rel="icon" href="<?= e(asset('img/favicon.svg')) ?>" type="image/svg+xml">

    <link rel="preload" href="<?= e(asset('fonts/fraunces.woff2')) ?>" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="<?= e(asset('fonts/inter.woff2')) ?>" as="font" type="font/woff2" crossorigin>

    <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/layout.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/composants.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/pages.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/animations.css')) ?>">

    <script>
        document.documentElement.classList.add('js');
        try {
            if (!sessionStorage.getItem('intro-vue')
                && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                document.documentElement.classList.add('intro');
            }
        } catch (e) {}
    </script>

    <script type="module" src="<?= e(asset('js/app.js')) ?>"></script>
</head>
<body class="<?= e($classePage) ?>">
<?php // Ajouté : animations du site ?>
<a class="lien-evitement" href="#contenu">Aller au contenu</a>
<div class="rideau" aria-hidden="true"><span class="rideau__logo">Asso<em>'Event</em></span></div>
<div class="progression" aria-hidden="true"><span class="progression__barre"></span></div>
<div class="curseur" aria-hidden="true"></div>

<header class="entete" data-entete>
    <div class="conteneur entete__contenu">
    <a class="logo" href="<?= BASE_URL ?>/" aria-label="<?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?>, retour à l'accueil">
        <span class="logo__marque" aria-hidden="true"><?= icone('eclat', 'logo__icone') ?></span>
        <span class="logo__texte">Asso<em>'Event</em></span>
    </a>
    <nav class="menu" id="menu-principal" aria-label="Menu principal" data-menu>
        <ul class="menu__liste">
        <li><a class="menu__lien" href="<?= BASE_URL ?>/"<?= $actif('agenda') ?>>Agenda</a></li>
        <?php if ($connecte): ?>
            <li><a class="menu__lien" href="<?= BASE_URL ?>/mes-inscriptions"<?= $actif('mes-inscriptions') ?>>Mes inscriptions</a></li>
            <?php // Ajouté : l'administrateur voit aussi « Mes événements » ?>
            <?php if ($role === 'organisateur' || $role === 'admin'): ?>
                <li><a class="menu__lien" href="<?= BASE_URL ?>/mes-evenements"<?= $actif('mes-evenements') ?>>Mes événements</a></li>
            <?php endif; ?>
            <?php if ($role === 'admin'): ?>
                <li><a class="menu__lien" href="<?= BASE_URL ?>/bilan"<?= $actif('bilan') ?>>Bilan</a></li>
                <li><a class="menu__lien" href="<?= BASE_URL ?>/administration"<?= $actif('admin') ?>>Administration</a></li>
            <?php endif; ?>
        <?php endif; ?>
        </ul>
        <div class="compte">
        <?php if ($connecte): ?>
            <?php if ($prenom !== ''): ?>
                <div class="compte__profil">
                    <span class="avatar" aria-hidden="true"><?= e(initiales($prenom, $nom)) ?></span>
                    <span class="compte__nom">
                <?= htmlspecialchars($prenom . ' ' . $nom, ENT_QUOTES, 'UTF-8') ?>
                        <small><?= e(libelle_role($role)) ?></small>
                    </span>
                </div>
            <?php endif; ?>
            <?php // Complété : la déconnexion est un formulaire protégé (CSRF) ?>
            <form method="post" action="<?= BASE_URL ?>/deconnexion">
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <button type="submit" class="bouton bouton--fantome bouton--petit" aria-label="Se déconnecter"><?= icone('sortie') ?><span>Déconnexion</span></button>
            </form>
        <?php else: ?>
            <a class="bouton bouton--fantome bouton--petit" href="<?= BASE_URL ?>/creer-compte"<?= $actif('creer-compte') ?>>Créer un compte</a>
            <a class="bouton bouton--principal bouton--petit" href="<?= BASE_URL ?>/connexion"<?= $actif('connexion') ?>>Connexion</a>
        <?php endif; ?>
        </div>
    </nav>
    <?php // Ajouté : le bouton du menu sur téléphone ?>
    <button class="burger" type="button" aria-expanded="false" aria-controls="menu-principal" data-burger>
        <span class="burger__trait" aria-hidden="true"></span>
        <span class="burger__trait" aria-hidden="true"></span>
        <span class="sr-only">Ouvrir le menu</span>
    </button>
    </div>
</header>