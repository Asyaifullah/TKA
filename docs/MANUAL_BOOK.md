# MANUAL BOOK — SITLAKEB TKA

**Sistem Informasi Pelaporan dan Monitoring Tenaga Kerja Asing (TKA)**
Dinas Tenaga Kerja Kota Bekasi

| Keterangan     | Isi                                          |
| -------------- | -------------------------------------------- |
| Versi dokumen  | 2.0 (pasca audit keamanan)                   |
| Tanggal        | 10 Desember 2026                             |
| Teknologi      | PHP 8 + CodeIgniter 3, MySQL/TiDB            |
| Untuk pembaca  | Pengguna awam, petugas dinas, dan tim teknis |

---

## Cara Membaca Dokumen Ini

Dokumen ini dibagi menjadi tiga bagian. Anda tidak perlu membaca semuanya; cukup bagian yang sesuai peran Anda.

| Bagian                                           | Untuk siapa                                                  |
| ------------------------------------------------ | ------------------------------------------------------------ |
| **Bagian A — Mengenal Aplikasi** (Bab 1–3)       | Semua orang                                                  |
| **Bagian B — Panduan Pengguna** (Bab 4–8)        | Perusahaan, Operator, Admin, Kasi, Kabid, Sekdis, Kadis      |
| **Bagian C — Panduan Teknis** (Bab 9–17)         | Programmer, pengelola server, tim IT yang menerima serah terima |

Kotak berlabel **💡 Istilah** menjelaskan kata teknis dengan bahasa sehari-hari.

---

## Daftar Isi

**Bagian A — Mengenal Aplikasi**
1. [Apa itu SITLAKEB TKA?](#1-apa-itu-sitlakeb-tka)
2. [Siapa saja penggunanya?](#2-siapa-saja-penggunanya)
3. [Alur pengajuan dari awal sampai selesai](#3-alur-pengajuan-dari-awal-sampai-selesai)

**Bagian B — Panduan Pengguna**
4. [Hal umum: masuk, keluar, lupa password, ganti bahasa](#4-hal-umum-masuk-keluar-lupa-password-ganti-bahasa)
5. [Panduan Perusahaan](#5-panduan-perusahaan)
6. [Panduan Pejabat Persetujuan (Kasi, Kabid, Sekdis, Kadis)](#6-panduan-pejabat-persetujuan-kasi-kabid-sekdis-kadis)
7. [Panduan Operator](#7-panduan-operator)
8. [Panduan Admin](#8-panduan-admin)

**Bagian C — Panduan Teknis**
9. [Arsitektur dan struktur folder](#9-arsitektur-dan-struktur-folder)
10. [Instalasi di komputer lokal](#10-instalasi-di-komputer-lokal)
11. [Instalasi di server produksi](#11-instalasi-di-server-produksi)
12. [Daftar pengaturan (.env)](#12-daftar-pengaturan-env)
13. [Database dan migrasi](#13-database-dan-migrasi)
14. [Tugas terjadwal (Cron SLA)](#14-tugas-terjadwal-cron-sla)
15. [Keamanan — apa yang sudah diterapkan](#15-keamanan--apa-yang-sudah-diterapkan)
16. [Pedoman pengembangan (untuk programmer berikutnya)](#16-pedoman-pengembangan-untuk-programmer-berikutnya)
17. [Pemeliharaan, backup, dan pemulihan](#17-pemeliharaan-backup-dan-pemulihan)
18. [Pemecahan masalah (Troubleshooting)](#18-pemecahan-masalah-troubleshooting)
19. [Daftar periksa serah terima](#19-daftar-periksa-serah-terima)
20. [Glosarium](#20-glosarium)

---

# BAGIAN A — MENGENAL APLIKASI

## 1. Apa itu SITLAKEB TKA?

SITLAKEB TKA adalah situs web tempat **perusahaan di Kota Bekasi melaporkan Tenaga Kerja Asing (TKA)** yang mereka pekerjakan, tanpa harus datang ke kantor Dinas Tenaga Kerja (Disnaker).

Perusahaan cukup:
1. Membuat akun,
2. Mengunggah dokumen TKA (paspor, RPTKA, notifikasi, dan lain-lain),
3. Mengisi data diri TKA,
4. Menunggu persetujuan berjenjang dari pejabat Disnaker,
5. Mengunduh **Surat Keterangan** yang sudah ditandatangani.

Bagi Disnaker, semua data TKA tersimpan di satu tempat, setiap keputusan tercatat (siapa, kapan, catatan apa), dan ada pengingat otomatis bila pengajuan terlalu lama tidak diproses.

> ⚠️ **Penting:** Aplikasi ini menyimpan **data pribadi** (paspor, KTP, foto, tanggal lahir). Data ini dilindungi undang-undang (UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi). Jangan pernah membagikan akun, mengunduh dokumen ke komputer umum, atau mengirim berkas lewat aplikasi lain tanpa izin.

## 2. Siapa saja penggunanya?

| Peran          | Siapa orangnya                         | Tugas utama di aplikasi                                                         |
| -------------- | -------------------------------------- | ------------------------------------------------------------------------------- |
| **Perusahaan** | Staf HR / perwakilan perusahaan        | Mendaftar, mengunggah dokumen TKA, memantau status, mengunduh surat              |
| **Kasi**       | Kepala Seksi                           | Memeriksa pengajuan tahap 1, menyetujui atau menolak                             |
| **Kabid**      | Kepala Bidang                          | Persetujuan tahap 2                                                              |
| **Sekdis**     | Sekretaris Dinas                       | Persetujuan tahap 3                                                              |
| **Kadis**      | Kepala Dinas                           | Persetujuan tahap 4 (terakhir)                                                   |
| **Operator**   | Staf administrasi Disnaker             | Mengisi nomor surat, membantu perusahaan lewat chat, mengirim pengumuman         |
| **Admin**      | Pengelola sistem di Disnaker           | Mengelola akun, tanda tangan Kadis, SLA, laporan, ekspor data, catatan aktivitas |

Setiap orang **hanya bisa melihat menu dan data sesuai perannya**. Contoh: perusahaan A tidak bisa melihat data TKA milik perusahaan B, dan perusahaan tidak bisa membuka halaman admin.

## 3. Alur pengajuan dari awal sampai selesai

```
 Perusahaan                Pejabat Disnaker (berjenjang)                    Operator / Admin
 ──────────                ─────────────────────────────                    ────────────────
 1. Unggah dokumen
 2. Isi data detail  ──►  [MENUNGGU KASI]   ─setuju─►  [MENUNGGU KABID]
                                │                           │ setuju
                              tolak                         ▼
                                │                    [MENUNGGU SEKDIS]
                                ▼                           │ setuju
                           [DITOLAK] ◄──── tolak ────       ▼
                                │                    [MENUNGGU KADIS]
 3. Perbaiki & ajukan ◄─────────┘                           │ setuju
    ulang                                                   ▼
                                                       [SELESAI] ──►  4. Isi nomor surat
 5. Unduh surat (Word) ◄──────────────────────────────────────────────────────┘
```

**Arti setiap status:**

| Status            | Artinya                                                                      |
| ----------------- | ---------------------------------------------------------------------------- |
| `DRAFT`           | Dokumen sudah diunggah tetapi data detail belum lengkap. Belum diproses.      |
| `MENUNGGU_KASI`   | Sedang diperiksa Kepala Seksi                                                 |
| `MENUNGGU_KABID`  | Sedang diperiksa Kepala Bidang                                                |
| `MENUNGGU_SEKDIS` | Sedang diperiksa Sekretaris Dinas                                             |
| `MENUNGGU_KADIS`  | Sedang diperiksa Kepala Dinas                                                 |
| `SELESAI`         | Disetujui seluruh pejabat. Surat dapat diunduh setelah nomor surat diisi.     |
| `DITOLAK`         | Ditolak salah satu pejabat. Lihat catatan penolakan, perbaiki, ajukan ulang.  |

**SLA (batas waktu layanan):** Setiap tahap punya batas waktu (bawaan 24 jam). Bila mendekati batas, pejabat mendapat pengingat; bila terlewat, pengajuan ditandai *terlambat* dan diteruskan (eskalasi) ke Admin. Batas waktu diatur Admin di menu **SLA**.

---

# BAGIAN B — PANDUAN PENGGUNA

## 4. Hal umum: masuk, keluar, lupa password, ganti bahasa

### 4.1 Masuk (Login)
1. Buka alamat aplikasi di browser (Chrome, Edge, atau Firefox versi terbaru). Halaman pertama adalah **Beranda** yang berisi profil layanan, alur, persyaratan dokumen, FAQ, dan kontak. Klik **Masuk** di kanan atas (di ponsel: tombol menu ☰).
2. Isi **Email** dan **Password**, lalu klik **Masuk**.
3. Anda otomatis dibawa ke halaman utama (Dashboard) sesuai peran.

> 🔒 Jika salah password **5 kali dalam 15 menit**, akun dikunci sementara selama 15 menit. Ini untuk mencegah orang lain menebak password Anda. Tunggu 15 menit lalu coba lagi.
>
> Pesan kesalahan sengaja dibuat umum ("Email atau password salah") agar orang lain tidak bisa mengetahui email mana yang terdaftar.

### 4.2 Keluar (Logout)
Klik **Keluar / Logout** di menu samping. Selalu keluar bila memakai komputer bersama. Sesi juga berakhir otomatis setelah **2 jam** tidak aktif.

### 4.3 Lupa password
1. Di halaman login klik **Lupa Password**.
2. Masukkan email akun Anda.
3. Jawab **pertanyaan keamanan** yang dulu Anda pilih saat mendaftar (huruf besar/kecil dan spasi di awal/akhir tidak berpengaruh).
4. Buat password baru dalam **10 menit**.

> Pegawai Disnaker (Kasi, Kabid, dsb.) yang lupa password: minta **Admin** melakukan *Reset Password*. Admin akan memberikan password sementara yang harus segera Anda ganti.

### 4.4 Aturan password
Password harus **8–72 karakter** dan berisi **huruf besar, huruf kecil, dan angka**. Contoh pola yang baik: `Bekasi2026!Aman` (jangan pakai contoh ini persis).

### 4.5 Ganti bahasa
Klik pilihan **ID / EN** di bagian atas untuk beralih Bahasa Indonesia ↔ English.

## 5. Panduan Perusahaan

### 5.1 Mendaftar akun
1. Di halaman login klik **Daftar**.
2. Isi nama, email aktif, nama perusahaan, alamat, nomor HP, password, serta pertanyaan & jawaban keamanan (ingat jawabannya!).
3. Klik **Daftar**. Kode **OTP 6 digit** dikirim ke email Anda.
4. Masukkan kode OTP dalam **3 menit**. Salah 5 kali → minta kode baru dengan **Kirim Ulang** (maksimal 3 kali per 10 menit).
5. Akun aktif; silakan login.

### 5.2 Mengajukan laporan TKA baru
1. Menu **Data TKA** → **Upload TKA Baru**.
2. Isi **Nama TKA** dan unggah dokumen:

| Dokumen                 | Format    | Wajib?   |
| ----------------------- | --------- | -------- |
| Surat Permohonan        | PDF       | Wajib    |
| Paspor                  | PDF       | Wajib    |
| RPTKA                   | PDF       | Wajib    |
| Notifikasi              | PDF       | Wajib    |
| Bukti Bayar DKP-TKA     | PDF       | Wajib    |
| Surat Kuasa             | PDF       | Wajib    |
| Surat Wajib Lapor       | PDF       | Wajib    |
| KITAS                   | PDF       | Opsional |
| KTP penanggung jawab    | JPG / PNG | Wajib    |
| Pas foto TKA            | JPG / PNG | Wajib    |

   Ukuran maksimal **2 MB per berkas PDF** dan **200 KB per gambar** (foto dan KTP). Berkas yang isinya tidak sesuai jenisnya (misalnya file lain yang diganti namanya menjadi `.pdf`) akan ditolak.
3. Klik **Upload**. Anda diarahkan ke formulir **Data Detail TKA**.
4. Isi data detail (nomor paspor, KITAS, kebangsaan, jabatan, tempat & tanggal lahir, jenis kelamin, jenis notifikasi, status DKP, bidang usaha, dll.). Kolom bertanda `*` wajib.
5. Klik **Simpan & Ajukan**. Status berubah menjadi **MENUNGGU_KASI**.

### 5.3 Memantau status
- Menu **Data TKA** menampilkan semua pengajuan beserta status dan progres (%).
- Klik **Detail** untuk melihat data, dokumen, riwayat persetujuan, dan sisa waktu SLA.
- Ikon 🔔 menampilkan notifikasi setiap kali status berubah.

### 5.4 Jika pengajuan ditolak
1. Buka detail pengajuan dan baca **catatan penolakan**.
2. Klik **Perbaiki**. Status kembali menjadi DRAFT sementara.
3. Ganti dokumen yang salah dan/atau perbaiki data, lalu **Simpan**. Pengajuan dikirim ulang ke Kasi.

### 5.5 Mengunduh surat
Setelah status **SELESAI** dan Operator/Admin mengisi **nomor surat**, tombol **Unduh Surat (Word)** muncul di detail pengajuan.

### 5.6 Menghapus pengajuan
Hanya pengajuan berstatus **DRAFT** (belum diajukan) yang bisa dihapus. Pengajuan yang sedang diproses, ditolak, atau selesai tidak bisa dihapus; pengajuan yang ditolak cukup diperbaiki (5.4).

### 5.7 Chat dengan Disnaker
Menu **Chat** untuk bertanya ke petugas. Pesan Anda dapat dibaca Admin dan Operator; balasan dari keduanya muncul di satu percakapan.

### 5.8 Profil
Menu **Profil** untuk mengubah data perusahaan dan mengganti password (wajib memasukkan password lama).

## 6. Panduan Pejabat Persetujuan (Kasi, Kabid, Sekdis, Kadis)

Keempat peran memakai tampilan yang sama; yang berbeda hanya **tahap** yang menjadi tanggung jawabnya.

| Peran  | Memproses status  | Jika setuju, diteruskan ke |
| ------ | ----------------- | -------------------------- |
| Kasi   | MENUNGGU_KASI     | Kabid                      |
| Kabid  | MENUNGGU_KABID    | Sekdis                     |
| Sekdis | MENUNGGU_SEKDIS   | Kadis                      |
| Kadis  | MENUNGGU_KADIS    | SELESAI                    |

### 6.1 Langkah memproses
1. Menu **Daftar Pengajuan** menampilkan antrean yang menunggu Anda (beserta sisa waktu SLA).
2. Klik **Detail**. Periksa data dan buka setiap dokumen.
3. Pilih:
   - **Setujui** → pengajuan otomatis naik ke pejabat berikutnya dan perusahaan diberi notifikasi.
   - **Tolak** → **wajib** menulis catatan alasan yang jelas (misalnya "Paspor buram, mohon unggah ulang halaman identitas").
4. Setiap keputusan tercatat permanen di **Riwayat** (siapa, kapan, catatan).

> Pengajuan yang sudah diproses orang lain tidak bisa diproses dua kali; sistem menolak klik ganda atau dua tab sekaligus.

### 6.2 Dashboard
Menampilkan jumlah antrean, yang mendekati batas waktu, yang terlambat, dan grafik 6 bulan terakhir.

## 7. Panduan Operator

| Menu                  | Fungsi                                                                 |
| --------------------- | ---------------------------------------------------------------------- |
| Dashboard             | Ringkasan pengajuan                                                    |
| Semua TKA             | Melihat seluruh pengajuan (hanya baca) dan dokumennya                  |
| Edit Nomor Surat      | Mengisi **Nomor Surat Keluar** dan **Nomor Surat Permohonan** untuk pengajuan **SELESAI** |
| Unduh Surat           | Mengunduh surat Word yang sudah lengkap                                |
| Kirim Notifikasi      | Mengirim pengumuman ke satu atau semua perusahaan                      |
| Chat                  | Membalas pertanyaan perusahaan                                         |

Setelah nomor surat diisi, perusahaan otomatis diberi notifikasi bahwa surat siap diunduh.

## 8. Panduan Admin

### 8.1 Kelola akun
- **Kelola Perusahaan**: lihat detail, ubah data, aktif/nonaktifkan, **Reset Password**, hapus akun.
- **Kelola Petugas**: tambah akun Operator/Kasi/Kabid/Sekdis/Kadis/Admin, ubah, aktif/nonaktifkan, reset password, hapus.

> **Reset Password** membuat password sementara acak yang **ditampilkan sekali saja** di layar. Sampaikan secara langsung/pribadi kepada pemilik akun dan minta segera diganti. Jangan kirim lewat grup chat.
>
> **Menghapus perusahaan** ikut menghapus seluruh data TKA dan dokumennya secara permanen. Sebaiknya **nonaktifkan** saja bila ragu.

### 8.2 Data TKA
- **Semua TKA**: cari, lihat detail, ubah data detail, isi nomor surat, hapus pengajuan.
- **Ekspor**: unduh data ke **CSV** atau **Excel** (TKA dan perusahaan). File ekspor berisi data pribadi — simpan di tempat aman dan hapus bila tidak diperlukan.
- **Laporan**: rekap bulanan/tahunan.

### 8.3 Tanda tangan & surat
Menu **Upload TTD**: unggah gambar tanda tangan Kepala Dinas (PNG/JPG, maks. 1 MB) dan isi nama serta NIP Kepala Dinas. Keduanya dipakai otomatis pada surat Word.

### 8.4 SLA
Menu **SLA**: atur batas waktu (jam) dan waktu pengingat untuk setiap level persetujuan.

### 8.5 Notifikasi & chat
Sama seperti Operator (Bab 7).

### 8.6 Isi halaman Beranda
Alamat, telepon, email, jam layanan, dan tautan peta di halaman Beranda diatur di file `application/config/site.php` (minta tim IT mengubahnya). Kolom yang dikosongkan tidak ditampilkan. Teks Beranda ada di `application/language/{indonesian,english}/home_lang.php`. Alamat dan email yang sama juga dipakai di footer halaman dalam aplikasi.

### 8.7 Log aktivitas
Menu **Logs** mencatat tindakan penting admin (reset password, hapus akun, ubah nomor surat, unggah TTD, dll.). Gunakan untuk audit.

---

# BAGIAN C — PANDUAN TEKNIS

## 9. Arsitektur dan struktur folder

```
Browser ──HTTPS──► Apache/Nginx (atau Vercel) ──► index.php (CodeIgniter 3)
                                                   │
                       ┌───────────────────────────┼───────────────────────────┐
                       ▼                           ▼                           ▼
                 Controllers                    Models                    Libraries
        (Auth, User, Admin, Approval,   (Tka, Berkas, User,       (Surat_service, Word/Excel/Pdf
         Operator, Chat, Files, Cron)    Approval_log, Chat, ...)   generator, Rate_limit,
                       │                           │                 Supabase_storage)
                       ▼                           ▼
                    Views (HTML)             MySQL / TiDB ◄──── Cron (php index.php cron run)
                                                   
   Berkas unggahan: folder uploads/ (server sendiri)  ATAU  Supabase Storage bucket privat (Vercel)
```

```
tkaremake/
├── .env.example          # Contoh pengaturan — salin menjadi .env
├── .htaccess             # Aturan Apache: blokir folder sensitif, header keamanan
├── index.php             # Pintu masuk aplikasi (memuat .env, menentukan ENVIRONMENT)
├── api/index.php         # Pintu masuk khusus Vercel
├── vercel.json           # Konfigurasi deploy Vercel
├── composer.json         # Dependensi: PhpWord, PhpSpreadsheet, Dompdf
├── database.sql          # Skema lengkap database (instalasi baru)
├── database/migrations/  # Perubahan skema untuk database yang sudah berjalan
├── docs/                 # Dokumentasi (termasuk file ini)
├── uploads/              # Berkas unggahan (TIDAK di-commit; diakses lewat controller Files)
├── vendor/               # Hasil composer install (TIDAK di-commit)
└── application/
    ├── config/           # config.php, database.php, routes.php, constants.php, env_loader.php
    ├── core/MY_Controller.php   # Induk semua controller: login, role, CSRF tambahan, header keamanan
    ├── controllers/      # Logika halaman per peran
    ├── models/           # Akses database
    ├── libraries/        # Layanan pendukung (surat, ekspor, rate limit, storage)
    ├── helpers/my_helper.php    # Fungsi bantu: e(), action_url(), safe_internal_url(), dll.
    ├── language/         # Teks antarmuka (indonesian/, english/)
    ├── template/template_surat.docx  # Template surat Word
    └── views/            # Tampilan per peran (admin/, approval/, operator/, user/, auth/)
```

**Controller utama:**

| Controller  | Peran yang boleh  | Isi                                                        |
| ----------- | ----------------- | ---------------------------------------------------------- |
| `Auth`      | publik            | Login, registrasi + OTP, lupa password                     |
| `Dashboard` | semua yang login  | Mengarahkan ke dashboard sesuai peran                       |
| `User`      | `user`            | Pengajuan TKA milik perusahaan sendiri                      |
| `Approval`  | kasi/kabid/sekdis/kadis | Persetujuan berjenjang                                |
| `Operator`  | `operator`        | Nomor surat, notifikasi, chat                               |
| `Admin`     | `admin`           | Seluruh pengelolaan                                         |
| `Chat`      | user/admin/operator | API chat (JSON)                                           |
| `Files`     | semua yang login  | Menyajikan berkas unggahan dengan pemeriksaan hak akses     |
| `Cron`      | hanya CLI         | Pemeriksa SLA                                               |
| `Language`  | publik            | Ganti bahasa                                                |
| `Home`      | publik            | Beranda / company profile (halaman pertama)                 |

## 10. Instalasi di komputer lokal

**Prasyarat:** Laragon/XAMPP dengan PHP **8.1+** (ekstensi `mysqli`, `gd`, `zip`, `mbstring`, `fileinfo`, `openssl`), MySQL 8 / MariaDB 10.4+, Composer.

1. Salin folder proyek ke `C:\laragon\www\tkaremake` (atau `htdocs` di XAMPP).
2. Buka terminal di folder proyek:
   ```
   composer install
   ```
3. Salin `.env.example` menjadi `.env`, lalu ubah:
   ```
   CI_ENV=development
   APP_URL=http://localhost/tkaremake/
   ENCRYPTION_KEY=<hasil perintah di bawah>
   DB_NAME=experimen_tka
   SMTP_USER=<email pengirim OTP>
   SMTP_PASS=<App Password>
   ```
   Membuat `ENCRYPTION_KEY`:
   ```
   php -r "echo bin2hex(random_bytes(32));"
   ```
4. Buat database lalu impor skema (phpMyAdmin → Import, atau):
   ```
   mysql -u root -e "CREATE DATABASE experimen_tka CHARACTER SET utf8mb4"
   mysql -u root experimen_tka < database.sql
   ```
5. Buat akun Admin pertama (lihat [13.3](#133-membuat-akun-admin-pertama)).
6. Nyalakan Apache & MySQL, buka `http://localhost/tkaremake/`.

## 11. Instalasi di server produksi

### 11.1 Hosting PHP biasa (disarankan untuk data sungguhan)
1. Server Linux dengan Apache (mod_rewrite, mod_headers aktif) atau Nginx, PHP 8.1+, MySQL 8.
2. Unggah kode (tanpa `.env`, `vendor/`, `uploads/` dari komputer lokal), jalankan `composer install --no-dev --optimize-autoloader`.
3. Buat `.env` di server dengan `CI_ENV=production`, `APP_URL=https://domain-anda/`, `ENCRYPTION_KEY` baru, dan kredensial database khusus (bukan root).
4. Hak akses folder:
   ```
   chown -R www-data:www-data uploads application/logs
   chmod 750 uploads application/logs
   chmod 640 .env
   ```
5. **Wajib HTTPS** (misalnya Let's Encrypt). Aplikasi otomatis mengirim header HSTS dan cookie `Secure` saat diakses lewat HTTPS.
6. Bila memakai **Nginx**, aturan `.htaccess` tidak berlaku — terjemahkan: tolak akses ke `/application`, `/system`, `/vendor`, `/database`, `/docs`, `/.env`, `/.git`, file `*.sql`; arahkan `/uploads/*` dan semua URL lain ke `index.php`.
7. Pasang cron SLA (Bab 14).
8. Bila di belakang load balancer/proxy, isi `PROXY_IPS` agar IP pengunjung terbaca benar (penting untuk pembatas login).

### 11.2 Vercel (mode demo)
1. Database: TiDB Cloud (MySQL-compatible) → impor `database.sql`.
2. Penyimpanan berkas: Supabase → buat bucket **privat** `berkas`.
3. Impor repo ke Vercel (Framework Preset: *Other*), isi Environment Variables sesuai Bab 12 (`CI_ENV=production`, `APP_URL`, `ENCRYPTION_KEY`, `DB_*`, `SMTP_*`, `SUPABASE_*`).
4. Deploy. Koneksi database otomatis memakai TLS (sertifikat `isrgrootx1.pem`).

> Batasan Vercel: ukuran satu request ±4,5 MB, sistem file hanya-baca (berkas wajib ke Supabase), *cold start*. Untuk data sungguhan disarankan hosting 11.1.

## 12. Daftar pengaturan (.env)

Semua rahasia disimpan di file `.env` (lokal/server) atau Environment Variables (Vercel). **File `.env` tidak boleh di-commit** (sudah diatur di `.gitignore`).

| Variabel          | Wajib        | Contoh / keterangan                                                       |
| ----------------- | ------------ | ------------------------------------------------------------------------- |
| `CI_ENV`          | Ya           | `production` di server, `development` di lokal (menampilkan error)         |
| `APP_URL`         | Ya (server)  | `https://sitlakeb.bekasikota.go.id/` — diakhiri `/`                        |
| `ENCRYPTION_KEY`  | Ya           | 64 karakter heksadesimal acak                                              |
| `DB_HOST`         | Ya           | `localhost`                                                               |
| `DB_PORT`         | Tidak        | `3306` (TiDB: `4000`)                                                     |
| `DB_USER`         | Ya           | User khusus aplikasi, **bukan root**                                      |
| `DB_PASS`         | Ya           | Password kuat                                                              |
| `DB_NAME`         | Ya           | `experimen_tka`                                                           |
| `DB_SSL`          | Tidak        | `true`/`false`; kosong = otomatis aktif bila host bukan localhost          |
| `SMTP_HOST`       | Tidak        | `smtp.gmail.com`                                                          |
| `SMTP_PORT`       | Tidak        | `587`                                                                     |
| `SMTP_CRYPTO`     | Tidak        | `tls`                                                                     |
| `SMTP_USER`       | Ya (OTP)     | Email pengirim                                                            |
| `SMTP_PASS`       | Ya (OTP)     | **App Password** Gmail (bukan password login Gmail)                        |
| `SMTP_FROM_NAME`  | Tidak        | `"SITLAKEB TKA"`                                                          |
| `SUPABASE_URL`    | Vercel       | URL project Supabase                                                       |
| `SUPABASE_KEY`    | Vercel       | *Secret/service key* — hanya di server                                     |
| `SUPABASE_BUCKET` | Vercel       | `berkas`                                                                  |
| `PROXY_IPS`       | Tidak        | IP proxy tepercaya, dipisah koma                                           |

## 13. Database dan migrasi

### 13.1 Tabel utama

| Tabel            | Isi                                                                  |
| ---------------- | -------------------------------------------------------------------- |
| `users`          | Semua akun (perusahaan & petugas), password ter-*hash* bcrypt         |
| `tka`            | Data TKA dan status pengajuan                                         |
| `berkas`         | Lokasi berkas dokumen per TKA                                         |
| `approval_log`   | Riwayat keputusan + data SLA per tahap                                |
| `approval_sla`   | Pengaturan batas waktu per level                                      |
| `notifications`  | Notifikasi per pengguna                                               |
| `chat_messages`  | Pesan chat perusahaan ↔ Disnaker                                      |
| `surat_template` | Nama, NIP, dan tanda tangan Kepala Dinas (selalu baris `id = 1`)      |
| `admin_logs`     | Jejak audit tindakan admin                                            |
| `rate_limits`    | Penghitung percobaan login/OTP (anti brute-force)                     |
| `escalation_log`, `security_attempts` | Tabel bawaan lama (catatan eskalasi & percobaan keamanan)  |
| `ci_sessions`    | Sesi login                                                            |

### 13.2 Migrasi untuk database yang sudah berjalan
Jika database dibuat dari versi lama `database.sql`, jalankan **sekali** (aman diulang):

```
mysql -u <user> -p <nama_db> < database/migrations/2026_12_10_security_hardening.sql
```

Isinya: tabel `rate_limits`, perbaikan kolom `approval_log` & `notifications` (sebelumnya menyebabkan error simpan), baris default `surat_template` & `approval_sla`, serta indeks untuk mempercepat dashboard. **Backup database dulu sebelum menjalankan.**

### 13.3 Membuat akun Admin pertama
1. Buat hash password:
   ```
   php -r "echo password_hash('PasswordKuatAnda1', PASSWORD_DEFAULT);"
   ```
2. Masukkan ke database:
   ```sql
   INSERT INTO users (nama, email, password, perusahaan, alamat, no_hp, role, is_active)
   VALUES ('Administrator', 'admin@domain-anda', '<hash dari langkah 1>', '-', '-', '-', 'admin', 1);
   ```
3. Login, lalu buat akun petugas lain lewat menu **Kelola Petugas**.
4. Hapus/nonaktifkan akun bawaan `admin@tka.com` dan seluruh akun demo.

## 14. Tugas terjadwal (Cron SLA)

Perintah (hanya bisa lewat command line; diakses dari browser akan 404):
```
php index.php cron run
```
Fungsinya: (1) kirim pengingat bila mendekati batas SLA, (2) tandai yang terlambat, (3) eskalasi ke Admin, (4) bersihkan data rate-limit & sesi kedaluwarsa.

- **Linux (crontab)**, tiap 15 menit:
  ```
  */15 * * * * cd /var/www/tkaremake && php index.php cron run >> application/logs/cron.log 2>&1
  ```
- **Windows (Task Scheduler)**: Program `C:\laragon\bin\php\php-8.x\php.exe`, Argumen `index.php cron run`, *Start in* `C:\laragon\www\tkaremake`, ulangi tiap 15 menit.
- **Vercel**: tidak ada cron PHP bawaan; gunakan layanan cron eksternal yang menjalankan perintah di server lain, atau jalankan di hosting 11.1.

## 15. Keamanan — apa yang sudah diterapkan

Audit dilakukan mengacu **OWASP Top 10 (2021)** dan **OWASP ASVS**. Ringkasan perbaikan:

| OWASP                              | Masalah yang ditemukan (sebelum)                                                                 | Perbaikan (sekarang)                                                                                          |
| ---------------------------------- | ------------------------------------------------------------------------------------------------ | ------------------------------------------------------------------------------------------------------------- |
| **A01 Broken Access Control**      | Perusahaan bisa mengunduh/menghapus TKA milik perusahaan lain (IDOR); berkas `uploads/` bisa dibuka siapa saja lewat URL; tautan hapus/reset berupa GET biasa (bisa dipicu dari situs lain) | Setiap aksi TKA memeriksa kepemilikan; berkas hanya lewat controller `Files` dengan cek peran & pemilik; aksi berbahaya memakai token aksi per sesi (`action_url`) atau POST; `require_role()` di setiap controller; open redirect ditutup (`safe_internal_url`) |
| **A02 Cryptographic Failures**     | Password SMTP & kunci tertulis di kode; jawaban keamanan disimpan teks biasa; OTP lemah         | Semua rahasia di `.env`; jawaban keamanan di-*hash* (otomatis di-upgrade saat dipakai); OTP `random_int` disimpan ter-*hash*; TLS database; cookie `Secure`/`HttpOnly`; HSTS |
| **A03 Injection**                  | SQL injection pada chat; XSS tersimpan di banyak view; *formula injection* pada ekspor CSV/Excel; injeksi XML pada surat Word | Query Builder/parameter binding; helper `e()` untuk semua output; sel ekspor dipaksa teks; escaping PhpWord aktif |
| **A04 Insecure Design**            | Status bisa diproses dua kali (race condition); OTP tanpa batas percobaan                        | Transisi status atomik (`transition_status`); batas percobaan OTP & login; alur SLA hanya untuk tahap aktif |
| **A05 Security Misconfiguration**  | Error & debug tampil di produksi; folder `application/`, `.env`, `.sql`, `.git` bisa diakses     | `CI_ENV=production` menyembunyikan error; `.htaccess` memblokir folder/file sensitif; header keamanan (CSP `frame-ancestors`, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`) |
| **A06 Vulnerable Components**      | File uji/demo & controller tak terpakai (Test, Auth2, otp_demo) masih ada                       | Dihapus; dependensi dikelola Composer                                                                          |
| **A07 Identification & Auth Failures** | Pesan login membocorkan email terdaftar; tanpa pembatasan brute-force; sesi tidak diperbarui saat login; password lemah diterima | Pesan umum + *timing* seragam; rate limit 5/akun & 10/IP per 15 menit; `sess_regenerate` saat login; kebijakan password 8+ karakter huruf besar/kecil/angka; password sementara acak |
| **A08 Software & Data Integrity**  | Unggahan hanya cek ekstensi                                                                      | Cek MIME isi berkas, nama berkas acak, folder `uploads/` tidak bisa menjalankan PHP                            |
| **A09 Logging & Monitoring**       | Tindakan admin sebagian tidak tercatat                                                           | `admin_logs` untuk aksi penting, `approval_log` untuk setiap keputusan, log aplikasi `application/logs/`       |
| **A10 SSRF**                       | —                                                                                                | Tidak ada fitur yang mengambil URL dari input pengguna                                                         |

**Bug fungsional yang ikut diperbaiki:** kolom `approval_log.status` (enum) menolak status antrean sehingga SLA tidak tercatat; notifikasi gagal disimpan karena `title` wajib; query detail TKA error; alasan penolakan tidak tampil; notifikasi admin membaca tabel yang tidak ada; grafik dashboard admin kosong; tautan *toggle* status salah; pesan chat operator tidak terlihat perusahaan; pengingat SLA terkirim untuk tahap yang sudah lewat; library Excel gagal dimuat; ±75 teks antarmuka yang belum terdefinisi (tampil kosong); halaman pengaturan surat yang tidak punya tampilan (error 500).

### 15.1 Hal yang **masih harus dilakukan pemilik sistem**
1. **Ganti App Password Gmail** yang dulu tertulis di kode. Password lama tetap tersimpan di riwayat git, jadi anggap sudah bocor: hapus App Password lama di akun Google → buat yang baru → isi di `.env`.
2. Ganti juga password database, kunci Supabase, dan `ENCRYPTION_KEY` bila pernah dibagikan.
3. Pertimbangkan membersihkan riwayat git (`git filter-repo`) bila repo pernah publik, lalu *force push* dan minta semua kolaborator *clone* ulang.
4. Berkas unggahan contoh di `uploads/49`, `uploads/51`, `uploads/ttd` sudah dikeluarkan dari git (berkas tetap ada di disk). Bila itu data asli, hapus juga dari riwayat git.
5. Hapus akun demo & `admin@tka.com` di server produksi.

## 16. Pedoman pengembangan (untuk programmer berikutnya)

### 16.1 Aturan wajib
| Situasi                                    | Gunakan                                                                                     |
| ------------------------------------------ | ------------------------------------------------------------------------------------------- |
| Menampilkan data di view                   | `<?= e($nilai) ?>` — **jangan** `<?= $nilai ?>` untuk data dari pengguna/database            |
| Query database                             | Query Builder (`$this->db->where(...)`) atau binding `?` — **jangan** menyambung string       |
| Controller baru yang perlu login           | `extends MY_Controller`, lalu `$this->require_role('admin')` di constructor                   |
| Form yang mengubah data                    | `method="post"` + input CSRF; di controller panggil `$this->require_post()`                   |
| Tautan hapus/reset/toggle (GET)            | `href="<?= action_url('admin/delete_user/'.$id) ?>"` + `$this->require_action_token()`        |
| Redirect ke URL dari input                 | `redirect(safe_internal_url($url))`                                                          |
| Data TKA milik perusahaan                  | Ambil lewat `get_own_tka_or_404($id)` (cek kepemilikan)                                      |
| Mengubah status pengajuan                  | `Tka_model::transition_status($id, $dari, $ke)` (atomik)                                     |
| Unggah berkas                              | Ikuti `User::store_upload()` (MIME, ukuran, nama acak)                                       |
| Rahasia/konfigurasi baru                   | Tambahkan ke `.env.example` + baca dengan `env('NAMA')`                                      |
| Teks antarmuka                             | Tambahkan ke **kedua** folder `application/language/indonesian` dan `english`                 |
| Ekspor Excel                               | `Excel_generator::write_cell()` (mencegah formula injection)                                 |
| Perubahan struktur database                | Buat file baru di `database/migrations/` **dan** perbarui `database.sql`                     |

### 16.1a Tampilan (design system)
Semua halaman memakai gaya yang sama dengan Beranda. Urutan file CSS di setiap halaman:

| File | Isi | Kapan diubah |
| ---- | --- | ------------ |
| `assets/css/shared.css` | Kelas komponen bersama (tabel, badge, tombol, kartu, sidebar) | Menambah komponen baru |
| CSS di dalam view (`<style>`) | Gaya khusus satu halaman | Hanya untuk tata letak unik halaman itu |
| `assets/css/theme.css` | **Lapisan tema, dimuat paling akhir.** Token warna, huruf (Plus Jakarta Sans), radius, dan aturan penyeragaman | Mengganti warna identitas atau gaya global |
| `assets/css/auth.css` | Halaman login, daftar, OTP, lupa/reset password | Mengubah tampilan halaman masuk |

Aturan: pakai token di `theme.css` (`--green`, `--ink`, `--body`, `--muted`, `--line`, `--paper`) dan jangan menulis warna hex baru di view. Hindari gradien dekoratif, label huruf kapital berjarak lebar, garis warna tebal di tepi kartu, dan efek kartu "terangkat" saat disorot. Halaman baru wajib menautkan `theme.css` tepat sebelum `</head>`.

### 16.2 Konstanta penting (`application/config/constants.php`)
`STATUS_LABEL`, `APPROVAL_LEVELS`, `ROLE_BY_LEVEL`, `STATUS_BY_ROLE`, `NEXT_STATUS_BY_ROLE`, `PENDING_STATUSES`, `OFFICER_ROLES`, `PASSWORD_MIN_LENGTH`. Ubah alur persetujuan di sini, bukan di banyak file.

### 16.3 Pemeriksaan sebelum rilis
```
# cek sintaks semua file PHP
for f in $(find application -name "*.php"); do php -l "$f"; done
```
Lalu uji manual: login tiap peran, unggah → setujui 4 tahap → isi nomor surat → unduh surat, tolak → perbaiki, chat dua arah, ekspor CSV/Excel.

## 17. Pemeliharaan, backup, dan pemulihan

| Kegiatan                               | Frekuensi        | Cara                                                                                  |
| -------------------------------------- | ---------------- | ------------------------------------------------------------------------------------- |
| Backup database                        | Harian           | `mysqldump --single-transaction -u user -p experimen_tka > backup_YYYYMMDD.sql`         |
| Backup folder `uploads/`               | Harian           | Salin/arsipkan; simpan terenkripsi di lokasi terpisah                                  |
| Uji pemulihan backup                   | Bulanan          | Impor ke database uji, pastikan aplikasi berjalan                                      |
| Cek log error `application/logs/`      | Mingguan         | Cari baris `ERROR`; hapus log > 30 hari                                                |
| Update dependensi                      | Per 3 bulan      | `composer update` di lingkungan uji dulu, lalu uji ulang                                |
| Update PHP/MySQL                       | Sesuai rilis keamanan | Tetap di versi yang masih didukung                                               |
| Tinjau akun aktif & hak akses          | Per 3 bulan      | Nonaktifkan petugas yang sudah pindah/keluar                                           |
| Tinjau retensi data pribadi            | Per tahun        | Arsipkan/hapus data TKA yang tidak lagi diperlukan sesuai kebijakan dinas & UU PDP      |

**Pemulihan:** buat database kosong → `mysql -u user -p nama_db < backup.sql` → kembalikan folder `uploads/` → pastikan `.env` benar.

## 18. Pemecahan masalah (Troubleshooting)

| Gejala                                                 | Kemungkinan penyebab & solusi                                                                                   |
| ------------------------------------------------------ | --------------------------------------------------------------------------------------------------------------- |
| Halaman putih / "Error 500"                            | Set sementara `CI_ENV=development` di `.env` untuk melihat pesan, atau baca `application/logs/log-<tanggal>.php` |
| "The action you have requested is not allowed"         | Token CSRF kedaluwarsa (halaman dibuka > 2 jam). Muat ulang halaman lalu kirim lagi                              |
| "403 Forbidden" saat klik hapus/reset                  | Token aksi tidak cocok (sesi berganti). Muat ulang halaman daftar lalu klik lagi                                  |
| Kode OTP tidak masuk email                             | Cek `SMTP_USER`/`SMTP_PASS` (harus App Password), folder spam, dan log aplikasi                                  |
| Tidak bisa login padahal password benar                | Akun terkunci 15 menit karena terlalu banyak percobaan, atau akun dinonaktifkan Admin                            |
| Dokumen tidak bisa dibuka (404)                        | Berkas tidak ada di `uploads/` / Supabase, atau Anda bukan pemiliknya                                            |
| Unggah gagal                                           | PDF > 2 MB, gambar > 200 KB, format salah, atau isi berkas tidak sesuai ekstensinya                                       |
| Tombol unduh surat tidak muncul / gagal                | Status belum SELESAI, nomor surat belum diisi, atau TTD Kepala Dinas belum diunggah                              |
| Semua URL selain beranda 404 (Apache)                  | `mod_rewrite` belum aktif / `AllowOverride All` belum diset                                                       |
| Gaya tampilan (CSS) hilang                             | `APP_URL` salah; pastikan sesuai alamat dan diakhiri `/`                                                         |
| Pengingat SLA tidak terkirim                           | Cron belum dipasang (Bab 14)                                                                                     |
| Error "Table 'rate_limits' doesn't exist" / notifikasi gagal | Migrasi belum dijalankan (Bab 13.2)                                                                        |

## 19. Daftar periksa serah terima

**Dokumen & akses yang diserahkan**
- [ ] Kode sumber (repository git) beserta akses ke pemilik baru
- [ ] File `.env` produksi diserahkan **secara langsung/terenkripsi**, bukan lewat chat/email biasa
- [ ] Akses hosting/server, database, domain/DNS, Gmail pengirim OTP, Supabase/Vercel (bila dipakai)
- [ ] Manual book ini (`docs/MANUAL_BOOK.md`) dan `readme.md`

**Keamanan**
- [ ] App Password Gmail lama dicabut dan diganti (Bab 15.1)
- [ ] Password database, kunci Supabase, `ENCRYPTION_KEY` diganti untuk pemilik baru
- [ ] `CI_ENV=production` dan HTTPS aktif
- [ ] Akun demo & `admin@tka.com` dihapus; akun admin baru dibuat (Bab 13.3)
- [ ] Akses developer lama ke server/database/repo dicabut

**Operasional**
- [ ] Migrasi database dijalankan (Bab 13.2)
- [ ] Cron SLA terpasang dan berjalan (Bab 14)
- [ ] Backup harian aktif dan sudah diuji pulihkan (Bab 17)
- [ ] TTD & data Kepala Dinas terisi (Bab 8.3), pengaturan SLA sesuai kebijakan (Bab 8.4)
- [ ] Uji coba alur lengkap bersama perwakilan tiap peran

**Tanda tangan serah terima**

| Pihak yang menyerahkan | Pihak yang menerima | Tanggal |
| ---------------------- | ------------------- | ------- |
|                        |                     |         |

## 20. Glosarium

| Istilah            | Arti sederhana                                                                                      |
| ------------------ | --------------------------------------------------------------------------------------------------- |
| **TKA**            | Tenaga Kerja Asing                                                                                  |
| **RPTKA**          | Rencana Penggunaan Tenaga Kerja Asing — izin dari Kemnaker                                          |
| **KITAS**          | Kartu Izin Tinggal Terbatas untuk orang asing                                                       |
| **DKP-TKA**        | Dana Kompensasi Penggunaan TKA                                                                      |
| **SLA**            | Batas waktu maksimal sebuah tahap harus diproses                                                    |
| **Eskalasi**       | Pengajuan yang terlambat dilaporkan ke atasan/Admin                                                 |
| **OTP**            | Kode sekali pakai yang dikirim ke email untuk membuktikan email itu milik Anda                      |
| **Hash**           | Cara menyimpan password yang tidak bisa dibalik — bahkan admin tidak bisa melihat password asli      |
| **CSRF**           | Serangan yang memancing browser Anda mengirim perintah tanpa sadar; dicegah dengan token rahasia    |
| **XSS**            | Serangan menyisipkan skrip jahat ke halaman; dicegah dengan `e()` (escape)                           |
| **SQL Injection**  | Serangan menyisipkan perintah database lewat isian form; dicegah dengan Query Builder               |
| **IDOR**           | Mengakses data orang lain hanya dengan mengganti angka ID di alamat; dicegah dengan cek kepemilikan |
| **Brute force**    | Menebak password berulang-ulang; dicegah dengan pembatasan percobaan                                |
| **`.env`**         | File berisi pengaturan rahasia (password, kunci) yang tidak boleh dibagikan                         |
| **Migrasi**        | Skrip untuk memperbarui struktur database lama tanpa menghapus datanya                              |
| **Cron**           | Penjadwal yang menjalankan perintah otomatis secara berkala                                          |
| **OWASP**          | Organisasi internasional yang menerbitkan standar keamanan aplikasi web                              |
