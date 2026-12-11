// Boutons attirés par la souris ([data-magnetique])

import { mouvementReduit, aUneSouris } from './outils.js';

const FORCE = 0.28; // 0 = immobile, 1 = suit complètement la souris

export function initialiserMagnetique() {
    if (mouvementReduit() || !aUneSouris()) {
        return;
    }

    document.querySelectorAll('[data-magnetique]').forEach((bouton) => {
        bouton.addEventListener('pointermove', (evenement) => {
            const rect = bouton.getBoundingClientRect();
            // Écart entre la souris et le centre du bouton
            const dx = evenement.clientX - (rect.left + rect.width / 2);
            const dy = evenement.clientY - (rect.top + rect.height / 2);

            bouton.classList.add('est-aimante');
            bouton.style.translate = `${(dx * FORCE).toFixed(1)}px ${(dy * FORCE).toFixed(1)}px`;
        });

        bouton.addEventListener('pointerleave', () => {
            bouton.classList.remove('est-aimante'); // retour lent avec un léger rebond
            bouton.style.translate = '';
        });
    });
}
