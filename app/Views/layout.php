<?php
// Toutes les pages : en-tête de Francia + contenu de la page + pied de page de Francia
/** @var string $contenu */
require __DIR__ . '/partials/entet.php';
?>

<main id="contenu" class="principal">
    <?= $contenu ?>
</main>

<?php require __DIR__ . '/partials/pied.php'; ?>
