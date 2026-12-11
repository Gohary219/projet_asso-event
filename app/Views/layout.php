<?php
/** @var string     $titre */
/** @var string     $classePage */
/** @var string     $pageActive */
/** @var array|null $utilisateurConnecte */
/** @var array      $messages */
/** @var string     $csrf */
/** @var string     $contenu */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Billetterie de l'association étudiante : agenda des événements et inscriptions en ligne.">
    <meta name="theme-color" content="#faf8f4">
    <title><?= e($titre) ?> | <?= e(NOM_SITE) ?></title>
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

<a class="lien-evitement" href="#contenu">Aller au contenu</a>

<div class="rideau" aria-hidden="true">
    <span class="rideau__logo">Asso<em>'Event</em></span>
</div>

<div class="progression" aria-hidden="true"><span class="progression__barre"></span></div>

<div class="curseur" aria-hidden="true"></div>

<?php require __DIR__ . '/partials/entete.php'; ?>

<main id="contenu" class="principal">
    <?= $contenu ?>
</main>

<?php require __DIR__ . '/partials/pied.php'; ?>
<?php require __DIR__ . '/partials/notifications.php'; ?>
<?php require __DIR__ . '/partials/assistant.php'; ?>

</body>
</html>
