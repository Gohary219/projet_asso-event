<?php
// Toutes les pages : en-tête de Francia + contenu de la page + pied de page de Francia
/** @var string $contenu */
require RACINE . '/includes/entet.php';
?>

<main id="contenu" class="principal">
    <?= $contenu ?>
</main>

<?php require RACINE . '/includes/pied.php'; ?>
