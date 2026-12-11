// Nombres qui défilent jusqu'à leur valeur ([data-compteur])

import { mouvementReduit } from './outils.js';

const DUREE = 1800; // millisecondes

export function initialiserCompteurs() {
    const compteurs = document.querySelectorAll('[data-compteur]');
    if (compteurs.length === 0 || mouvementReduit() || !('IntersectionObserver' in window)) {
        return;
    }

    const observateur = new IntersectionObserver((entrees) => {
        entrees.forEach((entree) => {
            if (entree.isIntersecting) {
                animer(entree.target);
                observateur.unobserve(entree.target);
            }
        });
    }, { threshold: 0.5 });

    compteurs.forEach((el) => observateur.observe(el));
}

function animer(element) {
    const cible = parseFloat(element.dataset.compteur) || 0;
    const decimales = parseInt(element.dataset.decimales || '0', 10);
    const suffixe = element.dataset.suffixe || '';

    // Format français : espace pour les milliers, virgule pour les décimales
    const format = new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: decimales,
        maximumFractionDigits: decimales,
    });

    const debut = performance.now();

    function image(maintenant) {
        const progression = Math.min((maintenant - debut) / DUREE, 1);
        // Courbe « expo-out » : rapide au début, très douce à la fin
        const adouci = progression === 1 ? 1 : 1 - Math.pow(2, -10 * progression);

        element.textContent = format.format(cible * adouci) + suffixe;

        if (progression < 1) {
            requestAnimationFrame(image);
        }
    }

    requestAnimationFrame(image);
}
