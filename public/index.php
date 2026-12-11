<?php
// Point d'entrée unique : toutes les URL arrivent ici (voir .htaccess)

declare(strict_types=1);

use App\Core\ErrorHandler;
use App\Core\Router;
use App\Core\Session;

define('RACINE', dirname(__DIR__));

require RACINE . '/config/config.php';
require RACINE . '/app/helpers.php';

// Chargement automatique des classes : App\Models\Evenement => app/Models/Evenement.php
spl_autoload_register(function (string $classe): void {
    if (!str_starts_with($classe, 'App\\')) {
        return;
    }
    $chemin = RACINE . '/app/' . str_replace('\\', '/', substr($classe, 4)) . '.php';
    if (is_file($chemin)) {
        require $chemin;
    }
});

// Dossier d'installation du site, ex : /projet_php
$base = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$base = preg_replace('#/public$#', '', $base);
define('BASE_URL', rtrim($base, '/'));

Session::demarrer();
ErrorHandler::installer();

$router = new Router();
require RACINE . '/config/routes.php';

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
