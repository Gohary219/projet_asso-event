<?php
// Vue : page « Mes événements »
// Code de David Moupaya, complété par Enayatullah Gohary
?>
<section class="conteneur page-entete">
    <p class="surtitre" data-reveal>Espace organisateur</p>
    <h1 class="titre-page" data-titre-anime>Mes <em>événements</em></h1>
    <p data-reveal><a class="bouton bouton--principal" href="<?= e(url('/evenement/creer')) ?>">Créer un événement</a></p>
</section>

<div class="conteneur">

    <?php if (empty($evenements)): ?>
        <div class="vide">
            <span class="vide__icone"><?= icone('calendrier') ?></span>
            <h2>Vous n'avez créé aucun événement pour le moment.</h2>
        </div>
    <?php else: ?>
        <section class="panneau" data-reveal><div class="tableau-conteneur">
        <table class="tableau">
            <thead>
                <tr>
                    <th>Titre</th>
                    <th>Début</th>
                    <th>Statut</th>
                    <th class="nombre">Confirmés</th>
                    <th class="nombre">En attente</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($evenements as $evt): ?>
                    <?php $statut = $evt['statut'] ?? ''; ?>
                    <?php $estPasse = strtotime($evt['date_debut']) <= time(); ?>
                    <tr>
                        <td><strong><?= e($evt['titre'] ?? '') ?></strong></td>
                        <td><?= e(format_date_courte($evt['date_debut'])) ?></td>
                        <td><span class="badge <?= e($badges[$statut] ?? '') ?>"><?= e($noms[$statut] ?? $statut) ?></span></td>
                        <td class="nombre"><?= (int) ($evt['nb_confirmes'] ?? 0) ?></td>
                        <td class="nombre"><?= (int) ($evt['nb_attente'] ?? 0) ?></td>
                        <td>
                            <div class="actions">
                            <?php // Corrigé : un événement passé ou annulé ne se modifie plus ?>
                            <?php if ($statut === 'brouillon' || ($statut === 'publie' && !$estPasse)): ?>
                            <a class="lien-souligne" href="<?= e(url('/evenement/' . (int) $evt['id_evenement'] . '/modifier')) ?>">Modifier</a>
                            <?php endif; ?>
                            <a class="lien-souligne" href="<?= e(url('/evenement/' . (int) $evt['id_evenement'] . '/inscrits')) ?>">Inscrits</a>

                            <?php if ($statut === 'brouillon'): ?>
                                <form method="post" action="<?= e(url('/mes-evenements')) ?>"
                                      onsubmit="return confirm('Publier cet événement ?')">
                                    <input type="hidden" name="csrf" value="<?= e(App\Core\Csrf::jeton()) ?>">
                                    <input type="hidden" name="id_evenement" value="<?= (int) $evt['id_evenement'] ?>">
                                    <input type="hidden" name="action" value="publier">
                                    <button type="submit" class="bouton bouton--secondaire bouton--petit">Publier</button>
                                </form>

                                <form method="post" action="<?= e(url('/mes-evenements')) ?>"
                                      onsubmit="return confirm('Supprimer cet événement ?')">
                                    <input type="hidden" name="csrf" value="<?= e(App\Core\Csrf::jeton()) ?>">
                                    <input type="hidden" name="id_evenement" value="<?= (int) $evt['id_evenement'] ?>">
                                    <input type="hidden" name="action" value="supprimer">
                                    <button type="submit" class="bouton bouton--secondaire bouton--petit">Supprimer</button>
                                </form>
                            <?php endif; ?>

                            <?php // Corrigé : Annuler seulement si l'événement est publié et à venir ?>
                            <?php if ($statut === 'publie' && !$estPasse): ?>
                                <form method="post" action="<?= e(url('/mes-evenements')) ?>"
                                      onsubmit="return confirm('Annuler cet événement ?')">
                                    <input type="hidden" name="csrf" value="<?= e(App\Core\Csrf::jeton()) ?>">
                                    <input type="hidden" name="id_evenement" value="<?= (int) $evt['id_evenement'] ?>">
                                    <input type="hidden" name="action" value="annuler">
                                    <button type="submit" class="bouton bouton--secondaire bouton--petit">Annuler</button>
                                </form>
                            <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div></section>
    <?php endif; ?>
</div>
