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

Pemantauan tidak berhenti saat surat terbit. Keaslian surat bisa diperiksa siapa pun lewat QR code, perusahaan diingatkan sebelum KITAS atau notifikasi habis, perubahan seperti pindah lokasi atau TKA pulang dilaporkan lewat aplikasi, dan pimpinan melihat statistik TKA di Kota Bekasi tanpa harus meminta rekap manual.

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
| Perusahaan                            | Registrasi, mengajukan pelaporan TKA, mengunggah dokumen, memantau status, melapor perubahan setelah surat terbit |
| Admin Operator                        | Mengisi nomor surat, mengirim notifikasi, membalas chat, melihat statistik           |
| Approval (Kasi, Kabid, Sekdis, Kadis) | Meninjau dan menyetujui pengajuan secara berjenjang, melihat statistik TKA           |
| Admin Sistem                          | Mengelola sistem, pengguna, laporan, statistik, dan log aktivitas                   |
| Publik                                | Memeriksa keaslian surat dengan memindai QR code (tanpa login)                       |

Fitur
-----

**Akun dan keamanan**
- Registrasi dengan verifikasi email (OTP), login, dan lupa password (pertanyaan keamanan + OTP email)
- Verifikasi dua langkah (OTP email) untuk petugas, dapat diaktifkan per peran
- Satu akun satu perangkat; sesi dicabut otomatis bila akun dinonaktifkan, peran diubah, atau password diganti

**Pengajuan dan persetujuan**
- Pengajuan pelaporan TKA oleh perusahaan, dengan unggah dokumen (PDF maks. 2 MB, JPG/PNG maks. 200 KB); isi berkas diperiksa otomatis
- Persetujuan berjenjang Kasi → Kabid → Sekdis → Kadis, dengan batas waktu (SLA), pengingat, dan eskalasi
- Revisi setelah ditolak: perusahaan memperbaiki data/dokumen lalu mengajukan ulang
- Surat keterangan PDF siap cetak (di bawah 100 KB) dengan tanda tangan Kepala Dinas; petugas juga bisa mengunduh versi Word

**Setelah surat terbit**
- **QR verifikasi** di setiap surat: dipindai dengan kamera HP untuk memastikan surat asli, dan menampilkan "tidak berlaku lagi" bila TKA sudah berhenti
- **Pengingat masa berlaku** paspor, KITAS, dan notifikasi TKA pada H-60, H-30, H-7, dan hari-H, lewat aplikasi, email, dan WhatsApp
- **Laporan perubahan**: pindah lokasi kerja/alamat, perpanjangan dokumen, dan TKA berhenti/pulang, lengkap dengan riwayat data lama → baru

**Monitoring dan pelaporan**
- Dashboard per peran: ringkasan pengajuan, tahapan approval, rata-rata waktu proses, tren, dan dokumen yang akan habis masa berlakunya
- **Statistik TKA** untuk pimpinan: kebangsaan, bidang usaha, lokasi, jabatan, perusahaan, dan tren per tahun, dengan cetak PDF
- Laporan bulanan PDF (F4 landscape) dan ekspor Excel/CSV
- Log aktivitas (audit) seluruh pengguna, termasuk perubahan data lama → baru

**Komunikasi**
- Notifikasi di aplikasi, termasuk pengumuman dari admin atau admin operator
- Notifikasi WhatsApp (opsional, gateway Fonnte) untuk pengajuan selesai, ditolak, nomor surat siap, dan pengingat masa berlaku
- Chat perusahaan dengan petugas
- Pilihan bahasa (Indonesia dan English)

Alur Pengajuan
--------------

1. Perusahaan melakukan registrasi dan login.
2. Perusahaan mengajukan pelaporan TKA dan mengunggah dokumen.
3. Pengajuan ditinjau dan disetujui secara berjenjang oleh pejabat approval (Kasi, Kabid, Sekdis, Kadis).
4. Perusahaan memantau status pengajuan dan menerima notifikasi.
5. Setelah selesai dan nomor surat diisi petugas, surat keterangan ber-QR dapat diunduh.
6. Selama TKA bekerja, sistem mengingatkan sebelum dokumen habis, dan perusahaan melapor bila TKA pindah lokasi, memperpanjang dokumen, atau berhenti.
7. Disnaker memantau seluruh data TKA secara terpusat lewat dashboard, statistik, dan laporan.

Teknologi
---------

| Komponen            | Teknologi                                                                          |
| ------------------- | ---------------------------------------------------------------------------------- |
| Bahasa              | PHP 8.4                                                                            |
| Framework           | CodeIgniter 3 (arsitektur MVC)                                                     |
| Database            | MySQL (lokal), TiDB Cloud Starter (demo, kompatibel MySQL)                         |
| Penyimpanan berkas  | Folder `uploads/` (lokal), Supabase Storage dengan bucket privat (demo)          |
| Hosting demo        | Vercel dengan runtime komunitas `vercel-php`, region Singapura                   |
| Dokumen dan ekspor  | Dompdf (PDF), PHPWord (Word), PhpSpreadsheet (Excel), chillerlan/php-qrcode (QR)    |
| Grafik              | Chart.js                                                                           |
| Email dan WhatsApp  | SMTP (Gmail App Password), gateway WhatsApp Fonnte (opsional)                      |
| Tugas terjadwal     | Cron server (`php index.php cron run`) atau Vercel Cron (`/tugas/harian`)          |
| Metode pengembangan | Waterfall (analisis kebutuhan, perancangan, pengembangan, pengujian, serah terima) |

Keamanan
--------

Diterapkan mengacu OWASP Top 10, OWASP ASVS, OWASP WSTG, ISO/IEC 27001, dan NIST CSF:

- **Akun dan sesi:** password bcrypt, pembatasan percobaan login, satu akun satu perangkat, sesi berakhir saat menganggur 2 jam atau 8 jam sejak login, sesi langsung dicabut bila akun dinonaktifkan, peran diubah, atau password diganti.
- **Hak akses:** peran dicek di server pada setiap halaman, pejabat hanya memproses tahapnya sendiri, perusahaan hanya bisa membuka data dan berkas miliknya.
- **Dokumen TKA:** ekstensi, MIME, dan isi berkas diperiksa (PDF berisi skrip dan gambar berisi kode ditolak, antivirus ClamAV opsional); folder `uploads/` tertutup, berkas hanya dibuka lewat `/berkas/...` dengan cek hak akses.
- **Persetujuan:** perubahan status atomik, catatan wajib saat menolak, data yang sudah SELESAI dikunci.
- **Audit log:** login berhasil/gagal, perubahan data, unggah/unduh berkas, setiap persetujuan, laporan perubahan TKA, dan cetak statistik tercatat.
- **Verifikasi surat:** kode QR acak 128-bit (tidak bisa ditebak dari ID), halaman verifikasi tidak diindeks mesin pencari, percobaan kode salah dibatasi per IP, dan nomor paspor tidak ditampilkan.
- **Tugas terjadwal:** `/cron/run` hanya bisa dari command line; `/tugas/harian` untuk Vercel Cron hanya merespons token `CRON_SECRET` yang benar.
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
- **Fitur menunggu migrasi.** Fitur yang membutuhkan kolom atau tabel baru (QR, pengingat, laporan perubahan) dicek dengan `fitur_aktif()` dan otomatis disembunyikan sampai migrasinya dijalankan, sehingga kode baru tidak memicu error 500 di database lama.
- **Tugas terjadwal di dua lingkungan.** Server biasa menjalankan `php index.php cron run` (SLA + pengingat). Vercel tidak punya command line, sehingga `vercel.json` memanggil `/tugas/harian` sekali sehari untuk pengingat masa berlaku.
- **Pengingat tidak dobel.** Setiap tahap pengingat (H-60, H-30, H-7, hari-H) dicatat di `pengingat_log` dengan kunci unik, sehingga cron yang berjalan berulang tidak mengirim pesan yang sama dua kali.

Tampilan Aplikasi
-----------------

> Seluruh data pada tampilan di bawah adalah data contoh (dummy). Screenshot diambil dari versi terbaru (Desember 2026).

**Halaman Login**

Perusahaan dan petugas masuk dari halaman yang sama, dengan pilihan bahasa Indonesia dan English. Perusahaan baru bisa mendaftar dari sini.

![Halaman Login](docs/login.jpg)

**Dashboard Perusahaan**

Perusahaan melihat ringkasan pengajuan (total, diproses, selesai, ditolak), daftar dokumen TKA yang akan habis masa berlakunya dalam 60 hari, lalu mengunduh surat keterangan dari daftar pengajuan.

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

**Verifikasi Keaslian Surat (QR)**

Setiap surat memuat QR code. Saat dipindai, halaman publik ini menampilkan data surat dari sistem sehingga surat palsu atau yang sudah diubah mudah dikenali. Bila TKA sudah berhenti, statusnya berubah menjadi "Surat Tidak Berlaku Lagi".

<p align="center"><img src="docs/verifikasi-surat.png" alt="Verifikasi keaslian surat" width="560"></p>

**Laporan Perubahan TKA**

Setelah surat terbit, perusahaan melapor bila TKA pindah lokasi kerja, memperpanjang paspor/KITAS/notifikasi, atau berhenti bekerja. Hanya isian yang berubah yang disimpan, dan laporan diteruskan ke admin dan operator.

![Laporan Perubahan TKA](docs/lapor-perubahan.png)

Riwayat perubahan tampil di detail TKA dengan data lama dicoret dan data baru di sebelahnya.

![Riwayat Perubahan](docs/riwayat-perubahan.png)

**Statistik TKA**

Untuk pimpinan dan petugas: jumlah TKA tercatat, yang masih bekerja dan sudah berhenti, sebaran per kebangsaan, bidang usaha, lokasi, jabatan, perusahaan, serta tren per tahun. Bisa difilter per tahun dan dicetak ke PDF.

![Statistik TKA](docs/statistik.png)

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

Database terdiri dari 15 tabel:

| Kelompok          | Tabel                                                  |
| ----------------- | ------------------------------------------------------ |
| Pengguna dan sesi | `users`, `ci_sessions`                                 |
| Pengajuan         | `tka`, `berkas`, `surat_template`                      |
| Setelah surat terbit | `tka_mutasi` (laporan perubahan), `pengingat_log` (pengingat terkirim) |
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
   Untuk database lama, jalankan semua file di `database/migrations/` secara berurutan. File `2026_12_12_single_session.sql` wajib dijalankan sebelum kode terbaru dipakai; `2026_12_14_verifikasi_pengingat_siklus.sql` mengaktifkan QR, pengingat, dan laporan perubahan.
5. Jalankan Apache dan MySQL, lalu buka proyek di browser.
6. (Opsional) Jadwalkan `php index.php cron run` setiap 15–60 menit untuk pengingat SLA dan pengingat masa berlaku dokumen.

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
   | `CRON_SECRET`     | Token acak minimal 16 karakter untuk Vercel Cron |
   | `WA_TOKEN`        | (Opsional) token WhatsApp Fonnte                  |
5. Deploy. Region fungsi diatur ke Singapura (`sin1`) di `vercel.json` agar dekat dengan database.

Kredensial tidak disimpan di repository. Koneksi TLS ke database memakai sertifikat CA publik `isrgrootx1.pem`.

Sebelum deploy versi terbaru, jalankan `database/migrations/tidb_2026_12_11-12.sql` lalu `tidb_2026_12_14.sql` di TiDB Cloud → SQL Editor. File migrasi MySQL lain memakai stored procedure yang tidak didukung TiDB.

`vercel.json` menjadwalkan `/tugas/harian` setiap hari pukul 08.00 WIB untuk mengirim pengingat masa berlaku. Dependensi Composer dikunci di `composer.lock`; bila build gagal karena cache, lakukan Redeploy tanpa "Use existing Build Cache".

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
- Antivirus ClamAV tidak tersedia di Vercel. Vercel Cron hanya menjalankan pengingat masa berlaku sekali sehari; pengingat dan eskalasi SLA per tahap hanya berjalan di server dengan cron.
- Email dan WhatsApp hanya terkirim bila `SMTP_*` dan `WA_TOKEN` diisi.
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
