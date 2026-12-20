<?php
require_once __DIR__ . '/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
csrf_check();

$id     = (int)($_POST['id'] ?? 0);
$title  = trim((string)($_POST['title'] ?? ''));
$type   = (string)($_POST['type'] ?? 'film');
$status = (string)($_POST['status'] ?? 'planned');

if ($title === '') {
    flash('Judul wajib diisi.', 'err');
    redirect($id ? "form.php?id=$id" : 'form.php');
}
if (!isset(TYPES[$type])) {
    $type = 'film';
}
if (!isset(STATUSES[$status])) {
    $status = 'planned';
}

$intOrNull = static function (string $key, int $min, int $max): ?int {
    $v = trim((string)($_POST[$key] ?? ''));
    if ($v === '' || !ctype_digit($v)) {
        return null;
    }
    $num = (int)$v;
    return ($num >= $min && $num <= $max) ? $num : null;
};

$year     = $intOrNull('release_year', 1888, 2100);
$rating   = $intOrNull('rating', 1, 5);
$favorite = isset($_POST['is_favorite']) && $_POST['is_favorite'] === '1' ? 1 : 0;
$poster   = safe_url($_POST['poster_url'] ?? null);
$duration = $type === 'film' ? $intOrNull('duration_minutes', 1, 1000) : null;
$season   = $type === 'series' ? $intOrNull('current_season', 1, 100) : null;
$total    = $type === 'series' ? $intOrNull('total_episodes', 1, 100000) : null;
$watched  = $type === 'series' ? ($intOrNull('watched_episodes', 0, 100000) ?? 0) : 0;

if ($total !== null && $watched > $total) {
    $watched = $total;
}
if ($type === 'series' && $status === 'finished' && $total !== null && $watched === 0) {
    $watched = $total;
}

$data = [
    ':title'    => mb_substr($title, 0, 200),
    ':type'     => $type,
    ':genre'    => mb_substr(trim((string)($_POST['genre'] ?? '')), 0, 100) ?: null,
    ':platform' => mb_substr(trim((string)($_POST['platform'] ?? '')), 0, 100) ?: null,
    ':year'     => $year,
    ':status'   => $status,
    ':rating'   => $rating,
    ':favorite' => $favorite,
    ':poster'   => $poster,
    ':duration' => $duration,
    ':season'   => $season,
    ':watched'  => $watched,
    ':total'    => $total,
    ':notes'    => mb_substr(trim((string)($_POST['notes'] ?? '')), 0, 1000) ?: null,
];

$pdo = db();
if ($id) {
    $data[':id'] = $id;
    $pdo->prepare(
        'UPDATE titles SET
            title=:title, type=:type, genre=:genre, platform=:platform,
            release_year=:year, status=:status, rating=:rating, is_favorite=:favorite,
            poster_url=:poster, duration_minutes=:duration, current_season=:season,
            watched_episodes=:watched, total_episodes=:total, notes=:notes
         WHERE id=:id'
    )->execute($data);
    flash('Judul "' . $data[':title'] . '" berhasil diperbarui.');
} else {
    $pdo->prepare(
        'INSERT INTO titles (
            title, type, genre, platform, release_year, status, rating, is_favorite,
            poster_url, duration_minutes, current_season, watched_episodes, total_episodes, notes
         ) VALUES (
            :title, :type, :genre, :platform, :year, :status, :rating, :favorite,
            :poster, :duration, :season, :watched, :total, :notes
         )'
    )->execute($data);
    flash('Judul "' . $data[':title'] . '" ditambahkan ke WatchNext.');
}

redirect('index.php');
