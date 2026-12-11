// Messages flash : fermeture auto (sauf erreurs) ou avec le bouton ×

const DUREE_AFFICHAGE = 6500; // millisecondes

export function initialiserNotifications() {
    document.querySelectorAll('[data-notification]').forEach((notification) => {
        notification.querySelector('[data-fermer]')
            .addEventListener('click', () => fermer(notification));

        if (notification.dataset.notification === 'erreur') {
            return;
        }

        // La durée est transmise au CSS, qui anime la petite barre de temps
        notification.dataset.duree = '';
        notification.style.setProperty('--duree', `${DUREE_AFFICHAGE}ms`);

        // fin de la barre = fermeture (en pause au survol, comme l'animation)
        notification.querySelector('.notification__minuteur')
            .addEventListener('animationend', () => fermer(notification), { once: true });
    });
}

function fermer(notification) {
    notification.classList.add('est-sortante');
    notification.addEventListener('animationend', () => notification.remove(), { once: true });
}
