<?php
// Page d'accueil : l'agenda
// Auteur : Matthias Bruey
// Complété par : Enayatullah Gohary
//
// Ce qui va  : les filtres par catégorie, le tri par date
// Complété   : connexion du site, événements à venir seulement, design
// Son code d'origine est gardé en bas de ce fichier

use App\Core\Database;

// Matthias : require_once "/includes/bdd.php" (elle visait la base « scholar »)
// Corrigé : on utilise la connexion du site
$pdo = Database::connexion();

// Code de Matthias : lit la catégorie choisie dans l'adresse (?filter=1)
$filter = filter_var($_GET['filter'] ?? '', FILTER_VALIDATE_INT);

// Code de Matthias : la liste des catégories
// Ajouté : ORDER BY, pour un ordre toujours identique
$requete = $pdo->prepare('SELECT nom_categorie, id_categorie FROM categorie ORDER BY nom_categorie');
$requete->execute();
$categories = $requete->fetchAll();

// Matthias : SELECT * FROM evenement (montrait aussi les brouillons et les événements passés)
// Corrigé : seulement les événements publiés et à venir
// Ajouté : le lieu, la catégorie et les places restantes en une seule requête
$sql = "SELECT e.*, l.nom_lieu, c.nom_categorie,
               e.nb_places - (SELECT COUNT(*) FROM s_inscrire AS i
                              WHERE i.id_evenement = e.id_evenement
                                AND i.statut_inscription = 'confirmee') AS places_restantes
        FROM evenement AS e
        JOIN lieu AS l ON l.id_lieu = e.id_lieu
        JOIN categorie AS c ON c.id_categorie = e.id_categorie
        WHERE e.statut = 'publie' AND e.date_debut > NOW()";

$requete = $pdo->prepare($sql . ' ORDER BY e.date_debut ASC');
$requete->execute();
$tous = $requete->fetchAll();

// Code de Matthias : si une catégorie est choisie, on filtre
if ($filter != '') {
    $requete = $pdo->prepare($sql . ' AND e.id_categorie = ? ORDER BY e.date_debut ASC');
    $requete->execute([$filter]);
    $evenements = $requete->fetchAll();
} else {
    $evenements = $tous;
}

// Ajouté : chiffres affichés en haut de la page
$complets   = array_filter($tous, fn($ev) => $ev['places_restantes'] <= 0);
$nbGratuits = count(array_filter($tous, fn($ev) => $ev['prix'] == 0));
$nbParCategorie = array_count_values(array_column($tous, 'id_categorie'));

// Code de Matthias : les mois en français
$mois = ['', 'Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];

// Ci-dessous : le design du site
?>
<section class="heros">
    <div class="heros__fond" aria-hidden="true">
        <span class="tache tache--1"></span>
        <span class="tache tache--2"></span>
        <span class="tache tache--3"></span>
    </div>

    <div class="conteneur heros__grille">
        <div>
            <p class="surtitre" data-reveal>Billetterie de l'association étudiante</p>

            <h1 class="heros__titre" data-titre-anime>
                Vivez l'année <em>autrement</em>.
            </h1>

            <p class="heros__intro" data-reveal style="--delai: 3">
                Soirées, tournois, conférences et sorties : choisissez votre prochain
                événement et réservez votre place en un clic.
            </p>

            <div class="heros__actions" data-reveal style="--delai: 4">
                <a class="bouton bouton--principal" href="#agenda" data-magnetique>
                    Découvrir l'agenda
                </a>
                <?php if ($utilisateurConnecte === null): ?>
                    <a class="bouton bouton--fantome" href="<?= e(url('/creer-compte')) ?>">Rejoindre l'asso</a>
                <?php else: ?>
                    <a class="bouton bouton--fantome" href="<?= e(url('/mes-inscriptions')) ?>">Mes inscriptions</a>
                <?php endif; ?>
            </div>

            <dl class="heros__chiffres" data-reveal style="--delai: 5">
                <div class="chiffre">
                    <dt>À venir</dt>
                    <dd data-compteur="<?= e(count($tous)) ?>"><?= e(count($tous)) ?></dd>
                </div>
                <div class="chiffre">
                    <dt><?= e(ucfirst(pluriel($nbGratuits, 'gratuit'))) ?></dt>
                    <dd data-compteur="<?= e($nbGratuits) ?>"><?= e($nbGratuits) ?></dd>
                </div>
                <div class="chiffre">
                    <dt><?= e(ucfirst(pluriel(count($complets), 'complet'))) ?></dt>
                    <dd data-compteur="<?= e(count($complets)) ?>"><?= e(count($complets)) ?></dd>
                </div>
            </dl>
        </div>

        <div class="heros__visuel" aria-hidden="true">
            <figure class="heros__photo heros__photo--1" data-parallaxe="-0.06">
                <img src="<?= e(asset('img/categories/soiree-1-800.jpg')) ?>" alt="" width="800" height="560" fetchpriority="high">
            </figure>
            <figure class="heros__photo heros__photo--2" data-parallaxe="0.08">
                <img src="<?= e(asset('img/categories/culture-1-800.jpg')) ?>" alt="" width="800" height="560">
            </figure>
            <figure class="heros__photo heros__photo--3" data-parallaxe="-0.12">
                <img src="<?= e(asset('img/categories/sport-3-800.jpg')) ?>" alt="" width="800" height="560">
            </figure>

            <div class="macaron">
                <svg viewBox="0 0 200 200" class="macaron__texte">
                    <defs><path id="cercle-macaron" d="M100,100 m-75,0 a75,75 0 1,1 150,0 a75,75 0 1,1 -150,0"/></defs>
                    <text><textPath href="#cercle-macaron">réservez votre place · places limitées · </textPath></text>
                </svg>
                <?= icone('billet', 'macaron__icone') ?>
            </div>
        </div>
    </div>
</section>

<div class="defilant" aria-hidden="true">
    <div class="defilant__piste">
        <?php for ($i = 0; $i < 2; $i++): /* doublé pour que la boucle soit continue */ ?>
            <span>Soirées</span><?= icone('eclat') ?>
            <span>Sport</span><?= icone('eclat') ?>
            <span>Culture</span><?= icone('eclat') ?>
            <span>Conférences</span><?= icone('eclat') ?>
            <span>Sorties</span><?= icone('eclat') ?>
        <?php endfor; ?>
    </div>
</div>

<?php if (count($complets) > 0): ?>
    <section class="conteneur complets" aria-labelledby="titre-complets" data-reveal>
        <div class="complets__entete">
            <span class="point-pulse" aria-hidden="true"></span>
            <div>
                <h2 id="titre-complets" class="complets__titre">Victimes de leur succès</h2>
                <p>Plus de place disponible : une nouvelle inscription vous place en liste d'attente, dans l'ordre d'arrivée.</p>
            </div>
        </div>
        <ul class="complets__liste">
            <?php foreach ($complets as $complet): ?>
                <li>
                    <a class="complets__lien" href="<?= e(url('/evenement/' . $complet['id_evenement'])) ?>">
                        <span class="complets__nom"><?= e($complet['titre']) ?></span>
                        <span class="complets__date"><?= e(format_date($complet['date_debut'], false)) ?></span>
                        <span class="complets__jauge"><?= e($complet['nb_places'] - $complet['places_restantes']) ?>/<?= e($complet['nb_places']) ?> places</span>
                        <?= icone('fleche-droite') ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endif; ?>

<section class="conteneur agenda" id="agenda" aria-labelledby="titre-agenda">
    <header class="section-entete">
        <div>
            <p class="surtitre" data-reveal>L'agenda</p>
            <h2 class="titre-section" id="titre-agenda" data-titre-anime>Les prochains <em>rendez-vous</em></h2>
        </div>
        <p class="section-entete__texte" data-reveal>Du plus proche au plus lointain. Filtrez par envie.</p>
        <?php // Matthias : bouton pour l'organisateur (et l'admin). Corrigé : le rôle vient de la session ?>
        <?php if (in_array($utilisateurConnecte['role'] ?? '', ['organisateur', 'admin'], true)): ?>
            <a class="bouton bouton--secondaire" href="<?= e(url('/evenement/creer')) ?>"> Créer un évènement </a>
        <?php endif; ?>
    </header>

    <?php if (count($tous) === 0): ?>
        <div class="vide" data-reveal>
            <span class="vide__icone"><?= icone('calendrier') ?></span>
            <h3>Aucun événement à venir</h3>
            <p>L'équipe prépare la suite : revenez bientôt !</p>
        </div>
    <?php else: ?>

        <div class="filtres" role="group" aria-label="Filtrer par catégorie" data-reveal>
            <?php // Code de Matthias : un lien par catégorie (index.php?filter=1) ?>
            <?php // Ajouté : data-filtre, pour filtrer sans recharger la page ?>
            <a class="filtre" role="button" href="<?= e(url('/#agenda')) ?>" <?= $filter ? '' : 'data-filtre="tous"' ?> aria-pressed="<?= $filter ? 'false' : 'true' ?>">
                Tous <span class="filtre__nombre"><?= count($tous) ?></span>
            </a>
            <?php foreach ($categories as $categorie): ?>
                <?php $nb = $nbParCategorie[$categorie['id_categorie']] ?? 0; if ($nb === 0) continue; ?>
                <a class="filtre" role="button" href="<?= e(url('/?filter=' . $categorie['id_categorie'] . '#agenda')) ?>"
                   <?php if (!$filter): ?>data-filtre="<?= e(slug($categorie['nom_categorie'])) ?>"<?php endif; ?>
                   aria-pressed="<?= $filter === $categorie['id_categorie'] ? 'true' : 'false' ?>">
                    <?= htmlspecialchars($categorie['nom_categorie']) ?> <span class="filtre__nombre"><?= $nb ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="grille-cartes" data-grille>
            <?php foreach ($evenements as $rang => $ev):
                // Code de Matthias : sépare le jour, le mois et l'heure
                $date    = new DateTime($ev['date_debut']);
                $jour    = $date->format('j');
                $NomMois = $mois[(int) $date->format('n')];
                $heure   = $date->format('H\hi');
                $lien    = url('/evenement/' . $ev['id_evenement']);
            ?>
                <article class="carte" data-categorie="<?= e(slug($ev['nom_categorie'])) ?>"
                         data-inclinaison data-reveal style="--delai: <?= e($rang % 3) ?>">
                    <div class="carte__media">
                        <img src="<?= e(photo_evenement($ev['nom_categorie'], (int) $ev['id_evenement'])) ?>"
                             alt="" width="800" height="560" loading="lazy" decoding="async"
                             style="view-transition-name: photo-<?= e($ev['id_evenement']) ?>">
                        <span class="carte__categorie"><?= e($ev['nom_categorie']) ?></span>
                        <span class="carte__date" aria-hidden="true">
                            <strong><?= $jour ?></strong><?= $NomMois ?>
                        </span>
                    </div>

                    <div class="carte__corps">
                        <h3 class="carte__titre">
                            <a class="carte__lien" href="<?= e($lien) ?>"><?= e($ev['titre']) ?></a>
                        </h3>
                        <ul class="carte__infos">
                            <li><?= icone('calendrier') ?><?= $jour ?> <?= $NomMois ?> · <?= $heure ?></li>
                            <li><?= icone('lieu') ?><?= e($ev['nom_lieu']) ?></li>
                        </ul>
                        <div class="carte__pied">
                            <?php // Corrigé : le prix avec le signe €, et les vraies places restantes ?>
                            <span class="carte__prix"><?= e(format_prix($ev['prix'])) ?></span>
                            <?php if ($ev['places_restantes'] <= 0): ?>
                                <span class="badge badge--complet">Complet</span>
                            <?php else: ?>
                                <span class="badge badge--succes">
                                    <?= e($ev['places_restantes']) ?> <?= e(pluriel($ev['places_restantes'], 'place')) ?>
                                    <?= e(pluriel($ev['places_restantes'], 'restante')) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <span class="carte__reflet" aria-hidden="true"></span>
                </article>
            <?php endforeach; ?>
        </div>

        <p class="filtres__vide" data-filtres-vide hidden>Aucun événement dans cette catégorie pour le moment.</p>
    <?php endif; ?>
</section>

<?php
// ---------------------------------------------------------------
// CODE D'ORIGINE DE MATTHIAS : gardé pour montrer son travail
// return = le site s'arrête ici, la suite ne s'exécute pas
// ---------------------------------------------------------------
return;
?>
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