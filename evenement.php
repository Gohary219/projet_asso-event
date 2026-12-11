<?php
// Fiche d'un événement
// Auteur : Matthias Bruey
// Complété par : Enayatullah Gohary
//
// Ce qui va  : la requête, les dates en français, les places restantes
// Complété   : noms de la base, calcul des places, design
// Son code d'origine est gardé en bas de ce fichier

use App\Core\Csrf;
use App\Core\Database;
use App\Core\Session;

// Matthias : require_once "/includes/bdd.php"
// Corrigé : on utilise la connexion du site
$pdo = Database::connexion();

// Matthias : $id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
// Complété : l'adresse est /evenement/5, le site donne déjà $id

// Matthias : l.nom et c.nom
// Corrigé : dans notre base, c'est nom_lieu et nom_categorie
// Ajouté : statut <> 'brouillon', pour cacher les brouillons
        $requete = $pdo->prepare("SELECT e.*, l.nom_lieu, l.adresse, l.ville, c.nom_categorie,
               u.prenom AS prenomOrganisateur, u.nom AS nomOrganisateur, u.email AS organisateur_email
        FROM evenement e
        JOIN lieu l ON l.id_lieu = e.id_lieu
        JOIN categorie c ON c.id_categorie = e.id_categorie
        JOIN utilisateur u ON u.id_utilisateur = e.id_utilisateur
        WHERE e.id_evenement = ? AND e.statut <> 'brouillon'");
        $requete->execute([$id]);
        $evenement = $requete->fetch();

// Matthias : die('Événement introuvable.');
// Complété : la belle page 404 du site
        if (!$evenement) {
            $this->introuvable("Cet événement n'existe pas ou n'est pas encore publié.");
        }

        /* Variables pour séparer le jour, le mois, l'année et l'heure de la date */
        $mois = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
         'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

        $debut = new DateTime($evenement['date_debut']);
        $dateTexte = $debut->format('j') . ' ' . $mois[(int) $debut->format('n')] . ' ' . $debut->format('Y') . ' à ' . $debut->format('H\hi');
        $fin = new DateTime($evenement['date_fin']);
// Corrigé : le mois de fin s'affichait en chiffre (12 au lieu de décembre)
        $dateFin = $fin->format('j') . ' ' . $mois[(int) $fin->format('n')] . ' ' . $fin->format('Y') . ' à ' . $fin->format('H\hi');

// Corrigé : on compte seulement les inscriptions confirmées (avant : -6 places)
        $requete = $pdo->prepare("SELECT COUNT(*) FROM s_inscrire WHERE id_evenement = ? AND statut_inscription = 'confirmee'");
        $requete->execute([$id]);
        $nbInscrits = $requete->fetchColumn();
        $placesRestantes = $evenement['nb_places'] - $nbInscrits;

// Complété : prix à la française (8,00 € ou Gratuit)
        $prix = format_prix($evenement['prix']);

        $titrePage = $evenement['titre'];

// Ajouté : ce qu'il faut pour les boutons de la page
$utilisateurConnecte = Session::utilisateur();
$csrf                = Csrf::jeton();
$estAnnule           = $evenement['statut'] === 'annule';
$estPasse            = $debut <= new DateTime();
$inscriptionOuverte  = $evenement['statut'] === 'publie' && !$estPasse;
$peutGerer           = $this->peutGerer($utilisateurConnecte, $evenement);

// Ci-dessous : le design du site
?>
<article>

    <header class="banniere">
        <div class="banniere__media" data-parallaxe="0.25">
            <img src="<?= e(photo_evenement($evenement['nom_categorie'], $id, true)) ?>"
                 alt="" width="1800" height="1200" fetchpriority="high"
                 style="view-transition-name: photo-<?= e($id) ?>">
        </div>
        <div class="banniere__voile" aria-hidden="true"></div>

        <div class="conteneur banniere__contenu">
            <a class="retour" href="<?= e(url('/#agenda')) ?>">
                <?= icone('fleche-gauche') ?> Retour à l'agenda
            </a>

            <div class="banniere__badges">
                <span class="badge badge--verre"><?= e($evenement['nom_categorie']) ?></span>
                <?php if ((int) $evenement['reserve_majeurs'] === 1): ?>
                    <span class="badge badge--verre">Réservé aux 18 ans et plus</span>
                <?php endif; ?>
                <?php if ($estAnnule): ?>
                    <span class="badge badge--danger">Annulé</span>
                <?php elseif ($estPasse): ?>
                    <span class="badge badge--neutre">Terminé</span>
                <?php endif; ?>
            </div>

            <h1 class="banniere__titre" data-titre-anime><?= e($evenement['titre']) ?></h1>

            <p class="banniere__meta">
                <span><?= icone('calendrier') ?><?= $dateTexte ?></span>
                <span><?= icone('lieu') ?><?= e($evenement['nom_lieu']) ?>, <?= e($evenement['ville']) ?></span>
            </p>
        </div>
    </header>

    <div class="conteneur fiche">
        <div class="fiche__principal">

            <?php if ($estAnnule): ?>
                <div class="alerte alerte--erreur" role="alert" data-reveal>
                    <?= icone('alerte') ?>
                    <p>Cet événement a été annulé : les inscriptions sont closes et toutes les inscriptions ont été annulées.</p>
                </div>
            <?php endif; ?>

            <section data-reveal>
                <p class="surtitre">L'événement</p>
                <h2 class="fiche__titre">Présentation</h2>
                <p class="fiche__description"><?= e($evenement['description']) ?></p>
            </section>

            <section data-reveal>
                <p class="surtitre">L'équipe</p>
                <h2 class="fiche__titre">Organisation</h2>
                <div class="personne">
                    <span class="avatar avatar--grand" aria-hidden="true">
                        <?= e(initiales($evenement['prenomOrganisateur'], $evenement['nomOrganisateur'])) ?>
                    </span>
                    <div>
                        <p class="personne__nom"><?= e($evenement['prenomOrganisateur'] . ' ' . $evenement['nomOrganisateur']) ?></p>
                        <a class="lien-souligne" href="mailto:<?= e($evenement['organisateur_email']) ?>">
                            <?= icone('mail') ?><?= e($evenement['organisateur_email']) ?>
                        </a>
                    </div>
                </div>

                <?php if ($peutGerer): ?>
                    <a class="bouton bouton--secondaire" href="<?= e(url('/evenement/' . $id . '/inscrits')) ?>">
                        <?= icone('utilisateurs') ?> Voir la liste des inscrits
                    </a>
                <?php endif; ?>
            </section>
        </div>

        <aside class="fiche__cote">
            <div class="billet" data-reveal>
                <div class="billet__haut">
                    <p class="billet__etiquette">Tarif</p>
                    <p class="billet__prix"><?= $prix ?></p>
                </div>

                <dl class="billet__infos">
                    <div>
                        <dt><?= icone('calendrier') ?>Début</dt>
                        <dd><?= $dateTexte ?></dd>
                    </div>
                    <div>
                        <dt><?= icone('horloge') ?>Fin</dt>
                        <dd><?= $dateFin ?></dd>
                    </div>
                    <div>
                        <dt><?= icone('lieu') ?>Lieu</dt>
                        <dd>
                            <?= e($evenement['nom_lieu']) ?><br>
                            <span class="texte-doux"><?= e($evenement['adresse']) ?>, <?= e($evenement['ville']) ?></span>
                        </dd>
                    </div>
                    <div>
                        <dt><?= icone('billet') ?>Places</dt>
                        <dd><?= $placesRestantes > 0 ? $placesRestantes . " restantes sur " . (int) $evenement['nb_places'] : "Complet : liste d'attente" ?></dd>
                    </div>
                </dl>

                <div class="billet__perforation" aria-hidden="true"></div>

                <div class="billet__action">
                    <?php if (!$inscriptionOuverte): ?>
                        <p class="billet__note"><?= icone('info') ?>Les inscriptions sont fermées pour cet événement.</p>

                    <?php elseif ($utilisateurConnecte === null): ?>
                        <p class="billet__note">Connectez-vous pour réserver votre place.</p>
                        <a class="bouton bouton--principal bouton--large" href="<?= e(url('/connexion')) ?>" data-magnetique>
                            Se connecter
                        </a>

                    <?php else: ?>
                        <p class="billet__note">
                            S'il reste des places, votre inscription est confirmée ;
                            sinon vous êtes placé(e) en liste d'attente.
                        </p>
                        <?php // Matthias : un lien vers inscription.php, qui n'existe pas ?>
                        <?php // Corrigé : un formulaire vers le fichier d'Ethan (inscription-event.php) ?>
                        <form method="post" action="<?= e(url('/evenement/' . $id . '/inscription')) ?>">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <input type="hidden" name="id_evenement" value="<?= e($id) ?>">
                            <button type="submit" class="bouton bouton--principal bouton--large" data-magnetique>
                                <?= icone('billet') ?> Je m'inscris
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </div>
</article>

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