<?php
/** @var array  $saisie      valeurs saisies : nom, prenom, email, date_naissance */
/** @var array  $erreurs     liste des messages d'erreur */
/** @var string $aujourdhui  date du jour (AAAA-MM-JJ), maximum du champ date */
/** @var string $csrf */
?>
<section class="auth">
    <div class="auth__visuel" aria-hidden="true">
        <img class="auth__photo" src="<?= e(asset('img/creer-compte.jpg')) ?>" alt="" width="1400" height="933">
        <blockquote class="auth__citation">
            <p>« Rejoindre l'asso, c'est s'offrir une année pleine de rencontres. »</p>
            <footer>L'équipe Asso'Event</footer>
        </blockquote>
    </div>

    <div class="auth__panneau">
        <form class="formulaire" method="post" action="<?= e(url('/creer-compte')) ?>" novalidate data-reveal>
            <p class="surtitre">Bienvenue</p>
            <h1 class="formulaire__titre">Créer un compte</h1>
            <p class="formulaire__intro">Rejoignez l'association pour réserver vos places aux événements.</p>

            <?php if (count($erreurs) > 0): ?>
                <div class="alerte alerte--erreur" role="alert">
                    <?= icone('alerte') ?>
                    <ul>
                        <?php foreach ($erreurs as $erreur): ?>
                            <li><?= e($erreur) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

            <div class="champs-duo">
                <div class="champ">
                    <input class="champ__saisie" type="text" id="prenom" name="prenom" value="<?= e($saisie['prenom']) ?>"
                           placeholder=" " autocomplete="given-name" required maxlength="50">
                    <label class="champ__label" for="prenom">Prénom</label>
                </div>
                <div class="champ">
                    <input class="champ__saisie" type="text" id="nom" name="nom" value="<?= e($saisie['nom']) ?>"
                           placeholder=" " autocomplete="family-name" required maxlength="50">
                    <label class="champ__label" for="nom">Nom</label>
                </div>
            </div>

            <div class="champ">
                <input class="champ__saisie" type="email" id="email" name="email" value="<?= e($saisie['email']) ?>"
                       placeholder=" " autocomplete="email" required maxlength="255">
                <label class="champ__label" for="email">Adresse email</label>
            </div>

            <div class="champ champ--fixe">
                <input class="champ__saisie" type="date" id="date_naissance" name="date_naissance"
                       value="<?= e($saisie['date_naissance']) ?>" autocomplete="bday" required max="<?= e($aujourdhui) ?>"
                       aria-describedby="aide-naissance">
                <label class="champ__label" for="date_naissance">Date de naissance</label>
                <p class="champ__aide" id="aide-naissance">Elle sert à vérifier l'accès aux événements réservés aux majeurs.</p>
            </div>

            <div class="champ champ--mdp">
                <input class="champ__saisie" type="password" id="mot_de_passe" name="mot_de_passe"
                       placeholder=" " autocomplete="new-password" required minlength="8"
                       aria-describedby="aide-mdp" data-force-mdp>
                <label class="champ__label" for="mot_de_passe">Mot de passe</label>
                <button type="button" class="champ__oeil" data-afficher-mdp="mot_de_passe" aria-label="Afficher le mot de passe" aria-pressed="false">
                    <?= icone('oeil', 'icone icone--ouvert') ?><?= icone('oeil-barre', 'icone icone--ferme') ?>
                </button>
                <div class="force" aria-hidden="true"><span class="force__barre" data-force-barre></span></div>
                <p class="champ__aide" id="aide-mdp" data-force-texte>8 caractères minimum.</p>
            </div>

            <div class="champ champ--mdp">
                <input class="champ__saisie" type="password" id="confirmation" name="confirmation"
                       placeholder=" " autocomplete="new-password" required minlength="8">
                <label class="champ__label" for="confirmation">Confirmer le mot de passe</label>
                <button type="button" class="champ__oeil" data-afficher-mdp="confirmation" aria-label="Afficher le mot de passe" aria-pressed="false">
                    <?= icone('oeil', 'icone icone--ouvert') ?><?= icone('oeil-barre', 'icone icone--ferme') ?>
                </button>
            </div>

            <button type="submit" class="bouton bouton--principal bouton--large" data-magnetique>
                Créer mon compte
            </button>

            <p class="formulaire__bas">Déjà un compte ? <a class="lien-souligne" href="<?= e(url('/connexion')) ?>">Se connecter</a></p>
        </form>
    </div>
</section>
