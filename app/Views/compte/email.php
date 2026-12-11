<?php
/** @var string $email */
/** @var string $apercu  HTML de l'email */
?>
<section class="conteneur page-entete">
    <p class="surtitre" data-reveal>Compte créé</p>
    <h1 class="titre-page" data-titre-anime>Votre email de <em>confirmation</em></h1>
    <p class="intro" data-reveal>
        Mode démonstration : l'email destiné à <?= e($email) ?> n'est pas envoyé, il est affiché ici.
    </p>
</section>

<div class="conteneur">
    <iframe class="apercu-email" title="Email de confirmation" srcdoc="<?= e($apercu) ?>"></iframe>
</div>
