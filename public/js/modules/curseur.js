// Anneau qui suit la souris avec un léger retard

import { mouvementReduit, aUneSouris, lerp } from './outils.js';

const ELEMENTS_CLIQUABLES = 'a, button, input, label, [data-inclinaison], .filtre';

export function initialiserCurseur() {
    const curseur = document.querySelector('.curseur');
    if (!curseur || mouvementReduit() || !aUneSouris()) {
        return;
    }

    const souris = { x: -100, y: -100 };   // position réelle de la souris
    const anneau = { x: -100, y: -100 };   // position affichée de l'anneau

    document.addEventListener('pointermove', (evenement) => {
        souris.x = evenement.clientX;
        souris.y = evenement.clientY;
        curseur.classList.add('est-actif');
    });

    // La souris quitte la fenêtre : on cache l'anneau
    document.addEventListener('mouseout', (evenement) => {
        if (evenement.relatedTarget === null) {
            curseur.classList.remove('est-actif');
        }
    });

    // Survol d'un élément cliquable : l'anneau grossit
    document.addEventListener('pointerover', (evenement) => {
        const cliquable = evenement.target.closest(ELEMENTS_CLIQUABLES);
        curseur.classList.toggle('curseur--survol', cliquable !== null);
    });

    function boucle() {
        anneau.x = lerp(anneau.x, souris.x, 0.18);
        anneau.y = lerp(anneau.y, souris.y, 0.18);
        curseur.style.transform = `translate3d(${anneau.x}px, ${anneau.y}px, 0)`;
        requestAnimationFrame(boucle);
    }

    requestAnimationFrame(boucle);
}
