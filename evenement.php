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

        /* Variables pour séparer le jour, le mois, l'année et l'heure de la date */
        $mois = ['', 'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
         'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
 
        $debut = new DateTime($evenement['date_debut']);
        $dateTexte = $debut->format('j') . ' ' . $mois[(int) $debut->format('n')] . ' ' . $debut->format('Y') . ' à ' . $debut->format('H\hi');
        $fin = new DateTime($evenement['date_fin']);
        $dateFin = $fin->format('j') . ' ' . $fin->format('n') . ' ' . $fin->format('Y') . ' à ' . $fin->format('H\hi');

        $requete = $pdo->prepare('SELECT COUNT(*) FROM s_inscrire WHERE id_evenement = ?');
        $requete->execute([$id]);
        $nbInscrits = $requete->fetchColumn();
        $placesRestantes = $evenement['nb_places'] - $nbInscrits;

        $prix = htmlspecialchars($evenement['prix']);
        $prix = (htmlspecialchars($evenement['prix']) > 0) ? htmlspecialchars($evenement['prix']) . " €" : "Gratuit";

        $titrePage = $evenement['titre'] . ' – Asso’Event';
        require __DIR__ . '/includes/entet.php';
?>
    <a class="retour" href="agenda.php">Retour à l'agenda</a>
 
    <article class="evenement">
        <header class="evenement-head">
            <div class="tags">
                <span class="category"><?= htmlspecialchars($evenement['nom_categorie']) ?></span>
                <?php if ($evenement['reserve_majeurs'] == 1): ?>
                    <span class="badge-age">Réservé aux majeurs</span>
                <?php endif; ?>
            </div>
            <h1><?= htmlspecialchars($evenement['titre']) ?></h1>
        </header>

    <div class="evenement-corps">
        <section class="evenement-description">
            <h2>Description</h2>
            <p><?= htmlspecialchars($evenement['description']) ?></p>
        </section>
        <aside class="infos-evenement">
            <dl>
                <dt>Date de début</dt>
                <dd><?= $dateTexte ?></dd>
 
                <dt>Date de fin</dt>
                <dd><?= $dateFin ?></dd>
 
                <dt>Lieu</dt>
                <dd><?= htmlspecialchars($evenement['nom_lieu']) ?></dd>
 
                <dt>Tarif</dt>
                <dd><?= $prix ?></dd>
 
                <dt>Places</dt>
                <dd><?= $placesRestantes ?> restantes</dd>
            </dl>
 
            <a class="boutonn" href="inscription.php?id=<?= (int) $evenement['id_evenement'] ?>">S'inscrire</a>
        </aside>
    </div>
    </article>
<?php require __DIR__ . '/includes/pied.php'; ?>
</body>
</html>