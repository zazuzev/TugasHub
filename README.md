# TugasHub
Campus Assignment Management System. Status: **Phase 0 (belum diverifikasi)**.

Stack: Laravel 13, Blade, Tailwind CSS 4, MySQL 8 / MariaDB. Timezone: Asia/Makassar.

## Instalasi di Windows

### 1. Pasang prasyarat
- Laragon (https://laragon.org), berisi Apache, PHP, dan MySQL
- PHP 8.3 atau lebih baru (cek: `php -v`)
- Composer 2 (cek: `composer -V`)
- Node.js 22.12+ LTS (cek: `node -v`)
- Git (cek: `git --version`)

XAMPP dengan PHP 8.2 tidak cukup.

### 2. Aktifkan ekstensi PHP
Di Laragon: Menu > PHP > Extensions. Aktifkan curl, fileinfo, mbstring, openssl,
pdo_mysql, pdo_sqlite, zip. Script setup akan menyebut ekstensi yang masih kurang.

### 3. Nyalakan MySQL
Klik **Start All** di Laragon.

### 4. Ekstrak ZIP
Pilih folder kosong, misalnya `C:\Projects`. Jangan menimpa folder proyek lain.

### 5. Jalankan setup (butuh internet)
Buka **Laragon Terminal** atau PowerShell:

    cd C:\Projects\tugashub-phase0
    powershell -ExecutionPolicy Bypass -File .\setup.ps1

Script memeriksa prasyarat, membuat `tugashub\`, mengatur konfigurasi,
menginstal dependency, build asset, menjalankan test, dan `git init`.
Composer juga membuat `database\database.sqlite` bawaan Laravel; aplikasi tetap memakai MySQL.

### 6. Buat database
Pakai nama yang belum dipakai proyek lain.

    mysql -u root -p -e "CREATE DATABASE tugashub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

Jika root tanpa password (bawaan Laragon), tekan Enter saat diminta.
Bisa juga lewat HeidiSQL. Jika database `tugashub` sudah ada, pilih nama lain.

### 7. Sesuaikan .env
Buka `tugashub\.env`, isi `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` sesuai MySQL Anda.
File `.env` tidak boleh di-commit (sudah ada di `.gitignore` bawaan Laravel).

### 8. Verifikasi

    cd tugashub
    php artisan db:show
    php artisan test
    php artisan serve

Buka http://127.0.0.1:8000. Harus tampil "Database MySQL terhubung".

**Jangan jalankan `php artisan migrate`**; migration inti disusun di Phase 1.

## Jika setup gagal
Simpan pesan error. Setup tidak mau menimpa folder `tugashub` yang sudah ada.
Untuk mengulang, ganti nama folder hasil setup yang gagal itu, lalu jalankan lagi.

## Linux / macOS
`bash setup.sh`, lalu lanjut dari langkah 6.

## Penyimpanan file
Disk default `local` (`storage/app/private`), tidak disajikan lewat URL publik.
Upload dibuat di Phase 4. Jangan jalankan `storage:link` untuk file tugas.

## Pengujian
`php artisan test` memakai SQLite in-memory; aplikasi memakai MySQL.

## Phase 2
Lihat docs/PHASE2.md, DATABASE.md, dan FEATURES.md. Setelah update: npm run build, php artisan test.

## Phase 3
Lihat docs/PHASE3.md dan FEATURES.md. Setelah update: npm run build, php artisan test.

## Phase 4
Lihat docs/PHASE4.md. Pastikan upload_max_filesize >= 20M dan post_max_size >= 25M di php.ini, lalu: npm run build, php artisan test.
