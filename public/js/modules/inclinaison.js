// Cartes inclinées en 3D sous la souris, avec un reflet

import { mouvementReduit, aUneSouris } from './outils.js';

const ANGLE_MAX = 7; // degrés

export function initialiserInclinaison() {
    if (mouvementReduit() || !aUneSouris()) {
        return;
    }

    document.querySelectorAll('[data-inclinaison]').forEach((carte) => {
        carte.addEventListener('pointermove', (evenement) => {
            const rect = carte.getBoundingClientRect();

            // Position de la souris dans la carte, de 0 à 1
            const x = (evenement.clientX - rect.left) / rect.width;
            const y = (evenement.clientY - rect.top) / rect.height;

            // Souris à droite → la carte tourne vers la droite, etc.
            carte.style.setProperty('--ry', `${((x - 0.5) * 2 * ANGLE_MAX).toFixed(2)}deg`);
            carte.style.setProperty('--rx', `${((0.5 - y) * 2 * ANGLE_MAX).toFixed(2)}deg`);
            carte.style.setProperty('--mx', `${(x * 100).toFixed(1)}%`);
            carte.style.setProperty('--my', `${(y * 100).toFixed(1)}%`);
            carte.classList.add('est-survolee');
        });

        // La souris quitte la carte : retour à plat, en douceur
        carte.addEventListener('pointerleave', () => {
            carte.style.setProperty('--rx', '0deg');
            carte.style.setProperty('--ry', '0deg');
            carte.classList.remove('est-survolee');
        });
    });
}
