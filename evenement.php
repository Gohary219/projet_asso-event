<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evenement</title>
</head>
<body>
    <?php require_once __DIR__ . '/includes/bdd.php'; ?>
    <?php
        $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);

        if ($id === false) {
            http_response_code(400);
            die("Identifiant d'événement invalide.");
        };

        $requete = $pdo->prepare('SELECT e.*, l.nom AS nomLieu, c.nom AS nomCategorie, u.prenom AS prenomOrganisateur, u.nom AS nomOrganisateur
        FROM evenement e
        JOIN lieu l ON l.id_lieu = e.id_lieu
        JOIN categorie c ON c.id_categorie = e.id_categorie
        JOIN utilisateur u ON u.id_utilisateur = e.id_utilisateur
        WHERE e.id_evenement = ?');
        $requete->execute([$id]);
        $evenement = $requete->fetch();


        if (!$evenement) {
            http_response_code(404);
            die('Événement introuvable.');
        };
?>
</body>
</html>