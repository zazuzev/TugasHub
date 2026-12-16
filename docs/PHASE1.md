# Phase 1: Database dan Autentikasi

## Akun DEMO (hanya lokal)
| Role | Email |
|---|---|
| Admin | admin@demo.tugashub.test |
| Dosen | dosen1@demo.tugashub.test, dosen2@demo.tugashub.test |
| Mahasiswa | mhs1@demo.tugashub.test ... mhs5@demo.tugashub.test |

Password: isi `DEMO_PASSWORD` di `.env` sebelum seeding, atau gunakan password acak yang
ditampilkan sekali oleh `php artisan migrate:fresh --seed`. Ganti/hapus akun demo sebelum deployment.

## Tabel
faculties, study_programs, users, password_reset_tokens, sessions, cache*, jobs*,
courses, course_members, assignments, submissions, notifications, activity_logs.
(*bawaan Laravel.) Skema mengikuti spesifikasi; tambahan: unique (course_code, semester, academic_year).

## Keamanan yang ada
Hash password, regenerasi session saat login, throttle 5 percobaan/menit per email+IP,
pesan error generik, akun nonaktif ditolak (dan dikeluarkan jika sedang login),
role dicek di server (middleware EnsureUserHasRole), CoursePolicy (view/manage).
role dan is_active tidak mass-assignable.

## Belum ada
Forgot password, CRUD admin, tugas, upload, nilai, notifikasi UI, rate limit endpoint lain.
