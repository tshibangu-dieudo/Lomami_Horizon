<?php

// Configuration de la base de données
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Changez selon votre config
define('DB_PASS', '');           // Changez selon votre config
define('DB_NAME', 'lomami_tourisme');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Erreur de connexion à la base de données. Veuillez réessayer plus tard.");
}

$conn->set_charset("utf8mb4");
