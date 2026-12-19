# TugasHub

**Satu tempat untuk mengelola tugas akademik.**

TugasHub adalah aplikasi web pengelolaan tugas kuliah yang menghubungkan **admin, dosen, dan mahasiswa** dalam satu platform. Aplikasi membantu proses akademik mulai dari pengelolaan data, publikasi tugas, pengumpulan berkas, hingga penilaian dan notifikasi.

<p align="center">
  <a href="https://github.com/zazuzev/TugasHub">
    <img src="https://img.shields.io/badge/status-development-blue" alt="Development status">
  </a>
  <img src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/MySQL-8%2B-4479A1?logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white" alt="Tailwind CSS 4">
</p>

<p align="center">
  <a href="#application-preview">Preview aplikasi</a> ·
  <a href="#fitur">Fitur</a> ·
  <a href="#menjalankan-secara-lokal">Instalasi</a>
</p>

## Live Demo

**Coming soon.** Aplikasi saat ini masih dijalankan secara lokal untuk pengembangan. Tautan demo publik akan ditambahkan setelah proses deployment selesai.

## Application Preview

### Login — Authentication
Halaman masuk sebagai gerbang akses untuk admin, dosen, dan mahasiswa menggunakan akun kampus yang dikelola administrator.

![TugasHub Login Page](screenshots/login-page.png)

### Admin — Dashboard
Ringkasan data akademik dan akses ke pengelolaan pengguna, fakultas, program studi, mata kuliah, serta pendaftaran mahasiswa.

![TugasHub Admin Dashboard](screenshots/admin-dashboard-page.png)

### Dosen — Manajemen Tugas
Dosen dapat mengelola tugas, memfilter daftar berdasarkan mata kuliah dan status, menerbitkan tugas, serta memantau jumlah pengumpulan.

![TugasHub Lecturer Assignment Management](screenshots/dosen-tugas-page.png)

### Mahasiswa — Riwayat Pengumpulan
Mahasiswa dapat melihat berkas yang telah dikumpulkan, waktu pengumpulan, status ketepatan waktu, dan nilai yang tersedia.

![TugasHub Student Submission History](screenshots/mahasiswa-pengumpulan-page.png)

## Fitur

### Admin
- Mengelola fakultas dan program studi.
- Mengelola akun dosen dan mahasiswa.
- Mengelola mata kuliah.
- Mengatur dosen pengampu dan pendaftaran mahasiswa.
- Melihat dashboard ringkasan data akademik.

### Dosen
- Melihat mata kuliah yang diampu.
- Membuat tugas sebagai draft, mengubah, menerbitkan, dan mengarsipkan tugas.
- Menentukan instruksi dan deadline tugas.
- Melihat serta mengunduh pengumpulan mahasiswa yang berhak diakses.
- Memberikan nilai dan feedback.
- Menyimpan nilai sebagai draft dan menerbitkan nilai.
- Memperbarui nilai yang telah diterbitkan dengan pencatatan riwayat perubahan.

### Mahasiswa
- Melihat mata kuliah yang diikuti.
- Melihat tugas, instruksi, dan deadline.
- Mengunggah serta mengumpulkan berkas tugas.
- Melihat riwayat pengumpulan dan status keterlambatan.
- Melihat nilai dan feedback setelah diterbitkan.
- Menerima notifikasi tugas, pengumpulan, nilai, dan feedback.
- Melihat serta menandai notifikasi sebagai sudah dibaca.

### Notifikasi dan pengingat
- Notifikasi tugas baru, submission berhasil, publikasi nilai, feedback, dan pembaruan nilai.
- Pengingat deadline H-24 dan H-3 untuk mahasiswa yang memenuhi ketentuan.
- Pencegahan notifikasi duplikat melalui kunci deduplikasi dan mekanisme scheduler.

### Keamanan dan akses
- Hak akses dibedakan berdasarkan peran pengguna.
- Otorisasi tindakan diterapkan melalui policy dan middleware.
- Berkas pengumpulan disimpan di penyimpanan privat.
- Akses unduhan diperiksa di sisi server.
- Validasi tipe dan ukuran berkas dilakukan sebelum penyimpanan.
- Status keterlambatan ditentukan berdasarkan waktu aplikasi.

## Status Pengembangan

| Fase | Modul | Status |
|---|---|---|
| Phase 0 | Foundation | Selesai |
| Phase 1 | Authentication & Dashboard | Selesai |
| Phase 2 | Academic Management | Selesai |
| Phase 3 | Assignment Management | Selesai |
| Phase 4 | Submission Management | Selesai |
| Phase 5 | Grading & Notification | Selesai |
| Phase 6 | Testing & Polish | Selesai |

### Phase 6 — Testing & Polish

- Dashboard mahasiswa dan dosen menampilkan informasi aktivitas dan tugas berdasarkan data aktual.
- Halaman profil dan penggantian password untuk mahasiswa dan dosen.
- Security headers, pembatasan percobaan untuk aksi sensitif, serta pembatasan akses endpoint status.
- Halaman error khusus berbahasa Indonesia dan penyempurnaan navigasi responsif.
- Penambahan pengujian keamanan, akses berbasis peran, dashboard, dan performa query.
- Dokumentasi pengujian tersedia di `TESTING.md` dan catatan implementasi di `docs/PHASE6.md`.

## Teknologi

- **Backend:** PHP 8.3+, Laravel 13
- **Database:** MySQL 8 / MariaDB
- **Frontend:** Blade, Tailwind CSS 4
- **Build tool:** Vite, Node.js, npm
- **Testing:** PHPUnit
- **Version control:** Git dan GitHub

Zona waktu aplikasi: `Asia/Makassar`.

## Menjalankan Secara Lokal

### 1. Persyaratan

Pastikan perangkat sudah memiliki:
- PHP 8.3 atau lebih baru.
- Composer 2.
- Node.js dan npm.
- MySQL 8 atau MariaDB.
- Git.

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

Sesuaikan konfigurasi database pada file `.env`:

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

Buka [http://127.0.0.1:8000](http://127.0.0.1:8000) di browser.

Untuk pengembangan frontend, jalankan `npm run dev` pada terminal terpisah.

## Menjalankan Pengujian

```bash
php artisan test
```

Gunakan konfigurasi database testing yang terpisah dari database lokal. Jalankan kembali seluruh test setelah melakukan perubahan untuk memastikan kondisi terkini.

## Konfigurasi Upload

Untuk menerima berkas hingga 20 MB, atur nilai berikut pada `php.ini`:

```ini
upload_max_filesize=20M
post_max_size=25M
```

Restart layanan web setelah mengubah konfigurasi PHP. Berkas pengumpulan disimpan secara privat dan tidak boleh dipublikasikan melalui `storage:link`.

## Dokumentasi

- `FEATURES.md` — ringkasan fitur aplikasi.
- `DATABASE.md` — struktur dan catatan database.
- `docs/PHASE2.md` — pengelolaan data akademik.
- `docs/PHASE3.md` — manajemen tugas.
- `docs/PHASE4.md` — pengumpulan tugas dan penyimpanan berkas.
- `docs/PHASE5.md` — penilaian, notifikasi, dan scheduler.
- `docs/PHASE6.md` — testing, keamanan, dan penyempurnaan aplikasi.
- `TESTING.md` — panduan menjalankan pengujian otomatis dan pemeriksaan manual.

## Catatan

TugasHub merupakan proyek yang masih dikembangkan. Phase 0–6 telah diselesaikan pada sisi implementasi; persiapan deployment dan evaluasi lingkungan hosting direncanakan pada fase berikutnya.
