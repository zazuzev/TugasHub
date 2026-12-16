# Phase 2: Data Akademik

Route admin: /admin/users, /admin/faculties, /admin/study-programs, /admin/courses, /admin/enrollments.
Route dosen/mahasiswa: /lecturer/courses, /student/courses (+ detail).

## Aturan yang ditegakkan
- Semua route admin: middleware `auth` + `EnsureUserHasRole:admin`; Form Request memeriksa ulang role admin aktif.
- `role` hanya diterima saat membuat akun (di-set eksplisit), tidak pernah lewat mass assignment; `is_active` tidak pernah diterima dari form.
- Admin tidak bisa menonaktifkan akunnya sendiri.
- Dosen dengan mata kuliah aktif tidak bisa dinonaktifkan.
- Dosen pengampu harus dosen aktif; peserta harus mahasiswa aktif; mata kuliah arsip tidak menerima peserta baru.
- Peserta dengan pengumpulan tugas tidak dapat dikeluarkan.
- Dosen/mahasiswa hanya melihat mata kuliah miliknya (`CoursePolicy`); daftar teman sekelas tidak ditampilkan ke mahasiswa.

## Akun baru
Admin menetapkan password awal. Sampaikan lewat jalur aman; fitur ganti/reset password mandiri belum ada.
