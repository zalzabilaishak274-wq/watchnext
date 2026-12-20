<?php
require_once __DIR__ . '/helpers.php';

$pdo = db();
$dbInfo = db_server_info($pdo);

// --- Filter & Sorting ---
$q      = trim((string)($_GET['q'] ?? ''));
$status = (string)($_GET['status'] ?? '');
$type   = (string)($_GET['type'] ?? '');
$genre  = trim((string)($_GET['genre'] ?? ''));
$fav    = ($_GET['fav'] ?? '') === '1';
$sort   = (string)($_GET['sort'] ?? 'newest');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(title LIKE :q1 OR genre LIKE :q2 OR platform LIKE :q3 OR notes LIKE :q4)';
    $like = '%' . $q . '%';
    $params[':q1'] = $like;
    $params[':q2'] = $like;
    $params[':q3'] = $like;
    $params[':q4'] = $like;
}
if (isset(STATUSES[$status])) {
    $where[] = 'status = :status';
    $params[':status'] = $status;
}
if (isset(TYPES[$type])) {
    $where[] = 'type = :type';
    $params[':type'] = $type;
}
if ($genre !== '') {
    $where[] = 'genre LIKE :genre';
    $params[':genre'] = '%' . $genre . '%';
}
if ($fav) {
    $where[] = 'is_favorite = 1';
}

$orders = [
    'newest'  => 'created_at DESC, id DESC',
    'updated' => 'updated_at DESC, id DESC',
    'title'   => 'title ASC',
    'year'    => 'release_year DESC, title ASC',
    'rating'  => 'rating DESC, is_favorite DESC, title ASC',
];
$orderBy = $orders[$sort] ?? $orders['newest'];

$sql = 'SELECT * FROM titles'
     . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
     . ' ORDER BY ' . $orderBy;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();

// --- Statistik & Insights Global ---
$allRows = $pdo->query('SELECT * FROM titles ORDER BY is_favorite DESC, rating DESC, updated_at DESC')->fetchAll();
$stats = array_fill_keys(array_keys(STATUSES), 0);
$totalEpisodesWatched = 0;
$favoriteCount = 0;
$ratingSum = 0;
$ratingCount = 0;
$genreCounts = [];

foreach ($allRows as $r) {
    if (isset($stats[$r['status']])) {
        $stats[$r['status']]++;
    }
    $totalEpisodesWatched += (int)$r['watched_episodes'];
    if (!empty($r['is_favorite'])) {
        $favoriteCount++;
    }
    if (!empty($r['rating'])) {
        $ratingSum += (int)$r['rating'];
        $ratingCount++;
    }
    if (!empty($r['genre'])) {
        foreach (explode(',', $r['genre']) as $gPart) {
            $gName = trim($gPart);
            if ($gName !== '') {
                $genreCounts[$gName] = ($genreCounts[$gName] ?? 0) + 1;
            }
        }
    }
}
$total = count($allRows);
$avgRating = $ratingCount > 0 ? number_format($ratingSum / $ratingCount, 1) : '—';
arsort($genreCounts);
$topGenres = array_slice($genreCounts, 0, 7, true);

// --- Spotlight Featured Item ---
$featured = null;
foreach ($allRows as $r) {
    if ($r['status'] === 'watching') {
        $featured = $r;
        break;
    }
}
if (!$featured && $allRows) {
    $featured = $allRows[0];
}

$hasFilter = ($q !== '' || $status !== '' || $type !== '' || $genre !== '' || $fav || $sort !== 'newest');

page_header('Koleksi Tontonan', ['active' => 'home']);
?>

<?php if ($featured && !$hasFilter): ?>
  <?php
    $fPct = ($featured['type'] === 'series' && $featured['total_episodes'])
      ? min(100, (int)round($featured['watched_episodes'] / max(1, $featured['total_episodes']) * 100))
      : 0;
    $fPoster = safe_url($featured['poster_url'] ?? null);
  ?>
  <section class="hero" style="<?= poster_style($featured) ?>" data-id="<?= (int)$featured['id'] ?>">
    <div class="hero-backdrop"></div>
    <div class="hero-content">
      <div class="hero-eyebrow">
        <span class="chip accent">
          <?= svg_icon('sparkles', 13) ?>
          <?= $featured['status'] === 'watching' ? 'Lanjutkan Menonton' : 'Sorotan Koleksi' ?>
        </span>
        <?php if (!empty($dbInfo['connected'])): ?>
          <span class="server-pill ok">
            <i class="pulse"></i> Server &amp; MySQL Aktif
          </span>
        <?php endif; ?>
      </div>

      <h1 class="hero-title"><?= e($featured['title']) ?></h1>

      <div class="hero-meta">
        <span class="badge glass"><?= e(TYPES[$featured['type']] ?? $featured['type']) ?></span>
        <?php if ($featured['release_year']): ?><span><?= e($featured['release_year']) ?></span><?php endif; ?>
        <?php if ($featured['genre']): ?><span><?= e($featured['genre']) ?></span><?php endif; ?>
        <?php if ($featured['platform']): ?><span class="platform-tag"><?= e($featured['platform']) ?></span><?php endif; ?>
        <?php if ($featured['rating']): ?>
          <span class="hero-rating"><?= svg_icon('star', 14) ?> <?= (int)$featured['rating'] ?>/5</span>
        <?php endif; ?>
      </div>

      <?php if ($featured['notes']): ?>
        <p class="hero-notes"><?= e($featured['notes']) ?></p>
      <?php endif; ?>

      <?php if ($featured['type'] === 'series' && $featured['total_episodes']): ?>
        <div class="hero-progress">
          <div class="progress lg">
            <div class="progress-bar" data-hero-bar style="width:<?= $fPct ?>%"></div>
          </div>
          <span data-hero-ep>
            Episode <strong><?= (int)$featured['watched_episodes'] ?></strong> / <?= (int)$featured['total_episodes'] ?> (<?= $fPct ?>%)
          </span>
        </div>
      <?php endif; ?>

      <div class="hero-actions">
        <?php if ($featured['type'] === 'series'): ?>
          <button type="button" class="btn primary glow" data-ep-btn data-id="<?= (int)$featured['id'] ?>" data-delta="1">
            <?= svg_icon('plus', 15) ?> +1 Episode
          </button>
        <?php else: ?>
          <button type="button" class="btn primary glow" data-open-detail="<?= (int)$featured['id'] ?>">
            <?= svg_icon('play', 14) ?> Lihat Detail
          </button>
        <?php endif; ?>
        <a class="btn glass-btn" href="form.php?id=<?= (int)$featured['id'] ?>">
          <?= svg_icon('edit', 15) ?> Edit Judul
        </a>
        <a class="btn ghost" href="#koleksi">Jelajahi Semua</a>
      </div>
    </div>

    <div class="hero-poster-wrap">
      <div class="hero-poster" style="<?= poster_style($featured) ?>" data-open-detail="<?= (int)$featured['id'] ?>">
        <?php if ($fPoster): ?>
          <img src="<?= e($fPoster) ?>" alt="Poster <?= e($featured['title']) ?>" loading="eager"
               onerror="this.remove()">
        <?php endif; ?>
        <div class="poster-art">
          <span class="poster-monogram"><?= e(title_initials($featured['title'])) ?></span>
          <span class="poster-sub"><?= e(TYPES[$featured['type']] ?? $featured['type']) ?></span>
        </div>
        <span class="poster-year"><?= e($featured['release_year'] ?: '—') ?></span>
      </div>
    </div>
  </section>
<?php endif; ?>

<section class="stats-wrap" id="koleksi">
  <div class="stats">
    <a class="stat <?= !$hasFilter ? 'active' : '' ?>" href="index.php">
      <div class="stat-top"><span>Total Koleksi</span><i class="dot all"></i></div>
      <b><?= $total ?></b>
      <small><?= $favoriteCount ?> favorit</small>
    </a>
    <?php foreach (STATUSES as $k => $label): ?>
      <?php $pct = $total ? round($stats[$k] / $total * 100) : 0; ?>
      <a class="stat s-<?= $k ?> <?= $status === $k ? 'active' : '' ?>" href="?status=<?= $k ?>">
        <div class="stat-top"><span><?= e($label) ?></span><?= svg_icon(status_icon($k), 14) ?></div>
        <b><?= $stats[$k] ?></b>
        <small><?= $pct ?>% dari total</small>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if ($total > 0): ?>
    <div class="insights-bar">
      <div class="dist-track" title="Distribusi status koleksi">
        <?php foreach (STATUSES as $k => $label): ?>
          <?php if ($stats[$k] > 0): ?>
            <span class="dist-seg seg-<?= $k ?>" style="width:<?= round($stats[$k] / $total * 100, 2) ?>%" title="<?= e($label) ?>: <?= $stats[$k] ?>"></span>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
      <div class="insights-meta">
        <span><?= svg_icon('star', 14) ?> Rata-rata <strong><?= $avgRating ?></strong></span>
        <span><?= svg_icon('tv', 14) ?> <strong><?= $totalEpisodesWatched ?></strong> episode ditonton</span>
        <span><?= svg_icon('heart', 14) ?> <strong><?= $favoriteCount ?></strong> favorit</span>
      </div>
    </div>
  <?php endif; ?>
</section>

<section class="toolbar">
  <form class="filters" method="get" id="filterForm">
    <div class="search-box">
      <?= svg_icon('search', 16, 'search-ico') ?>
      <input type="search" id="searchInput" name="q" placeholder="Cari judul, genre, platform, catatan…" value="<?= e($q) ?>" autocomplete="off">
      <kbd class="search-kbd">/</kbd>
    </div>

    <select name="status" aria-label="Filter status" onchange="this.form.submit()">
      <option value="">Semua status</option>
      <?php foreach (STATUSES as $k => $label): ?>
        <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>

    <select name="type" aria-label="Filter jenis" onchange="this.form.submit()">
      <option value="">Film &amp; Series</option>
      <?php foreach (TYPES as $k => $label): ?>
        <option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>

    <select name="sort" aria-label="Urutkan" onchange="this.form.submit()">
      <option value="newest"  <?= $sort === 'newest'  ? 'selected' : '' ?>>Terbaru ditambah</option>
      <option value="updated" <?= $sort === 'updated' ? 'selected' : '' ?>>Terakhir diubah</option>
      <option value="title"   <?= $sort === 'title'   ? 'selected' : '' ?>>Judul A–Z</option>
      <option value="year"    <?= $sort === 'year'    ? 'selected' : '' ?>>Tahun rilis</option>
      <option value="rating"  <?= $sort === 'rating'  ? 'selected' : '' ?>>Rating tertinggi</option>
    </select>

    <?php if ($genre !== ''): ?><input type="hidden" name="genre" value="<?= e($genre) ?>"><?php endif; ?>
    <?php if ($fav): ?><input type="hidden" name="fav" value="1"><?php endif; ?>

    <button class="btn primary-soft" type="submit">Cari</button>
  </form>

  <div class="toolbar-sub">
    <div class="chip-scroll">
      <a class="chip-filter <?= $fav ? 'active' : '' ?>"
         href="<?= $fav ? 'index.php' : '?fav=1' ?>">
        <?= svg_icon('heart', 13) ?> Favorit
      </a>
      <?php foreach ($topGenres as $gName => $cnt): ?>
        <?php
          $isActive = strcasecmp($genre, $gName) === 0;
          $urlParams = array_filter([
              'q' => $q ?: null,
              'status' => $status ?: null,
              'type' => $type ?: null,
              'sort' => $sort !== 'newest' ? $sort : null,
              'fav' => $fav ? '1' : null,
              'genre' => $isActive ? null : $gName,
          ]);
        ?>
        <a class="chip-filter <?= $isActive ? 'active' : '' ?>" href="index.php<?= $urlParams ? '?' . http_build_query($urlParams) : '' ?>">
          <?= e($gName) ?> <small><?= $cnt ?></small>
        </a>
      <?php endforeach; ?>
      <?php if ($hasFilter): ?>
        <a class="chip-filter reset" href="index.php"><?= svg_icon('close', 13) ?> Reset Filter</a>
      <?php endif; ?>
    </div>

    <div class="view-toggle" role="group" aria-label="Mode tampilan">
      <button type="button" class="view-btn active" data-view-btn="grid" title="Tampilan Grid">
        <?= svg_icon('grid', 15) ?>
      </button>
      <button type="button" class="view-btn" data-view-btn="list" title="Tampilan Daftar">
        <?= svg_icon('list', 15) ?>
      </button>
    </div>
  </div>
</section>

<?php if (!$items): ?>
  <div class="empty">
    <div class="empty-icon"><?= svg_icon('film', 34) ?></div>
    <h2>Belum ada judul yang cocok</h2>
    <p><?= $hasFilter ? 'Coba ubah kata kunci pencarian atau reset filter yang aktif.' : 'Mulai bangun koleksi film & series favoritmu sekarang.' ?></p>
    <div class="empty-actions">
      <?php if ($hasFilter): ?><a class="btn" href="index.php">Reset Filter</a><?php endif; ?>
      <a class="btn primary glow" href="form.php"><?= svg_icon('plus', 15) ?> Tambah Judul Baru</a>
    </div>
  </div>
<?php else: ?>
  <div class="results-head">
    <span>Menampilkan <strong><?= count($items) ?></strong> judul<?= $hasFilter ? ' sesuai filter' : '' ?></span>
  </div>

  <section class="grid" id="catalogGrid">
    <?php foreach ($items as $idx => $it): ?>
      <?php
        $pct = ($it['type'] === 'series' && $it['total_episodes'])
            ? min(100, (int)round($it['watched_episodes'] / max(1, $it['total_episodes']) * 100))
            : 0;
        $posterUrl = safe_url($it['poster_url'] ?? null);
        $durationText = format_duration($it['duration_minutes'] !== null ? (int)$it['duration_minutes'] : null);
        $jsonPayload = htmlspecialchars(json_encode([
            'id' => (int)$it['id'],
            'title' => $it['title'],
            'type' => $it['type'],
            'type_label' => TYPES[$it['type']] ?? $it['type'],
            'genre' => $it['genre'] ?? '',
            'platform' => $it['platform'] ?? '',
            'release_year' => $it['release_year'] ? (int)$it['release_year'] : null,
            'status' => $it['status'],
            'status_label' => STATUSES[$it['status']] ?? $it['status'],
            'rating' => $it['rating'] ? (int)$it['rating'] : 0,
            'is_favorite' => (int)$it['is_favorite'],
            'poster_url' => $posterUrl ?? '',
            'duration_text' => $durationText,
            'current_season' => $it['current_season'] ? (int)$it['current_season'] : null,
            'watched_episodes' => (int)$it['watched_episodes'],
            'total_episodes' => $it['total_episodes'] ? (int)$it['total_episodes'] : null,
            'notes' => $it['notes'] ?? '',
            'style' => poster_style($it),
            'initials' => title_initials($it['title']),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8');
      ?>
      <article class="card <?= $it['is_favorite'] ? 'is-fav' : '' ?>"
               style="--delay:<?= min(400, $idx * 35) ?>ms"
               data-card-id="<?= (int)$it['id'] ?>"
               data-item='<?= $jsonPayload ?>'>

        <div class="poster" style="<?= poster_style($it) ?>" data-open-detail="<?= (int)$it['id'] ?>">
          <?php if ($posterUrl): ?>
            <img src="<?= e($posterUrl) ?>" alt="Poster <?= e($it['title']) ?>" loading="lazy" onerror="this.remove()">
          <?php endif; ?>
          <div class="poster-art">
            <span class="poster-type-icon"><?= svg_icon($it['type'] === 'series' ? 'tv' : 'film', 22) ?></span>
            <span class="poster-monogram"><?= e(title_initials($it['title'])) ?></span>
          </div>
          <div class="poster-scrim"></div>

          <div class="poster-top">
            <span class="badge glass type-<?= e($it['type']) ?>">
              <?= e(TYPES[$it['type']] ?? $it['type']) ?>
            </span>
            <button type="button"
                    class="fav-btn <?= $it['is_favorite'] ? 'active' : '' ?>"
                    data-fav-btn
                    data-id="<?= (int)$it['id'] ?>"
                    title="<?= $it['is_favorite'] ? 'Hapus dari favorit' : 'Tambah ke favorit' ?>"
                    aria-label="Toggle favorit">
              <?= svg_icon('heart', 15) ?>
            </button>
          </div>

          <div class="poster-bottom">
            <span class="badge st-pill st-<?= e($it['status']) ?>" data-status-badge>
              <?= e(STATUSES[$it['status']] ?? $it['status']) ?>
            </span>
            <?php if ($it['rating']): ?>
              <span class="rating-pill" data-rating-pill>
                <?= svg_icon('star', 12) ?> <span><?= (int)$it['rating'] ?></span>
              </span>
            <?php else: ?>
              <span class="rating-pill empty" data-rating-pill hidden>
                <?= svg_icon('star', 12) ?> <span>—</span>
              </span>
            <?php endif; ?>
          </div>
        </div>

        <div class="card-body">
          <h3 class="card-title" data-open-detail="<?= (int)$it['id'] ?>"><?= e($it['title']) ?></h3>

          <p class="meta">
            <?php
              $metaParts = [];
              if ($it['release_year']) $metaParts[] = e($it['release_year']);
              if ($it['type'] === 'film' && $durationText) $metaParts[] = e($durationText);
              if ($it['type'] === 'series' && $it['current_season']) $metaParts[] = 'S' . (int)$it['current_season'];
              if ($it['platform']) $metaParts[] = e($it['platform']);
              echo $metaParts ? implode(' · ', $metaParts) : 'Belum ada detail';
            ?>
          </p>

          <?php if ($it['genre']): ?>
            <div class="genre-tags">
              <?php foreach (array_slice(explode(',', $it['genre']), 0, 2) as $gt): ?>
                <span><?= e(trim($gt)) ?></span>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>

          <?php if ($it['type'] === 'series' && $it['total_episodes']): ?>
            <div class="ep-tracker">
              <div class="progress">
                <div class="progress-bar" data-ep-bar style="width:<?= $pct ?>%"></div>
              </div>
              <div class="ep-row">
                <span class="ep-label" data-ep-label>
                  Ep <strong><?= (int)$it['watched_episodes'] ?></strong>/<?= (int)$it['total_episodes'] ?>
                </span>
                <div class="ep-btns">
                  <button type="button" class="ep-btn" data-ep-btn data-id="<?= (int)$it['id'] ?>" data-delta="-1" title="Kurangi 1 episode">−</button>
                  <button type="button" class="ep-btn plus" data-ep-btn data-id="<?= (int)$it['id'] ?>" data-delta="1" title="Tambah 1 episode">+</button>
                </div>
              </div>
            </div>
          <?php endif; ?>

          <?php if ($it['notes']): ?>
            <p class="notes"><?= e($it['notes']) ?></p>
          <?php endif; ?>

          <div class="card-actions">
            <select class="status-select" data-status-select data-id="<?= (int)$it['id'] ?>" aria-label="Ubah status">
              <?php foreach (STATUSES as $k => $label): ?>
                <option value="<?= $k ?>" <?= $it['status'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
              <?php endforeach; ?>
            </select>
            <div class="action-icons">
              <a class="icon-btn" href="form.php?id=<?= (int)$it['id'] ?>" title="Edit judul" aria-label="Edit">
                <?= svg_icon('edit', 14) ?>
              </a>
              <button type="button" class="icon-btn danger" data-delete-btn
                      data-id="<?= (int)$it['id'] ?>" data-title="<?= e($it['title']) ?>"
                      title="Hapus judul" aria-label="Hapus">
                <?= svg_icon('trash', 14) ?>
              </button>
            </div>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

<!-- Detail Modal -->
<div class="modal" id="detailModal" aria-hidden="true" role="dialog" aria-modal="true">
  <div class="modal-backdrop" data-close-modal></div>
  <div class="modal-card detail-card">
    <button type="button" class="modal-close" data-close-modal aria-label="Tutup"><?= svg_icon('close', 18) ?></button>
    <div class="detail-layout">
      <div class="detail-poster" id="detailPoster">
        <img id="detailPosterImg" alt="" hidden>
        <div class="poster-art">
          <span class="poster-monogram" id="detailInitials">WN</span>
          <span class="poster-sub" id="detailTypeSub">Film</span>
        </div>
      </div>
      <div class="detail-info">
        <div class="detail-badges">
          <span class="badge glass" id="detailType"></span>
          <span class="badge st-pill" id="detailStatusBadge"></span>
        </div>
        <h2 id="detailTitle"></h2>
        <p class="meta" id="detailMeta"></p>

        <div class="detail-block">
          <label class="detail-label">Rating Kamu</label>
          <div class="star-picker" id="detailStars" role="group" aria-label="Beri rating">
            <?php for ($s = 1; $s <= 5; $s++): ?>
              <button type="button" data-star="<?= $s ?>" aria-label="Rating <?= $s ?> bintang"><?= svg_icon('star', 20) ?></button>
            <?php endfor; ?>
          </div>
        </div>

        <div class="detail-block" id="detailEpBlock" hidden>
          <label class="detail-label">Progres Episode</label>
          <div class="progress lg"><div class="progress-bar" id="detailEpBar"></div></div>
          <div class="ep-row">
            <span id="detailEpText" class="ep-label"></span>
            <div class="ep-btns">
              <button type="button" class="ep-btn" id="detailEpMinus">−</button>
              <button type="button" class="ep-btn plus" id="detailEpPlus">+1 Ep</button>
            </div>
          </div>
        </div>

        <div class="detail-block">
          <label class="detail-label">Catatan</label>
          <p class="detail-notes" id="detailNotes"></p>
        </div>

        <div class="detail-actions">
          <a class="btn primary glow" id="detailEditLink" href="#"><?= svg_icon('edit', 15) ?> Edit Lengkap</a>
          <button type="button" class="btn danger-soft" id="detailDeleteBtn"><?= svg_icon('trash', 15) ?> Hapus</button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal" id="deleteModal" aria-hidden="true" role="dialog" aria-modal="true">
  <div class="modal-backdrop" data-close-modal></div>
  <div class="modal-card confirm-card">
    <div class="confirm-icon"><?= svg_icon('trash', 24) ?></div>
    <h3>Hapus Judul?</h3>
    <p>Kamu yakin ingin menghapus <strong id="deleteTitle"></strong> dari koleksi WatchNext?</p>
    <form method="post" action="delete.php" class="confirm-actions">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="id" id="deleteId" value="">
      <button type="button" class="btn" data-close-modal>Batal</button>
      <button type="submit" class="btn danger-solid">Ya, Hapus</button>
    </form>
  </div>
</div>

<?php page_footer($dbInfo);
