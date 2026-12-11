<?php
// Vue : lieux (ajouter, modifier, supprimer)
// Code de Francia Mpemba, complété par Enayatullah Gohary
?>
<section class="conteneur page-entete">
    <p class="surtitre">Administration</p>
    <h1 class="titre-page">Les <em>lieux</em></h1>
</section>

<div class="conteneur">
    <?php admin_menu(); ?>

    <section class="panneau"><div class="tableau-conteneur">
    <table class="tableau">
        <thead><tr><th>Nom</th><th>Adresse</th><th>Ville</th><th class="nombre">Capacité</th><th class="nombre">Événements</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($lieux as $l): ?>
            <tr>
                <td><strong><?= admin_e($l['nom']) ?></strong></td>
                <td><?= admin_e($l['adresse']) ?></td>
                <td><?= admin_e($l['ville']) ?></td>
                <td class="nombre"><?= (int) $l['capacite'] ?></td>
                <td class="nombre"><?= (int) $l['nb_evenements'] ?></td>
                <td>
                    <div class="actions">
                    <a class="lien-souligne" href="<?= admin_e(url('/administration/lieux?modifier=' . (int) $l['id_lieu'] . '#formulaire')) ?>">Modifier</a>
                    <form method="post" action="<?= admin_e(url('/administration/lieux')) ?>"
                          onsubmit="return confirm('Supprimer ce lieu ?');">
                        <?= admin_csrf() ?>
                        <input type="hidden" name="action" value="supprimer">
                        <input type="hidden" name="id" value="<?= (int) $l['id_lieu'] ?>">
                        <button type="submit" class="bouton bouton--secondaire bouton--petit">Supprimer</button>
                    </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div></section>

    <form id="formulaire" class="formulaire formulaire--large" method="post" action="<?= admin_e(url('/administration/lieux')) ?><?= $idModif !== null ? '?modifier=' . (int) $idModif : '' ?>">
    <h2 class="formulaire__titre"><?= $idModif !== null ? 'Modifier le lieu' : 'Ajouter un lieu' ?></h2>
        <?php if ($erreurs): ?>
            <div class="alerte alerte--erreur" role="alert">
                <?= icone('alerte') ?>
                <ul><?php foreach ($erreurs as $erreur): ?><li><?= admin_e($erreur) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        <?= admin_csrf() ?>
        <input type="hidden" name="action" value="<?= $idModif !== null ? 'modifier' : 'ajouter' ?>">
        <?php if ($idModif !== null): ?><input type="hidden" name="id" value="<?= (int) $idModif ?>"><?php endif; ?>

        <?php foreach (['nom' => 'Nom', 'adresse' => 'Adresse', 'ville' => 'Ville', 'capacite' => 'Capacité'] as $champ => $libelle): ?>
            <div class="champ">
                <input class="champ__saisie" placeholder=" " required id="<?= $champ ?>" name="<?= $champ ?>" type="<?= $champ === 'capacite' ? 'number' : 'text' ?>"
                       value="<?= admin_e($valeurs[$champ]) ?>">
                <label class="champ__label" for="<?= $champ ?>"><?= $libelle ?></label>
            </div>
        <?php endforeach; ?>

        <button type="submit" class="bouton bouton--principal"><?= $idModif !== null ? 'Enregistrer' : 'Ajouter' ?></button>
        <?php if ($idModif !== null): ?><a class="lien-souligne" href="<?= admin_e(url('/administration/lieux')) ?>">Annuler</a><?php endif; ?>
    </form>
</div>
