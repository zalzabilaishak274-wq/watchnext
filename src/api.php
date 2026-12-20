<?php
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

csrf_check();

$raw = file_get_contents('php://input');
$input = json_decode($raw ?: '[]', true);
if (!is_array($input)) {
    $input = $_POST;
}

$action = (string)($input['action'] ?? '');
$id = (int)($input['id'] ?? 0);
if ($id <= 0) {
    json_response(['ok' => false, 'error' => 'ID tidak valid.'], 400);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM titles WHERE id = ?');
$stmt->execute([$id]);
$item = $stmt->fetch();

if (!$item) {
    json_response(['ok' => false, 'error' => 'Judul tidak ditemukan.'], 404);
}

switch ($action) {
    case 'toggle_favorite':
        $next = $item['is_favorite'] ? 0 : 1;
        $pdo->prepare('UPDATE titles SET is_favorite = ? WHERE id = ?')->execute([$next, $id]);
        json_response([
            'ok' => true,
            'is_favorite' => $next,
            'message' => $next ? 'Ditambahkan ke Favorit.' : 'Dihapus dari Favorit.',
        ]);

    case 'set_status':
        $status = (string)($input['status'] ?? '');
        if (!isset(STATUSES[$status])) {
            json_response(['ok' => false, 'error' => 'Status tidak valid.'], 400);
        }
        $watched = (int)$item['watched_episodes'];
        $total = $item['total_episodes'] !== null ? (int)$item['total_episodes'] : null;
        if ($status === 'finished' && $item['type'] === 'series' && $total !== null && $watched < $total) {
            $watched = $total;
            $pdo->prepare('UPDATE titles SET status = ?, watched_episodes = ? WHERE id = ?')->execute([$status, $watched, $id]);
        } else {
            $pdo->prepare('UPDATE titles SET status = ? WHERE id = ?')->execute([$status, $id]);
        }
        json_response([
            'ok' => true,
            'status' => $status,
            'status_label' => STATUSES[$status],
            'watched_episodes' => $watched,
            'total_episodes' => $total,
            'message' => 'Status diubah ke "' . STATUSES[$status] . '".',
        ]);

    case 'step_episode':
        if ($item['type'] !== 'series') {
            json_response(['ok' => false, 'error' => 'Hanya berlaku untuk series.'], 400);
        }
        $delta = (int)($input['delta'] ?? 1);
        $delta = max(-10, min(10, $delta));
        $total = $item['total_episodes'] !== null ? (int)$item['total_episodes'] : null;
        $watched = max(0, (int)$item['watched_episodes'] + $delta);
        if ($total !== null) {
            $watched = min($total, $watched);
        }

        $newStatus = $item['status'];
        if ($total !== null && $watched >= $total) {
            $newStatus = 'finished';
        } elseif ($watched > 0 && $item['status'] === 'planned') {
            $newStatus = 'watching';
        }

        $pdo->prepare('UPDATE titles SET watched_episodes = ?, status = ? WHERE id = ?')->execute([$watched, $newStatus, $id]);
        json_response([
            'ok' => true,
            'watched_episodes' => $watched,
            'total_episodes' => $total,
            'status' => $newStatus,
            'status_label' => STATUSES[$newStatus] ?? $newStatus,
            'percent' => $total ? min(100, (int)round($watched / max(1, $total) * 100)) : 0,
            'message' => $newStatus === 'finished' && $item['status'] !== 'finished'
                ? 'Selamat! Series selesai ditonton.'
                : "Progres diperbarui: Episode $watched" . ($total ? " / $total" : ''),
        ]);

    case 'set_rating':
        $rating = $input['rating'] === null || $input['rating'] === '' ? null : (int)$input['rating'];
        if ($rating !== null && ($rating < 1 || $rating > 5)) {
            json_response(['ok' => false, 'error' => 'Rating harus 1–5.'], 400);
        }
        $pdo->prepare('UPDATE titles SET rating = ? WHERE id = ?')->execute([$rating, $id]);
        json_response([
            'ok' => true,
            'rating' => $rating,
            'message' => $rating ? "Rating diset $rating / 5 bintang." : 'Rating dihapus.',
        ]);

    default:
        json_response(['ok' => false, 'error' => 'Aksi tidak dikenal.'], 400);
}
