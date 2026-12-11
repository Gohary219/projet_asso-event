// Photos des cartes affichées en fondu une fois chargées

export function initialiserImages() {
    document.querySelectorAll('.carte__media img').forEach((image) => {
        const marquer = () => image.classList.add('est-chargee');

        // L'image peut déjà être chargée (cache du navigateur)
        if (image.complete && image.naturalWidth > 0) {
            marquer();
        } else {
            image.addEventListener('load', marquer, { once: true });
            image.addEventListener('error', marquer, { once: true }); // ne jamais rester invisible
        }
    });
}
