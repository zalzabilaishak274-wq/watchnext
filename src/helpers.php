<?php
require_once __DIR__ . '/config.php';

const STATUSES = [
    'planned'  => 'Ingin Ditonton',
    'watching' => 'Sedang Ditonton',
    'finished' => 'Selesai',
    'dropped'  => 'Dihentikan',
];

const TYPES = [
    'film'   => 'Film',
    'series' => 'Series',
];

const SUGGESTED_GENRES = [
    'Action', 'Adventure', 'Animation', 'Anime', 'Biography',
    'Comedy', 'Crime', 'Documentary', 'Drama', 'Fantasy',
    'Horror', 'Mystery', 'Romance', 'Sci-Fi', 'Thriller',
];

const SUGGESTED_PLATFORMS = [
    'Netflix', 'Disney+', 'Prime Video', 'Max', 'Apple TV+',
    'Viu', 'Crunchyroll', 'Bioskop', 'YouTube', 'Bilibili',
];

function e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void {
    $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $ok = $token !== '' && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    if (!$ok) {
        if (is_json_request()) {
            json_response(['ok' => false, 'error' => 'Token keamanan tidak valid. Muat ulang halaman.'], 403);
        }
        http_response_code(400);
        die('Token keamanan tidak valid. Silakan kembali dan coba lagi.');
    }
}

function is_json_request(): bool {
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $content = $_SERVER['CONTENT_TYPE'] ?? '';
    return str_contains($accept, 'application/json') || str_contains($content, 'application/json');
}

function json_response(array $payload, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function flash(?string $msg = null, string $type = 'ok'): ?array {
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

function safe_url(?string $url): ?string {
    $url = trim((string)$url);
    if ($url === '') {
        return null;
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }
    $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return null;
    }
    return mb_substr($url, 0, 500);
}

/**
 * Menghasilkan tema warna poster sinematik deterministik agar setiap judul punya
 * tampilan visual unik & menawan walau tanpa URL poster eksternal.
 */
function poster_palette(string $title, ?string $genre = ''): array {
    $g = strtolower((string)$genre);
    $palettes = [
        'scifi'   => ['#0b1936', '#1b3a73', '#22d3ee', '#7c5cff'],
        'horror'  => ['#1b0a14', '#4d1022', '#ff3d68', '#ff7a59'],
        'fantasy' => ['#1a1036', '#46227a', '#a855f7', '#38bdf8'],
        'crime'   => ['#171923', '#3b242c', '#f59e0b', '#ef4444'],
        'comedy'  => ['#1a2117', '#3f4f1c', '#facc15', '#34d399'],
        'romance' => ['#2b1022', '#6a1f43', '#fb7185', '#f472b6'],
        'anime'   => ['#0d1838', '#42276a', '#f43f5e', '#38bdf8'],
        'action'  => ['#231214', '#63201b', '#f97316', '#f43f5e'],
        'drama'   => ['#13182b', '#2d325a', '#60a5fa', '#c084fc'],
    ];

    foreach ([
        'sci-fi' => 'scifi', 'scifi' => 'scifi',
        'horror' => 'horror',
        'anime' => 'anime', 'animation' => 'fantasy',
        'fantasy' => 'fantasy',
        'crime' => 'crime', 'thriller' => 'crime', 'mystery' => 'crime',
        'comedy' => 'comedy',
        'romance' => 'romance',
        'action' => 'action', 'adventure' => 'action',
        'drama' => 'drama', 'biography' => 'drama',
    ] as $keyword => $key) {
        if (str_contains($g, $keyword)) {
            return $palettes[$key];
        }
    }

    $keys = array_keys($palettes);
    $idx = abs(crc32(strtolower($title))) % count($keys);
    return $palettes[$keys[$idx]];
}

function poster_style(array $item): string {
    [$c1, $c2, $c3, $c4] = poster_palette($item['title'] ?? '', $item['genre'] ?? '');
    return sprintf(
        '--p1:%s;--p2:%s;--p3:%s;--p4:%s;',
        e($c1), e($c2), e($c3), e($c4)
    );
}

function title_initials(string $title): string {
    $clean = preg_replace('/[^a-zA-Z0-9\s]/u', ' ', trim($title));
    $parts = array_values(array_filter(explode(' ', (string)$clean)));
    if (!$parts) {
        return 'WN';
    }
    if (count($parts) === 1) {
        return strtoupper(mb_substr($parts[0], 0, 2));
    }
    return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
}

function format_duration(?int $minutes): string {
    if (!$minutes || $minutes <= 0) {
        return '';
    }
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    if ($h > 0 && $m > 0) {
        return "{$h}j {$m}m";
    }
    return $h > 0 ? "{$h}j" : "{$m}m";
}

function status_icon(string $status): string {
    return match ($status) {
        'planned'  => 'clock',
        'watching' => 'play',
        'finished' => 'check',
        'dropped'  => 'pause',
        default    => 'dot',
    };
}

function svg_icon(string $name, int $size = 16, string $class = ''): string {
    $cls = $class ? ' class="' . e($class) . '"' : '';
    $attrs = 'width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"' . $cls;
    return match ($name) {
        'play'     => "<svg $attrs><polygon points=\"6 3 20 12 6 21 6 3\" fill=\"currentColor\"/></svg>",
        'plus'     => "<svg $attrs><path d=\"M12 5v14M5 12h14\"/></svg>",
        'minus'    => "<svg $attrs><path d=\"M5 12h14\"/></svg>",
        'search'   => "<svg $attrs><circle cx=\"11\" cy=\"11\" r=\"7\"/><path d=\"m21 21-4.35-4.35\"/></svg>",
        'heart'    => "<svg $attrs><path d=\"M19.5 12.572 12 20l-7.5-7.428A5 5 0 1 1 12 6.006a5 5 0 1 1 7.5 6.572\"/></svg>",
        'star'     => "<svg $attrs><polygon points=\"12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2\"/></svg>",
        'film'     => "<svg $attrs><rect x=\"2\" y=\"3\" width=\"20\" height=\"18\" rx=\"2\"/><path d=\"M7 3v18M17 3v18M2 9h5M2 15h5M17 9h5M17 15h5M2 12h20\"/></svg>",
        'tv'       => "<svg $attrs><rect x=\"2\" y=\"7\" width=\"20\" height=\"15\" rx=\"2\"/><polyline points=\"17 2 12 7 7 2\"/></svg>",
        'edit'     => "<svg $attrs><path d=\"M12 20h9\"/><path d=\"M16.5 3.5a2.12 2.12 0 1 1 3 3L7 19l-4 1 1-4Z\"/></svg>",
        'trash'    => "<svg $attrs><path d=\"M3 6h18M8 6V4h8v2m3 0-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6\"/></svg>",
        'grid'     => "<svg $attrs><rect x=\"3\" y=\"3\" width=\"7\" height=\"7\" rx=\"1\"/><rect x=\"14\" y=\"3\" width=\"7\" height=\"7\" rx=\"1\"/><rect x=\"3\" y=\"14\" width=\"7\" height=\"7\" rx=\"1\"/><rect x=\"14\" y=\"14\" width=\"7\" height=\"7\" rx=\"1\"/></svg>",
        'list'     => "<svg $attrs><path d=\"M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01\"/></svg>",
        'download' => "<svg $attrs><path d=\"M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4\"/><polyline points=\"7 10 12 15 17 10\"/><line x1=\"12\" y1=\"15\" x2=\"12\" y2=\"3\"/></svg>",
        'database' => "<svg $attrs><ellipse cx=\"12\" cy=\"5\" rx=\"9\" ry=\"3\"/><path d=\"M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5\"/><path d=\"M3 12c0 1.66 4 3 9 3s9-1.34 9-3\"/></svg>",
        'check'    => "<svg $attrs><polyline points=\"20 6 9 17 4 12\"/></svg>",
        'clock'    => "<svg $attrs><circle cx=\"12\" cy=\"12\" r=\"9\"/><polyline points=\"12 7 12 12 15 15\"/></svg>",
        'pause'    => "<svg $attrs><rect x=\"6\" y=\"4\" width=\"4\" height=\"16\" rx=\"1\"/><rect x=\"14\" y=\"4\" width=\"4\" height=\"16\" rx=\"1\"/></svg>",
        'close'    => "<svg $attrs><path d=\"M18 6 6 18M6 6l12 12\"/></svg>",
        'back'     => "<svg $attrs><path d=\"m15 18-6-6 6-6\"/></svg>",
        'sparkles' => "<svg $attrs><path d=\"m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z\"/></svg>",
        default    => "<svg $attrs><circle cx=\"12\" cy=\"12\" r=\"4\"/></svg>",
    };
}

function page_header(string $title, array $opts = []): void {
    $flash = flash();
    $active = $opts['active'] ?? 'home';
    $csrf = csrf_token();
    $favicon = 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ff3d68"/><stop offset="1" stop-color="#7c5cff"/></linearGradient></defs><rect width="64" height="64" rx="16" fill="url(#g)"/><polygon points="24,18 48,32 24,46" fill="#fff"/></svg>');
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e($csrf) ?>">
<meta name="theme-color" content="#090b14">
<title><?= e($title) ?> · WatchNext</title>
<link rel="icon" type="image/svg+xml" href="<?= e($favicon) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/style.css?v=2.0">
</head>
<body>
<div class="ambient-bg" aria-hidden="true">
  <span class="orb orb-1"></span>
  <span class="orb orb-2"></span>
  <span class="orb orb-3"></span>
</div>

<header class="topbar">
  <div class="wrap bar">
    <a class="brand" href="index.php">
      <span class="logo-mark"><?= svg_icon('play', 16) ?></span>
      <span class="brand-text">Watch<span>Next</span></span>
    </a>

    <nav class="nav-actions">
      <a class="nav-link <?= $active === 'home' ? 'active' : '' ?>" href="index.php">Koleksi</a>
      <a class="nav-link" href="index.php?fav=1">Favorit</a>
      <a class="nav-link nav-icon-btn" href="export.php" title="Export backup JSON">
        <?= svg_icon('download', 16) ?>
        <span class="hide-sm">Export</span>
      </a>
      <a class="btn primary glow" href="form.php">
        <?= svg_icon('plus', 16) ?>
        <span>Tambah Judul</span>
      </a>
    </nav>
  </div>
</header>

<main class="wrap">
<?php if ($flash): ?>
  <div class="flash <?= e($flash['type']) ?>" data-toast-flash="<?= e($flash['type']) ?>" role="status">
    <span><?= e($flash['msg']) ?></span>
    <button type="button" class="flash-close" aria-label="Tutup" onclick="this.parentElement.remove()">×</button>
  </div>
<?php endif;
}

function page_footer(?array $dbInfo = null): void {
    ?>
</main>

<footer class="foot">
  <div class="wrap foot-inner">
    <div class="foot-brand">
      <span class="logo-mark sm"><?= svg_icon('play', 12) ?></span>
      <div>
        <strong>WatchNext</strong>
        <p>Pencatat daftar tontonan film &amp; series berbasis web dengan Docker.</p>
      </div>
    </div>

    <div class="foot-meta">
      <?php if ($dbInfo && !empty($dbInfo['connected'])): ?>
        <span class="server-pill ok" title="Web Server &amp; Database Server terhubung">
          <i class="pulse"></i>
          PHP <?= e($dbInfo['php_version']) ?> &middot; MySQL <?= e(explode('-', $dbInfo['mysql_version'])[0]) ?>
        </span>
      <?php endif; ?>
      <span class="kbd-hint">Shortcut: <kbd>/</kbd> cari &middot; <kbd>N</kbd> tambah</span>
    </div>
  </div>
</footer>

<div class="toast-stack" id="toastStack" aria-live="polite" aria-atomic="true"></div>
<script src="assets/app.js?v=2.0" defer></script>
</body>
</html>
<?php
}
