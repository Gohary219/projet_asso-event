// Parallaxe au défilement ([data-parallaxe] = vitesse)

import { mouvementReduit } from './outils.js';

export function initialiserParallaxe() {
    const elements = [...document.querySelectorAll('[data-parallaxe]')];
    if (elements.length === 0 || mouvementReduit()) {
        return;
    }

    let enAttente = false;

    function mettreAJour() {
        const milieuEcran = window.innerHeight / 2;

        elements.forEach((el) => {
            // on mesure le parent, qui ne bouge pas
            const zone = el.parentElement.getBoundingClientRect();

            if (zone.bottom < -200 || zone.top > window.innerHeight + 200) {
                return;
            }

            const ecart = zone.top + zone.height / 2 - milieuEcran;
            const vitesse = parseFloat(el.dataset.parallaxe) || 0;
            el.style.transform = `translate3d(0, ${(ecart * vitesse).toFixed(1)}px, 0)`;
        });

        enAttente = false;
    }

    function demander() {
        if (!enAttente) {
            enAttente = true;
            requestAnimationFrame(mettreAJour);
        }
    }

    window.addEventListener('scroll', demander, { passive: true });
    window.addEventListener('resize', demander);
    mettreAJour();
}
