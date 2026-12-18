# FEATURES

## Berjalan (verifikasi lokal: php artisan test)
- Login/logout, 3 role, middleware role, akun nonaktif ditolak, throttle login (Phase 1)
- Dashboard per role dengan angka dari database (Phase 1)
- Admin: CRUD fakultas, program studi, akun (aktif/nonaktif), mata kuliah (arsip), pendaftaran peserta (Phase 2)
- Dosen dan mahasiswa: daftar dan detail mata kuliah (Phase 2)
- Dosen: buat, ubah, draf, terbitkan, arsipkan tugas (Phase 3); mahasiswa: daftar dan detail tugas, pemberitahuan perubahan deadline (Phase 3)
- Mahasiswa: unggah file dengan validasi berlapis, storage privat, status terlambat dari jam server, pengumpulan ulang, riwayat, unduhan terotorisasi (Phase 4)
- Dosen: rekap pengumpulan per tugas, penilaian dan feedback, draf/terbit nilai, pembaruan nilai setelah terbit, riwayat perubahan nilai (Phase 5)
- Mahasiswa: nilai dan feedback setelah diterbitkan (Phase 4-5)
- Notifikasi mahasiswa: tugas baru, pengumpulan diterima, nilai diterbitkan, feedback baru, pembaruan nilai; pengingat deadline H-24 dan H-3 via scheduler (Phase 5)
- Pencatatan `activity_logs` untuk operasi penting

## Belum ada
- Notifikasi perubahan deadline, publikasi nilai massal, `/lecturer/reports`, notifikasi untuk dosen (ditunda)
- Riwayat versi file pengumpulan, lampiran tugas, forgot password, halaman profil, `/admin/settings`, uji dan poles akhir (Phase 6), persiapan deployment (Phase 7)
