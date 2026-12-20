-- Skema database WatchNext (dijalankan otomatis saat container MySQL pertama kali dibuat)
SET NAMES utf8mb4;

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
  INDEX idx_type (type),
  INDEX idx_favorite (is_favorite),
  INDEX idx_rating (rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data contoh pilihan agar tampilan langsung hidup
INSERT INTO titles (title, type, genre, platform, release_year, status, rating, is_favorite, duration_minutes, current_season, watched_episodes, total_episodes, notes) VALUES
('Interstellar', 'film', 'Sci-Fi, Drama', 'Prime Video', 2014, 'finished', 5, 1, 169, NULL, 0, NULL, 'Visual luar angkasa dan musik Hans Zimmer benar-benar tak terlupakan. Wajib tonton ulang di layar besar.'),
('Dune: Part Two', 'film', 'Sci-Fi, Adventure', 'Max', 2024, 'watching', 5, 1, 166, NULL, 0, NULL, 'Skala sinematografinya luar biasa epik, sedang lanjut bagian kedua di malam minggu.'),
('Breaking Bad', 'series', 'Crime, Drama', 'Netflix', 2008, 'watching', 5, 1, NULL, 3, 28, 62, 'Akting Bryan Cranston makin intens di season 3. Target maraton akhir pekan ini.'),
('Arcane', 'series', 'Animation, Fantasy', 'Netflix', 2021, 'finished', 5, 1, NULL, 2, 18, 18, 'Animasi terbaik dekade ini! Setiap frame serasa lukisan.'),
('Oppenheimer', 'film', 'Biography, Thriller', 'Prime Video', 2023, 'finished', 5, 0, 180, NULL, 0, NULL, 'Ketegangan dialognya luar biasa meski berdurasi 3 jam penuh.'),
('The Last of Us', 'series', 'Drama, Sci-Fi', 'Max', 2023, 'watching', 4, 0, NULL, 1, 6, 9, 'Adaptasi game paling emosional dan setia dengan suasana dunia aslinya.'),
('Agak Laen', 'film', 'Comedy, Horror', 'Netflix', 2024, 'finished', 4, 1, 119, NULL, 0, NULL, 'Komedi segar bikin ngakak terus dari awal sampai akhir bersama teman.'),
('Attack on Titan', 'series', 'Anime, Action', 'Crunchyroll', 2013, 'finished', 5, 1, NULL, 4, 94, 94, 'Plot twist terbaik sepanjang sejarah anime.'),
('Severance', 'series', 'Thriller, Sci-Fi', 'Apple TV+', 2022, 'planned', NULL, 0, NULL, 1, 0, 19, 'Banyak direkomendasikan karena misteri kantornya yang unik.'),
('Spider-Man: Beyond the Spider-Verse', 'film', 'Animation, Action', 'Bioskop', 2026, 'planned', NULL, 1, 140, NULL, 0, NULL, 'Penantian paling ditunggu setelah ending menggantung di Across the Spider-Verse.'),
('Gadis Kretek', 'series', 'Drama, Romance', 'Netflix', 2023, 'finished', 4, 0, NULL, 1, 5, 5, 'Sinematografi klasik dan latar sejarahnya sangat memikat.'),
('The Bear', 'series', 'Drama, Comedy', 'Disney+', 2022, 'dropped', 3, 0, NULL, 1, 3, 28, 'Bagus tapi sedang istirahat dulu karena ritmenya cukup menegangkan.');
