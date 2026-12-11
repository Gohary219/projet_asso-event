<?php
// Page « Modifier un événement »
// Code de David Moupaya, complété par Enayatullah Gohary
// Réservé à l'organisateur et à l'administrateur (règle RG18)
// Corrigé : le contrôle d'accès était écrit 2 fois, il n'y est plus qu'une fois
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/bdd.php'; // Ajouté : la connexion $pdo
require_once __DIR__ . '/espaceorganisateur.php';

$utilisateur = $_SESSION['utilisateur'] ?? null;

// Ajouté : l'administrateur
if (!$utilisateur || !in_array($utilisateur['role'] ?? '', ['organisateur', 'admin'], true)) {
    http_response_code(403);
    echo '<h1>403 - Accès interdit</h1>';
    exit;
}

$organisateur_id = (int) ($utilisateur['id_utilisateur'] ?? $utilisateur['id'] ?? 0);
$id_evenement = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT) ?: 0; // Corrigé : lit l'adresse /evenement/5

if ($id_evenement <= 0) {
    $this->introuvable('Événement introuvable.'); // Complété : page 404 du site
}

$evenement = evenementparid($pdo, $id_evenement);

if (!$evenement) {
    $this->introuvable('Événement introuvable.'); // Complété : page 404 du site
}

if ((int) $evenement['id_utilisateur'] !== $organisateur_id) {
    // Complété : message et retour à la liste
    ajouterFlash('error', 'Cet événement appartient à un autre organisateur.');
    $this->rediriger('/mes-evenements');
}

// Ajouté : un événement passé ou annulé ne se modifie plus
$estPasse = strtotime($evenement['date_debut']) <= time();
if ($evenement['statut'] === 'annule' || ($evenement['statut'] === 'publie' && $estPasse)) {
    ajouterFlash('error', 'Cet événement est passé ou annulé : il ne peut plus être modifié.');
    $this->rediriger('/mes-evenements');
}

$lieux = listerLieux($pdo);
$categories = listerCategories($pdo);
$erreurs = [];

$dtInitDebut = DateTime::createFromFormat('Y-m-d H:i:s', (string) ($evenement['date_debut'] ?? ''));
$dtInitFin = DateTime::createFromFormat('Y-m-d H:i:s', (string) ($evenement['date_fin'] ?? ''));

$valeurs = [
    'titre' => (string) ($evenement['titre'] ?? ''),
    'description' => (string) ($evenement['description'] ?? ''),
    'date_debut' => $dtInitDebut ? $dtInitDebut->format('Y-m-d\TH:i') : (string) ($evenement['date_debut'] ?? ''),
    'date_fin' => $dtInitFin ? $dtInitFin->format('Y-m-d\TH:i') : (string) ($evenement['date_fin'] ?? ''),
    'prix' => (string) ($evenement['prix'] ?? '0.00'),
    'nb_places' => (string) ($evenement['nb_places'] ?? '1'),
    'reserve_majeurs' => !empty($evenement['reserve_majeurs']) ? 1 : 0,
    'id_lieu' => (int) ($evenement['id_lieu'] ?? 0),
    'id_categorie' => (int) ($evenement['id_categorie'] ?? 0),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valeurs['titre'] = trim((string) ($_POST['titre'] ?? ''));
    $valeurs['description'] = trim((string) ($_POST['description'] ?? ''));
    $valeurs['date_debut'] = trim((string) ($_POST['date_debut'] ?? ''));
    $valeurs['date_fin'] = trim((string) ($_POST['date_fin'] ?? ''));
    $valeurs['prix'] = trim((string) ($_POST['prix'] ?? '0'));
    $valeurs['nb_places'] = trim((string) ($_POST['nb_places'] ?? '0'));
    $valeurs['reserve_majeurs'] = isset($_POST['reserve_majeurs']) ? 1 : 0;
    $valeurs['id_lieu'] = (int) ($_POST['id_lieu'] ?? 0);
    $valeurs['id_categorie'] = (int) ($_POST['id_categorie'] ?? 0);

    if ($valeurs['titre'] === '' || mb_strlen($valeurs['titre']) > 150) {
        $erreurs[] = 'Le titre est obligatoire (150 caractères maximum).';
    }

    if ($valeurs['description'] === '') {
        $erreurs[] = 'La description est obligatoire.';
    }

    $dtDebut = DateTime::createFromFormat('Y-m-d\TH:i', $valeurs['date_debut'])
        ?: DateTime::createFromFormat('Y-m-d H:i:s', $valeurs['date_debut']);
    $dtFin = DateTime::createFromFormat('Y-m-d\TH:i', $valeurs['date_fin'])
        ?: DateTime::createFromFormat('Y-m-d H:i:s', $valeurs['date_fin']);

    if (!$dtDebut || !$dtFin) {
        $erreurs[] = 'Les dates de début et de fin sont invalides.';
    } elseif ($dtFin <= $dtDebut) {
        $erreurs[] = 'La date de fin doit être strictement supérieure à la date de début.';
    } elseif ($dtDebut <= new DateTime()) { // Ajouté : pas d'événement dans le passé
        $erreurs[] = 'La date de début doit être dans le futur.';
    }

    if (!is_numeric($valeurs['prix']) || (float) $valeurs['prix'] < 0 || (float) $valeurs['prix'] > 9999.99) {
        $erreurs[] = 'Le prix doit être un montant positif.';
    }

    if (filter_var($valeurs['nb_places'], FILTER_VALIDATE_INT) === false || (int) $valeurs['nb_places'] < 1) {
        $erreurs[] = 'Le nombre de places doit être au moins égal à 1.';
    }

    $capacites = array_column($lieux, 'capacite', 'id_lieu'); // Ajouté : la capacité de chaque lieu
    if (!isset($capacites[$valeurs['id_lieu']])) { // Complété : le lieu doit exister
        $erreurs[] = 'Veuillez sélectionner un lieu valide.';
    // Ajouté : règle RG21, pas plus de places que la capacité du lieu
    } elseif ((int) $valeurs['nb_places'] > $capacites[$valeurs['id_lieu']]) {
        $erreurs[] = 'Ce lieu accueille ' . $capacites[$valeurs['id_lieu']] . ' personnes maximum.';
    }

    if ($valeurs['id_categorie'] <= 0) {
        $erreurs[] = 'Veuillez sélectionner une catégorie valide.';
    }

    // Ajouté : refuse un formulaire envoyé par un autre site (CSRF)
    if (!$this->csrfValide()) {
        $erreurs[] = 'Votre session a expiré. Merci de renvoyer le formulaire.';
    }

    if (empty($erreurs)) {
        try {
            // Ajouté : transaction (tout est enregistré, ou rien)
            $pdo->beginTransaction();
            $pdo->prepare('SELECT id_evenement FROM evenement WHERE id_evenement = ? FOR UPDATE')->execute([$id_evenement]);
            // Ajouté : règles RG28 et RG32, on respecte les inscriptions déjà faites
            $erreurs = verifierInscriptions($pdo, $id_evenement, $valeurs, $dtDebut);

            if (empty($erreurs)) {
            modifierEvenement($pdo, $id_evenement, [
                'titre' => $valeurs['titre'],
                'description' => $valeurs['description'],
                'date_debut' => $dtDebut->format('Y-m-d H:i:s'),
                'date_fin' => $dtFin->format('Y-m-d H:i:s'),
                'prix' => number_format((float) $valeurs['prix'], 2, '.', ''),
                'nb_places' => (int) $valeurs['nb_places'],
                'reserve_majeurs' => $valeurs['reserve_majeurs'],
                'id_lieu' => $valeurs['id_lieu'],
                'id_categorie' => $valeurs['id_categorie'],
            ]);

            // Ajouté : s'il y a plus de places, les premiers en attente sont confirmés
            placerListeAttente($pdo, $id_evenement);
            $pdo->commit();

            ajouterFlash('success', 'L\'événement a été mis à jour.');
            header('Location: ' . url('/mes-evenements')); // Corrigé : adresse du site
            exit;
            }
            $pdo->rollBack();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $erreurs[] = 'Erreur lors de la mise à jour (vérifiez le lieu et la catégorie sélectionnés).';
        }
    }
}
?>
<?php // Ajouté : le design du site (classes CSS), et e() qui protège les textes affichés ?>
<section class="conteneur page-entete">
    <a class="retour retour--sombre" href="<?= e(url('/mes-evenements')) ?>"><?= icone('fleche-gauche') ?> Retour à mes événements</a>
    <p class="surtitre">Espace organisateur</p>
    <h1 class="titre-page">Modifier l'événement</h1>
</section>

<div class="conteneur">
    <form class="formulaire formulaire--large" method="post" action="<?= e(url('/evenement/' . (int) $id_evenement . '/modifier')) ?>">
    <?php if (!empty($erreurs)): ?>
        <div class="alerte alerte--erreur" role="alert">
            <?= icone('alerte') ?>
            <ul>
                <?php foreach ($erreurs as $erreur): ?>
                    <li><?= e($erreur) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

        <input type="hidden" name="csrf" value="<?= e(App\Core\Csrf::jeton()) ?>">
        <div class="champ champ--fixe">
            <input class="champ__saisie" type="text" id="titre" name="titre" maxlength="150" required value="<?= e($valeurs['titre']) ?>">
            <label class="champ__label" for="titre">Titre</label>
        </div>

        <div class="champ champ--fixe">
            <textarea class="champ__saisie champ__saisie--texte" id="description" name="description" rows="4" required><?= e($valeurs['description']) ?></textarea>
            <label class="champ__label" for="description">Description</label>
        </div>

        <div class="champs-duo">
        <div class="champ champ--fixe">
            <input class="champ__saisie" type="datetime-local" id="date_debut" name="date_debut" required value="<?= e($valeurs['date_debut']) ?>">
            <label class="champ__label" for="date_debut">Date et heure de début</label>
        </div>

        <div class="champ champ--fixe">
            <input class="champ__saisie" type="datetime-local" id="date_fin" name="date_fin" required value="<?= e($valeurs['date_fin']) ?>">
            <label class="champ__label" for="date_fin">Date et heure de fin</label>
        </div>
        </div>

        <div class="champs-duo">
        <div class="champ champ--fixe">
            <input class="champ__saisie" type="number" id="prix" name="prix" step="0.01" min="0" max="9999.99" required value="<?= e($valeurs['prix']) ?>">
            <label class="champ__label" for="prix">Prix (€)</label>
        </div>

        <div class="champ champ--fixe">
            <input class="champ__saisie" type="number" id="nb_places" name="nb_places" min="1" required value="<?= e($valeurs['nb_places']) ?>">
            <label class="champ__label" for="nb_places">Nombre de places</label>
        </div>
        </div>

        <div class="champs-duo">
        <div class="champ champ--fixe">
            <select class="champ__saisie" id="id_lieu" name="id_lieu" required>
                <option value="">-- Choisir un lieu --</option>
                <?php foreach ($lieux as $lieu): ?>
                    <option value="<?= (int) $lieu['id_lieu'] ?>" <?= $valeurs['id_lieu'] === (int) $lieu['id_lieu'] ? 'selected' : '' ?>>
                        <?= e($lieu['nom_lieu']) ?> (<?= e($lieu['ville']) ?> - cap. <?= (int) $lieu['capacite'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <label class="champ__label" for="id_lieu">Lieu</label>
        </div>

        <div class="champ champ--fixe">
            <select class="champ__saisie" id="id_categorie" name="id_categorie" required>
                <option value="">-- Choisir une catégorie --</option>
                <?php foreach ($categories as $categorie): ?>
                    <option value="<?= (int) $categorie['id_categorie'] ?>" <?= $valeurs['id_categorie'] === (int) $categorie['id_categorie'] ? 'selected' : '' ?>>
                        <?= e($categorie['nom_categorie']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <label class="champ__label" for="id_categorie">Catégorie</label>
        </div>
        </div>

        <div>
            <label>
                <input type="checkbox" name="reserve_majeurs" value="1" <?= $valeurs['reserve_majeurs'] ? 'checked' : '' ?>>
                Réservé aux majeurs (18 ans et plus)
            </label>
        </div>

        <button type="submit" class="bouton bouton--principal bouton--large">Enregistrer les modifications</button>
    </form>
</div>
