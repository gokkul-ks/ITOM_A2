<?php
/**
 * Campus Feedback System - Database Configuration & Connection (PDO)
 * 
 * PHP 8.3 & MySQL 8 Compatible
 * Utilizes PDO with prepared statements for secure, SQL-injection-proof database operations.
 */

// Simple lightweight .env reader (zero external dependencies)
$envLocations = [
    __DIR__ . '/.env',
    dirname(__DIR__) . '/.env',
];

foreach ($envLocations as $envPath) {
    if (file_exists($envPath) && is_readable($envPath)) {
        $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (str_contains($line, '=')) {
                list($envKey, $envVal) = explode('=', $line, 2);
                $envKey = trim($envKey);
                $envVal = trim($envVal, " \t\n\r\0\x0B\"'");
                if (getenv($envKey) === false) {
                    putenv("{$envKey}={$envVal}");
                    $_ENV[$envKey] = $envVal;
                }
            }
        }
        break;
    }
}

// Database connection configuration
// Defaults use standard environment variables or placeholder defaults
$db_host = getenv('DB_HOST') ?: '127.0.0.1';
$db_port = getenv('DB_PORT') ?: '3306';
$db_name = getenv('DB_NAME') ?: 'campus_feedback';
$db_user = getenv('DB_USER') ?: 'campus_user';
$db_pass = getenv('DB_PASS') ?: 'your_db_password_here';

$pdo = null;
$db_error = null;

try {
    $dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Fetch associative arrays
        PDO::ATTR_EMULATE_PREPARES   => false,                  // Native prepared statements
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",    // Full Unicode support
    ];

    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    // Record error message for graceful presentation to the administrator
    $db_error = $e->getMessage();
}
