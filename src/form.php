<?php
require_once __DIR__ . '/helpers.php';

$pdo = db();
$dbInfo = db_server_info($pdo);
$id = (int)($_GET['id'] ?? 0);

$item = [
    'id' => 0,
    'title' => '',
    'type' => 'film',
    'genre' => '',
    'platform' => '',
    'release_year' => '',
    'status' => 'planned',
    'rating' => '',
    'is_favorite' => 0,
    'poster_url' => '',
    'duration_minutes' => '',
    'current_season' => '',
    'watched_episodes' => 0,
    'total_episodes' => '',
    'notes' => '',
];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM titles WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        flash('Data tidak ditemukan.', 'err');
        redirect('index.php');
    }
    $item = $row;
}

page_header($id ? 'Edit Judul' : 'Tambah Judul', ['active' => 'form']);
?>

<div class="form-page-head">
  <a class="back-link" href="index.php"><?= svg_icon('back', 16) ?> Kembali ke Koleksi</a>
  <h1><?= $id ? 'Edit Judul' : 'Tambah Judul Baru' ?></h1>
  <p class="subtitle">Lengkapi detail film atau series — pratinjau kartu poster berubah secara otomatis di samping.</p>
</div>

<div class="form-layout">
  <form class="form-card" method="post" action="save.php" id="titleForm">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">

    <div class="field">
      <label for="f_title">Judul <span class="req">*</span></label>
      <input type="text" id="f_title" name="title" required maxlength="200"
             placeholder="Contoh: Interstellar, Arcane, Agak Laen…" value="<?= e($item['title']) ?>">
    </div>

    <div class="row-3">
      <div class="field">
        <label for="f_type">Jenis</label>
        <select name="type" id="f_type">
          <?php foreach (TYPES as $k => $label): ?>
            <option value="<?= $k ?>" <?= $item['type'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="f_status">Status</label>
        <select name="status" id="f_status">
          <?php foreach (STATUSES as $k => $label): ?>
            <option value="<?= $k ?>" <?= $item['status'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="f_year">Tahun Rilis</label>
        <input type="number" id="f_year" name="release_year" min="1888" max="2100"
               placeholder="2026" value="<?= e($item['release_year']) ?>">
      </div>
    </div>

    <div class="field">
      <label for="f_genre">Genre</label>
      <input type="text" id="f_genre" name="genre" maxlength="100"
             placeholder="Sci-Fi, Drama, Action…" value="<?= e($item['genre']) ?>">
      <div class="quick-chips" data-target="f_genre" data-mode="append">
        <?php foreach (SUGGESTED_GENRES as $g): ?>
          <button type="button" class="mini-chip" data-value="<?= e($g) ?>"><?= e($g) ?></button>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="field">
      <label for="f_platform">Platform</label>
      <input type="text" id="f_platform" name="platform" maxlength="100"
             placeholder="Netflix, Disney+, Bioskop…" value="<?= e($item['platform']) ?>">
      <div class="quick-chips" data-target="f_platform" data-mode="replace">
        <?php foreach (SUGGESTED_PLATFORMS as $p): ?>
          <button type="button" class="mini-chip" data-value="<?= e($p) ?>"><?= e($p) ?></button>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="row-2">
      <div class="field">
        <label>Rating (opsional)</label>
        <input type="hidden" name="rating" id="f_rating" value="<?= e($item['rating']) ?>">
        <div class="star-picker lg" id="formStars" role="group" aria-label="Pilih rating bintang">
          <?php for ($s = 1; $s <= 5; $s++): ?>
            <button type="button" data-star="<?= $s ?>" class="<?= (int)$item['rating'] >= $s ? 'on' : '' ?>">
              <?= svg_icon('star', 22) ?>
            </button>
          <?php endfor; ?>
          <button type="button" class="clear-star" id="clearStarBtn" title="Hapus rating">Reset</button>
        </div>
      </div>

      <div class="field">
        <label>Favorit</label>
        <label class="fav-toggle-pill">
          <input type="checkbox" name="is_favorite" id="f_fav" value="1" <?= !empty($item['is_favorite']) ? 'checked' : '' ?>>
          <span class="fav-pill-ui">
            <?= svg_icon('heart', 16) ?>
            <span>Tandai sebagai Favorit</span>
          </span>
        </label>
      </div>
    </div>

    <div class="row-2" id="filmFields">
      <div class="field">
        <label for="f_duration">Durasi (menit)</label>
        <input type="number" id="f_duration" name="duration_minutes" min="1" max="1000"
               placeholder="120" value="<?= e($item['duration_minutes']) ?>">
      </div>
      <div class="field"></div>
    </div>

    <div class="row-3" id="seriesFields">
      <div class="field">
        <label for="f_season">Season saat ini</label>
        <input type="number" id="f_season" name="current_season" min="1" max="100"
               placeholder="1" value="<?= e($item['current_season']) ?>">
      </div>
      <div class="field">
        <label for="f_watched">Episode ditonton</label>
        <input type="number" id="f_watched" name="watched_episodes" min="0"
               value="<?= (int)$item['watched_episodes'] ?>">
      </div>
      <div class="field">
        <label for="f_total">Total episode</label>
        <input type="number" id="f_total" name="total_episodes" min="1"
               placeholder="12" value="<?= e($item['total_episodes']) ?>">
      </div>
    </div>

    <div class="field">
      <label for="f_poster">URL Poster (opsional)</label>
      <input type="url" id="f_poster" name="poster_url" maxlength="500"
             placeholder="https://... (kosongkan untuk poster gradasi otomatis)" value="<?= e($item['poster_url']) ?>">
    </div>

    <div class="field">
      <label for="f_notes">Catatan / Review Singkat</label>
      <textarea id="f_notes" name="notes" rows="4" maxlength="1000"
                placeholder="Tulis kesan, alasan ingin menonton, atau rekomendasi teman…"><?= e($item['notes']) ?></textarea>
    </div>

    <div class="form-actions">
      <button class="btn primary glow" type="submit">
        <?= svg_icon('check', 16) ?>
        <?= $id ? 'Simpan Perubahan' : 'Simpan ke Koleksi' ?>
      </button>
      <a class="btn" href="index.php">Batal</a>
    </div>
  </form>

  <aside class="preview-pane">
    <div class="preview-label">Pratinjau Kartu</div>
    <article class="card preview-card" id="previewCard">
      <div class="poster" id="prevPoster" style="<?= poster_style($item) ?>">
        <img id="prevPosterImg" alt="Pratinjau poster" <?= safe_url($item['poster_url']) ? 'src="' . e(safe_url($item['poster_url'])) . '"' : 'hidden' ?>>
        <div class="poster-art">
          <span class="poster-type-icon" id="prevTypeIcon"><?= svg_icon($item['type'] === 'series' ? 'tv' : 'film', 22) ?></span>
          <span class="poster-monogram" id="prevInitials"><?= e(title_initials($item['title'] ?: 'WatchNext')) ?></span>
        </div>
        <div class="poster-scrim"></div>
        <div class="poster-top">
          <span class="badge glass" id="prevType"><?= e(TYPES[$item['type']] ?? 'Film') ?></span>
          <span class="fav-btn static <?= !empty($item['is_favorite']) ? 'active' : '' ?>" id="prevFav"><?= svg_icon('heart', 15) ?></span>
        </div>
        <div class="poster-bottom">
          <span class="badge st-pill st-<?= e($item['status']) ?>" id="prevStatus"><?= e(STATUSES[$item['status']] ?? 'Ingin Ditonton') ?></span>
          <span class="rating-pill" id="prevRating" <?= $item['rating'] ? '' : 'hidden' ?>>
            <?= svg_icon('star', 12) ?> <span id="prevRatingVal"><?= e($item['rating']) ?></span>
          </span>
        </div>
      </div>
      <div class="card-body">
        <h3 class="card-title" id="prevTitle"><?= e($item['title'] ?: 'Judul Film / Series') ?></h3>
        <p class="meta" id="prevMeta">2026 · Netflix</p>
        <div class="genre-tags" id="prevGenres"></div>
        <p class="notes" id="prevNotes"><?= e($item['notes'] ?: 'Catatan atau review singkatmu akan tampil rapi di sini.') ?></p>
      </div>
    </article>
  </aside>
</div>

<?php page_footer($dbInfo);
