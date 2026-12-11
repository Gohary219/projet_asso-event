// Rideau d'ouverture, seulement à la première page de la visite

export function lancerRideau() {
    const html = document.documentElement;
    if (!html.classList.contains('intro')) {
        return;
    }

    // On retient que l'intro a été vue : elle ne reviendra qu'à la prochaine visite
    try {
        sessionStorage.setItem('intro-vue', '1');
    } catch (e) {
        /* navigation privée : sans importance */
    }

    setTimeout(() => {
        html.classList.add('intro--fin');   // le rideau se relève (transition CSS d'1 s)

        // minuteur plutôt que transitionend, pas toujours déclenché (onglet en arrière-plan)
        setTimeout(() => html.classList.remove('intro', 'intro--fin'), 1100);
    }, 1100);
}
