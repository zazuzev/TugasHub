# DATABASE

MySQL 8 / MariaDB. Skema mengikuti Master Build Specification bagian 8. Dibuat oleh migration di `database/migrations`.

| Tabel | Kolom penting | Relasi / constraint |
|---|---|---|
| faculties | name, code (unique) | hasMany study_programs |
| study_programs | faculty_id, name, code (unique) | FK faculties (restrict) |
| users | study_program_id, email (unique), password, role (enum), student_number, lecturer_number (unique), is_active | FK study_programs (null on delete) |
| courses | course_code, course_name, lecturer_id, semester, academic_year, is_active | FK users (restrict); unique (course_code, semester, academic_year) |
| course_members | course_id, student_id, joined_at | FK cascade; unique (course_id, student_id) |
| assignments | course_id, lecturer_id, title, deadline, allowed_extensions (JSON), status | FK courses (cascade), users (restrict) |
| submissions | assignment_id, student_id, file_*, submitted_at, is_late, score, feedback, graded_* | unique (assignment_id, student_id) |
| notifications | user_id, title, message, type, read_at | FK users (cascade) |
| activity_logs | user_id, action, subject_type, subject_id, metadata (JSON) | FK users (null on delete) |

Tabel bawaan Laravel: password_reset_tokens, sessions, cache, jobs.

## Kebijakan penghapusan (Phase 2)
- users: tidak pernah dihapus, hanya `is_active` dinonaktifkan.
- courses: tidak dihapus, diarsipkan (`is_active = false`).
- faculties / study_programs: hanya bisa dihapus jika tidak dipakai (tanpa program studi / tanpa akun).
- course_members: peserta dengan riwayat pengumpulan tidak dapat dikeluarkan.
- Phase 2 tidak menambah migration.

## ERD ringkas
    Faculty 1-* StudyProgram 1-* User
    User(lecturer) 1-* Course *-* User(student)  (course_members)
    Course 1-* Assignment 1-* Submission *-1 User(student)
    User 1-* Notification ; User 1-* ActivityLog

## Phase 3
Tidak ada perubahan skema. Tugas diarsipkan (status archived), tidak dihapus. Format file dibatasi ke daftar putih di Assignment::DEFAULT_EXTENSIONS.

## Phase 4
Tidak ada perubahan skema. File pengumpulan: storage/app/private/submissions/{assignment_id}/{student_id}/{uuid}.{ext}. Satu baris submissions per (tugas, mahasiswa); riwayat versi belum ada.

## Phase 5
Migration aditif pada notifications: assignment_id (nullable FK), submission_id (nullable FK), dedupe_key (nullable, unique). Riwayat nilai disimpan di activity_logs (action submission.graded).
