# TESTING

## Menjalankan
```
php artisan test                         # seluruh suite (SQLite in-memory)
php artisan test --filter=GradingTest    # satu kelas
npm run build                            # pastikan aset production dapat dibangun
```
Test memakai SQLite in-memory dan `Storage::fake`, sehingga data dan file asli tidak tersentuh. Aplikasi sendiri memakai MySQL.
Catatan hasil terakhir yang Anda laporkan: 196 test lulus pada akhir Phase 5. Hasil Phase 6 belum ada sampai Anda menjalankannya; isi tabel di bagian akhir.

## Matriks kriteria penerimaan (spesifikasi bagian 12)
| Kriteria | Kelas test |
|---|---|
| Login benar/salah, nonaktif, belum login, role salah | AuthenticationTest, RoleAccessTest, RouteProtectionTest |
| Dosen hanya mata kuliah miliknya; tugas draf tersembunyi | CoursePagesTest, AssignmentLecturerTest, AssignmentStudentTest, AssignmentPolicyTest |
| Upload valid, terlalu besar, format salah, bukan peserta | SubmissionFlowTest, SubmissionFileInspectorTest |
| Waktu server, terlambat, file orang lain, pengumpulan ulang | SubmissionFlowTest, SubmissionAccessTest |
| Penilaian, rentang 0-100, nilai tersembunyi sampai terbit | GradingTest |
| Notifikasi dan anti-duplikat, pengingat | NotificationTest, NotificationRevisionTest, DeadlineReminderTest |
| Validasi form, empty state, halaman error | Seluruh *ManagementTest, ErrorPagesTest, DashboardListsTest |
| Keamanan: header, throttle, CSRF, XSS, otorisasi lintas rute | SecurityHardeningTest, OutputEscapingTest, RouteProtectionTest |
| Pemeriksaan N+1 | QueryCountTest |
| Profil dan ganti password | ProfileTest |

## Skenario uji manual (perlu dijalankan sebelum demo)
Jalankan di desktop (1280 px) dan layar sempit (360 px lewat DevTools > perangkat seluler), serta satu kali di 768 px.

**Admin:** buat fakultas > program studi > akun dosen dan mahasiswa > mata kuliah > daftarkan peserta. Coba nonaktifkan diri sendiri (harus ditolak).
**Dosen:** buat tugas draf > terbitkan > lihat rekap > nilai satu pengumpulan sebagai draf > terbitkan > ubah nilai > periksa riwayat.
**Mahasiswa:** lihat dashboard > buka tugas > unggah PDF > ganti file > coba file palsu (`.exe` diganti nama `.pdf`, harus ditolak) > lihat nilai setelah terbit > buka notifikasi > ganti password.
**Keamanan:** mahasiswa membuka URL admin (403 berbahasa Indonesia); mahasiswa membuka pengumpulan mahasiswa lain (403); `/status` di production (404).
**Mobile:** drawer menu terbuka/tertutup (tombol Menu, ketuk tautan, Esc); header tidak terpotong; tabel dapat digulir; form dan tombol dapat disentuh; badge terbaca.
**Scheduler:** buat tugas dengan deadline sekitar 20 jam lagi, jalankan `php artisan tugashub:send-scheduled-notifications` dua kali; pengingat muncul sekali.

## Hasil pengujian (isi saat menjalankan)
| Tanggal | Perintah | Hasil |
|---|---|---|
|  | php artisan test |  |
|  | npm run build |  |
|  | Skenario manual desktop |  |
|  | Skenario manual 360 px |  |

## Batasan pengujian
Tidak ada uji end-to-end di browser, jadi tampilan mobile dan Task Scheduler hanya dapat diverifikasi manual. Batas upload bergantung pada `php.ini`.
