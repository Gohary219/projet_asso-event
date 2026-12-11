<?php
// Page « Créer un événement »
// Auteur : David Moupaya
// Complété par : Enayatullah Gohary
//
// Ce qui va  : le formulaire, ses contrôles, l'enregistrement en brouillon
// Complété   : connexion du site, sécurité CSRF, règle RG21, design
// Son code d'origine est gardé en bas de ce fichier
//
// Qui peut créer : seulement un organisateur ou un admin (règle RG18)

// David : session_start(), require config.php, contrôle du rôle (écrits 2 fois)
// Complété : OrganisateurController s'en charge et donne
//            $pdo, $utilisateur et $id_evenement

$organisateur_id = (int) $utilisateur['id'];

// Corrigé : il manquait le / dans require __DIR__ . 'config.php'

// Code de David
$lieux = listerLieux($pdo);
$categories = listerCategories($pdo);

$erreurs = [];
$valeurs = [
    'titre' => '',
    'description' => '',
    'date_debut' => '',
    'date_fin' => '',
    'prix' => '0.00',
    'nb_places' => '1',
    'reserve_majeurs' => 0,
    'id_lieu' => 0,
    'id_categorie' => 0,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Code de David : lit le formulaire
    $valeurs['titre'] = trim((string) ($_POST['titre'] ?? ''));
    $valeurs['description'] = trim((string) ($_POST['description'] ?? ''));
    $valeurs['date_debut'] = trim((string) ($_POST['date_debut'] ?? ''));
    $valeurs['date_fin'] = trim((string) ($_POST['date_fin'] ?? ''));
    $valeurs['prix'] = trim((string) ($_POST['prix'] ?? '0'));
    $valeurs['nb_places'] = trim((string) ($_POST['nb_places'] ?? '0'));
    $valeurs['reserve_majeurs'] = isset($_POST['reserve_majeurs']) ? 1 : 0;
    $valeurs['id_lieu'] = (int) ($_POST['id_lieu'] ?? 0);
    $valeurs['id_categorie'] = (int) ($_POST['id_categorie'] ?? 0);

    // Code de David : les contrôles, rangés dans espaceorganisateur.php
    [$erreurs, $dtDebut, $dtFin] = verifierEvenement($pdo, $valeurs);

    // Ajouté : refuse un formulaire envoyé par un autre site (CSRF)
    if (!$this->csrfValide()) {
        $erreurs[] = 'Votre session a expiré. Merci de renvoyer le formulaire.';
    }

    if (empty($erreurs)) {
        try {
            creerEvenementBrouillon($pdo, [
                'titre' => $valeurs['titre'],
                'description' => $valeurs['description'],
                'date_debut' => $dtDebut->format('Y-m-d H:i:s'),
                'date_fin' => $dtFin->format('Y-m-d H:i:s'),
                'prix' => number_format((float) $valeurs['prix'], 2, '.', ''),
                'nb_places' => (int) $valeurs['nb_places'],
                'reserve_majeurs' => $valeurs['reserve_majeurs'],
                'id_utilisateur' => $organisateur_id,
                'id_lieu' => $valeurs['id_lieu'],
                'id_categorie' => $valeurs['id_categorie'],
            ]);

            ajouterFlash('success', 'L\'événement a été créé en brouillon.');
            $this->rediriger('/mes-evenements');
        } catch (PDOException $e) {
            $erreurs[] = 'Erreur lors de l\'enregistrement (vérifiez le lieu et la catégorie sélectionnés).';
        }
    }
}

// Ajouté : le formulaire, le même pour créer et modifier
$adresse = '/evenement/creer';
$bouton  = 'Enregistrer en brouillon';
require RACINE . '/app/Views/organisateur/formulaire.php';
?>

<?php
// ---------------------------------------------------------------
// CODE D'ORIGINE DE DAVID : gardé pour montrer son travail
// return = le site s'arrête ici, la suite ne s'exécute pas
// ---------------------------------------------------------------
return;
?>
<?php 
if(session_status() !== PHP_SESSION_ACTIVE ) {
session_start()
 ;}

require_once __DIR__ . 'config.php';
require_once __DIR__ . 'espace organisateur.php';
$utilisateur = $_SESSION['utilisateur'] ?? null;
if(!$utilisateur || $utilisateur['role'] ?? null !== 'organisateur'){
    http_response_code(403);
    echo '<h1>403 - accès interdit</h1>'; 
    exit;
    } 
$organisateurid = (int) $utilisateur['id']; ?>
<?php $flashes = consommerFlash(); ?>
<?php if (!empty($flashes)): ?>
    <div class="messages-flash">
        <?php foreach ($flashes as $flash): ?>
            <p class="flash-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/espaceorganisateur.php';

$utilisateur = $_SESSION['utilisateur'] ?? null;

if (!$utilisateur || ($utilisateur['role'] ?? '') !== 'organisateur') {
    http_response_code(403);
    echo '<h1>403 - Accès interdit</h1>';
    exit;
}

$organisateur_id = (int) ($utilisateur['id_utilisateur'] ?? $utilisateur['id'] ?? 0);
$lieux = listerLieux($pdo);
$categories = listerCategories($pdo);

$erreurs = [];
$valeurs = [
    'titre' => '',
    'description' => '',
    'date_debut' => '',
    'date_fin' => '',
    'prix' => '0.00',
    'nb_places' => '1',
    'reserve_majeurs' => 0,
    'id_lieu' => 0,
    'id_categorie' => 0,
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
    }

    if (!is_numeric($valeurs['prix']) || (float) $valeurs['prix'] < 0 || (float) $valeurs['prix'] > 9999.99) {
        $erreurs[] = 'Le prix doit être un montant positif.';
    }

    if (filter_var($valeurs['nb_places'], FILTER_VALIDATE_INT) === false || (int) $valeurs['nb_places'] < 1) {
        $erreurs[] = 'Le nombre de places doit être au moins égal à 1.';
    }

    if ($valeurs['id_lieu'] <= 0) {
        $erreurs[] = 'Veuillez sélectionner un lieu valide.';
    }

    if ($valeurs['id_categorie'] <= 0) {
        $erreurs[] = 'Veuillez sélectionner une catégorie valide.';
    }

    if (empty($erreurs)) {
        try {
            creerEvenementBrouillon($pdo, [
                'titre' => $valeurs['titre'],
                'description' => $valeurs['description'],
                'date_debut' => $dtDebut->format('Y-m-d H:i:s'),
                'date_fin' => $dtFin->format('Y-m-d H:i:s'),
                'prix' => number_format((float) $valeurs['prix'], 2, '.', ''),
                'nb_places' => (int) $valeurs['nb_places'],
                'reserve_majeurs' => $valeurs['reserve_majeurs'],
                'id_utilisateur' => $organisateur_id,
                'id_lieu' => $valeurs['id_lieu'],
                'id_categorie' => $valeurs['id_categorie'],
            ]);

            ajouterFlash('success', 'L\'événement a été créé en brouillon.');
            header('Location: mes-evenements.php');
            exit;
        } catch (PDOException $e) {
            $erreurs[] = 'Erreur lors de l\'enregistrement (vérifiez le lieu et la catégorie sélectionnés).';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Créer un événement - Asso'Event</title>
</head>
<body>
    <h1>Créer un événement (brouillon)</h1>
    <p><a href="mes-evenements.php">Retour à mes événements</a></p>

    <?php if (!empty($erreurs)): ?>
        <div class="erreurs">
            <ul>
                <?php foreach ($erreurs as $erreur): ?>
                    <li><?= $erreur ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="creer-evenement.php">
        <div>
            <label for="titre">Titre :</label>
            <input type="text" id="titre" name="titre" maxlength="150" required value="<?= $valeurs['titre'] ?>">
        </div>

        <div>
            <label for="description">Description :</label>
            <textarea id="description" name="description" rows="4" required><?= $valeurs['description'] ?></textarea>
        </div>

        <div>
            <label for="date_debut">Date et heure de début :</label>
            <input type="datetime-local" id="date_debut" name="date_debut" required value="<?= $valeurs['date_debut'] ?>">
        </div>

        <div>
            <label for="date_fin">Date et heure de fin :</label>
            <input type="datetime-local" id="date_fin" name="date_fin" required value="<?= $valeurs['date_fin'] ?>">
        </div>

        <div>
            <label for="prix">Prix (€) :</label>
            <input type="number" id="prix" name="prix" step="0.01" min="0" max="9999.99" required value="<?= $valeurs['prix'] ?>">
        </div>

        <div>
            <label for="nb_places">Nombre de places :</label>
            <input type="number" id="nb_places" name="nb_places" min="1" required value="<?= $valeurs['nb_places'] ?>">
        </div>

        <div>
            <label for="id_lieu">Lieu :</label>
            <select id="id_lieu" name="id_lieu" required>
                <option value="">-- Choisir un lieu --</option>
                <?php foreach ($lieux as $lieu): ?>
                    <option value="<?= (int) $lieu['id_lieu'] ?>" <?= $valeurs['id_lieu'] === (int) $lieu['id_lieu'] ? 'selected' : '' ?>>
                        <?= $lieu['nom_lieu'] ?> (<?= $lieu['ville'] ?> - cap. <?= (int) $lieu['capacite'] ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label for="id_categorie">Catégorie :</label>
            <select id="id_categorie" name="id_categorie" required>
                <option value="">-- Choisir une catégorie --</option>
                <?php foreach ($categories as $categorie): ?>
                    <option value="<?= (int) $categorie['id_categorie'] ?>" <?= $valeurs['id_categorie'] === (int) $categorie['id_categorie'] ? 'selected' : '' ?>>
                        <?= $categorie['nom_categorie'] ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div>
            <label>
                <input type="checkbox" name="reserve_majeurs" value="1" <?= $valeurs['reserve_majeurs'] ? 'checked' : '' ?>>
                Réservé aux majeurs (18 ans et plus)
            </label>
        </div>

        <button type="submit">Enregistrer en brouillon</button>
    </form>
</body>
</html>
