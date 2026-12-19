# Phase 6: Pengujian dan Poles

Tanpa migration. Tanpa fitur besar baru; fokus pada kelengkapan MVP, keamanan, dan kualitas.

## Perubahan
- **Profil** `/student/profile` dan `/lecturer/profile`: informasi akun hanya baca; ganti password (password lama wajib, 8-72 karakter, dikonfirmasi, berbeda dari yang lama). Role, status, NIM/NIDN, nama, dan email tidak dapat diubah dari sini.
- **Dashboard nyata:** mahasiswa (deadline terdekat, terlewat dan belum dikumpulkan, aktivitas terbaru), dosen (tugas terbaru dengan "terkumpul X/Y", pengumpulan terbaru). Data tambahan lewat variabel view terpisah sehingga `stats` lama tidak berubah. Semua relasi di-eager-load.
- **Keamanan:** `SecurityHeaders` (nosniff, X-Frame-Options, Referrer-Policy) pada semua rute web; throttle upload 20/menit, penilaian dan terbit 60/menit, ganti password 5/menit (per pengguna, hitungan terpisah); `/status` hanya lokal (404 selain itu). CSP belum dipasang.
- **UI:** header berisi judul, notifikasi, dan profil; drawer mobile (tutup via tautan, Esc, overlay, perubahan lebar layar; kunci scroll); tautan "Lewati ke konten"; judul panjang tidak memecah layout; teks `success/warning/danger` memakai varian gelap agar kontras >= 4,5:1 (warna merek tetap untuk latar dan tombol); halaman error 403/404/419/429/500/503 berbahasa Indonesia tanpa ketergantungan aset; pesan di login untuk lupa password.
- **Dokumentasi:** README (instalasi Windows lengkap), TESTING.md, DATABASE.md, FEATURES.md, CHANGELOG.md.

## Test lama yang disesuaikan
`FoundationTest`: dua test status berubah karena `/status` kini hanya lokal (renders di environment `local`, 404 selain itu). Test lain tidak diubah.

## Checklist Definition of Done (bagian 15)
Status mengikuti dasar yang tersedia; "manual" berarti perlu verifikasi Anda.

| Butir | Dasar |
|---|---|
| Berjalan lokal; login/logout | Test otomatis + manual |
| Role terproteksi | RouteProtectionTest (struktural + matriks) |
| Admin kelola data akademik; dosen mata kuliah; tugas; mahasiswa lihat tugas | Test per fase |
| Upload valid, privat, waktu dan status benar | SubmissionFlowTest, SubmissionAccessTest |
| Dosen menilai; mahasiswa melihat nilai terbit | GradingTest |
| Tampilan responsif | **Manual** (360/768/1280 px) |
| Pengujian utama berhasil | Hasil `php artisan test` di komputer Anda |
| Dokumentasi instalasi | README.md |

## Menerapkan (Windows, Laragon)
1. Commit kondisi saat ini: `git add -A` lalu `git commit -m "sebelum phase 6"`. Script menolak berjalan bila working tree tidak bersih.
2. `powershell -ExecutionPolicy Bypass -File .\apply-phase6.ps1 -Project C:\Projects\tugashub-phase0\tugashub`
3. Di folder proyek: `npm run build` lalu `php artisan test`. Tidak perlu `migrate`.
