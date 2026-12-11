// Formulaires : afficher le mot de passe, solidité, anti double-clic

export function initialiserFormulaires() {
    // Afficher / masquer le mot de passe
    document.querySelectorAll('[data-afficher-mdp]').forEach((bouton) => {
        const champ = document.getElementById(bouton.dataset.afficherMdp);
        if (!champ) {
            return;
        }

        bouton.addEventListener('click', () => {
            const visible = champ.type === 'password';
            champ.type = visible ? 'text' : 'password';
            bouton.setAttribute('aria-pressed', String(visible));
            bouton.setAttribute('aria-label', visible ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
            champ.focus();
        });
    });

    // Jauge de solidité
    const champMdp = document.querySelector('[data-force-mdp]');
    const barre = document.querySelector('[data-force-barre]');
    const texte = document.querySelector('[data-force-texte]');

    if (champMdp && barre && texte) {
        const niveaux = [
            { libelle: '8 caractères minimum.',            couleur: 'var(--danger)' },
            { libelle: 'Trop court : 8 caractères minimum.', couleur: 'var(--danger)' },
            { libelle: 'Correct.',                          couleur: 'var(--attente)' },
            { libelle: 'Bon mot de passe.',                 couleur: 'var(--accent-2)' },
            { libelle: 'Excellent mot de passe !',          couleur: 'var(--succes)' },
        ];

        champMdp.addEventListener('input', () => {
            const mdp = champMdp.value;
            let score = 0;

            if (mdp.length > 0) {
                score = 1;
            }
            if (mdp.length >= 8) {
                score = 2;
                if (mdp.length >= 12) score++;
                if (/[a-z]/.test(mdp) && /[A-Z]/.test(mdp) && /\d/.test(mdp)) score++;
                if (/[^A-Za-z0-9]/.test(mdp)) score++;
                score = Math.min(score, 4);
            }

            barre.style.setProperty('--force', score);
            barre.style.setProperty('--couleur-force', niveaux[score].couleur);
            texte.textContent = niveaux[score].libelle;
        });
    }

    // Anti double-clic
    document.querySelectorAll('form[method="post"]').forEach((formulaire) => {
        formulaire.addEventListener('submit', () => {
            const bouton = formulaire.querySelector('button[type="submit"]');
            if (bouton) {
                // Petit délai : le formulaire part d'abord, puis le bouton se désactive
                setTimeout(() => { bouton.disabled = true; }, 0);
            }
        });
    });

    // Page restaurée par le bouton « retour » : on réactive les boutons
    window.addEventListener('pageshow', (evenement) => {
        if (evenement.persisted) {
            document.querySelectorAll('form button[type="submit"]').forEach((b) => { b.disabled = false; });
        }
    });
}
