<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asso'Event — Agenda (accueil)</title>
    <link rel="stylesheet" href="/css/style.css">
</head>
<body>
    <?php 
    require_once __DIR__ . "/includes/bdd.php";
    $requete = $pdo -> prepare('SELECT * FROM evenement ORDER BY date_debut ASC');
    $requete->execute();
    $evenements = $requete->fetchAll(); ?>

</body>
</html>