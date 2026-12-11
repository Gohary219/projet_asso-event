<?php

declare(strict_types=1);

namespace App\Core;

use App\Controllers\ErreurController;

final class Router
{
    /** Routes par méthode : ['GET' => ['/evenement/{id}' => [Controleur::class, 'methode']]] */
    private array $routes = ['GET' => [], 'POST' => []];

    public function get(string $chemin, array $action): void
    {
        $this->routes['GET'][$chemin] = $action;
    }

    public function post(string $chemin, array $action): void
    {
        $this->routes['POST'][$chemin] = $action;
    }

    public function dispatch(string $methode, string $uri): void
    {
        $chemin  = $this->nettoyerChemin($uri);
        $methode = $methode === 'HEAD' ? 'GET' : $methode;

        foreach ($this->routes[$methode] ?? [] as $modele => [$classeControleur, $methodeControleur]) {
            // /evenement/{id}  =>  #^/evenement/(\d+)$#
            $regex = '#^' . preg_replace('#\{\w+\}#', '(\d+)', $modele) . '$#';

            if (preg_match($regex, $chemin, $morceaux)) {
                array_shift($morceaux);
                $parametres = array_map('intval', $morceaux);

                $controleur = new $classeControleur();
                $controleur->$methodeControleur(...$parametres);
                return;
            }
        }

        (new ErreurController())->pageIntrouvable();
    }

    /** /projet_php/evenement/5?x=1  =>  /evenement/5 */
    private function nettoyerChemin(string $uri): string
    {
        $chemin = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');

        if (BASE_URL !== '' && str_starts_with($chemin, BASE_URL)) {
            $chemin = substr($chemin, strlen(BASE_URL));
        }
        $chemin = preg_replace('#^/public(?=/|$)#', '', $chemin);
        $chemin = preg_replace('#^/index\.php#', '', $chemin);

        return '/' . trim($chemin, '/');
    }
}
