<?php
// Connexion à la base, utilisée par les fichiers du groupe
require_once __DIR__ . '/groupe.php';

try {
$pdo = new PDO(
    'mysql:host=' . DB_HOTE . ';port=' . DB_PORT . ';dbname=' . DB_NOM . ';charset=utf8mb4',
    DB_UTILISATEUR,
    DB_MOT_DE_PASSE,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]
    );
    $GLOBALS['pdo'] = $pdo; // Ajouté : pour y accéder dans les fonctions
} catch (PDOException $e) {
    http_response_code(500);
    echo '<p>Le site est momentanément indisponible. Merci de réessayer plus tard.</p>';
    exit;
}
