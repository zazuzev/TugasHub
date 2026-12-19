# FEATURES

## Tersedia
**Akun dan keamanan:** login/logout, tiga role, middleware role di server, akun nonaktif ditolak, throttle login, header keamanan dasar, throttle upload/penilaian/ganti password, halaman error berbahasa Indonesia, `/status` hanya lokal.

**Admin:** CRUD fakultas, program studi, akun (aktif/nonaktif), mata kuliah (arsip), pendaftaran peserta; dashboard ringkasan.

**Dosen:** mata kuliah diampu; buat/ubah/draf/terbit/arsip tugas; rekap pengumpulan per tugas; penilaian, feedback, terbit nilai, pembaruan setelah terbit dengan riwayat; unduh file; dashboard (statistik, tugas terbaru, pengumpulan terbaru); profil dan ganti password.

**Mahasiswa:** mata kuliah diikuti; daftar dan detail tugas; unggah file (validasi berlapis, storage privat, status terlambat dari jam server, pengumpulan ulang sesuai aturan); riwayat pengumpulan; nilai dan feedback setelah terbit; notifikasi (tugas baru, pengumpulan diterima, nilai, feedback, pembaruan, pengingat H-24 dan H-3); dashboard (statistik, deadline terdekat, tugas terlewat, aktivitas terbaru); profil dan ganti password.

**Antarmuka:** sidebar dan drawer mobile, header (judul, notifikasi, profil), tabel yang dapat digulir, status loading pada form, konfirmasi aksi berisiko, empty state.

## Batasan MVP (ditunda, tidak ada menu atau tombol untuk fitur ini)
- Lupa password (butuh layanan email); ganti password hanya lewat profil atau oleh admin
- `/lecturer/reports`, `/lecturer/notifications`, `/admin/settings`
- Publikasi nilai massal, notifikasi perubahan deadline
- Riwayat versi file pengumpulan (`submission_versions`), lampiran pada tugas
- Pengingat deadline membutuhkan Windows Task Scheduler (lihat `docs/PHASE5.md`)
- CSP belum dipasang (perlu audit kompatibilitas skrip inline)
- Deployment production: Phase 7
