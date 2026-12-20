<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $host = getenv('DB_HOST') ?: 'db';
    $name = getenv('DB_NAME') ?: 'watchnext';
    $user = getenv('DB_USER') ?: 'watchnext';
    $pass = getenv('DB_PASS') ?: 'watchnext_pass';

    $pdo = new PDO(
        "mysql:host=$host;dbname=$name;charset=utf8mb4",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]
    );
    $version = (string)$pdo->query('SELECT VERSION()')->fetchColumn();
    echo json_encode([
        'status' => 'ok',
        'service' => 'watchnext-web',
        'php' => PHP_VERSION,
        'mysql' => $version,
        'time' => date('c'),
    ], JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode([
        'status' => 'error',
        'service' => 'watchnext-web',
        'error' => 'Database unavailable',
    ], JSON_UNESCAPED_SLASHES);
}
