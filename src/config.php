<?php
// Konfigurasi koneksi database (diambil dari environment variable Docker)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'db';
    $name = getenv('DB_NAME') ?: 'watchnext';
    $user = getenv('DB_USER') ?: 'watchnext';
    $pass = getenv('DB_PASS') ?: 'watchnext_pass';

    // Coba beberapa kali jika database belum siap sepenuhnya
    $lastError = null;
    for ($i = 0; $i < 10; $i++) {
        try {
            $pdo = new PDO(
                "mysql:host=$host;dbname=$name;charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
            ensure_schema($pdo);
            return $pdo;
        } catch (PDOException $e) {
            $lastError = $e;
            sleep(2);
        }
    }

    http_response_code(500);
    die('Tidak dapat terhubung ke database: ' . htmlspecialchars($lastError->getMessage(), ENT_QUOTES, 'UTF-8'));
}

/**
 * Migrasi ringan & aman agar volume MySQL lama tetap kompatibel tanpa error.
 */
function ensure_schema(PDO $pdo): void {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS titles (
          id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
          title            VARCHAR(200) NOT NULL,
          type             ENUM('film','series') NOT NULL DEFAULT 'film',
          genre            VARCHAR(100) NULL,
          platform         VARCHAR(100) NULL,
          release_year     SMALLINT UNSIGNED NULL,
          status           ENUM('planned','watching','finished','dropped') NOT NULL DEFAULT 'planned',
          rating           TINYINT UNSIGNED NULL,
          is_favorite      TINYINT(1) NOT NULL DEFAULT 0,
          poster_url       VARCHAR(500) NULL,
          duration_minutes SMALLINT UNSIGNED NULL,
          current_season   SMALLINT UNSIGNED NULL,
          watched_episodes INT UNSIGNED NOT NULL DEFAULT 0,
          total_episodes   INT UNSIGNED NULL,
          notes            TEXT NULL,
          created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
          updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
          INDEX idx_status (status),
          INDEX idx_type (type)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $existingCols = [];
    foreach ($pdo->query('SHOW COLUMNS FROM titles') as $col) {
        $existingCols[$col['Field']] = true;
    }

    $migrations = [
        'is_favorite'      => "ALTER TABLE titles ADD COLUMN is_favorite TINYINT(1) NOT NULL DEFAULT 0 AFTER rating",
        'poster_url'       => "ALTER TABLE titles ADD COLUMN poster_url VARCHAR(500) NULL AFTER is_favorite",
        'duration_minutes' => "ALTER TABLE titles ADD COLUMN duration_minutes SMALLINT UNSIGNED NULL AFTER poster_url",
        'current_season'   => "ALTER TABLE titles ADD COLUMN current_season SMALLINT UNSIGNED NULL AFTER duration_minutes",
    ];

    foreach ($migrations as $column => $sql) {
        if (!isset($existingCols[$column])) {
            $pdo->exec($sql);
        }
    }
}

function db_server_info(PDO $pdo): array {
    try {
        $version = $pdo->query('SELECT VERSION()')->fetchColumn();
        $dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();
        return [
            'connected' => true,
            'mysql_version' => (string)$version,
            'database' => (string)$dbName,
            'php_version' => PHP_VERSION,
        ];
    } catch (Throwable $e) {
        return [
            'connected' => false,
            'error' => $e->getMessage(),
        ];
    }
}
