<?php
// Page « Mes inscriptions »
// Code d'Ethan Rousseau-Filippini, complété par Enayatullah Gohary
require_once __DIR__ . "/includes/config.php";
require_once __DIR__ . "/includes/bdd.php";

// Corrigé : ligne de test retirée, elle connectait tout le monde avec le compte n° 1
// Corrigé : la session est déjà ouverte par le site (session_start() retiré)
if (!isset($_SESSION["id_utilisateur"])) { header("Location: " . url("/connexion")); exit;}

// Corrigé : noms de notre base (s_inscrire, statut_inscription, liste_attente)
// Ajouté : le lieu
$requete = $pdo->prepare("
    SELECT i.id_evenement, i.statut_inscription AS statut, i.date_inscription,
           e.titre, e.date_debut, l.nom_lieu, l.ville,
           (SELECT COUNT(*) FROM s_inscrire a
            WHERE a.id_evenement = i.id_evenement AND a.statut_inscription = 'liste_attente'
              AND (a.date_inscription < i.date_inscription
                   OR (a.date_inscription = i.date_inscription AND a.id_utilisateur <= i.id_utilisateur))
           ) AS position
    FROM s_inscrire AS i
    INNER JOIN evenement AS e ON e.id_evenement = i.id_evenement
    INNER JOIN lieu AS l ON l.id_lieu = e.id_lieu
    WHERE i.id_utilisateur = ?
    ORDER BY e.date_debut DESC
");
$requete->execute([$_SESSION["id_utilisateur"]]);
$inscriptions = $requete->fetchAll();

// Ajouté : sépare les inscriptions à venir de l'historique
$aVenir = [];
$historique = [];
foreach ($inscriptions as $i) {
    if ($i["statut"] !== "annulee" && strtotime($i["date_debut"]) > time()) {
        array_unshift($aVenir, $i); // la plus proche en premier
    } else {
        $historique[] = $i;
    }
}

// Ajouté : les chiffres en haut de la page
$nbConfirmees = count(array_filter($aVenir, fn($i) => $i["statut"] === "confirmee"));
$nbAttente = count($aVenir) - $nbConfirmees;
?>
<?php // Ajouté : le design du site (classes CSS, icônes, billets) ?>
<section class="conteneur page-entete">
    <p class="surtitre" data-reveal>Mon espace</p>
    <h1 class="titre-page" data-titre-anime>Mes <em>billets</em></h1>
    <p class="intro" data-reveal>Vos prochains événements, puis votre historique.</p>
</section>

<?php // Complété : le message $_SESSION["flash"] est affiché par le site sur toutes les pages ?>
<div class="conteneur">
<?php if (empty($aVenir)): ?>
    <div class="vide" data-reveal>
        <span class="vide__icone"><?= icone('billet') ?></span>
        <h2>Aucune inscription à venir</h2>
        <p>Parcourez l'agenda et réservez votre place pour le prochain événement !</p>
        <a class="bouton bouton--principal" href="<?= e(url('/#agenda')) ?>" data-magnetique>Découvrir l'agenda</a>
    </div>
<?php else: ?>
    <?php // Ajouté : les 3 chiffres ?>
    <div class="tuiles">
        <div class="tuile" data-reveal style="--delai: 0">
            <span class="tuile__icone"><?= icone('calendrier') ?></span>
            <p class="tuile__libelle">Événements à venir</p>
            <p class="tuile__valeur" data-compteur="<?= count($aVenir) ?>"><?= count($aVenir) ?></p>
        </div>
        <div class="tuile" data-reveal style="--delai: 1">
            <span class="tuile__icone"><?= icone('coche') ?></span>
            <p class="tuile__libelle">Confirmées</p>
            <p class="tuile__valeur" data-compteur="<?= $nbConfirmees ?>"><?= $nbConfirmees ?></p>
        </div>
        <div class="tuile" data-reveal style="--delai: 2">
            <span class="tuile__icone"><?= icone('sablier') ?></span>
            <p class="tuile__libelle">En liste d'attente</p>
            <p class="tuile__valeur" data-compteur="<?= $nbAttente ?>"><?= $nbAttente ?></p>
        </div>
    </div>
<?php endif; ?>

<?php // Complété : le tableau devient une liste de billets, affichée 2 fois (à venir, historique) ?>
<?php foreach (["" => $aVenir, "Historique" => $historique] as $nom => $inscriptions): ?>
    <?php if (empty($inscriptions)) continue; ?>
    <?php if ($nom !== ""): ?>
        <h2 class="titre-section" style="margin: 3rem 0 1.5rem"><?= e($nom) ?></h2>
    <?php endif; ?>

    <ol class="billets">
        <?php foreach ($inscriptions as $i): ?>
            <?php $date = morceaux_date($i["date_debut"]); ?>
            <li class="ticket" data-reveal>
                <div class="ticket__date" aria-hidden="true">
                    <span><?= e(mb_substr($date['jourSemaine'], 0, 3)) ?>.</span>
                    <strong><?= e($date['jour']) ?></strong>
                    <span><?= e($date['mois']) ?></span>
                </div>
                <div class="ticket__corps">
                <h3 class="ticket__titre"><a class="ticket__lien" href="<?= e(url("/evenement/" . $i["id_evenement"])) ?>"><?= htmlspecialchars($i["titre"]) ?></a></h3>
                <p class="ticket__infos">
                    <span><?= icone('horloge') ?>
                <?= date("d/m/Y H:i", strtotime($i["date_debut"])) ?>
                    </span>
                    <span><?= icone('lieu') ?><?= e($i["nom_lieu"]) ?> (<?= e($i["ville"]) ?>)</span>
                </p>
                <p class="ticket__meta">Inscrit(e) le <?= e(format_date_courte($i["date_inscription"])) ?></p>
                </div>
                <div class="ticket__talon">
                    <span class="badge <?= e(classe_statut($i["statut"])) ?>">
                    <?php if ($i["statut"] === "liste_attente"): ?>
                        Liste d'attente (position <?= (int) $i["position"] ?>)
                    <?php elseif ($i["statut"] === "confirmee"): ?>
                        Confirmée
                    <?php else: ?>
                        Annulée
                    <?php endif; ?>
                    </span>
                    <?php // Corrigé : pas de bouton Annuler pour un événement passé ?>
                    <?php if ($i["statut"] !== "annulee" && strtotime($i["date_debut"]) > time()): ?>
                        <form method="post" action="<?= e(url("/annuler-inscription")) ?>"
                              onsubmit="return confirm('Annuler cette inscription ? Vous ne pourrez pas vous réinscrire.')">
                            <input type="hidden" name="csrf" value="<?= e(App\Core\Csrf::jeton()) ?>">
                            <input type="hidden" name="id_evenement" value="<?= $i["id_evenement"] ?>">
                            <button type="submit" class="bouton bouton--secondaire bouton--petit">Annuler</button>
                        </form>
                    <?php endif; ?>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>
<?php endforeach; ?>
</div>