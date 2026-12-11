// Barre de progression : secours pour les navigateurs sans animation-timeline

export function initialiserProgression() {
    // Le CSS sait déjà le faire : rien à ajouter
    if (CSS.supports('animation-timeline: scroll()')) {
        return;
    }

    const barre = document.querySelector('.progression__barre');
    if (!barre) {
        return;
    }

    let enAttente = false;

    function mettreAJour() {
        const hauteurDefilable = document.documentElement.scrollHeight - window.innerHeight;
        const ratio = hauteurDefilable > 0 ? window.scrollY / hauteurDefilable : 0;
        barre.style.setProperty('--progression', ratio.toFixed(4));
        enAttente = false;
    }

    window.addEventListener('scroll', () => {
        if (!enAttente) {
            enAttente = true;
            requestAnimationFrame(mettreAJour);
        }
    }, { passive: true });

    mettreAJour();
}
