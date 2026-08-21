<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $local = file_exists(__DIR__ . '/local.php') ? require __DIR__ . '/local.php' : [];
    $host = getenv('DB_HOST') ?: ($local['db_host'] ?? '127.0.0.1');
    $port = getenv('DB_PORT') ?: ($local['db_port'] ?? '3306');
    $name = getenv('DB_NAME') ?: ($local['db_name'] ?? 'phishshield');
    $user = getenv('DB_USER') ?: ($local['db_user'] ?? 'root');
    $pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : ($local['db_pass'] ?? '');

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";

    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
