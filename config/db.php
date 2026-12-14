<?php
/**
 * Database connection.
 * Defaults suit a local XAMPP install. On any other server, set these
 * environment variables (e.g. Apache "SetEnv UNIFEST_DB_PASS ...") instead
 * of editing this file:
 *   UNIFEST_DB_HOST, UNIFEST_DB_NAME, UNIFEST_DB_USER, UNIFEST_DB_PASS
 */
$host     = getenv('UNIFEST_DB_HOST') ?: 'localhost';
$dbname   = getenv('UNIFEST_DB_NAME') ?: 'UniFest_db';
$username = getenv('UNIFEST_DB_USER') ?: 'root';
$password = getenv('UNIFEST_DB_PASS') ?: ''; // XAMPP default: empty

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    // Log the details for the developer; never show them to visitors.
    error_log('UniFest DB connection failed: ' . $e->getMessage());
    http_response_code(503);
    exit('UniFest is temporarily unavailable (database connection failed). Please try again later.');
}
