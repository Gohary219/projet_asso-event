// Point d'entrée : chaque effet est dans son propre fichier (modules/)

import { lancerRideau }           from './modules/rideau.js';
import { initialiserEntete }      from './modules/entete.js';
import { initialiserProgression } from './modules/progression.js';
import { initialiserTitres }      from './modules/titre-anime.js';
import { initialiserRevelation }  from './modules/revelation.js';
import { initialiserCompteurs }   from './modules/compteurs.js';
import { initialiserParallaxe }   from './modules/parallaxe.js';
import { initialiserInclinaison } from './modules/inclinaison.js';
import { initialiserMagnetique }  from './modules/magnetique.js';
import { initialiserCurseur }     from './modules/curseur.js';
import { initialiserImages }      from './modules/images.js';
import { initialiserFiltres }     from './modules/filtres.js';
import { initialiserRecherche }   from './modules/recherche.js';
import { initialiserFormulaires } from './modules/formulaires.js';
import { initialiserNotifications } from './modules/notifications.js';
import { initialiserAssistant }    from './modules/assistant.js';

lancerRideau();
initialiserEntete();
initialiserProgression();
initialiserTitres();        // avant la révélation : elle doit voir les titres découpés
initialiserRevelation();
initialiserCompteurs();
initialiserParallaxe();
initialiserInclinaison();
initialiserMagnetique();
initialiserCurseur();
initialiserImages();
initialiserFiltres();
initialiserRecherche();
initialiserFormulaires();
initialiserNotifications();
initialiserAssistant();
