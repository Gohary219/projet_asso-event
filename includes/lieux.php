<?php
require_once __DIR__ . '/admin_garde.php';
require_once __DIR__ . '/admin_repo.php';
exiger_admin();

$erreurs = [];
$valeurs = ['nom' => '', 'adresse' => '', 'ville' => '', 'capacite' => ''];
$idModif = isset($_GET['modifier']) ? (int) $_GET['modifier'] : null;

if ($idModif !== null) {
    $lieu = admin_lieu_trouver($idModif);
    if (!$lieu) {
        admin_erreur(404);
    }
    $valeurs = ['nom' => $lieu['nom'], 'adresse' => $lieu['adresse'], 'ville' => $lieu['ville'], 'capacite' => $lieu['capacite']];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'supprimer') {
        $id = (int) ($_POST['id'] ?? 0);
        if (!admin_lieu_trouver($id)) {
            admin_erreur(404);
        }
        if (admin_lieu_nb_evenements($id) > 0) {
            admin_flash('erreur', 'Ce lieu est utilisé par au moins un événement : suppression impossible.');
        } else {
            try {
                admin_lieu_supprimer($id);
                admin_flash('succes', 'Le lieu a été supprimé.');
            } catch (PDOException $ex) {
                admin_flash('erreur', 'Ce lieu est utilisé par un événement : suppression impossible.');
            }
        }
        admin_rediriger('lieux.php');
    }

    // Ajout ou modification
    $valeurs = [
        'nom' => trim($_POST['nom'] ?? ''),
        'adresse' => trim($_POST['adresse'] ?? ''),
        'ville' => trim($_POST['ville'] ?? ''),
        'capacite' => trim($_POST['capacite'] ?? ''),
    ];
    $id = $action === 'modifier' ? (int) ($_POST['id'] ?? 0) : null;
    if ($id !== null && !admin_lieu_trouver($id)) {
        admin_erreur(404);
    }
    $erreurs = admin_valider_lieu($valeurs, $id);
    if (!$erreurs) {
        try {
            if ($id === null) {
                admin_lieu_creer($valeurs);
                admin_flash('succes', 'Le lieu a été ajouté.');
            } else {
                admin_lieu_modifier($id, $valeurs);
                admin_flash('succes', 'Le lieu a été modifié.');
            }
            admin_rediriger('lieux.php');
        } catch (PDOException $ex) {
            $erreurs['general'] = 'Enregistrement impossible, vérifiez les valeurs saisies.';
        }
    }
    $idModif = $id; // on réaffiche le formulaire avec les erreurs et les valeurs saisies
}

$lieux = admin_lieux_liste();
$titre = 'Lieux';
require __DIR__ . '/entet.php';
?>
<main class="container">
    <h1>Lieux</h1>
    <?php admin_afficher_flash(); admin_menu(); ?>

    <table>
        <thead><tr><th>Nom</th><th>Adresse</th><th>Ville</th><th>Capacité</th><th>Événements</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($lieux as $l): ?>
            <tr>
                <td><?= admin_e($l['nom']) ?></td>
                <td><?= admin_e($l['adresse']) ?></td>
                <td><?= admin_e($l['ville']) ?></td>
                <td><?= (int) $l['capacite'] ?></td>
                <td><?= (int) $l['nb_evenements'] ?></td>
                <td>
                    <a href="lieux.php?modifier=<?= (int) $l['id_lieu'] ?>">Modifier</a>
                    <form method="post" action="lieux.php" style="display:inline"
                          onsubmit="return confirm('Supprimer ce lieu ?');">
                        <input type="hidden" name="action" value="supprimer">
                        <input type="hidden" name="id" value="<?= (int) $l['id_lieu'] ?>">
                        <button type="submit">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h2><?= $idModif !== null ? 'Modifier le lieu' : 'Ajouter un lieu' ?></h2>
    <?php if (isset($erreurs['general'])): ?><p class="erreur"><?= admin_e($erreurs['general']) ?></p><?php endif; ?>
    <form method="post" action="lieux.php<?= $idModif !== null ? '?modifier=' . (int) $idModif : '' ?>">
        <input type="hidden" name="action" value="<?= $idModif !== null ? 'modifier' : 'ajouter' ?>">
        <?php if ($idModif !== null): ?><input type="hidden" name="id" value="<?= (int) $idModif ?>"><?php endif; ?>

        <?php foreach (['nom' => 'Nom', 'adresse' => 'Adresse', 'ville' => 'Ville', 'capacite' => 'Capacité'] as $champ => $libelle): ?>
            <p>
                <label for="<?= $champ ?>"><?= $libelle ?></label><br>
                <input id="<?= $champ ?>" name="<?= $champ ?>" type="<?= $champ === 'capacite' ? 'number' : 'text' ?>"
                       value="<?= admin_e($valeurs[$champ]) ?>">
                <?php if (isset($erreurs[$champ])): ?><br><span class="erreur"><?= admin_e($erreurs[$champ]) ?></span><?php endif; ?>
            </p>
        <?php endforeach; ?>

        <button type="submit"><?= $idModif !== null ? 'Enregistrer' : 'Ajouter' ?></button>
        <?php if ($idModif !== null): ?><a href="lieux.php">Annuler</a><?php endif; ?>
    </form>
</main>
<?php require __DIR__ . '/pied.php'; ?>