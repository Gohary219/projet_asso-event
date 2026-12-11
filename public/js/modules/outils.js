// Petites fonctions partagées par les modules

// Réglage système « réduire les animations »
export function mouvementReduit() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

// Souris précise (pas un écran tactile)
export function aUneSouris() {
    return window.matchMedia('(hover: hover) and (pointer: fine)').matches;
}

// Avance de a vers b d'une fraction t : lerp(0, 100, 0.1) = 10
export function lerp(a, b, t) {
    return a + (b - a) * t;
}
