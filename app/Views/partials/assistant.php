<div class="assistant" data-assistant data-url="<?= e(url('/assistant')) ?>"
     data-csrf="<?= e($csrf) ?>" data-utilisateur="<?= e($utilisateurConnecte['id'] ?? '') ?>">
    <section class="assistant__fenetre" id="assistant-fenetre" role="dialog" aria-labelledby="assistant-nom" data-assistant-fenetre>
        <header class="assistant__entete">
            <span class="assistant__avatar" aria-hidden="true"><?= icone('eclat') ?></span>
            <div>
                <p class="assistant__nom" id="assistant-nom">Assistant <?= e(NOM_SITE) ?></p>
                <p class="assistant__statut">Assistant IA</p>
            </div>
            <button type="button" class="assistant__fermer" aria-label="Fermer l'assistant" data-assistant-fermer>
                <?= icone('croix') ?>
            </button>
        </header>

        <div class="assistant__messages" aria-live="polite" data-assistant-messages></div>

        <div class="assistant__suggestions" data-assistant-suggestions></div>

        <form class="assistant__formulaire" data-assistant-formulaire>
            <label class="sr-only" for="assistant-question">Votre question</label>
            <input class="assistant__saisie" type="text" id="assistant-question" name="question"
                   maxlength="1000" autocomplete="off" placeholder="Posez votre question…">
            <button type="submit" class="assistant__envoyer" aria-label="Envoyer">
                <?= icone('envoyer') ?>
            </button>
        </form>
    </section>

    <button type="button" class="assistant__bouton" aria-expanded="false" aria-controls="assistant-fenetre"
            aria-label="Ouvrir l'assistant" data-assistant-bouton>
        <?= icone('bulle', 'icone assistant__icone-bulle') ?>
        <?= icone('croix', 'icone assistant__icone-croix') ?>
    </button>
</div>
