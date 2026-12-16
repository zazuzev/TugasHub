# FEATURES

## Berjalan (belum terverifikasi di Windows sampai Anda menjalankan test)
- Login/logout, 3 role, middleware role, akun nonaktif ditolak, throttle login (Phase 1)
- Dashboard per role dengan angka dari database (Phase 1)
- Admin: CRUD fakultas dan program studi (hapus hanya jika tidak dipakai)
- Admin: CRUD akun admin/dosen/mahasiswa, aktif/nonaktif, pencarian dan filter
- Admin: CRUD mata kuliah, penetapan dosen, arsip/aktifkan
- Admin: pendaftaran peserta mata kuliah (tanpa duplikat, tanpa menghapus riwayat)
- Dosen: daftar dan detail mata kuliah yang diampu beserta mahasiswa
- Mahasiswa: daftar dan detail mata kuliah yang diikuti
- Pencatatan `activity_logs` untuk operasi admin

## Belum ada
- Tugas (Phase 3), upload dan unduh file (Phase 4), nilai, feedback, notifikasi, rekap (Phase 5)
- Riwayat versi pengumpulan (`submission_versions`), pengingat deadline (scheduler)
- Forgot password, halaman profil, `/admin/settings` (tidak ada pengaturan yang ditentukan spesifikasi)
- Role akun tidak dapat diubah setelah dibuat (keputusan keamanan)
