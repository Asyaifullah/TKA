SITLAKEB TKA
============

**Sistem Informasi Pelaporan dan Monitoring Tenaga Kerja Asing (TKA)**

Aplikasi web untuk pelaporan keberadaan Tenaga Kerja Asing (TKA) oleh perusahaan dan monitoring terpusat oleh Dinas Tenaga Kerja (Disnaker) Kota Bekasi. Dikembangkan sebagai proyek skripsi S1 Sistem Informasi dan meraih penghargaan dari Disnaker Kota Bekasi (Juni 2026).

**Demo:** [sitlakeb-project.vercel.app](https://sitlakeb-project.vercel.app)

![PHP](https://img.shields.io/badge/PHP-777BB4?logo=php&logoColor=white)
![CodeIgniter](https://img.shields.io/badge/CodeIgniter_3-EF4223?logo=codeigniter&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?logo=mysql&logoColor=white)
![Vercel](https://img.shields.io/badge/Vercel-000000?logo=vercel&logoColor=white)
![Supabase](https://img.shields.io/badge/Supabase-3ECF8E?logo=supabase&logoColor=white)

Daftar Isi
----------

- [Latar Belakang](#latar-belakang)
- [Solusi](#solusi)
- [Coba Demo](#coba-demo)
- [Peran Pengguna](#peran-pengguna)
- [Fitur](#fitur)
- [Alur Pengajuan](#alur-pengajuan)
- [Teknologi](#teknologi)
- [Keamanan](#keamanan)
- [Arsitektur dan Catatan Teknis](#arsitektur-dan-catatan-teknis)
- [Tampilan Aplikasi](#tampilan-aplikasi)
- [Database](#database)
- [Struktur Proyek](#struktur-proyek)
- [Menjalankan Secara Lokal](#menjalankan-secara-lokal)
- [Deploy ke Vercel](#deploy-ke-vercel)
- [Dokumen Serah Terima](#dokumen-serah-terima)
- [Batasan Demo](#batasan-demo)
- [Lisensi](#lisensi)
- [Pengembang](#pengembang)
- [Terima Kasih](#terima-kasih)

Latar Belakang
--------------

Berdasarkan wawancara langsung dengan pihak Disnaker Kota Bekasi, pelaporan keberadaan TKA masih dilakukan dengan datang langsung ke dinas. Proses ini menyulitkan perusahaan dan membuat pemantauan data TKA tidak terpusat.

Solusi
------

Sistem ini memungkinkan perusahaan melapor dan mengunggah dokumen secara online, sementara Disnaker memantau dan memproses data TKA dalam satu sistem terpusat, lengkap dengan alur persetujuan berjenjang yang tercatat.

Coba Demo
---------

Buka [sitlakeb-project.vercel.app](https://sitlakeb-project.vercel.app) dan masuk dengan akun demo berikut. Seluruh akun dan data adalah data contoh (dummy). Akun demo ini **hanya untuk demo** dan wajib diganti/dihapus pada instalasi sungguhan.

| Peran            | Email                                                          | Password   |
| ---------------- | -------------------------------------------------------------- | ---------- |
| Kepala Dinas     | [kepaladinas@kadis.com](mailto:kepaladinas@kadis.com)           | Admin@1234 |
| Kepala Seksi     | [kepalaseksi@kasi.com](mailto:kepalaseksi@kasi.com)             | Admin@1234 |
| Kepala Bidang    | [kepalabidang@kabid.com](mailto:kepalabidang@kabid.com)         | Admin@1234 |
| Sekretaris Dinas | [sekretarisdinas@sekdis.com](mailto:sekretarisdinas@sekdis.com) | Admin@1234 |
| Admin Operator   | [admin@operator.com](mailto:admin@operator.com)                 | Admin@1234 |
| Perusahaan       | [ratonik883@afronewz.com](mailto:ratonik883@afronewz.com)       | @Iones2026 |

> Satu akun hanya bisa aktif di satu perangkat. Bila orang lain sedang memakai akun demo yang sama, salah satu dari kalian akan otomatis keluar.


Peran Pengguna
--------------

| Peran                                 | Keterangan                                                                          |
| ------------------------------------- | ----------------------------------------------------------------------------------- |
| Perusahaan                            | Registrasi, mengajukan pelaporan TKA, mengunggah dokumen, memantau status pengajuan |
| Admin Operator                        | Mengelola data operasional dan mengirim notifikasi                                  |
| Approval (Kasi, Kabid, Sekdis, Kadis) | Meninjau dan menyetujui pengajuan secara berjenjang                                 |
| Admin Sistem                          | Mengelola sistem dan pengguna secara keseluruhan                                    |

Fitur
-----

- Registrasi dengan verifikasi email (OTP) dan login pengguna
- Verifikasi dua langkah (OTP email) untuk petugas, dapat diaktifkan per peran
- Lupa password dengan pertanyaan keamanan + kode OTP email
- Pengajuan pelaporan TKA oleh perusahaan
- Unggah dokumen (PDF maksimal 2 MB, gambar JPG/PNG maksimal 200 KB per berkas); isi berkas diperiksa otomatis
- Daftar dan status pengajuan
- Pengelolaan data TKA
- Persetujuan (approval) berjenjang
- Unduh surat keterangan dalam format PDF (siap cetak, di bawah 100 KB) setelah pengajuan selesai; petugas juga bisa mengunduh versi Word
- Dashboard perusahaan: ringkasan pengajuan (total, diproses, selesai, ditolak)
- Dashboard admin: tahapan approval, rata-rata waktu proses, dan tren pengajuan
- Laporan bulanan PDF (F4 landscape) dan ekspor Excel/CSV
- QR code di surat keterangan: siapa pun bisa memindai untuk memeriksa keaslian surat (halaman verifikasi publik)
- Pengingat masa berlaku paspor, KITAS, dan notifikasi TKA (H-60, H-30, H-7, hari-H) lewat aplikasi, email, dan WhatsApp
- Laporan perubahan setelah surat terbit: pindah lokasi kerja, perpanjangan dokumen, dan TKA berhenti/pulang
- Statistik TKA untuk pimpinan (kebangsaan, bidang usaha, lokasi, perusahaan, tren tahunan) dengan cetak PDF
- Notifikasi WhatsApp (opsional, gateway Fonnte) untuk pengajuan selesai, ditolak, dan nomor surat siap
- Log aktivitas (audit) seluruh pengguna, termasuk perubahan data lama → baru
- Profil pengguna
- Chat dengan admin
- Notifikasi, termasuk pengiriman oleh admin atau admin operator
- Pilihan bahasa (Indonesia dan English)

Alur Pengajuan
--------------

1. Perusahaan melakukan registrasi dan login.
2. Perusahaan mengajukan pelaporan TKA dan mengunggah dokumen.
3. Pengajuan ditinjau dan disetujui secara berjenjang oleh pejabat approval (Kasi, Kabid, Sekdis, Kadis).
4. Perusahaan memantau status pengajuan dan menerima notifikasi.
5. Setelah selesai, surat keterangan dapat diunduh dan Disnaker memantau seluruh data TKA secara terpusat.

Teknologi
---------

| Komponen            | Teknologi                                                                          |
| ------------------- | ---------------------------------------------------------------------------------- |
| Bahasa              | PHP 8.4                                                                            |
| Framework           | CodeIgniter 3 (arsitektur MVC)                                                     |
| Database            | MySQL (lokal), TiDB Cloud Starter (demo, kompatibel MySQL)                         |
| Penyimpanan berkas  | Folder `uploads/` (lokal), Supabase Storage dengan bucket privat (demo)          |
| Hosting demo        | Vercel dengan runtime komunitas `vercel-php`, region Singapura                   |
| Metode pengembangan | Waterfall (analisis kebutuhan, perancangan, pengembangan, pengujian, serah terima) |

Keamanan
--------

Diterapkan mengacu OWASP Top 10, OWASP ASVS, OWASP WSTG, ISO/IEC 27001, dan NIST CSF:

- **Akun dan sesi:** password bcrypt, pembatasan percobaan login, satu akun satu perangkat, sesi berakhir saat menganggur 2 jam atau 8 jam sejak login, sesi langsung dicabut bila akun dinonaktifkan, peran diubah, atau password diganti.
- **Hak akses:** peran dicek di server pada setiap halaman, pejabat hanya memproses tahapnya sendiri, perusahaan hanya bisa membuka data dan berkas miliknya.
- **Dokumen TKA:** ekstensi, MIME, dan isi berkas diperiksa (PDF berisi skrip dan gambar berisi kode ditolak, antivirus ClamAV opsional); folder `uploads/` tertutup, berkas hanya dibuka lewat `/berkas/...` dengan cek hak akses.
- **Persetujuan:** perubahan status atomik, catatan wajib saat menolak, data yang sudah SELESAI dikunci.
- **Audit log:** login berhasil/gagal, perubahan data, unggah/unduh berkas, dan setiap persetujuan tercatat.
- **Web dan server:** HTTPS dipaksa, CSP dan header keamanan, CSRF, perlindungan SQL injection dan XSS, endpoint `/health`, skrip backup dan pemeriksaan keamanan.

Checklist lengkap beserta hasil uji: [docs/KEAMANAN_SERVER.md](docs/KEAMANAN_SERVER.md).

Arsitektur dan Catatan Teknis
-----------------------------

Aplikasi berjalan di dua lingkungan dengan kode yang sama. Lingkungan lokal memakai MySQL dan folder `uploads/`. Lingkungan demo di Vercel berjalan sebagai fungsi serverless, sehingga beberapa bagian dipisahkan:

- **Database terpisah.** Vercel tidak menyediakan database, jadi demo memakai TiDB Cloud Starter (kompatibel MySQL) dengan koneksi TLS. Kredensial dibaca dari environment variable, dan tanpa variabel itu aplikasi memakai database lokal.
- **Penyimpanan berkas terpisah.** Filesystem Vercel hanya bisa dibaca, sehingga berkas unggahan dikirim ke bucket privat Supabase Storage lewat library `Supabase_storage`. Di kedua lingkungan, berkas disajikan lewat URL `/berkas/{id}/{nama}` oleh controller `Files`, yang memeriksa status login dan memastikan perusahaan hanya dapat membuka berkas pengajuannya sendiri.
- **Titik masuk serverless.** `api/index.php` meneruskan semua permintaan ke `index.php` CodeIgniter dan menormalkan `SCRIPT_NAME` agar routing URL berjalan benar di Vercel.
- **Perbedaan Windows dan Linux.** Nama file bersifat case-sensitive di Linux, sehingga seluruh nama file controller, model, dan library memakai huruf awal kapital sesuai konvensi CodeIgniter 3.
- **Zona waktu.** Sesi database diatur ke WIB (+07:00) agar waktu pengajuan tampil benar.

Tampilan Aplikasi
-----------------

> Seluruh data pada tampilan di bawah adalah data contoh (dummy). Screenshot diambil dari versi terbaru (Desember 2026).

**Halaman Login**

Perusahaan dan petugas masuk dari halaman yang sama, dengan pilihan bahasa Indonesia dan English. Perusahaan baru bisa mendaftar dari sini.

![Halaman Login](docs/login.jpg)

**Dashboard Perusahaan**

Perusahaan melihat ringkasan pengajuan (total, diproses, selesai, ditolak), membaca panduan sebelum mengunggah data, lalu mengunduh surat keterangan dari daftar pengajuan.

![Dashboard Perusahaan](docs/dashboard-perusahaan.png)

**Dashboard Admin**

Admin memantau tahapan approval (Kasi, Kabid, Sekdis, Kadis), rata-rata waktu proses, tren 6 bulan terakhir, alasan penolakan, dan pengajuan terbaru.

![Dashboard Admin](docs/dashboard-admin.png)

**Seluruh Pengajuan TKA**

Daftar semua pengajuan dengan pencarian, filter status, ekspor Excel, serta tombol surat, nomor surat, detail, edit, dan hapus.

![Seluruh Pengajuan TKA](docs/semua-tka.png)

**Detail Pengajuan**

Tahapan approval, data lengkap TKA, dokumen yang diunggah, dan riwayat approval. Dari panel Aksi Cepat petugas bisa mengunduh surat dalam PDF atau Word.

![Detail Pengajuan](docs/detail-tka.png)

**Surat Keterangan (PDF)**

Surat keterangan dibuat otomatis setelah pengajuan selesai: kop Disnaker, data TKA, foto, dan tanda tangan kepala dinas. Ukurannya sekitar 60 KB, siap dicetak.

<p align="center"><img src="docs/surat-pdf.png" alt="Surat Keterangan PDF" width="520"></p>

**Pengaturan Surat & TTD**

Admin mengisi nama dan NIP kepala dinas serta mengunggah tanda tangan yang dicetak di setiap surat.

![Pengaturan Surat & TTD](docs/pengaturan-ttd.png)

**Log Aktivitas & Audit**

Rekam jejak login, perubahan data, unggah/unduh berkas, dan persetujuan, lengkap dengan pencarian, filter aksi, dan alamat IP.

![Log Aktivitas](docs/log-aktivitas.png)

**Laporan Bulanan**

Pilih periode lalu cetak laporan pengajuan TKA dalam format PDF.

![Laporan Bulanan](docs/laporan.png)

Database
--------

Database terdiri dari 13 tabel:

| Kelompok          | Tabel                                                  |
| ----------------- | ------------------------------------------------------ |
| Pengguna dan sesi | `users`, `ci_sessions`                                 |
| Pengajuan         | `tka`, `berkas`, `surat_template`                      |
| Persetujuan       | `approval_log`, `approval_sla`, `escalation_log`       |
| Komunikasi        | `chat_messages`, `notifications`                       |
| Log dan keamanan  | `admin_logs` (audit), `rate_limits`, `security_attempts` |

Skema lengkap ada di `database.sql`. Database yang sudah berjalan diperbarui dengan file di `database/migrations/` (urut berdasarkan tanggal).

Struktur Proyek
---------------

```
TKA/
├── api/            # Titik masuk untuk Vercel (meneruskan ke index.php)
├── application/    # Controller, model, view, library, dan konfigurasi (CodeIgniter 3)
├── assets/         # CSS, JavaScript, dan gambar
├── database/       # Migrasi skema dan skrip user database hak minimum
├── docs/           # Manual book, checklist keamanan, PDF serah terima, screenshot
├── scripts/        # backup.sh, set-permissions.sh, security-check.sh (server Linux)
├── system/         # Inti framework CodeIgniter
├── uploads/        # Berkas unggahan lokal (tidak ikut repository)
├── database.sql    # Struktur database
├── isrgrootx1.pem  # Sertifikat CA publik untuk koneksi TLS ke database cloud
├── vercel.json     # Konfigurasi deploy Vercel
└── index.php       # Titik masuk aplikasi
```

Menjalankan Secara Lokal
------------------------

Prasyarat: PHP 8.1+ (ekstensi `mysqli`, `gd`, `zip`, `mbstring`, `fileinfo`), MySQL 8 / MariaDB 10.4+, Composer, dan web server lokal (Laragon atau XAMPP).

1. Clone repository ini lalu letakkan di folder web server (`www` pada Laragon, `htdocs` pada XAMPP).
2. Jalankan `composer install`.
3. Salin `.env.example` menjadi `.env`, lalu isi nilainya (database, `ENCRYPTION_KEY`, SMTP). Untuk lokal set `CI_ENV=development`.
4. Buat database (misalnya `experimen_tka`), lalu import `database.sql`.
   Untuk database lama, jalankan semua file di `database/migrations/` secara berurutan. File `2026_12_12_single_session.sql` wajib dijalankan sebelum kode terbaru dipakai.
5. Jalankan Apache dan MySQL, lalu buka proyek di browser.
6. (Opsional) Jadwalkan pemeriksa SLA: `php index.php cron run` setiap 15–60 menit.

Panduan lengkap instalasi, penggunaan per peran, keamanan, dan serah terima ada di [docs/MANUAL_BOOK.md](docs/MANUAL_BOOK.md).

Deploy ke Vercel
----------------

1. Buat database MySQL-compatible di TiDB Cloud Starter, lalu import `database.sql`.
2. Buat project Supabase dan satu bucket **privat** bernama `berkas`.
3. Impor repository ke Vercel (Framework Preset: Other).
4. Tambahkan environment variable berikut di Settings, Environment Variables (daftar lengkap ada di `.env.example`):
   | Variabel            | Keterangan                                       |
   | ------------------- | ------------------------------------------------ |
   | `CI_ENV`          | `production`                                     |
   | `APP_URL`         | Alamat aplikasi, misalnya `https://domain-anda/` |
   | `ENCRYPTION_KEY`  | Kunci acak 64 karakter heksadesimal              |
   | `DB_HOST`         | Host database                                    |
   | `DB_PORT`         | Port database (4000 untuk TiDB)                  |
   | `DB_USER`         | Username database                                |
   | `DB_PASS`         | Password database                                |
   | `DB_NAME`         | Nama database                                    |
   | `SMTP_USER`       | Email pengirim OTP                               |
   | `SMTP_PASS`       | App Password email pengirim                      |
   | `SUPABASE_URL`    | URL project Supabase                             |
   | `SUPABASE_KEY`    | Secret key Supabase (hanya di server)            |
   | `SUPABASE_BUCKET` | Nama bucket (`berkas`)                           |
5. Deploy. Region fungsi diatur ke Singapura (`sin1`) di `vercel.json` agar dekat dengan database.

Kredensial tidak disimpan di repository. Koneksi TLS ke database memakai sertifikat CA publik `isrgrootx1.pem`.

Sebelum deploy versi terbaru, jalankan `database/migrations/tidb_2026_12_11-12.sql` di TiDB Cloud → SQL Editor. File migrasi MySQL lain memakai stored procedure yang tidak didukung TiDB.

Dokumen Serah Terima
--------------------

| Dokumen | Format |
| ------- | ------ |
| Manual Book (panduan pengguna & teknis) | [PDF](docs/serah-terima/Manual_Book_SITLAKEB_TKA.pdf) · [Markdown](docs/MANUAL_BOOK.md) |
| Checklist Keamanan & Hasil Uji | [PDF](docs/serah-terima/Checklist_Keamanan_SITLAKEB_TKA.pdf) · [Markdown](docs/KEAMANAN_SERVER.md) |
| Berita Acara Serah Terima (isian) | [PDF](docs/serah-terima/Berita_Acara_Serah_Terima_SITLAKEB_TKA.pdf) |

Batasan Demo
------------

- Demo ini untuk menunjukkan alur aplikasi, bukan untuk produksi. Sistem dengan data sungguhan sebaiknya berjalan di hosting PHP konvensional dengan database dan penyimpanan yang dikelola sendiri.
- Project Supabase paket gratis dapat tidur setelah sekitar seminggu tanpa aktivitas, sehingga unggahan gagal sampai project diaktifkan kembali.
- Vercel membatasi ukuran satu permintaan (sekitar 4,5 MB), sehingga total berkas dalam satu pengajuan harus kecil.
- Akses pertama setelah lama tidak dipakai bisa lebih lambat karena cold start serverless.
- Satu akun hanya aktif di satu perangkat, sehingga akun demo yang dipakai bersamaan akan saling mengeluarkan.
- Antivirus ClamAV dan cron SLA tidak tersedia di Vercel.
- Seluruh data pada repository dan demo ini adalah data contoh (dummy).

Lisensi
-------

Dirilis di bawah lisensi MIT. Lihat berkas `license.txt` untuk detailnya.

Pengembang
----------

**Agun Syaifullah**
S1 Sistem Informasi, Universitas Bina Sarana Informatika
GitHub: [@Asyaifullah](https://github.com/Asyaifullah)

Terima Kasih
------------

Terima kasih kepada orang-orang yang mendukung saya selama membangun aplikasi ini:

- **Farid Ivan Rizqy**
- **Zahrisa Alifia Syahra**
