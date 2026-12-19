# Changelog
## Phase 0
- Script setup Laravel 13, konfigurasi MySQL, locale, dan timezone.
- Tema Tailwind, layout dasar, halaman status, dan 4 feature test.
- Timezone Asia/Makassar, disk privat tanpa route publik, pemeriksaan prasyarat, pengaman konfigurasi.

## Phase 1
- Migration inti, model, login/logout, role middleware, CoursePolicy, seeder demo, dashboard per role, test.

## Phase 2
- CRUD admin: fakultas, program studi, akun, mata kuliah, pendaftaran peserta.
- Halaman mata kuliah dosen dan mahasiswa, sidebar per role, komponen UI reusable, activity log.
- Penghapusan diganti penonaktifan/arsip pada data berelasi. Tanpa migration baru.

## Phase 3
- Manajemen tugas dosen: buat, ubah, draf, terbit, arsip. Tanpa migration baru.
- Daftar dan detail tugas mahasiswa, pencatatan dan pemberitahuan perubahan deadline.
- AssignmentPolicy, Assignment::scopeVisibleToStudent, menu Tugas, tugas pada halaman mata kuliah.

## Phase 4
- Pengumpulan tugas mahasiswa: upload, validasi file berlapis, storage privat, status terlambat dari jam server, pengumpulan ulang.
- Riwayat dan detail pengumpulan, unduhan terotorisasi (SubmissionPolicy). Tanpa migration baru.

## Phase 5
- Penilaian dan feedback dosen, publikasi nilai, pembaruan nilai setelah terbit, riwayat di activity_logs.
- Rekap pengumpulan per tugas untuk dosen.
- Notifikasi mahasiswa: tugas baru, pengumpulan diterima, nilai diterbitkan, feedback baru, pembaruan nilai.
- Pengingat deadline H-24 dan H-3 lewat scheduler (Windows Task Scheduler), anti-duplikat.
- Migration aditif: notifications.assignment_id, submission_id, dedupe_key.

## Phase 6
- Profil dan ganti password (mahasiswa, dosen). Dashboard memakai data nyata.
- Header keamanan, throttle upload/penilaian/ganti password, /status hanya lokal.
- Halaman error berbahasa Indonesia, header baru, drawer mobile, kontras teks, aksesibilitas dasar.
- Test: proteksi rute, XSS, CSRF, N+1, throttle, profil, dashboard. Dokumentasi: README, TESTING.md, DATABASE.md, FEATURES.md. Tanpa migration.
