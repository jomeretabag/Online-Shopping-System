<?php
declare(strict_types=1);

function database(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $localConfig = [];
    $localConfigPath = __DIR__ . '/config.local.php';
    if (is_file($localConfigPath)) {
        $localConfig = require $localConfigPath;
        if (!is_array($localConfig)) {
            throw new RuntimeException('config.local.php must return a database settings array.');
        }
    }

    $host = getenv('SHOP_DB_HOST') ?: ($localConfig['host'] ?? '127.0.0.1');
    $name = getenv('SHOP_DB_NAME') ?: ($localConfig['name'] ?? 'online_shopping_system');
    $user = getenv('SHOP_DB_USER') ?: ($localConfig['user'] ?? 'root');
    $password = getenv('SHOP_DB_PASSWORD') ?: ($localConfig['password'] ?? '');
    $defaultPort = in_array($host, ['127.0.0.1', 'localhost'], true) ? '3307' : '3306';
    $port = getenv('SHOP_DB_PORT') ?: ($localConfig['port'] ?? $defaultPort);

    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}
