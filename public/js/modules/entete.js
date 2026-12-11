// En-tête : effet verre au défilement, masqué en descendant, menu mobile

export function initialiserEntete() {
    const entete = document.querySelector('[data-entete]');
    if (!entete) {
        return;
    }

    let dernierScroll = window.scrollY;
    let enAttente = false;

    function mettreAJour() {
        const scroll = window.scrollY;

        entete.classList.toggle('est-defile', scroll > 20);

        // Cacher seulement après 400 px, et jamais quand le menu est ouvert
        const descend = scroll > dernierScroll;
        const menuOuvert = document.body.classList.contains('menu-ouvert');
        entete.classList.toggle('est-cache', descend && scroll > 400 && !menuOuvert);

        dernierScroll = scroll;
        enAttente = false;
    }

    // au plus un calcul par image affichée
    window.addEventListener('scroll', () => {
        if (!enAttente) {
            enAttente = true;
            requestAnimationFrame(mettreAJour);
        }
    }, { passive: true });

    mettreAJour();

    // Menu mobile
    const burger = document.querySelector('[data-burger]');
    const menu = document.querySelector('[data-menu]');
    if (!burger || !menu) {
        return;
    }

    function basculerMenu(ouvrir) {
        burger.setAttribute('aria-expanded', String(ouvrir));
        burger.querySelector('.sr-only').textContent = ouvrir ? 'Fermer le menu' : 'Ouvrir le menu';
        document.body.classList.toggle('menu-ouvert', ouvrir);
    }

    burger.addEventListener('click', () => {
        basculerMenu(burger.getAttribute('aria-expanded') !== 'true');
    });

    // La touche Échap ferme le menu
    document.addEventListener('keydown', (evenement) => {
        if (evenement.key === 'Escape' && document.body.classList.contains('menu-ouvert')) {
            basculerMenu(false);
            burger.focus();
        }
    });

    // Un clic sur un lien du menu le referme (utile pour les ancres #agenda)
    menu.querySelectorAll('a').forEach((lien) => {
        lien.addEventListener('click', () => basculerMenu(false));
    });
}
