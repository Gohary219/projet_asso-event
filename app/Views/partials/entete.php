<?php
/** @var string     $pageActive */
/** @var array|null $utilisateurConnecte */
/** @var string     $csrf */

// aria-current sur le lien de la page affichée
$actif = fn(string $page): string => $page === $pageActive ? ' aria-current="page"' : '';
?>
<header class="entete" data-entete>
    <div class="conteneur entete__contenu">

        <a class="logo" href="<?= e(url('/')) ?>" aria-label="<?= e(NOM_SITE) ?>, retour à l'accueil">
            <span class="logo__marque" aria-hidden="true">
                <?= icone('eclat', 'logo__icone') ?>
            </span>
            <span class="logo__texte">Asso<em>'Event</em></span>
        </a>

        <nav class="menu" id="menu-principal" aria-label="Menu principal" data-menu>
            <ul class="menu__liste">
                <li><a class="menu__lien" href="<?= e(url('/')) ?>"<?= $actif('agenda') ?>>Agenda</a></li>

                <?php if ($utilisateurConnecte !== null): ?>
                    <li><a class="menu__lien" href="<?= e(url('/mes-inscriptions')) ?>"<?= $actif('mes-inscriptions') ?>>Mes inscriptions</a></li>

                    <?php if (in_array($utilisateurConnecte['role'], ['organisateur', 'admin'], true)): ?>
                        <li><a class="menu__lien" href="<?= e(url('/mes-evenements')) ?>"<?= $actif('mes-evenements') ?>>Mes événements</a></li>
                    <?php endif; ?>

                    <?php if ($utilisateurConnecte['role'] === 'admin'): ?>
                        <li><a class="menu__lien" href="<?= e(url('/bilan')) ?>"<?= $actif('bilan') ?>>Bilan</a></li>
                        <li><a class="menu__lien" href="<?= e(url('/administration')) ?>"<?= $actif('admin') ?>>Administration</a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <div class="compte">
                <?php if ($utilisateurConnecte !== null): ?>
                    <div class="compte__profil">
                        <span class="avatar" aria-hidden="true"><?= e(initiales($utilisateurConnecte['prenom'], $utilisateurConnecte['nom'])) ?></span>
                        <span class="compte__nom">
                            <?= e($utilisateurConnecte['prenom'] . ' ' . $utilisateurConnecte['nom']) ?>
                            <small><?= e(libelle_role($utilisateurConnecte['role'])) ?></small>
                        </span>
                    </div>
                    <form method="post" action="<?= e(url('/deconnexion')) ?>">
                        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                        <button type="submit" class="bouton bouton--fantome bouton--petit" aria-label="Se déconnecter">
                            <?= icone('sortie') ?><span>Déconnexion</span>
                        </button>
                    </form>
                <?php else: ?>
                    <a class="bouton bouton--fantome bouton--petit" href="<?= e(url('/creer-compte')) ?>"<?= $actif('creer-compte') ?>>Créer un compte</a>
                    <a class="bouton bouton--principal bouton--petit" href="<?= e(url('/connexion')) ?>"<?= $actif('connexion') ?>>Connexion</a>
                <?php endif; ?>
            </div>
        </nav>

        <button class="burger" type="button" aria-expanded="false" aria-controls="menu-principal" data-burger>
            <span class="burger__trait" aria-hidden="true"></span>
            <span class="burger__trait" aria-hidden="true"></span>
            <span class="sr-only">Ouvrir le menu</span>
        </button>
    </div>
</header>
