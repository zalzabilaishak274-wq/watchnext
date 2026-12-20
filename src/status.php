<?php
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
csrf_check();

$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';

if ($id && isset(STATUSES[$status])) {
    db()->prepare('UPDATE titles SET status = ? WHERE id = ?')->execute([$status, $id]);
    flash('Status diubah menjadi "' . STATUSES[$status] . '".');
}
redirect('index.php');
