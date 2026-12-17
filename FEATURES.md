# FEATURES

## Berjalan (verifikasi lokal: php artisan test)
- Login/logout, 3 role, middleware role, akun nonaktif ditolak, throttle login (Phase 1)
- Dashboard per role dengan angka dari database (Phase 1)
- Admin: CRUD fakultas, program studi, akun (aktif/nonaktif), mata kuliah (arsip), pendaftaran peserta (Phase 2)
- Dosen dan mahasiswa: daftar dan detail mata kuliah (Phase 2)
- Dosen: buat, ubah, draf, terbitkan, arsipkan tugas (Phase 3)
- Mahasiswa: daftar dan detail tugas, pemberitahuan perubahan deadline (Phase 3)
- Mahasiswa: unggah file tugas dengan validasi berlapis, storage privat, status tepat waktu/terlambat dari jam server, pengumpulan ulang sesuai aturan tugas, riwayat dan detail pengumpulan (Phase 4)
- Unduhan file terotorisasi untuk pemilik dan dosen pengampu (Phase 4)
- Pencatatan `activity_logs` untuk operasi penting

## Belum ada
- Daftar submission dan rekap dosen, penilaian, feedback, publikasi nilai, notifikasi, pengingat deadline (Phase 5)
- Riwayat versi file pengumpulan (`submission_versions`), lampiran tugas, forgot password, halaman profil, `/admin/settings`
