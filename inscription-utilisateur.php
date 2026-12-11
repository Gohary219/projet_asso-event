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