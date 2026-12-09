<?php 
if(session_status() !== PHP_SESSION_ACTIVE ) {
session_start()
 ;}

$utilisateur = $_SESSION['utilisateur'] ?? null;


