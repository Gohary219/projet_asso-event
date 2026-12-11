<?php
// Fonctions d'affichage utilisées par les vues

declare(strict_types=1);

/** Échappe une valeur avant de l'afficher (protection XSS). */
function e(mixed $valeur): string
{
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** url('/evenement/5') => /projet_php/evenement/5 */
function url(string $chemin = '/'): string
{
    return BASE_URL . '/' . ltrim($chemin, '/');
}

/** Lien complet, pour les emails : http://localhost/projet_php/evenement/5 */
function url_absolue(string $chemin = '/'): string
{
    $https = ($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off';
    return ($https ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($chemin);
}

/** Fichier de public/, avec ?v=date de modification pour éviter le cache. */
function asset(string $chemin): string
{
    $fichier = RACINE . '/public/' . ltrim($chemin, '/');
    $version = is_file($fichier) ? '?v=' . filemtime($fichier) : '';
    return url($chemin) . $version;
}

// --- Dates ---

const JOURS_FR      = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
const MOIS_FR       = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet',
                       'août', 'septembre', 'octobre', 'novembre', 'décembre'];
const MOIS_COURT_FR = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.',
                       'août', 'sept.', 'oct.', 'nov.', 'déc.'];

/** 2026-12-17 19:00:00 => jeudi 17 décembre 2026 à 19h00 */
function format_date(string $dateSql, bool $avecHeure = true): string
{
    $ts = strtotime($dateSql);
    if ($ts === false) {
        return $dateSql;
    }
    $texte = JOURS_FR[(int) date('w', $ts)] . ' ' . date('j', $ts) . ' '
           . MOIS_FR[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);

    return $avecHeure ? $texte . ' à ' . date('H\hi', $ts) : $texte;
}

/** 2026-12-17 19:00:00 => 17/12/2026 19:00 */
function format_date_courte(string $dateSql, bool $avecHeure = true): string
{
    $ts = strtotime($dateSql);
    return $ts === false ? $dateSql : date($avecHeure ? 'd/m/Y H:i' : 'd/m/Y', $ts);
}

/** Jour, mois abrégé, heure et jour de la semaine (pastilles de date). */
function morceaux_date(string $dateSql): array
{
    $ts = strtotime($dateSql) ?: time();
    return [
        'jour'        => date('j', $ts),
        'mois'        => MOIS_COURT_FR[(int) date('n', $ts) - 1],
        'heure'       => date('H\hi', $ts),
        'jourSemaine' => JOURS_FR[(int) date('w', $ts)],
    ];
}

// --- Nombres et libellés ---

/** 0 => « Gratuit » (RG14), sinon « 8,00 € » */
function format_prix(string|float|int $prix): string
{
    $prix = (float) $prix;
    return $prix == 0 ? 'Gratuit' : format_euros($prix);
}

function format_euros(string|float|int $montant): string
{
    return number_format((float) $montant, 2, ',', ' ') . ' €';
}

function pluriel(int $nombre, string $mot, ?string $motPluriel = null): string
{
    return $nombre > 1 ? ($motPluriel ?? $mot . 's') : $mot;
}

function libelle_statut(string $statut): string
{
    return match ($statut) {
        'confirmee'     => 'Confirmée',
        'liste_attente' => "Liste d'attente",
        'annulee'       => 'Annulée',
        default         => $statut,
    };
}

function classe_statut(string $statut): string
{
    return match ($statut) {
        'confirmee'     => 'badge--succes',
        'liste_attente' => 'badge--attente',
        default         => 'badge--neutre',
    };
}

function libelle_role(string $role): string
{
    return match ($role) {
        'admin'        => 'Administrateur',
        'organisateur' => 'Organisateur',
        default        => 'Membre',
    };
}

function initiales(string $prenom, string $nom): string
{
    return mb_strtoupper(mb_substr($prenom, 0, 1) . mb_substr($nom, 0, 1));
}

// --- Icônes SVG ---

function icone(string $nom, string $classe = 'icone'): string
{
    $traces = [
        'calendrier'    => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'horloge'       => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'lieu'          => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        'fleche-droite' => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'fleche-gauche' => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
        'billet'        => '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2M13 17v2M13 11v2"/>',
        'utilisateurs'  => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'coche'         => '<path d="M20 6 9 17l-5-5"/>',
        'info'          => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
        'alerte'        => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4M12 17h.01"/>',
        'croix'         => '<path d="M18 6 6 18M6 6l12 12"/>',
        'bulle'         => '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 21l1.9-5.4A8 8 0 1 1 21 12Z"/>',
        'envoyer'       => '<path d="M22 2 11 13M22 2l-7 20-4-9-9-4 20-7Z"/>',
        'mail'          => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'oeil'          => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'oeil-barre'    => '<path d="M9.88 9.88a3 3 0 1 0 4.24 4.24M10.73 5.08A10.4 10.4 0 0 1 12 5c7 0 10 7 10 7a13.2 13.2 0 0 1-1.67 2.68M6.61 6.61A13.5 13.5 0 0 0 2 12s3 7 10 7a9.7 9.7 0 0 0 5.39-1.61M2 2l20 20"/>',
        'recherche'     => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'bouclier'      => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
        'graphique'     => '<path d="M3 3v18h18"/><path d="M18 17V9M13 17V5M8 17v-3"/>',
        'sortie'        => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'eclat'         => '<path d="M12 3l1.9 5.8L20 10l-6.1 1.2L12 17l-1.9-5.8L4 10l6.1-1.2Z"/>',
        'sablier'       => '<path d="M5 22h14M5 2h14M17 22v-4.17a2 2 0 0 0-.59-1.42L12 12l-4.41 4.41A2 2 0 0 0 7 17.83V22M7 2v4.17a2 2 0 0 0 .59 1.42L12 12l4.41-4.41A2 2 0 0 0 17 6.17V2"/>',
    ];

    return '<svg class="' . e($classe) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
         . 'stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
         . ($traces[$nom] ?? '') . '</svg>';
}

// --- Catégories et photos ---

/** « Conférence » => « conference » */
function slug(string $texte): string
{
    $texte = strtr(mb_strtolower($texte), [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c',
    ]);
    return trim((string) preg_replace('/[^a-z0-9]+/', '-', $texte), '-');
}

/**
 * Photo d'un événement. La base n'a pas de colonne image : on prend une
 * photo de sa catégorie (img/categories/soiree-1.jpg, soiree-2.jpg…),
 * choisie avec le numéro de l'événement pour qu'il garde toujours la même.
 * Les fichiers -800.jpg sont la version réduite utilisée sur les cartes.
 */
function photo_evenement(string $categorie, int $idEvenement, bool $grande = false): string
{
    $nom = slug($categorie);
    $nbVariantes = nombre_photos($nom);

    if ($nbVariantes === 0) {
        $nom = 'sortie'; // catégorie sans photo
        $nbVariantes = nombre_photos($nom);
    }

    $variante = ($idEvenement % max(1, $nbVariantes)) + 1;
    $suffixe  = $grande ? '' : '-800';

    return asset("img/categories/{$nom}-{$variante}{$suffixe}.jpg");
}

function nombre_photos(string $nomCategorie): int
{
    static $cache = [];

    if (!isset($cache[$nomCategorie])) {
        $n = 0;
        while (is_file(RACINE . "/public/img/categories/{$nomCategorie}-" . ($n + 1) . '.jpg')) {
            $n++;
        }
        $cache[$nomCategorie] = $n;
    }
    return $cache[$nomCategorie];
}
