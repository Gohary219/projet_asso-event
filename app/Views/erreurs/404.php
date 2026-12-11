<?php
/** @var string $message */
?>
<section class="conteneur erreur">
    <p class="erreur__code" aria-hidden="true">404</p>
    <h1 class="titre-page" data-titre-anime>Page <em>introuvable</em></h1>
    <p class="intro" data-reveal><?= e($message) ?></p>
    <a class="bouton bouton--principal" href="<?= e(url('/')) ?>" data-magnetique data-reveal>
        <?= icone('fleche-gauche') ?> Retour à l'agenda
    </a>
</section>
