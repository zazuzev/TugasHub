# Phase 4: Pengumpulan Tugas

Route mahasiswa: GET/POST /student/assignments/{assignment}/submit, /student/submissions, /student/submissions/{submission}.
Unduhan: GET /submissions/{submission}/download (mahasiswa pemilik atau dosen pengampu).
Phase 4 tidak menambah migration; memakai kolom tabel `submissions` yang sudah ada.

## Aturan pengumpulan
- Hanya mahasiswa yang berhak melihat tugas (`Assignment::scopeVisibleToStudent`); selain itu 403.
- Pengumpulan pertama selalu diterima; jika melewati deadline ditandai terlambat (`is_late`), dihitung dari jam server.
- Mengganti file hanya jika tugas mengizinkan pengumpulan ulang, sebelum deadline, dan belum dinilai (`graded_at`). Alasan penolakan ditampilkan.
- Satu baris per (tugas, mahasiswa); file baru disimpan dulu, baru file lama dihapus setelah database berhasil diperbarui. Jika gagal, file baru dibersihkan dan data lama utuh.

## Validasi file (berlapis, di server)
1. Wajib ada, ukuran <= batas tugas (KB).
2. Ekstensi harus ada di daftar tugas dan daftar putih (pdf, doc, docx, ppt, pptx, xls, xlsx, zip).
3. Isi file diperiksa lewat tanda tangan: PDF `%PDF-`, OLE (doc/ppt/xls), ZIP; docx/pptx/xlsx harus berisi `[Content_Types].xml` dan berkas utamanya.
4. MIME yang disimpan berasal dari tabel kanonik, bukan dari browser. Nama asli dibersihkan; nama simpan acak (UUID).

## Penyimpanan dan akses
- Disk `local` -> `storage/app/private/submissions/{assignment_id}/{student_id}/{uuid}.{ext}`. Tidak ada URL publik.
- Unduhan melalui `SubmissionDownloadController` + `SubmissionPolicy` (pemilik atau dosen pengampu saat ini; admin tidak). Header: attachment, `nosniff`, `no-store`.
- Mahasiswa tidak pernah melihat path/nama simpan. Nilai dan feedback hanya tampil jika `grade_published_at` terisi.

## Konfigurasi PHP (Laragon)
`upload_max_filesize` dan `post_max_size` harus >= batas terbesar (20 MB): mis. `upload_max_filesize=20M`, `post_max_size=25M`.
Menu Laragon > PHP > php.ini, lalu restart Apache.

## Belum ada
Daftar/rekap submission dosen dan penilaian (Phase 5), riwayat versi file (`submission_versions`, fase lanjutan), notifikasi.
