<?php
/**
 * config/db.php - PDO database connection (single source of truth)
 */
if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

$db_config = [
    'host' => '127.0.0.1',
    'port' => '3306',
    'database' => 'school_management',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4'
];

$pdo_options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

$dsn = "mysql:host={$db_config['host']};port={$db_config['port']};dbname={$db_config['database']};charset={$db_config['charset']}";

try {
    $pdo = new PDO($dsn, $db_config['username'], $db_config['password'], $pdo_options);
} catch (PDOException $e) {
    error_log("DB Connection Failed: " . $e->getMessage());
    die("⚠️ Database error. Please try again later.");
}

function getPDO(): PDO {
    global $pdo;
    return $pdo;
}
?>