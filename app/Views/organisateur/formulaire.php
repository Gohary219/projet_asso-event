<?php
// Formulaire d'un événement, utilisé par les pages Créer et Modifier de David
// Les champs sont les siens, avec le design du site
?>
<section class="conteneur page-entete">
    <a class="retour retour--sombre" href="<?= e(url('/mes-evenements')) ?>">
        <?= icone('fleche-gauche') ?> Retour à mes événements
    </a>
    <p class="surtitre">Espace organisateur</p>
    <h1 class="titre-page"><?= e($titre) ?></h1>
</section>

<div class="conteneur">
    <form class="formulaire formulaire--large" method="post" action="<?= e(url($adresse)) ?>">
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

        <div class="champ">
            <input class="champ__saisie" type="text" id="titre" name="titre" maxlength="150" required placeholder=" " value="<?= e($valeurs['titre']) ?>">
            <label class="champ__label" for="titre">Titre</label>
        </div>

        <div class="champ champ--fixe">
            <textarea class="champ__saisie champ__saisie--texte" id="description" name="description" rows="5" required><?= e($valeurs['description']) ?></textarea>
            <label class="champ__label" for="description">Description</label>
        </div>

        <div class="champs-duo">
            <div class="champ champ--fixe">
                <input class="champ__saisie" type="datetime-local" id="date_debut" name="date_debut" required value="<?= e($valeurs['date_debut']) ?>">
                <label class="champ__label" for="date_debut">Début</label>
            </div>
            <div class="champ champ--fixe">
                <input class="champ__saisie" type="datetime-local" id="date_fin" name="date_fin" required value="<?= e($valeurs['date_fin']) ?>">
                <label class="champ__label" for="date_fin">Fin</label>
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
                    <option value="">Choisir un lieu</option>
                    <?php foreach ($lieux as $lieu): ?>
                        <option value="<?= (int) $lieu['id_lieu'] ?>" <?= $valeurs['id_lieu'] === (int) $lieu['id_lieu'] ? 'selected' : '' ?>>
                            <?= e($lieu['nom_lieu']) ?> (<?= e($lieu['ville']) ?>, <?= (int) $lieu['capacite'] ?> places)
                        </option>
                    <?php endforeach; ?>
                </select>
                <label class="champ__label" for="id_lieu">Lieu</label>
            </div>
            <div class="champ champ--fixe">
                <select class="champ__saisie" id="id_categorie" name="id_categorie" required>
                    <option value="">Choisir une catégorie</option>
                    <?php foreach ($categories as $categorie): ?>
                        <option value="<?= (int) $categorie['id_categorie'] ?>" <?= $valeurs['id_categorie'] === (int) $categorie['id_categorie'] ? 'selected' : '' ?>>
                            <?= e($categorie['nom_categorie']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label class="champ__label" for="id_categorie">Catégorie</label>
            </div>
        </div>

        <label>
            <input type="checkbox" name="reserve_majeurs" value="1" <?= $valeurs['reserve_majeurs'] ? 'checked' : '' ?>>
            Réservé aux majeurs (18 ans et plus)
        </label>

        <button type="submit" class="bouton bouton--principal bouton--large"><?= e($bouton) ?></button>
    </form>
</div>
