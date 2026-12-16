# Phase 3: Manajemen Tugas

Route dosen: /lecturer/assignments (daftar), /create, /{assignment}/edit, PATCH /{assignment}/publish, PATCH /{assignment}/archive.
Route mahasiswa: /student/assignments, /student/assignments/{assignment}.
Phase 3 tidak menambah migration.

## Aturan
- Tugas dibuat hanya pada mata kuliah aktif milik dosen yang login; `course_id` tidak bisa diubah sesudahnya. `lecturer_id` dan `status` ditetapkan server.
- Hak ubah/terbit/arsip mengikuti dosen pengampu mata kuliah saat ini (`AssignmentPolicy::manage`), bukan pembuat awal.
- Alur status: draf -> terbit -> arsip; arsip dapat diterbitkan lagi. Tugas tidak dihapus.
- Mahasiswa hanya melihat tugas yang terbit, sudah tersedia (`available_at`), pada mata kuliah aktif yang diikutinya (`Assignment::scopeVisibleToStudent`, dipakai daftar, detail, dan policy). Selain itu 403.
- Deadline: harus setelah sekarang (kecuali tidak diubah pada tugas yang sudah ada), maksimal 2 tahun ke depan, setelah tanggal mulai. Waktu mengikuti zona aplikasi (Asia/Makassar).
- Perubahan deadline pada tugas non-draf dicatat di `activity_logs` (`assignment.deadline_changed`) dan ditampilkan kepada mahasiswa di halaman detail.
- Format file hanya dari daftar: pdf, doc, docx, ppt, pptx, xls, xlsx, zip. Ukuran 1-20 MB (disimpan dalam KB).
- Instruksi ditampilkan dengan escaping (anti-XSS).

## Belum dibuat (fase berikutnya)
Lampiran file tugas (tidak ada kolom di skema spesifikasi), upload/pengumpulan (Phase 4), notifikasi tugas baru dan nilai (Phase 5).
