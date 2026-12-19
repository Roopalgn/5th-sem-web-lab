<?php
declare(strict_types=1);

function club_db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $configPath = __DIR__ . '/config.php';
    if (!is_file($configPath)) {
        throw new RuntimeException('Database setup is incomplete. Create includes/config.php from config.example.php.');
    }
    $config = require $configPath;
    foreach (['host', 'database', 'username', 'password'] as $key) {
        if (empty($config[$key]) || str_starts_with((string)$config[$key], 'YOUR_')) {
            throw new RuntimeException('Database setup is incomplete. Check includes/config.php.');
        }
    }
    $host = $config['host'];
    $database = $config['database'];
    $username = $config['username'];
    $password = $config['password'];
    $pdo = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
