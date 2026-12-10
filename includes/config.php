<?php
try {
    $pdo = new PDO(
        'mysql:host=localhost;port=3306;dbname=asso_event;charset=utf8mb4',
        'root',
        '',
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    echo '<p>Impossible de se connecter à la base de données pour le moment.</p>';
    exit;
}