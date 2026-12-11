<?php
// Page d'accueil : l'agenda
// Code de Matthias Bruey, complété par Enayatullah Gohary
// Complété : <head>, menu et pied de page sont ajoutés par le site (entet.php et pied.php)
?>
    <?php 
    require_once __DIR__ . "/includes/bdd.php";
    
    $filter = filter_var($_GET['filter'] ?? '', FILTER_VALIDATE_INT);

    // Ajouté : tous les événements à venir, avec les places restantes (pour les chiffres du haut)
    $requete = $pdo->prepare("SELECT e.*, e.nb_places - (SELECT COUNT(*) FROM s_inscrire i
                                  WHERE i.id_evenement = e.id_evenement
                                    AND i.statut_inscription = 'confirmee') AS places_restantes
                              FROM evenement e
                              WHERE e.statut = 'publie' AND e.date_debut > NOW()
                              ORDER BY e.date_debut ASC");
    $requete->execute();
    $tous = $requete->fetchAll();

    $complets = array_filter($tous, fn($ev) => $ev['places_restantes'] <= 0);
    $nbGratuits = count(array_filter($tous, fn($ev) => $ev['prix'] == 0));
    $nbParCategorie = array_count_values(array_column($tous, 'id_categorie'));
    $placesRestantes = array_column($tous, 'places_restantes', 'id_evenement');
    ?>

<?php // Ajouté : le haut de la page d'accueil ?>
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
        <div class="section-entete">
            <div>
                <p class="surtitre" data-reveal>L'agenda</p>
                <h2 class="titre-section" id="titre-agenda" data-titre-anime>Les prochains <em>rendez-vous</em></h2>
            </div>
                <p class="section-entete__texte" data-reveal> Les prochains événements de l'association, du plus proche au plus lointain. </p>
            <?php 
            $email = $_SESSION['email'] ?? ''; // Corrigé : un visiteur n'a pas d'email
            $requete = $pdo->prepare('SELECT role FROM utilisateur WHERE email = ?');
            $requete->execute([$email]);
            $roleCompte = $requete->fetchColumn(); ?>
            <?php // Corrigé : fetchColumn() donne le rôle seul. Ajouté : l'administrateur ?>
            <?php if ($roleCompte == 'organisateur' || $roleCompte == 'admin'): ?>
                <a class="bouton bouton--secondaire" href="<?= e(url('/evenement/creer')) ?>"> Créer un évènement </a>
            <?php endif; ?>
        </div>

    <?php // Ajouté : message si l'agenda est vide ?>
    <?php if (count($tous) === 0): ?>
        <div class="vide" data-reveal>
            <span class="vide__icone"><?= icone('calendrier') ?></span>
            <h3>Aucun événement à venir</h3>
            <p>L'équipe prépare la suite : revenez bientôt !</p>
        </div>
    <?php else: ?>

        <?php // Ajouté : data-filtre (filtre sans recharger la page) et le nombre d'événements ?>
        <div class="filtres" role="group" aria-label="Filtrer par catégorie" data-reveal>
            <a class="filtre" role="button" href="<?= e(url('/#agenda')) ?>" <?= $filter ? '' : 'data-filtre="tous"' ?> aria-pressed="<?= $filter ? 'false' : 'true' ?>">
                Tous <span class="filtre__nombre"><?= count($tous) ?></span>
            </a>
            <?php $requete = $pdo->prepare('SELECT nom_categorie, id_categorie FROM categorie ORDER BY nom_categorie');
            $requete->execute();
            $categories = $requete->fetchAll(); ?>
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
            <?php 
            // Corrigé : seulement les événements publiés et à venir (pas les brouillons)
            if ($filter != '') {
                $requete = $pdo -> prepare("SELECT * FROM evenement WHERE id_categorie = ? AND statut = 'publie' AND date_debut > NOW() ORDER BY date_debut ASC ");
                $requete->execute([$filter]);
                $evenements = $requete->fetchAll();
            } else {
                $requete = $pdo -> prepare("SELECT * FROM evenement WHERE statut = 'publie' AND date_debut > NOW() ORDER BY date_debut ASC");
                $requete->execute();
                $evenements = $requete->fetchAll();
            };
            $mois = ['', 'Janv.', 'Févr.', 'Mars', 'Avr.', 'Mai', 'Juin', 'Juil.', 'Août', 'Sept.', 'Oct.', 'Nov.', 'Déc.'];
            ?>
            <?php foreach ($evenements as $rang => $evenement): ?>
                <?php 
                $date = new DateTime($evenement['date_debut']);
                $jour = $date->format('j'); 
                $NomMois = $mois[(int) $date->format('n')];
                $heure = $date->format('H\hi');
                $requete = $pdo -> prepare('SELECT * FROM lieu WHERE id_lieu = ?');
                $requete -> execute([$evenement['id_lieu']]); // Corrigé : execute() attend un tableau
                $lieux = $requete->fetch(); 

                // Corrigé : cherche la catégorie par son numéro, et pas par sa position dans la liste
                $nomCategorie = array_column($categories, 'nom_categorie', 'id_categorie')[$evenement['id_categorie']];
                $places = $placesRestantes[$evenement['id_evenement']];
                ?>
                <article class="carte" data-categorie="<?= e(slug($nomCategorie)) ?>"
                         data-inclinaison data-reveal style="--delai: <?= $rang % 3 ?>">
                    <div class="carte__media">
                        <img src="<?= e(photo_evenement($nomCategorie, (int) $evenement['id_evenement'])) ?>"
                             alt="" width="800" height="560" loading="lazy" decoding="async"
                             style="view-transition-name: photo-<?= (int) $evenement['id_evenement'] ?>">
                            <span class="carte__categorie"><?= htmlspecialchars($nomCategorie) ?></span>
                        <span class="carte__date" aria-hidden="true"><strong><?= $jour ?></strong><?= $NomMois ?></span>
                    </div>
                    <div class="carte__corps">
                        <h3 class="carte__titre"><a class="carte__lien" href="<?= e(url('/evenement/' . (int) $evenement['id_evenement'])) ?>"><?= htmlspecialchars($evenement['titre']) ?></a></h3>
                        <ul class="carte__infos">
                            <li><?= icone('calendrier') ?><?= $jour ?> <?= $NomMois ?> · <?= $heure ?></li>
                            <li><?= icone('lieu') ?><?= htmlspecialchars($lieux['nom_lieu']) ?></li>
                            <?php if ($evenement['reserve_majeurs'] == 1): ?>
                                <li><?= icone('info') ?> Réservé aux majeurs </li>
                            <?php endif; ?>
                        </ul>
                    <div class="carte__pied">
                        <?php if ($evenement['prix'] == 0): ?>
                            <span class="carte__prix">Gratuit</span>
                        <?php else: ?>
                            <span class="carte__prix"><?= htmlspecialchars(format_euros($evenement['prix'])) ?></span>
                        <?php endif; ?>
                        <?php // Complété : le vrai nombre de places ?>
                        <?php if ($places <= 0): ?>
                            <span class="badge badge--complet">Complet</span>
                        <?php else: ?>
                            <span class="badge badge--succes"><?= (int) $places ?> <?= $places > 1 ? 'places restantes' : 'place restante' ?></span>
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