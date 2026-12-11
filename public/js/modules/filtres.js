// Filtre des événements par catégorie, sans recharger la page

export function initialiserFiltres() {
    const boutons = document.querySelectorAll('[data-filtre]');
    const cartes = [...document.querySelectorAll('[data-grille] .carte')];
    const messageVide = document.querySelector('[data-filtres-vide]');

    if (boutons.length === 0) {
        return;
    }

    function appliquer(categorie) {
        let nbVisibles = 0;

        cartes.forEach((carte) => {
            const visible = categorie === 'tous' || carte.dataset.categorie === categorie;
            carte.classList.toggle('est-filtree', !visible);
            if (visible) {
                nbVisibles++;
                carte.classList.add('est-visible'); // pas d'attente d'apparition
            }
        });

        boutons.forEach((bouton) => {
            bouton.setAttribute('aria-pressed', String(bouton.dataset.filtre === categorie));
        });

        if (messageVide) {
            messageVide.hidden = nbVisibles > 0;
        }
    }

    boutons.forEach((bouton) => {
        bouton.addEventListener('click', (evenement) => {
            evenement.preventDefault(); // le lien ne recharge pas la page
            const categorie = bouton.dataset.filtre;

            if (!document.startViewTransition) {
                appliquer(categorie);
                return;
            }

            // Un nom unique par carte : le navigateur sait quelle carte va où
            cartes.forEach((carte, i) => {
                carte.style.viewTransitionName = `carte-${i}`;
            });

            const transition = document.startViewTransition(() => appliquer(categorie));

            // Une fois l'animation finie, on retire les noms (ils doivent rester uniques)
            transition.finished.finally(() => {
                cartes.forEach((carte) => {
                    carte.style.viewTransitionName = '';
                });
            });
        });
    });
}
