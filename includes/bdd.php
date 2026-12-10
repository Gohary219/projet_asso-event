<?php
// Connexion PDO unique à la base asso_event
$pdo = new PDO(
    'mysql:host=localhost;port=3306;dbname=asso_event;charset=utf8mb4',
    'root',
    '',
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]
);