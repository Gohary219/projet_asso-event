// Ajoute .est-visible aux éléments [data-reveal] quand ils arrivent à l'écran

export function initialiserRevelation() {
    const elements = document.querySelectorAll('[data-reveal], [data-reveal-titre]');

    // Navigateur trop ancien : on affiche tout directement
    if (!('IntersectionObserver' in window)) {
        elements.forEach((el) => el.classList.add('est-visible'));
        return;
    }

    const observateur = new IntersectionObserver((entrees) => {
        entrees.forEach((entree) => {
            if (entree.isIntersecting) {
                entree.target.classList.add('est-visible');
                observateur.unobserve(entree.target); // l'animation ne se joue qu'une fois
            }
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -6% 0px',
    });

    // On attend que le rideau d'ouverture soit relevé
    const attente = document.documentElement.classList.contains('intro') ? 1000 : 0;
    setTimeout(() => {
        elements.forEach((el) => observateur.observe(el));
    }, attente);
}
