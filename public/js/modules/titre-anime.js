// Découpe les titres [data-titre-anime] en mots pour les révéler un par un

export function initialiserTitres() {
    document.querySelectorAll('[data-titre-anime]').forEach((titre) => {
        let compteur = 0;
        decouper(titre);

        // Parcourt les « nœuds » du titre : textes et balises
        function decouper(element) {
            [...element.childNodes].forEach((noeud) => {
                if (noeud.nodeType === Node.TEXT_NODE) {
                    noeud.replaceWith(envelopperMots(noeud.textContent));
                } else if (noeud.nodeType === Node.ELEMENT_NODE) {
                    decouper(noeud); // ex : on entre dans <em> pour découper ses mots
                }
            });
        }

        function envelopperMots(texte) {
            const fragment = document.createDocumentFragment();

            texte.split(/(\s+)/).forEach((morceau) => {
                if (morceau === '') {
                    return;
                }
                if (/^\s+$/.test(morceau)) {
                    fragment.append(' '); // on garde les espaces entre les mots
                    return;
                }
                const mot = document.createElement('span');
                mot.className = 'mot';

                const interieur = document.createElement('span');
                interieur.className = 'mot__interieur';
                interieur.style.setProperty('--i', compteur++);
                interieur.textContent = morceau;

                mot.append(interieur);
                fragment.append(mot);
            });

            return fragment;
        }

        titre.setAttribute('data-reveal-titre', '');
    });
}
