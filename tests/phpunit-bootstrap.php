<?php

require_once dirname(__DIR__).'/vendor/autoload.php';

Dotenv\Dotenv::createImmutable(dirname(__DIR__), '.env')->safeLoad();

$connection = getenv('DB_CONNECTION') ?: 'mysql';
$database = getenv('DB_DATABASE');

if ($connection === 'mysql' && is_string($database) && $database !== '') {
    $host = getenv('DB_HOST') ?: '127.0.0.1';
    $port = getenv('DB_PORT') ?: '3306';
    $username = getenv('DB_USERNAME') ?: ($_ENV['DB_USERNAME'] ?? 'root');
    $password = getenv('DB_PASSWORD') ?: ($_ENV['DB_PASSWORD'] ?? '');

    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s;charset=utf8mb4', $host, $port),
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
        ],
    );

    $escapedDatabase = str_replace('`', '``', $database);
    $pdo->exec("DROP DATABASE IF EXISTS `{$escapedDatabase}`");
    $pdo->exec(
        "CREATE DATABASE IF NOT EXISTS `{$escapedDatabase}` "
        .'CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
    );
}
