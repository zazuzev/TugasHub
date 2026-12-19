# DATABASE

MySQL 8 / MariaDB. Skema dibuat oleh migration di `database/migrations` (urutan: skema inti `0001_01_01_000000`, cache, jobs, lalu `2026_12_20_*` dan `2026_12_21_*`). Phase 6 tidak menambah migration.

| Tabel | Kolom penting | Relasi / constraint |
|---|---|---|
| faculties | name, code (unique) | hasMany study_programs |
| study_programs | faculty_id, name, code (unique) | FK faculties (restrict) |
| users | study_program_id, email (unique), password (hash), role (enum student/lecturer/admin), student_number, lecturer_number (unique), is_active | FK study_programs (null on delete) |
| courses | course_code, course_name, lecturer_id, semester, academic_year, is_active | FK users (restrict); unique (course_code, semester, academic_year) |
| course_members | course_id, student_id, joined_at | FK cascade; unique (course_id, student_id) |
| assignments | course_id, lecturer_id, title, description, available_at, deadline, max_file_size_kb, allowed_extensions (JSON), allow_resubmission, status (draft/published/archived) | FK courses (cascade), users (restrict) |
| submissions | assignment_id, student_id, stored_filename, original_filename, file_path, mime_type, file_size, submitted_at, is_late, score, feedback, graded_by, graded_at, grade_published_at | unique (assignment_id, student_id) |
| notifications | user_id, assignment_id, submission_id (nullable), title, message, type, dedupe_key (nullable, unique), read_at | FK users/assignments/submissions (cascade) |
| activity_logs | user_id, action, subject_type, subject_id, metadata (JSON), created_at | FK users (null on delete) |

Bawaan Laravel: password_reset_tokens, sessions, cache, jobs.

## Aturan data
- Role dan status akun tidak mass-assignable; ditetapkan eksplisit di server.
- Tidak ada hard delete pada data berelasi: akun dinonaktifkan, mata kuliah dan tugas diarsipkan. Fakultas/program studi hanya bisa dihapus jika tidak dipakai. Peserta dengan pengumpulan tidak bisa dikeluarkan.
- Satu baris `submissions` per (tugas, mahasiswa) = pengumpulan aktif terakhir. Riwayat perubahan nilai dan pengumpulan ada di `activity_logs` (`submission.graded`, `submission.created`, `submission.replaced`). Tabel `submission_versions` belum ada.
- `dedupe_key` mencegah notifikasi ganda: format `<kunci peristiwa>:u<id penerima>`; kunci peristiwa memakai ID `activity_logs` (bukan jam) untuk perubahan nilai dan pengumpulan.
- File pengumpulan: `storage/app/private/submissions/{assignment_id}/{student_id}/{uuid}.{ext}` (disk `local`, `serve=false`).

## ERD ringkas
    Faculty 1-* StudyProgram 1-* User
    User(lecturer) 1-* Course *-* User(student)  (course_members)
    Course 1-* Assignment 1-* Submission *-1 User(student)
    User 1-* Notification (opsional -> Assignment, Submission) ; User 1-* ActivityLog
