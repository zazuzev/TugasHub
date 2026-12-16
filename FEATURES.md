# FEATURES

## Berjalan (verifikasi lokal: php artisan test)
- Login/logout, 3 role, middleware role, akun nonaktif ditolak, throttle login (Phase 1)
- Dashboard per role dengan angka dari database (Phase 1)
- Admin: CRUD fakultas, program studi, akun (aktif/nonaktif), mata kuliah (arsip), pendaftaran peserta (Phase 2)
- Dosen dan mahasiswa: daftar dan detail mata kuliah (Phase 2)
- Dosen: buat, ubah, simpan draf, terbitkan, arsipkan tugas; filter daftar; tugas per mata kuliah (Phase 3)
- Mahasiswa: daftar tugas (belum berakhir/berakhir/semua), detail instruksi dan aturan, pemberitahuan perubahan deadline (Phase 3)
- Pencatatan `activity_logs` untuk operasi penting

## Belum ada
- Upload dan unduh file, status terlambat, pengumpulan ulang (Phase 4)
- Penilaian, feedback, notifikasi, rekap, riwayat versi pengumpulan, pengingat deadline (Phase 5)
- Lampiran pada tugas, forgot password, halaman profil, `/admin/settings`
