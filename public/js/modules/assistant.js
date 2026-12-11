// Assistant : fenêtre de discussion, la réponse vient du serveur (POST /assistant)

const CLE_HISTORIQUE = 'assistant-historique';
const DELAI_MINIMUM = 450; // ms : une réponse instantanée paraît moins naturelle

export function initialiserAssistant() {
    const assistant = document.querySelector('[data-assistant]');
    if (!assistant) {
        return;
    }

    const bouton = assistant.querySelector('[data-assistant-bouton]');
    const zoneMessages = assistant.querySelector('[data-assistant-messages]');
    const zoneSuggestions = assistant.querySelector('[data-assistant-suggestions]');
    const formulaire = assistant.querySelector('[data-assistant-formulaire]');
    const saisie = formulaire.querySelector('input');

    // Une conversation par compte : après déconnexion, elle n'est plus affichée
    const cle = CLE_HISTORIQUE + '-' + assistant.dataset.utilisateur;
    let enCours = false;

    // La conversation est gardée d'une page à l'autre (onglet en cours seulement)
    let historique = lireHistorique(cle);
    historique.forEach((message) => afficherMessage(message, false));
    if (historique.length > 0) {
        afficherSuggestions(historique.at(-1).suggestions ?? []);
    }

    bouton.addEventListener('click', () => basculer(!assistant.classList.contains('est-ouvert')));
    assistant.querySelector('[data-assistant-fermer]').addEventListener('click', () => basculer(false));

    document.addEventListener('keydown', (evenement) => {
        if (evenement.key === 'Escape' && assistant.classList.contains('est-ouvert')) {
            basculer(false);
        }
    });

    formulaire.addEventListener('submit', (evenement) => {
        evenement.preventDefault();
        envoyer(saisie.value);
    });

    function basculer(ouvrir) {
        assistant.classList.toggle('est-ouvert', ouvrir);
        bouton.setAttribute('aria-expanded', String(ouvrir));
        bouton.setAttribute('aria-label', ouvrir ? "Fermer l'assistant" : "Ouvrir l'assistant");

        if (ouvrir) {
            // Premier message : l'assistant se présente
            if (historique.length === 0 && !enCours) {
                demander('bonjour', true);
            }
            saisie.focus({ preventScroll: true });
            descendre();
        } else {
            bouton.focus({ preventScroll: true });
        }
    }

    function envoyer(texte) {
        const question = texte.trim();
        if (question === '' || enCours) {
            return;
        }
        saisie.value = '';
        ajouter({ auteur: 'moi', texte: question });
        demander(question);
    }

    async function demander(question, accueil = false) {
        enCours = true;
        afficherSuggestions([]);
        const indicateur = afficherIndicateur();
        const debut = performance.now();

        let reponse;
        try {
            const donnees = new FormData();
            donnees.append('question', question);
            donnees.append('csrf', assistant.dataset.csrf);
            if (accueil) {
                donnees.append('accueil', '1');
            }
            const resultat = await fetch(assistant.dataset.url, { method: 'POST', body: donnees });
            if (!resultat.ok && resultat.status !== 403) { // 403 : session expirée, le message est dans la réponse
                throw new Error(resultat.status);
            }
            reponse = await resultat.json();
        } catch {
            reponse = { texte: "Désolé, je n'arrive pas à répondre pour le moment. Réessayez dans un instant.", liens: [], suggestions: [] };
        }

        const attente = DELAI_MINIMUM - (performance.now() - debut);
        if (attente > 0) {
            await new Promise((resoudre) => setTimeout(resoudre, attente));
        }

        indicateur.remove();
        enCours = false;
        ajouter({ auteur: 'assistant', ...reponse });
        afficherSuggestions(reponse.suggestions ?? []);
        descendre();
    }

    function ajouter(message) {
        historique.push(message);
        historique = historique.slice(-30);
        try {
            sessionStorage.setItem(cle, JSON.stringify(historique));
        } catch {
            /* stockage indisponible : la conversation ne sera pas gardée */
        }
        afficherMessage(message, true);
    }

    function afficherMessage(message, anime) {
        const bulle = document.createElement('div');
        bulle.className = `assistant__message assistant__message--${message.auteur}`;
        if (!anime) {
            bulle.classList.add('sans-animation');
        }

        // textContent : le texte n'est jamais interprété comme du HTML
        const texte = document.createElement('p');
        texte.textContent = message.texte;
        bulle.append(texte);

        const liens = (message.liens ?? []).filter((lien) => lien.url.startsWith('/'));
        if (liens.length > 0) {
            const liste = document.createElement('div');
            liste.className = 'assistant__liens';
            liens.forEach((lien) => {
                const a = document.createElement('a');
                a.className = 'assistant__lien';
                a.href = lien.url;
                a.textContent = lien.texte;
                liste.append(a);
            });
            bulle.append(liste);
        }

        zoneMessages.append(bulle);
        descendre();
    }

    function afficherSuggestions(suggestions) {
        zoneSuggestions.replaceChildren(...suggestions.map((suggestion) => {
            const puce = document.createElement('button');
            puce.type = 'button';
            puce.className = 'assistant__suggestion';
            puce.textContent = suggestion;
            puce.addEventListener('click', () => envoyer(suggestion));
            return puce;
        }));
    }

    function afficherIndicateur() {
        const indicateur = document.createElement('div');
        indicateur.className = 'assistant__message assistant__message--assistant assistant__ecrit';
        indicateur.setAttribute('aria-label', "L'assistant écrit");
        indicateur.innerHTML = '<span></span><span></span><span></span>';
        zoneMessages.append(indicateur);
        descendre();
        return indicateur;
    }

    function descendre() {
        zoneMessages.scrollTop = zoneMessages.scrollHeight;
    }
}

function lireHistorique(cle) {
    try {
        const valeur = JSON.parse(sessionStorage.getItem(cle) ?? '[]');
        return Array.isArray(valeur) ? valeur : [];
    } catch {
        return [];
    }
}
