<?php
/** @var string $email   valeur saisie, réaffichée en cas d'erreur */
/** @var string $erreur  message d'erreur, ou chaîne vide */
/** @var string $csrf */
?>
<section class="auth">
    <div class="auth__visuel" aria-hidden="true">
        <img class="auth__photo" src="<?= e(asset('img/connexion.jpg')) ?>" alt="" width="1400" height="933">
        <blockquote class="auth__citation">
            <p>« Les meilleurs souvenirs de l'année commencent souvent par une inscription. »</p>
            <footer>L'équipe Asso'Event</footer>
        </blockquote>
    </div>

    <div class="auth__panneau">
        <form class="formulaire" method="post" action="<?= e(url('/connexion')) ?>" novalidate data-reveal>
            <p class="surtitre">Bon retour parmi nous</p>
            <h1 class="formulaire__titre">Connexion</h1>
            <p class="formulaire__intro">Connectez-vous pour vous inscrire aux événements et retrouver vos billets.</p>

            <?php if ($erreur !== ''): ?>
                <div class="alerte alerte--erreur" role="alert">
                    <?= icone('alerte') ?>
                    <p><?= e($erreur) ?></p>
                </div>
            <?php endif; ?>

            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

            <div class="champ">
                <input class="champ__saisie" type="email" id="email" name="email" value="<?= e($email) ?>"
                       placeholder=" " autocomplete="username" required maxlength="255" autofocus>
                <label class="champ__label" for="email">Adresse email</label>
            </div>

            <div class="champ champ--mdp">
                <input class="champ__saisie" type="password" id="mot_de_passe" name="mot_de_passe"
                       placeholder=" " autocomplete="current-password" required>
                <label class="champ__label" for="mot_de_passe">Mot de passe</label>
                <button type="button" class="champ__oeil" data-afficher-mdp="mot_de_passe" aria-label="Afficher le mot de passe" aria-pressed="false">
                    <?= icone('oeil', 'icone icone--ouvert') ?><?= icone('oeil-barre', 'icone icone--ferme') ?>
                </button>
            </div>

            <button type="submit" class="bouton bouton--principal bouton--large" data-magnetique>
                Se connecter
            </button>

            <p class="formulaire__bas">Pas encore de compte ? <a class="lien-souligne" href="<?= e(url('/creer-compte')) ?>">Créer un compte</a></p>
        </form>
    </div>
</section>
