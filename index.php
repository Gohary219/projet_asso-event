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
    require_once __DIR__ . "/includes/bdd.php";?>

    <header class="page-header">
        <nav class="nav" aria-label="Navigation principale">
            <div class="nav-left">
                <a class="brand" href="index.php">Asso’Event</a>
                <a href="index.php" aria-current="page">Agenda</a>
                <a href="">Mes inscriptions</a>
                <a href="">Historique</a>
                <a href="">Mes événements</a>
            </div>
            <div class="nav-right">
                <span><!-- prenom · statut compte --></span>
                <a href="">Mon compte</a>
                <a href="">Connexion</a>
            </div>
        </nav>
    </header>
    <main>
        <div class="alert">

        </div>
        <div class="head-page">
            <div>
                <h1> Agenda </h1>
                <p> Les prochains événements de l'association, du plus proche au plus lointain. </p>
            </div>
            <?php 
            $email = $_SESSION['email'];
            $requete = $pdo->prepare('SELECT role FROM utilisateur WHERE email = ?');
            $requete->execute([$email]);
            $roleCompte = $requete->fetch(); ?>
            <?php if ($roleCompte == 'organisateur'): ?>
                <a class="button" href=""> Créer un évènement </a>
            <?php endif; ?>
        </div>

        <ul class="filters" aria-label="Filtrer par catégorie">
            <li><a href="" aria-current="true"> Toutes </a> </li>
            <?php $requete = $pdo->prepare('SELECT nom_categorie FROM categorie');
            $requete->execute();
            $noms_categorie = $requete->fetchAll(); ?>
            <?php foreach ($noms_categorie as $nom_categorie): ?> 
                <li><a href=""> <?= $nom_categorie ?></a></li>
            <?php endforeach; ?>
        </ul>

        <ul class="event">
            <?php $requete = $pdo -> prepare('SELECT * FROM evenement ORDER BY date_debut ASC');
            $requete->execute();
            $evenements = $requete->fetchAll(); ?>
            <?php foreach ($evenements as $evenement): ?>
                
            <?php endforeach; ?>
        </ul>
        
    </main>

</body>
</html>