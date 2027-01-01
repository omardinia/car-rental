<?php
// config/database.php
// Database connection using PDO + base URL for the application

// Base URL of the application (change if the folder is renamed or moved)
define('BASE_URL', '/car-rental');

$host = 'localhost';
$dbname = 'car_rental';
$username = 'root';          // change to your MySQL user
$password = '';              // change to your MySQL password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    // Log the real error for the administrator
    error_log('Erreur de connexion à la base de données : ' . $e->getMessage());
    // Show a generic message to the user (do not expose details)
    die('Une erreur de connexion à la base de données est survenue.');
}