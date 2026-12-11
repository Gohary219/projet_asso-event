<?php
// Vue : utilisateurs (changer le rôle d'une personne)
// Code de Francia Mpemba, complété par Enayatullah Gohary
?>
<section class="conteneur page-entete">
    <p class="surtitre">Administration</p>
    <h1 class="titre-page">Les <em>utilisateurs</em></h1>
</section>

<div class="conteneur">
    <?php admin_menu(); ?>
    <section class="panneau">
    <div class="panneau__entete">
        <h2 class="panneau__titre">Tous les comptes <span class="pastille"><?= count($utilisateurs) ?></span></h2>
        <label class="recherche">
            <?= icone('recherche') ?>
            <span class="sr-only">Rechercher une personne</span>
            <input type="search" placeholder="Rechercher un nom, un email…" data-recherche="#table-utilisateurs">
        </label>
    </div>
    <div class="tableau-conteneur">
    <table class="tableau" id="table-utilisateurs">
        <thead><tr><th>Nom</th><th>Email</th><th class="nombre">Événements</th><th>Rôle</th></tr></thead>
        <tbody>
        <?php foreach ($utilisateurs as $u): ?>
            <tr>
                <td><?= admin_e($u['prenom'] . ' ' . $u['nom']) ?></td>
                <td><?= admin_e($u['email']) ?></td>
                <td class="nombre"><?= (int) $u['nb_evenements'] ?></td>
                <td>
                    <form class="actions" method="post" action="<?= admin_e(url('/administration/utilisateurs')) ?>">
                        <?= admin_csrf() ?>
                        <input type="hidden" name="id" value="<?= (int) $u['id_utilisateur'] ?>">
                        <select name="role" aria-label="Rôle de <?= admin_e($u['prenom'] . ' ' . $u['nom']) ?>">
                            <?php foreach (ADMIN_ROLES as $r): ?>
                                <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= $nomsRoles[$r] ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="bouton bouton--secondaire bouton--petit">Changer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="tableau__vide" data-recherche-vide hidden>Personne ne correspond à votre recherche.</p>
    </div>
    </section>
</div>
