<?php
require_once __DIR__ . '/admin_garde.php';
require_once __DIR__ . '/admin_repo.php';
exiger_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['id'] ?? 0);
    $role = $_POST['role'] ?? '';
    $u = admin_utilisateur_trouver($id);
    if (!$u) {
        admin_erreur(404);
    }
    if (!in_array($role, ADMIN_ROLES, true)) {
        admin_flash('erreur', 'Rôle invalide.');
    } elseif ($id === admin_id_connecte() && $role !== 'admin') {
        admin_flash('erreur', 'Vous ne pouvez pas retirer votre propre rôle d\'administrateur.');
    } elseif ($role === 'membre' && admin_utilisateur_nb_evenements($id) > 0) {
        admin_flash('erreur', $u['prenom'] . ' ' . $u['nom'] . ' a des événements : il ne peut pas redevenir simple membre.');
    } else {
        admin_utilisateur_changer_role($id, $role);
        admin_flash('succes', 'Le rôle de ' . $u['prenom'] . ' ' . $u['nom'] . ' a été modifié.');
    }
    admin_rediriger('utilisateurs.php');
}

$utilisateurs = admin_utilisateurs_liste();
$titre = 'Utilisateurs';
require __DIR__ . '/entet.php';
?>
<main class="container">
    <h1>Utilisateurs</h1>
    <?php admin_afficher_flash(); admin_menu(); ?>
    <table>
        <thead><tr><th>Nom</th><th>Email</th><th>Événements</th><th>Rôle</th></tr></thead>
        <tbody>
        <?php foreach ($utilisateurs as $u): ?>
            <tr>
                <td><?= admin_e($u['prenom'] . ' ' . $u['nom']) ?></td>
                <td><?= admin_e($u['email']) ?></td>
                <td><?= (int) $u['nb_evenements'] ?></td>
                <td>
                    <form method="post" action="utilisateurs.php">
                        <input type="hidden" name="id" value="<?= (int) $u['id_utilisateur'] ?>">
                        <select name="role" aria-label="Rôle de <?= admin_e($u['prenom'] . ' ' . $u['nom']) ?>">
                            <?php foreach (ADMIN_ROLES as $r): ?>
                                <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit">Changer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</main>
<?php require __DIR__ . '/pied.php'; ?>