<?php
// Page « Utilisateurs » : changer le rôle d'une personne
// Code de Francia Mpemba, complété par Enayatullah Gohary
// Ajouté : le jeton CSRF des formulaires est vérifié dans AdminController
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
    admin_rediriger('/administration/utilisateurs'); // Corrigé : adresse du site
}

$utilisateurs = admin_utilisateurs_liste();
$titre = 'Utilisateurs';
// Ajouté : le nom complet des rôles
$nomsRoles = ['membre' => 'Membre', 'organisateur' => 'Organisateur', 'admin' => 'Administrateur'];
// Complété : entet.php et pied.php sont ajoutés par le site sur toutes les pages
?>
<?php // Ajouté : le design du site (classes CSS) ?>
<section class="conteneur page-entete">
    <p class="surtitre">Administration</p>
    <h1 class="titre-page">Les <em>utilisateurs</em></h1>
</section>

<div class="conteneur">
    <?php admin_afficher_flash(); admin_menu(); ?>
    <section class="panneau">
    <div class="panneau__entete">
        <h2 class="panneau__titre">Tous les comptes <span class="pastille"><?= count($utilisateurs) ?></span></h2>
        <?php // Ajouté : la recherche ?>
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
                        <?= admin_csrf() // Ajouté : protège le formulaire ?>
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