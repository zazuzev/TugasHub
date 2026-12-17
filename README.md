# TugasHub

TugasHub adalah aplikasi web untuk membantu pengelolaan tugas kuliah dalam satu tempat. Aplikasi ini memiliki tiga jenis pengguna: admin, dosen, dan mahasiswa.

Repository: https://github.com/zazuzev/TugasHub

## Fitur

### Admin
- Mengelola fakultas dan program studi.
- Mengelola akun dosen dan mahasiswa.
- Mengelola mata kuliah dan pendaftaran mahasiswa.

### Dosen
- Melihat mata kuliah yang diampu.
- Membuat, mengubah, menerbitkan, dan mengarsipkan tugas.
- Mengunduh berkas pengumpulan dari mahasiswa yang berhak diakses.

### Mahasiswa
- Melihat mata kuliah yang diikuti.
- Melihat tugas beserta instruksi dan tenggat waktu.
- Mengumpulkan berkas tugas dan melihat riwayat pengumpulan.

### Keamanan dan akses
- Hak akses dibedakan berdasarkan peran pengguna.
- Berkas pengumpulan disimpan di penyimpanan privat.
- Akses unduhan diperiksa di sisi server.
- Status terlambat ditentukan berdasarkan waktu server.

## Status pengembangan

Phase 0–4 telah diterapkan. Fitur yang sudah tercakup meliputi autentikasi, data akademik, manajemen tugas, serta pengumpulan dan unduhan berkas.

Penilaian, feedback, publikasi nilai, dan notifikasi direncanakan pada Phase 5 dan belum termasuk fitur yang selesai pada versi ini.

## Teknologi

- PHP 8.3+
- Laravel 13
- MySQL 8 / MariaDB
- Blade
- Tailwind CSS 4
- Vite
- PHPUnit

Zona waktu aplikasi: Asia/Makassar.

## Menjalankan secara lokal

### 1. Siapkan kebutuhan

Pastikan perangkat sudah memiliki:
- PHP 8.3 atau lebih baru
- Composer 2
- Node.js dan npm
- MySQL 8 atau MariaDB
- Git

Aktifkan ekstensi PHP yang dibutuhkan Laravel dan aplikasi, termasuk `fileinfo`, `mbstring`, `openssl`, `pdo_mysql`, dan `zip`.

### 2. Clone repository

```bash
git clone https://github.com/zazuzev/TugasHub.git
cd TugasHub
```

### 3. Pasang dependency

```bash
composer install
npm install
```

### 4. Siapkan environment

Di PowerShell, jalankan:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

Sesuaikan konfigurasi database pada file `.env`, terutama:

```dotenv
APP_NAME=TugasHub
APP_ENV=local
APP_DEBUG=true
APP_TIMEZONE=Asia/Makassar

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tugashub
DB_USERNAME=root
DB_PASSWORD=
```

Buat database `tugashub` di MySQL sebelum menjalankan migration. Sesuaikan nama database, username, dan password dengan konfigurasi lokal masing-masing.

### 5. Jalankan migration dan data demo

```bash
php artisan migrate --seed
```

Seeder demo hanya berjalan pada environment `local` atau `testing`. Seeder membuat akun dan data contoh; password demo acak akan ditampilkan di terminal jika `DEMO_PASSWORD` tidak diatur.

Jangan gunakan data demo atau password demo di lingkungan production.

### 6. Build asset dan jalankan aplikasi

```bash
npm run build
php artisan serve
```

Buka http://127.0.0.1:8000 di browser.

Untuk pengembangan frontend, gunakan `npm run dev` pada terminal terpisah.

## Menjalankan pengujian

```bash
php artisan test
```

Pengujian menggunakan konfigurasi database test yang terpisah dari database MySQL lokal. Pada pemeriksaan terakhir selama pengembangan Phase 4, suite menghasilkan 152 test lulus. Jalankan kembali test setelah melakukan perubahan untuk memastikan hasil terkini.

## Konfigurasi upload

Untuk menerima berkas hingga 20 MB, atur nilai berikut pada `php.ini`:

```ini
upload_max_filesize=20M
post_max_size=25M
```

Restart layanan web setelah mengubah konfigurasi PHP. Berkas pengumpulan disimpan secara privat dan tidak boleh dipublikasikan melalui `storage:link`.

## Dokumentasi

- `FEATURES.md` — ringkasan fitur yang sudah tersedia dan yang belum dibuat.
- `DATABASE.md` — struktur dan catatan database.
- `docs/PHASE2.md` — data akademik.
- `docs/PHASE3.md` — manajemen tugas.
- `docs/PHASE4.md` — pengumpulan tugas dan penyimpanan berkas.

## Catatan

TugasHub masih dalam pengembangan. Beberapa fitur belum tersedia dan dicatat pada bagian status pengembangan serta `FEATURES.md`.
