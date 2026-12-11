<?php
// Page « Mes inscriptions »
// Auteur : Ethan Rousseau-Filippini
// Complété par : Enayatullah Gohary
//
// Ce qui va  : la liste, la position en attente, le bouton Annuler
// Complété   : noms de la base, design du site, sécurité CSRF

use App\Core\Database;
use App\Core\Session;

// Ethan : require "/includes/config.php" et "/includes/bdd.php"
// Complété : le site a déjà sa connexion à la base
$pdo = Database::connexion();

// Ethan : session_start();
// Ethan : $_SESSION["id_utilisateur"] = 1;
// Corrigé : cette ligne de test connectait tout le monde en admin
$membre = Session::utilisateur();
if ($membre === null) { return; }

// Corrigé : s_inscrire, statut_inscription, liste_attente (noms de notre base)
// Ajouté : le lieu (table lieu) et le tri du plus proche au plus lointain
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
    ORDER BY e.date_debut ASC
");
$requete->execute([$membre["id"]]);
$inscriptions = $requete->fetchAll();

// Ajouté : sépare les inscriptions à venir de l'historique
$aVenir     = [];
$historique = [];
foreach ($inscriptions as $i) {
    if ($i["statut"] !== "annulee" && strtotime($i["date_debut"]) > time()) {
        $aVenir[] = $i;
    } else {
        array_unshift($historique, $i); // le plus récent en premier
    }
}

// Ajouté : chiffres affichés en haut de la page
$nbConfirmees = count(array_filter($aVenir, fn($i) => $i["statut"] === "confirmee"));
$nbAttente    = count($aVenir) - $nbConfirmees;
?>
<section class="conteneur page-entete">
    <p class="surtitre" data-reveal>Mon espace</p>
    <h1 class="titre-page" data-titre-anime>Mes <em>billets</em></h1>
    <p class="intro" data-reveal>Vos prochains événements, <?= e($membre["prenom"]) ?>, puis votre historique.</p>
</section>

<?php // Le message d'Ethan ($_SESSION["flash"]) est affiché par le site, en haut de page ?>

<div class="conteneur">
    <?php if (empty($aVenir)): ?>
        <div class="vide" data-reveal>
            <span class="vide__icone"><?= icone('billet') ?></span>
            <h2>Aucune inscription à venir</h2>
            <p>Parcourez l'agenda et réservez votre place pour le prochain événement !</p>
            <a class="bouton bouton--principal" href="<?= e(url('/#agenda')) ?>" data-magnetique>
                Découvrir l'agenda
            </a>
        </div>
    <?php else: ?>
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

    <?php // Ethan : un tableau <table>. Complété : des billets, comme le reste du site ?>
    <?php foreach (["" => $aVenir, "Historique" => $historique] as $nom => $liste): ?>
        <?php if (empty($liste)) continue; ?>
        <?php if ($nom !== ""): ?>
            <h2 class="titre-section" style="margin: 3rem 0 1.5rem"><?= e($nom) ?></h2>
        <?php endif; ?>

        <ol class="billets">
            <?php foreach ($liste as $rang => $i): $date = morceaux_date($i["date_debut"]); ?>
                <li class="ticket" data-reveal style="--delai: <?= $rang % 4 ?>">
                    <div class="ticket__date" aria-hidden="true">
                        <span><?= e(mb_substr($date['jourSemaine'], 0, 3)) ?>.</span>
                        <strong><?= e($date['jour']) ?></strong>
                        <span><?= e($date['mois']) ?></span>
                    </div>

                    <div class="ticket__corps">
                        <h3 class="ticket__titre">
                            <?php // Corrigé : l'adresse de la fiche est /evenement/5 sur notre site ?>
                            <a class="ticket__lien" href="<?= e(url("/evenement/" . $i["id_evenement"])) ?>"><?= htmlspecialchars($i["titre"]) ?></a>
                        </h3>
                        <p class="ticket__infos">
                            <span><?= icone('horloge') ?><?= e(format_date($i["date_debut"])) ?></span>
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

                        <?php // Ethan : bouton affiché même pour un événement passé ?>
                        <?php // Corrigé : bouton seulement pour les événements à venir ?>
                        <?php if ($nom === ""): ?>
                        <form method="post" action="<?= e(url("/annuler-inscription")) ?>"
                              onsubmit="return confirm('Annuler cette inscription ? Vous ne pourrez pas vous réinscrire.')">
                            <?php // Ajouté : jeton de sécurité CSRF ?>
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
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

<?php
// ---------------------------------------------------------------
// CODE D'ORIGINE D'ETHAN : gardé pour montrer son travail
// return = le site s'arrête ici, la suite ne s'exécute pas
// ---------------------------------------------------------------
return;
?>
<?php
require_once __DIR__ . "/includes/config.php";
require_once __DIR__ . "/includes/bdd.php";

session_start();
$_SESSION["id_utilisateur"] = 1;
if (!isset($_SESSION["id_utilisateur"])) { header("Location: connexion.php"); exit;}

$requete = $pdo->prepare("
    SELECT i.id_evenement, i.statut, i.date_inscription,
           e.titre, e.date_debut,
           (SELECT COUNT(*) FROM inscription a
            WHERE a.id_evenement = i.id_evenement AND a.statut = 'attente'
              AND (a.date_inscription < i.date_inscription
                   OR (a.date_inscription = i.date_inscription AND a.id_utilisateur <= i.id_utilisateur))
           ) AS position
    FROM inscription AS i
    INNER JOIN evenement AS e ON e.id_evenement = i.id_evenement
    WHERE i.id_utilisateur = ?
    ORDER BY e.date_debut DESC
");
$requete->execute([$_SESSION["id_utilisateur"]]);
$inscriptions = $requete->fetchAll();
?>
<h1>Mes inscriptions</h1>

<?php if (isset($_SESSION["flash"])): ?>
    <p><?= htmlspecialchars($_SESSION["flash"]) ?></p>
    <?php unset($_SESSION["flash"]); ?>
<?php endif; ?>

<?php if (empty($inscriptions)): ?>
    <p>Vous n'avez aucune inscription.</p>
<?php else: ?>
    <table>
        <tr><th>Évènement</th><th>Date</th><th>Statut</th><th></th></tr>
        <?php foreach ($inscriptions as $i): ?>
            <tr>
                <td><a href="evenement.php?id=<?= $i["id_evenement"] ?>"><?= htmlspecialchars($i["titre"]) ?></a></td>
                <td><?= date("d/m/Y H:i", strtotime($i["date_debut"])) ?></td>
                <td>
                    <?php if ($i["statut"] === "attente"): ?>
                        Liste d'attente (position <?= (int) $i["position"] ?>)
                    <?php elseif ($i["statut"] === "confirmee"): ?>
                        Confirmée
                    <?php else: ?>
                        Annulée
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($i["statut"] !== "annulee"): ?>
                        <form method="post" action="annuler-inscription.php">
                            <input type="hidden" name="id_evenement" value="<?= $i["id_evenement"] ?>">
                            <button type="submit">Annuler</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
