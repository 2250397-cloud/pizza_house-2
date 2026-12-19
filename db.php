<?php
declare(strict_types=1);

// Database settings. Update these values if your MySQL login is different.
$dbHost = '127.0.0.1';
$dbName = 'pizzahouse_db';
$dbUser = 'root';
$dbPassword = '';

$dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4";

try {
    // PDO safely handles database queries and reports connection errors.
    $pdo = new PDO($dsn, $dbUser, $dbPassword, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $error) {
    error_log('Pizza House database connection failed: ' . $error->getMessage());
    http_response_code(500);
    exit('Could not connect to the database. Check the MySQL service and db.php settings.');
}
