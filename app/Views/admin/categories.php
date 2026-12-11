<?php
// Vue : catégories (ajouter, renommer, supprimer)
// Code de Francia Mpemba, complété par Enayatullah Gohary
?>
<section class="conteneur page-entete">
    <p class="surtitre">Administration</p>
    <h1 class="titre-page">Les <em>catégories</em></h1>
</section>

<div class="conteneur">
    <?php admin_menu(); ?>

    <section class="panneau"><div class="tableau-conteneur">
    <table class="tableau">
        <thead><tr><th>Nom</th><th class="nombre">Événements</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($categories as $c): ?>
            <tr>
                <td><strong><?= admin_e($c['nom']) ?></strong></td>
                <td class="nombre"><?= (int) $c['nb_evenements'] ?></td>
                <td>
                    <div class="actions">
                    <a class="lien-souligne" href="<?= admin_e(url('/administration/categories?modifier=' . (int) $c['id_categorie'] . '#formulaire')) ?>">Renommer</a>
                    <form method="post" action="<?= admin_e(url('/administration/categories')) ?>"
                          onsubmit="return confirm('Supprimer cette catégorie ?');">
                        <?= admin_csrf() ?>
                        <input type="hidden" name="action" value="supprimer">
                        <input type="hidden" name="id" value="<?= (int) $c['id_categorie'] ?>">
                        <button type="submit" class="bouton bouton--secondaire bouton--petit">Supprimer</button>
                    </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div></section>

    <form id="formulaire" class="formulaire formulaire--large" method="post" action="<?= admin_e(url('/administration/categories')) ?><?= $idModif !== null ? '?modifier=' . (int) $idModif : '' ?>">
    <h2 class="formulaire__titre"><?= $idModif !== null ? 'Renommer la catégorie' : 'Ajouter une catégorie' ?></h2>
        <?php if (isset($erreurs['nom'])): ?>
            <div class="alerte alerte--erreur" role="alert"><?= icone('alerte') ?><p><?= admin_e($erreurs['nom']) ?></p></div>
        <?php endif; ?>
        <?= admin_csrf() ?>
        <input type="hidden" name="action" value="<?= $idModif !== null ? 'renommer' : 'ajouter' ?>">
        <?php if ($idModif !== null): ?><input type="hidden" name="id" value="<?= (int) $idModif ?>"><?php endif; ?>
        <div class="champ">
            <input class="champ__saisie" placeholder=" " required maxlength="50" id="nom" name="nom" type="text" value="<?= admin_e($nom) ?>">
            <label class="champ__label" for="nom">Nom</label>
        </div>
        <button type="submit" class="bouton bouton--principal"><?= $idModif !== null ? 'Enregistrer' : 'Ajouter' ?></button>
        <?php if ($idModif !== null): ?><a class="lien-souligne" href="<?= admin_e(url('/administration/categories')) ?>">Annuler</a><?php endif; ?>
    </form>
</div>
