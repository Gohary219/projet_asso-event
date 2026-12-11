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
    
    $filter = filter_var($_GET['filter'] ?? '', FILTER_VALIDATE_INT);
    ?>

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
            <?php $requete = $pdo->prepare('SELECT nom_categorie, id_categorie FROM categorie');
            $requete->execute();
            $categories = $requete->fetchAll(); ?>
            <?php foreach ($categories as $categorie): ?> 
                <li><a href="index.php?filter=<?= htmlspecialchars($categorie['id_categorie']) ?>"> <?= htmlspecialchars($categorie['nom_categorie']) ?></a></li>
            <?php endforeach; ?>
        </ul>

        <ul class="events">
            <?php 
            if ($filter != '') {
                $requete = $pdo -> prepare('SELECT * FROM evenement WHERE id_categorie = ? ORDER BY date_debut ASC ');
                $requete->execute([$filter]);
                $evenements = $requete->fetchAll();
            } else {
                $requete = $pdo -> prepare('SELECT * FROM evenement ORDER BY date_debut ASC');
                $requete->execute();
                $evenements = $requete->fetchAll();
            };
            $mois = ['', 'Janv.', 'Fev.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];
            ?>
            <?php foreach ($evenements as $evenement): ?>
                <?php 
                $date = new DateTime($evenement['date_debut']);
                $jour = $date->format('j'); 
                $NomMois = $mois[(int) $date->format('n')];
                $heure = $date->format('H\hi');
                $requete = $pdo -> prepare('SELECT * FROM lieu WHERE id_lieu = ?');
                $requete -> execute($evenement['id_lieu']);
                $lieux = $requete->fetch(); 
                ?>
                <li class="event">
                    <div class="date">
                        <span class="day"><?= $jour ?></span><span class="month"><?= $NomMois ?></span>
                    </div>
                    <div class="info">
                        <div class="tags">
                            <span class="category"><?= htmlspecialchars($categories[$evenement['id_categorie']-1]['nom_categorie']); ?></span>
                            <?php if ($evenement['reserve_majeurs'] == 1): ?>
                                <span class="alert_majeur"> Réservé aux majeurs </span>
                            <?php endif; ?>
                        </div>
                        <h2><a href="/evenement.php?id=<?= (int) $evenement['id_evenement'] ?>"><?= htmlspecialchars($evenement['titre']) ?></a></h2>
                        <p class="meta"><?= $heure ?> · <?= htmlspecialchars($lieux['nom_lieu']) ?></p>
                    </div>
                    <div class="side">
                        <?php if ($evenement['prix'] == 0): ?>
                            <span class="price">Gratuit</span>
                        <?php else: ?>
                            <span class="price"><?= htmlspecialchars($evenement['prix']) ?></span>
                        <?php endif; ?>
                        <span class="places-restantes">places restantes</span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
        
    </main>
    <footer class="footer">
        <div class="">
            <span>Asso'Event – Association des étudiants</span>
            <span>Projet PHP – Bachelor 1</span>
        </div>
    </footer>

</body>
</html>