<?php
require_once __DIR__ . '/helpers.php';

$rows = db()->query('SELECT * FROM titles ORDER BY created_at DESC')->fetchAll();
$filename = 'watchnext-backup-' . date('Ymd-His') . '.json';

header('Content-Type: application/json; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');

echo json_encode([
    'app' => 'WatchNext',
    'exported_at' => date('c'),
    'total' => count($rows),
    'titles' => $rows,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
