<?php
// Vue : liste des inscrits vue par l'administrateur
// Code de Francia Mpemba, complété par Enayatullah Gohary
?>
<section class="conteneur page-entete">
    <p class="surtitre">Inscrits</p>
    <h1 class="titre-page"><?= admin_e($evenement['titre']) ?></h1>
</section>

<div class="conteneur">
    <?php admin_menu(); ?>
    <p class="intro" style="margin-bottom: 2rem">
        <?= admin_e(admin_date($evenement['date_debut'])) ?> · <?= admin_e($evenement['lieu']) ?>
        · <?= admin_e($evenement['categorie']) ?> · Organisateur : <?= admin_e($evenement['organisateur']) ?>
        · Statut : <?= admin_e($evenement['statut']) ?> · <?= (int) $evenement['nb_places'] ?> places
    </p>

    <?php foreach ($groupes as $statut => $libelle):
        $liste = array_filter($inscrits, fn($i) => $i['statut'] === $statut); ?>
        <section class="panneau">
        <div class="panneau__entete"><h2 class="panneau__titre"><?= $libelle ?> <span class="pastille"><?= count($liste) ?></span></h2></div>
        <?php if (!$liste): ?>
            <p class="tableau__vide">Aucune inscription.</p>
        <?php else: ?>
        <div class="tableau-conteneur">
        <table class="tableau">
            <thead><tr><th class="nombre">N°</th><th>Nom</th><th>Email</th><th>Inscrit le</th></tr></thead>
            <tbody>
            <?php $n = 0; foreach ($liste as $i): $n++; ?>
                <tr>
                    <td class="nombre"><?= $n ?></td>
                    <td><?= admin_e($i['prenom'] . ' ' . $i['nom']) ?></td>
                    <td><?= admin_e($i['email']) ?></td>
                    <td><?= admin_e(admin_date($i['date_inscription'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <?php endif; ?>
        </section>
    <?php endforeach; ?>
</div>
