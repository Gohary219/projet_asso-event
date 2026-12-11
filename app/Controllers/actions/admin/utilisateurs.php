<?php
// Contrôleur : utilisateurs (changer le rôle d'une personne)
// Code de Francia Mpemba, complété par Enayatullah Gohary
require_once RACINE . '/app/Core/administration.php';
require_once RACINE . '/app/Models/administration.php';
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
    admin_rediriger('/administration/utilisateurs');
}

$utilisateurs = admin_utilisateurs_liste();
$titre = 'Utilisateurs';
$nomsRoles = ['membre' => 'Membre', 'organisateur' => 'Organisateur', 'admin' => 'Administrateur'];

admin_afficher_flash();
$this->render('admin/utilisateurs', [
    'titre'      => $titre,
    'pageActive' => 'admin',
    'classePage' => 'page-admin',
] + compact('utilisateurs', 'nomsRoles'));
