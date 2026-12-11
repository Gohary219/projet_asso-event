<?php
// Configuration générale du site Asso'Event

// Base de données
const DB_HOST = 'localhost';
const DB_PORT = '3306';
const DB_NAME = 'asso_event';
const DB_USER = 'root';
const DB_PASS = '';

// Site (adapter BASE_URL si le dossier change)
const APP_NAME = "Asso'Event";
const BASE_URL = '/projet_tp/projet_asso-event';

date_default_timezone_set('Europe/Paris');

// Erreurs PHP visibles pendant le développement
ini_set('display_errors', '1');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}