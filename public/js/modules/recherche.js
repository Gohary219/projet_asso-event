// Recherche instantanée dans un tableau ([data-recherche])

/** « Léa DUPONT » → « lea dupont » */
function normaliser(texte) {
    return texte
        .normalize('NFD')                   // sépare les lettres de leurs accents
        .replace(/[̀-ͯ]/g, '')    // supprime les accents
        .toLowerCase()
        .trim();
}

export function initialiserRecherche() {
    document.querySelectorAll('[data-recherche]').forEach((champ) => {
        const tableau = document.querySelector(champ.dataset.recherche);
        if (!tableau) {
            return;
        }

        const lignes = [...tableau.tBodies[0].rows];
        const messageVide = tableau.parentElement.querySelector('[data-recherche-vide]');

        // On prépare le texte de chaque ligne une seule fois
        const textes = lignes.map((ligne) => normaliser(ligne.textContent));

        champ.addEventListener('input', () => {
            const recherche = normaliser(champ.value);
            let nbVisibles = 0;

            lignes.forEach((ligne, i) => {
                const visible = textes[i].includes(recherche);
                ligne.hidden = !visible;
                if (visible) {
                    nbVisibles++;
                }
            });

            if (messageVide) {
                messageVide.hidden = nbVisibles > 0;
            }
        });
    });
}
