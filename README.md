# WatchNext 🎬

Aplikasi web pencatat dan pelacak daftar film/series dengan tampilan **Cinematic Dark Studio**, dibangun lengkap dengan **Web Server (Apache + PHP 8.3)** dan **Database Server (MySQL 8.0)** berbasis **Docker Compose**.

## Fitur Unggulan

- **Hero Spotlight Banner** — menyorot judul yang sedang ditonton lengkap dengan progres episode dan tombol `+1 Episode`
- **Poster Card Sinematik Otomatis** — gradasi mesh unik berdasarkan genre/judul + dukungan URL poster kustom dengan fallback otomatis
- **Dashboard Statistik & Insights** — kartu KPI klik-untuk-filter, distribusi status, rata-rata rating, total episode ditonton, dan jumlah favorit
- **Interaksi Cepat Tanpa Reload (AJAX API)** — toggle favorit (`♥`), stepper episode (`-`/`+`), ubah status, dan rating bintang langsung di modal detail
- **Pencarian, Filter & Mode Tampilan** — cari judul/genre/platform/catatan, filter genre chip, urutkan, switch **Grid / List**, shortcut keyboard (`/` cari, `N` tambah, `Esc` tutup)
- **Live Preview Form** — tambah/edit judul dengan pratinjau kartu poster real-time, star picker interaktif, dan quick-pick chip genre/platform
- **Export Backup JSON** — unduh seluruh koleksi tontonan dalam satu klik
- **Healthcheck Terintegrasi** — endpoint `/health.php` memverifikasi status Web Server PHP dan koneksi MySQL secara langsung

## Arsitektur Docker

```text
watchnext/
├── Dockerfile              # Image Web Server (Apache + PHP 8.3 + PDO MySQL)
├── docker-compose.yml      # Orkestrasi service web + db (MySQL 8.0)
├── db/init.sql             # Skema database & 12 data contoh awal
├── src/
│   ├── index.php           # Halaman utama (Hero, Statistik, Katalog, Modal)
│   ├── form.php            # Tambah/Edit judul + Live Preview Card
│   ├── api.php             # Endpoint JSON (favorit, episode, status, rating)
│   ├── save.php            # Simpan/perbarui judul ke MySQL
│   ├── delete.php          # Hapus judul
│   ├── status.php          # Update status (fallback form)
│   ├── export.php          # Export koleksi ke file JSON
│   ├── health.php          # Healthcheck JSON (Web + Database)
│   ├── config.php          # Koneksi PDO + auto-migrasi skema aman
│   ├── helpers.php         # Helper tampilan, SVG icon, CSRF, poster palette
│   └── assets/
│       ├── style.css       # Desain Cinematic Dark Studio
│       └── app.js          # Interaksi AJAX, modal, toast, live preview
└── .github/workflows/
    └── docker-publish.yml  # CI/CD otomatis build & push ke Docker Hub
```

## 1. Menjalankan Langsung di Docker Desktop

Prasyarat: **Docker Desktop** sudah terpasang dan berjalan.

```bash
git clone https://github.com/zalzabilaishak274-wq/watchnext.git
cd watchnext
cp .env.example .env        # opsional, ubah port/password jika perlu
docker compose up -d --build
```

Buka di browser:
- Aplikasi Web: **http://localhost:8080** (atau sesuai `WEB_PORT` di `.env`)
- Healthcheck API: **http://localhost:8080/health.php**

Perintah berguna:

```bash
docker compose ps               # cek status container web & db
docker compose logs -f          # lihat log real-time
docker compose down             # hentikan container (data tetap tersimpan)
docker compose down -v          # hentikan + reset volume database
```

## 2. Upload ke GitHub

Buat repository kosong bernama `watchnext` di GitHub, lalu jalankan:

```bash
cd watchnext
git init
git add .
git commit -m "WatchNext v2.0: aplikasi daftar tontonan berbasis Docker"
git branch -M main
git remote add origin https://github.com/zalzabilaishak274-wq/watchnext.git
git push -u origin main
```

## 3. Upload Image ke Docker Hub

```bash
docker login
docker build -t ziaaa21/watchnext:latest .
docker push ziaaa21/watchnext:latest
```

Atau jalankan otomatis via **GitHub Actions**: tambahkan repository secrets `DOCKERHUB_USERNAME` dan `DOCKERHUB_TOKEN` di GitHub (`Settings > Secrets and variables > Actions`). Setiap push ke `main` akan membangun dan mengirim image ke Docker Hub secara otomatis.

> Untuk menjalankan langsung dari image Docker Hub tanpa build lokal, isi `DOCKERHUB_USER=ziaaa21` di `.env`, lalu jalankan:
> ```bash
> docker compose pull web
> docker compose up -d
> ```
