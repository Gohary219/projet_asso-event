<?php
// Paramètres du site (valeurs par défaut de WampServer)

const BDD_HOTE    = 'localhost';
const BDD_NOM     = 'asso_event';
const BDD_UTIL    = 'root';
const BDD_MDP     = '';
const BDD_CHARSET = 'utf8mb4';

const NOM_SITE = "Asso'Event";

// Mots de passe et clés : dans config/prive.php, à ne pas partager
$prive = is_file(__DIR__ . '/prive.php') ? require __DIR__ . '/prive.php' : [];

// Emails, envoyés avec Gmail. Si prive.php n'est pas rempli, ils sont
// enregistrés dans storage/emails/ au lieu d'être envoyés.
define('SMTP_UTIL', trim($prive['gmail_adresse'] ?? ''));
define('SMTP_MDP', str_replace(' ', '', $prive['gmail_mot_de_passe'] ?? ''));
define('SMTP_HOTE', SMTP_UTIL !== '' && SMTP_MDP !== '' ? 'smtp.gmail.com' : '');
const SMTP_PORT       = 587;
const MAIL_EXPEDITEUR = 'no-reply@asso-event.fr';

// Assistant : sans clé, il répond par mots-clés
define('CLAUDE_CLE', trim($prive['cle_claude'] ?? ''));
const CLAUDE_MODELE = 'claude-haiku-5-5'; // plus puissant et plus cher : claude-opus-5-5

// Les erreurs vont dans le journal PHP, jamais à l'écran
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

date_default_timezone_set('Europe/Paris');
