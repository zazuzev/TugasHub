# Phase 5: Penilaian dan Notifikasi

## Penilaian (dosen pengampu saat ini saja)
- Rekap: /lecturer/assignments/{assignment}/submissions (semua peserta, status, filter, ringkasan).
- Nilai: /lecturer/submissions/{submission}/grade (unduh file, nilai 0-100 maks. 2 desimal, feedback maks. 5.000 karakter).
- Draf nilai tidak terlihat mahasiswa. "Simpan dan terbitkan" atau "Terbitkan nilai tersimpan" mengisi `grade_published_at`.
- Nilai/feedback boleh diperbarui setelah terbit: langsung terlihat mahasiswa, mahasiswa dinotifikasi.
- `graded_by`, `graded_at`, `grade_published_at` ditetapkan server. Penilaian memakai transaksi dan `lockForUpdate`.
- Setelah dinilai (`graded_at`), mahasiswa tidak bisa mengganti file (aturan Phase 4).
- Dosen lain, mahasiswa, dan admin mendapat 403 (diperiksa sebelum validasi).

## Riwayat nilai
Setiap perubahan menulis `activity_logs` (`submission.graded`): nilai lama/baru, feedback lama/baru, status terbit, pelaku, waktu. Riwayat hanya bertambah dan ditampilkan baca-saja di halaman penilaian.

## Notifikasi (untuk mahasiswa)
| Kejadian | Type | Kunci anti-duplikat |
|---|---|---|
| Tugas diterbitkan dan sudah tersedia | assignment.new | tugas |
| Pengumpulan diterima (tepat waktu/terlambat) | submission.received | pengumpulan + waktu |
| Nilai diterbitkan | grade.published | submission |
| Feedback baru | feedback.new | submission |
| Nilai/feedback diperbarui setelah terbit | grade.updated | submission + waktu |
| Pengingat H-24 jam / H-3 jam | reminder.h24 / reminder.h3 | tugas + deadline |

Penerima: mahasiswa aktif yang terdaftar. Pengingat hanya untuk tugas terbit, sudah tersedia, mata kuliah aktif, dan yang belum mengumpulkan. Jika deadline diubah, pengingat baru berlaku. Halaman: /student/notifications (tanda baca, buka tujuan, tandai semua dibaca, lencana di menu).
Tidak dibuat (ditunda/tidak disepakati): notifikasi perubahan deadline, publikasi massal, /lecturer/reports, notifikasi untuk dosen.

## Database
Migration aditif `notifications`: `assignment_id`, `submission_id` (nullable FK), `dedupe_key` (nullable, unique; format `<kunci>:u<id penerima>`). Jalankan `php artisan migrate` (bukan `migrate:fresh`).

## Scheduler di Windows (Task Scheduler)
Jadwal didaftarkan di `routes/console.php` oleh script apply: perintah `tugashub:send-scheduled-notifications` tiap menit. Windows harus memanggil `php artisan schedule:run` tiap menit.

### Cara otomatis (disarankan)
1. Cari php.exe Laragon, mis. `C:\laragon\bin\php\php-8.3.xx-Win32-vs16-x64\php.exe`.
2. Di PowerShell, dari folder proyek:
   `powershell -ExecutionPolicy Bypass -File .\scripts\register-scheduler-task.ps1 -Project C:\Projects\tugashub-phase0\tugashub -Php <path php.exe>`
3. Uji: `Start-ScheduledTask -TaskName 'TugasHub Scheduler'`, lalu `Get-ScheduledTaskInfo -TaskName 'TugasHub Scheduler'` (LastTaskResult 0 = sukses).

### Cara manual (GUI)
1. Buka Task Scheduler > Create Task. Nama: TugasHub Scheduler. "Run only when user is logged on".
2. Triggers > New: Begin "On a schedule" > One time; centang Repeat task every **1 minute** for a duration of **Indefinitely**.
3. Actions > New: Program `powershell.exe`; Arguments `-NoProfile -WindowStyle Hidden -Command "Set-Location -LiteralPath 'C:\Projects\tugashub-phase0\tugashub'; & 'C:\laragon\bin\php\php-8.3.xx\php.exe' artisan schedule:run"`.
4. Settings: "If the task is already running, then the following rule applies" = **Do not start a new instance**; Stop the task if it runs longer than 5 minutes.
5. OK, lalu klik kanan > Run.

### Pencegahan proses ganda (3 lapis)
1. Task Scheduler: `MultipleInstances = IgnoreNew`.
2. Laravel: `withoutOverlapping(10)` (kunci di cache file; pastikan `CACHE_STORE=file` atau lainnya yang mendukung lock).
3. Database: unique index `dedupe_key`; jalan ganda tidak menghasilkan notifikasi ganda.

### Pemeriksaan
- `php artisan schedule:list` menampilkan perintah.
- Uji manual tanpa menunggu: `php artisan tugashub:send-scheduled-notifications`.
- Tugas yang baru "tersedia" diumumkan oleh scheduler maksimal 1 hari setelah `available_at` (jendela pengaman agar data lama tidak dibanjiri notifikasi).
- Tanpa scheduler aktif, semua fitur lain tetap jalan; hanya pengingat dan pengumuman tugas berjadwal yang tertunda.
