<?php

declare(strict_types=1);

namespace App\Core;

use PDO;

abstract class Model
{
    protected PDO $bdd;

    public function __construct()
    {
        $this->bdd = Database::connexion();
    }
}
