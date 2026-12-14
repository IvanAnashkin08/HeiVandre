<?php

if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
}

if (class_exists(\Dotenv\Dotenv::class)) {
    $dotenv = \Dotenv\Dotenv::createImmutable(__DIR__ . '/../../');
    $dotenv->safeLoad();
}

function getPDO(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    $host = $_ENV['DB_HOST'] ?? (getenv('DB_HOST') ?: '127.0.0.1');
    $port = (int)($_ENV['DB_PORT'] ?? (getenv('DB_PORT') ?: 3306));
    $name = $_ENV['DB_NAME'] ?? (getenv('DB_NAME') ?: 'heivandre');
    $user = $_ENV['DB_USER'] ?? (getenv('DB_USER') ?: 'root');
    $pass = $_ENV['DB_PASSWORD'] ?? $_ENV['DB_PASS'] ?? (getenv('DB_PASSWORD') ?: (getenv('DB_PASS') ?: ''));


    $sock = @fsockopen($host, $port, $errno, $errstr, 0.05);
    if (!$sock) {
        throw new RuntimeException('MariaDB недоступна');
    }
    fclose($sock);

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 1,
    ]);

    return $pdo;
}