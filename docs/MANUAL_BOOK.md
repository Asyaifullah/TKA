# MANUAL BOOK — SITLAKEB TKA

**Sistem Informasi Pelaporan dan Monitoring Tenaga Kerja Asing (TKA)**
Dinas Tenaga Kerja Kota Bekasi

| Keterangan     | Isi                                                     |
| -------------- | ------------------------------------------------------- |
| Versi dokumen  | 3.1 (serah terima)                                      |
| Tanggal        | 15 Desember 2026                                        |
| Teknologi      | PHP 8.4 + CodeIgniter 3, MySQL 8 / TiDB                 |
| Untuk pembaca  | Pengguna, petugas dinas, dan tim teknis penerima sistem |
| Dokumen terkait | `docs/KEAMANAN_SERVER.md` — checklist keamanan & hasil uji |

---

## Cara Membaca Dokumen Ini

Anda tidak perlu membaca semuanya; cukup bagian yang sesuai peran Anda.

| Bagian                                      | Untuk siapa                                                     |
| ------------------------------------------- | --------------------------------------------------------------- |
| **Bagian A — Mengenal Aplikasi** (Bab 1–3)  | Semua orang                                                     |
| **Bagian B — Panduan Pengguna** (Bab 4–8)   | Perusahaan, Operator, Admin, Kasi, Kabid, Sekdis, Kadis         |
| **Bagian C — Panduan Teknis** (Bab 9–19)    | Programmer, pengelola server, tim IT yang menerima serah terima |

---

## Daftar Isi

**Bagian A — Mengenal Aplikasi**
1. Apa itu SITLAKEB TKA?
2. Siapa saja penggunanya?
3. Alur pengajuan dari awal sampai selesai

**Bagian B — Panduan Pengguna**
4. Hal umum: masuk, keluar, lupa password, ganti bahasa
5. Panduan Perusahaan
6. Panduan Pejabat Persetujuan (Kasi, Kabid, Sekdis, Kadis)
7. Panduan Operator
8. Panduan Admin

**Bagian C — Panduan Teknis**
9. Arsitektur dan struktur folder
10. Instalasi di komputer lokal
11. Instalasi di server produksi
12. Daftar pengaturan (.env)
13. Database dan migrasi
14. Tugas terjadwal (SLA dan pengingat)
15. Keamanan — ringkasan
16. Pedoman pengembangan
17. Pemeliharaan, backup, dan pemulihan
18. Pemecahan masalah (Troubleshooting)
19. Daftar periksa serah terima
20. Glosarium

---

# BAGIAN A — MENGENAL APLIKASI

## 1. Apa itu SITLAKEB TKA?

SITLAKEB TKA adalah situs web tempat **perusahaan di Kota Bekasi melaporkan Tenaga Kerja Asing (TKA)** yang mereka pekerjakan, tanpa harus datang ke kantor Dinas Tenaga Kerja (Disnaker).

Perusahaan cukup:
1. Membuat akun (email diverifikasi dengan kode OTP),
2. Mengunggah dokumen TKA (paspor, RPTKA, notifikasi, dan lain-lain),
3. Mengisi data diri TKA,
4. Menunggu persetujuan berjenjang dari pejabat Disnaker,
5. Mengunduh **Surat Keterangan** yang sudah ditandatangani dan memuat **QR code** untuk memeriksa keasliannya.

Setelah surat terbit, aplikasi tetap dipakai: perusahaan **diingatkan** sebelum paspor, KITAS, atau notifikasi habis, dan **melapor perubahan** bila TKA pindah lokasi, memperpanjang dokumen, atau berhenti bekerja.

Bagi Disnaker, semua data TKA tersimpan di satu tempat, setiap keputusan dan aktivitas tercatat (siapa, kapan, dari mana), ada pengingat otomatis bila pengajuan terlalu lama tidak diproses, dan pimpinan dapat melihat **statistik TKA** kapan saja.

> ⚠️ **Penting:** Aplikasi ini menyimpan **data pribadi** (paspor, KTP, foto, tanggal lahir) yang dilindungi UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi. Jangan membagikan akun, mengunduh dokumen ke komputer umum, atau mengirim berkas lewat aplikasi lain tanpa izin. Setiap kali dokumen dibuka, aplikasi mencatat siapa yang membukanya.

## 2. Siapa saja penggunanya?

| Peran          | Siapa orangnya                  | Tugas utama di aplikasi                                                         |
| -------------- | ------------------------------- | ------------------------------------------------------------------------------- |
| **Perusahaan** | Staf HR / perwakilan perusahaan | Mendaftar, mengunggah dokumen TKA, memantau status, mengunduh surat              |
| **Kasi**       | Kepala Seksi                    | Persetujuan tahap 1, melihat statistik                                           |
| **Kabid**      | Kepala Bidang                   | Persetujuan tahap 2, melihat statistik                                           |
| **Sekdis**     | Sekretaris Dinas                | Persetujuan tahap 3, melihat statistik                                           |
| **Kadis**      | Kepala Dinas                    | Persetujuan tahap 4 (terakhir), melihat statistik                                |
| **Operator**   | Staf administrasi Disnaker      | Mengisi nomor surat, membantu perusahaan lewat chat, mengirim pengumuman, statistik |
| **Admin**      | Pengelola sistem di Disnaker    | Mengelola akun, tanda tangan Kadis, SLA, laporan, statistik, ekspor data, log aktivitas |
| **Publik**     | Siapa pun yang menerima surat   | Memindai QR di surat untuk memeriksa keasliannya (tanpa login)                    |

Setiap orang **hanya bisa melihat menu dan data sesuai perannya**. Perusahaan A tidak bisa melihat data TKA milik perusahaan B, dan perusahaan tidak bisa membuka halaman petugas.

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
 5. Unduh surat (PDF)  ◄──────────────────────────────────────────────────────┘
```

| Status            | Artinya                                                                       |
| ----------------- | ----------------------------------------------------------------------------- |
| `DRAFT`           | Dokumen sudah diunggah tetapi data detail belum lengkap. Belum diproses.      |
| `MENUNGGU_KASI`   | Sedang diperiksa Kepala Seksi                                                 |
| `MENUNGGU_KABID`  | Sedang diperiksa Kepala Bidang                                                |
| `MENUNGGU_SEKDIS` | Sedang diperiksa Sekretaris Dinas                                             |
| `MENUNGGU_KADIS`  | Sedang diperiksa Kepala Dinas                                                 |
| `SELESAI`         | Disetujui seluruh pejabat. **Data dikunci**: tidak bisa diubah atau dihapus siapa pun. Surat dapat diunduh setelah nomor surat diisi. |
| `DITOLAK`         | Ditolak salah satu pejabat. Baca catatan penolakan, perbaiki, ajukan ulang.   |

**Setelah SELESAI.** Setiap TKA punya **status kerja**:

| Status kerja | Artinya |
| ------------ | ------- |
| **Aktif bekerja** | Bawaan setelah surat terbit. Pengingat masa berlaku tetap dikirim. |
| **Berhenti** | Perusahaan melaporkan TKA berhenti/pulang. QR surat menampilkan "tidak berlaku lagi", pengingat berhenti, dan laporan perubahan tidak bisa dikirim lagi. |

**SLA (batas waktu layanan):** setiap tahap punya batas waktu (bawaan 24 jam). Mendekati batas, pejabat mendapat pengingat; bila terlewat, pengajuan ditandai *terlambat* dan dieskalasi ke Admin. Batas waktu diatur Admin di menu **Pengaturan SLA**.

---

# BAGIAN B — PANDUAN PENGGUNA

## 4. Hal umum: masuk, keluar, lupa password, ganti bahasa

### 4.1 Masuk (Login)
1. Buka alamat aplikasi di browser (Chrome, Edge, atau Firefox terbaru). Halaman pertama adalah **Beranda** (profil layanan, alur, persyaratan, FAQ, kontak). Klik **Masuk** di kanan atas.
2. Isi **Email** dan **Password**, lalu klik **Masuk**.
3. **Bila akun Anda petugas dan MFA diaktifkan** (lihat 4.6), masukkan kode OTP 6 digit yang dikirim ke email Anda.
4. Anda dibawa ke Dashboard sesuai peran.

![Halaman login](login.jpg)

> 🔒 Salah password **5 kali dalam 15 menit** → akun dikunci sementara 15 menit. Pesan kesalahan sengaja dibuat umum ("Email atau password salah") agar orang lain tidak bisa mengetahui email mana yang terdaftar.

### 4.2 Satu akun hanya untuk satu perangkat
Satu akun hanya bisa aktif di **satu perangkat dalam satu waktu**. Bila Anda login di HP, sesi di laptop otomatis berakhir dengan pesan:

> *"Akun Anda baru saja login di perangkat lain, sehingga sesi di perangkat ini diakhiri. Bila itu bukan Anda, segera ganti password."*

Bila Anda menerima pesan ini padahal tidak sedang login di tempat lain, **segera ganti password** (perusahaan: menu Profil Saya; petugas: hubungi Admin). Karena aturan ini, **jangan memakai satu akun bersama-sama** oleh beberapa orang — mereka akan saling mengeluarkan.

### 4.3 Keluar (Logout) dan batas waktu sesi
- Klik **Logout** di menu samping. Selalu logout bila memakai komputer bersama.
- Sesi berakhir otomatis setelah **2 jam tidak aktif**, dan paling lama **8 jam sejak login** walaupun Anda terus aktif.
- Sesi juga langsung berakhir bila Admin menonaktifkan akun, mengubah peran, atau mereset password Anda.

### 4.4 Lupa password (perusahaan)
1. Di halaman login klik **Lupa password?**.
2. Masukkan email akun.
3. Jawab **pertanyaan keamanan** yang Anda pilih saat mendaftar (huruf besar/kecil tidak berpengaruh).
4. Masukkan **kode OTP 6 digit** yang dikirim ke email Anda (berlaku 3 menit, bisa dikirim ulang).
5. Buat password baru dalam **10 menit**. Semua perangkat yang masih login dengan akun ini otomatis keluar.

> Salah menjawab pertanyaan keamanan berkali-kali akan mengunci fitur lupa password untuk email tersebut sementara waktu.

### 4.5 Reset password oleh Admin (untuk petugas & perusahaan)
**Tidak ada password default.** Saat Admin menekan **Reset Password**, aplikasi membuat **password sementara acak** (contoh bentuknya: `Tka7-xK9mPq2r`) yang **ditampilkan sekali saja** di layar Admin. Admin menyampaikannya secara langsung/pribadi, lalu pemilik akun login dan segera menggantinya (perusahaan: menu **Profil Saya**). Semua perangkat yang sedang login dengan akun itu otomatis keluar.

### 4.6 Verifikasi dua langkah (MFA)
Bila diaktifkan oleh tim IT (pengaturan `MFA_ROLES`), petugas yang login wajib memasukkan **kode OTP dari email** setelah password. Kode berlaku 3 menit; maksimal 5 kali salah, lalu minta kode baru. Pastikan email akun Anda benar dan bisa diakses.

### 4.7 Aturan password
**8–72 karakter**, berisi **huruf besar, huruf kecil, dan angka**. Jangan memakai password yang sama dengan akun lain.

### 4.8 Ganti bahasa
Klik **ID / EN** di bagian atas untuk beralih Bahasa Indonesia ↔ English.

## 5. Panduan Perusahaan

### 5.1 Mendaftar akun
1. Di halaman login klik **Daftar Perusahaan**.
2. Isi nama, email aktif, nama perusahaan, alamat, nomor HP, password, serta pertanyaan & jawaban keamanan (ingat jawabannya — dipakai saat lupa password).
3. Klik **Daftar**. Kode **OTP 6 digit** dikirim ke email Anda.
4. Masukkan kode dalam **3 menit**. Salah 5 kali → klik **Kirim Ulang** (maksimal 3 kali per 10 menit).
5. Akun aktif; silakan login.

### 5.2 Mengajukan laporan TKA baru
1. Menu **Data TKA** → **Upload TKA Baru**.
2. Isi **Nama TKA** (sesuai paspor, huruf kapital) dan unggah dokumen:

| Dokumen              | Format    | Maks.  | Wajib?   |
| -------------------- | --------- | ------ | -------- |
| Surat Permohonan     | PDF       | 2 MB   | Wajib    |
| Paspor               | PDF       | 2 MB   | Wajib    |
| RPTKA                | PDF       | 2 MB   | Wajib    |
| Notifikasi           | PDF       | 2 MB   | Wajib    |
| Bukti Bayar DKP-TKA  | PDF       | 2 MB   | Wajib    |
| Surat Kuasa          | PDF       | 2 MB   | Wajib    |
| Surat Wajib Lapor    | PDF       | 2 MB   | Wajib    |
| KITAS                | PDF       | 2 MB   | Opsional |
| KTP penanggung jawab | JPG / PNG | 200 KB | Wajib    |
| Pas foto TKA         | JPG / PNG | 200 KB | Wajib    |

3. Klik **Upload**, lalu isi formulir **Data Detail TKA** (kolom bertanda `*` wajib).
4. Klik **Simpan & Ajukan**. Status menjadi **MENUNGGU_KASI**.

> **Berkas yang ditolak sistem.** Setiap berkas diperiksa isinya, bukan hanya namanya. Ditolak bila: isinya bukan PDF/JPG/PNG asli (misalnya file lain yang diganti nama), PDF berisi skrip/aksi otomatis/file tersemat, gambar berisi kode, atau terdeteksi virus. Bila PDF Anda ditolak dengan pesan *"PDF berisi skrip…"*, buka PDF tersebut lalu **Print → Microsoft Print to PDF / Save as PDF** dan unggah hasilnya.

### 5.3 Memantau status
- Menu **Data TKA**: semua pengajuan beserta status dan progres (%).
- **Detail**: data, dokumen, riwayat persetujuan, sisa waktu SLA.
- Ikon 🔔: notifikasi setiap kali status berubah. Kabar penting (disetujui, ditolak, nomor surat siap) juga dikirim lewat **WhatsApp** ke nomor HP di profil, bila Disnaker mengaktifkannya.
- **Dashboard** menampilkan kartu **Dokumen TKA akan habis** berisi paspor, KITAS, dan notifikasi yang habis dalam 60 hari.

![Dashboard perusahaan](dashboard-perusahaan.png)

### 5.4 Mengubah pengajuan
Data dan dokumen masih bisa diubah selama status **DRAFT** atau **MENUNGGU_KASI** (belum diproses Kasi). Setelah itu data terkunci.

### 5.5 Jika pengajuan ditolak
1. Buka detail pengajuan dan baca **catatan penolakan**.
2. Klik **Perbaiki** (status kembali DRAFT sementara).
3. Ganti dokumen dan/atau perbaiki data, lalu **Simpan**. Pengajuan dikirim ulang ke Kasi.

### 5.6 Mengunduh surat
Setelah status **SELESAI** dan Operator/Admin mengisi **nomor surat**, tombol **Download Surat (PDF)** muncul di detail pengajuan. Surat berupa PDF siap cetak (ukuran 8,5 × 14 inci, umumnya di bawah 100 KB) lengkap dengan foto TKA, tanda tangan Kepala Dinas, dan **QR code verifikasi** di bagian bawah.

Pihak yang menerima surat (misalnya imigrasi atau mitra perusahaan) cukup memindai QR dengan kamera HP. Halaman yang terbuka menampilkan **"Surat Sah"** beserta nomor surat, nama TKA, perusahaan, dan lokasi kerja. Bila data di halaman berbeda dengan surat, surat itu patut diduga palsu atau telah diubah. Surat yang diunduh sebelum fitur ini ada tidak memiliki QR; unduh ulang untuk mendapatkan versi ber-QR.

![Verifikasi keaslian surat](verifikasi-surat.png)

### 5.7 Melapor perubahan setelah surat terbit
Di detail TKA berstatus **SELESAI**, klik **Lapor Perubahan** lalu pilih:
- **Pindah lokasi / alamat**: isi lokasi kerja atau alamat tinggal yang baru.
- **Perpanjangan dokumen**: isi nomor dan tanggal berlaku paspor, KITAS, atau notifikasi yang baru.
- **Berhenti / pulang**: isi tanggal berhenti (paling lambat 31 hari ke depan) dan alasannya, lalu centang konfirmasi. Setelah ini status TKA menjadi **Berhenti**, QR di surat menampilkan "tidak berlaku lagi", dan laporan tidak bisa diubah lagi.

Hanya isian yang berubah yang disimpan. Setiap laporan tercatat di riwayat (data lama dicoret, data baru di sebelahnya) dan diteruskan ke Disnaker.

![Formulir laporan perubahan](lapor-perubahan.png)

![Riwayat perubahan di detail TKA](riwayat-perubahan.png)

### 5.8 Pengingat masa berlaku
Sistem mengingatkan pada **H-60, H-30, H-7, dan hari-H** sebelum paspor, KITAS, atau notifikasi TKA habis, lewat notifikasi aplikasi, email, dan WhatsApp (bila diaktifkan). Setiap tahap dikirim sekali saja.

- Tanggal berlaku **paspor** sudah diisi saat pengajuan.
- Tanggal berlaku **KITAS** dan **notifikasi** diisi di formulir Data Detail TKA. Untuk TKA yang sudah **SELESAI** (data terkunci), isi atau perbarui lewat **Lapor Perubahan → Perpanjangan dokumen**.
- TKA berstatus **Berhenti** tidak lagi diingatkan.

### 5.9 Menghapus pengajuan
Hanya pengajuan **DRAFT** yang bisa dihapus. Pengajuan yang ditolak cukup diperbaiki (5.5).

### 5.10 Chat & Profil
- **Chat Admin**: bertanya ke petugas; dibaca dan dibalas Admin maupun Operator.
- **Profil Saya**: mengubah data perusahaan dan mengganti password (wajib memasukkan password lama). Mengganti password mengeluarkan perangkat lain yang mungkin masih login. Pastikan **nomor HP** aktif di WhatsApp agar pengingat dan kabar pengajuan sampai.

## 6. Panduan Pejabat Persetujuan (Kasi, Kabid, Sekdis, Kadis)

| Peran  | Memproses status | Jika setuju, diteruskan ke |
| ------ | ---------------- | -------------------------- |
| Kasi   | MENUNGGU_KASI    | Kabid                      |
| Kabid  | MENUNGGU_KABID   | Sekdis                     |
| Sekdis | MENUNGGU_SEKDIS  | Kadis                      |
| Kadis  | MENUNGGU_KADIS   | SELESAI                    |

### 6.1 Langkah memproses
1. Menu **Daftar Menunggu**: antrean yang menunggu Anda, beserta status SLA (tepat waktu / hampir tenggat / terlambat).
2. Klik **Proses**. Periksa data dan buka setiap dokumen.
3. Pilih:
   - **Approve** → konfirmasi → pengajuan naik ke pejabat berikutnya, perusahaan diberi notifikasi.
   - **Reject** → **wajib** menulis catatan alasan yang jelas (contoh: "Paspor buram, mohon unggah ulang halaman identitas").
4. Keputusan tercatat permanen (nama, waktu, catatan) dan tampil di riwayat pengajuan.

> Pengajuan yang sudah diproses orang lain tidak bisa diproses dua kali; klik ganda atau dua tab sekaligus ditolak sistem.

### 6.2 Dashboard & Log Approval
- **Dashboard**: jumlah antrean, disetujui, ditolak, dan grafik bulanan.
- **Log Approval**: riwayat keputusan approve/reject.

### 6.3 Statistik TKA
Menu **Statistik TKA** (juga untuk Admin dan Operator) menampilkan:
- Kartu ringkas: TKA tercatat, masih bekerja, sudah berhenti, jumlah perusahaan pengguna, jumlah negara asal.
- Grafik tren per tahun pengajuan, kebangsaan, bidang usaha, lokasi kerja, jenis kelamin, dan jenis notifikasi.
- Tabel 10 perusahaan dengan TKA terbanyak dan jabatan terbanyak.

Pilih **Tahun pengajuan** dan **Cakupan** (hanya yang masih bekerja / termasuk yang berhenti), lalu klik **Cetak PDF** untuk laporan pimpinan. Yang dihitung hanya pengajuan **SELESAI**, dan halaman ini hanya berisi angka (tanpa nama TKA atau nomor dokumen).

> Angka dihitung dari isian perusahaan. Penulisan yang berbeda (misalnya "Cikarang" dan "Cikarang Pusat") terhitung terpisah.

![Statistik TKA](statistik.png)

### 6.4 Password petugas
Petugas belum memiliki menu ganti password sendiri. Untuk mengganti/lupa password, minta **Admin** melakukan Reset Password (4.5).

## 7. Panduan Operator

| Menu             | Fungsi                                                                                     |
| ---------------- | ------------------------------------------------------------------------------------------ |
| Dashboard        | Ringkasan pengajuan, prioritas: SELESAI yang belum punya nomor surat                        |
| Semua Pengajuan  | Melihat seluruh pengajuan dan dokumennya (hanya baca)                                       |
| Edit Nomor Surat | Mengisi **Nomor Surat Keluar** dan **Nomor Surat Permohonan** — **hanya untuk status SELESAI** |
| Unduh Surat      | Mengunduh surat PDF; di halaman detail tersedia juga versi Word bila surat perlu diedit     |
| Kirim Notifikasi | Pengumuman ke satu atau semua perusahaan                                                    |
| Chat Perusahaan  | Membalas pertanyaan perusahaan                                                              |
| Statistik TKA    | Rekap angka TKA dan cetak PDF (6.3)                                                         |

Setelah nomor surat diisi, perusahaan otomatis diberi notifikasi (dan WhatsApp, bila aktif) bahwa surat siap diunduh.

**Laporan perubahan dari perusahaan.** Setiap kali perusahaan melapor pindah lokasi, perpanjangan, atau berhenti, Operator dan Admin menerima notifikasi **"Laporan Perubahan TKA"**. Buka detail TKA untuk melihat kotak **Status Kerja & Laporan Perubahan** berisi data lama → baru. Di **Semua Pengajuan**, TKA yang berhenti berlabel **Selesai · Berhenti**.

**Dokumen akan habis.** Dashboard Operator menampilkan TKA yang paspor, KITAS, atau notifikasinya habis dalam 60 hari, untuk ditindaklanjuti bila perlu.

## 8. Panduan Admin

![Dashboard admin](dashboard-admin.png)

### 8.1 Kelola akun
- **Manajemen Perusahaan**: lihat detail, ubah data, aktif/nonaktifkan, **Reset Password**, hapus.
- **Manajemen Petugas**: tambah akun Operator/Kasi/Kabid/Sekdis/Kadis/Admin, ubah, aktif/nonaktifkan, reset password, hapus.

> Menonaktifkan akun, mengubah peran, atau mereset password **langsung mengeluarkan** pemilik akun dari semua perangkat.
>
> **Menghapus perusahaan** ikut menghapus seluruh data TKA dan dokumennya secara permanen. Bila ragu, **nonaktifkan** saja.

### 8.2 Data TKA
- **Semua TKA**: cari, lihat detail, ubah data detail, isi nomor surat, hapus pengajuan.
- Pengajuan **SELESAI dikunci**: tidak bisa diubah atau dihapus (percobaan dicatat di log). Ini menjaga isi surat yang sudah ditandatangani tetap sama.
- **Ekspor** CSV/Excel (TKA dan perusahaan). File ekspor berisi data pribadi — simpan di tempat aman dan hapus bila tidak diperlukan.
- **Laporan Bulanan**: rekap PDF ukuran F4 landscape dengan tanda tangan Kepala Dinas.
- **Statistik TKA**: rekap angka dan cetak PDF untuk pimpinan (6.3).
- **Edit TKA** juga berisi tanggal berlaku **KITAS** dan **notifikasi**, dipakai untuk pengingat otomatis.
- **Laporan perubahan** dari perusahaan dan kartu **Dokumen akan habis** tampil sama seperti pada Operator (Bab 7).

### 8.3 Pengaturan Surat & TTD
Unggah gambar tanda tangan Kepala Dinas (PNG/JPG, maks. 1 MB) dan isi nama serta NIP Kepala Dinas. Dipakai otomatis pada surat (PDF & Word) dan laporan. Setelah diunggah, pratinjau TTD tampil di halaman ini.

### 8.4 Pengaturan SLA
Atur batas waktu (jam) dan waktu pengingat untuk setiap level persetujuan.

### 8.5 Notifikasi & chat
Sama seperti Operator (Bab 7).

### 8.6 Log Aktivitas (audit)
Menu **Log Aktivitas** menampilkan 1.000 aktivitas terbaru **seluruh pengguna**, dengan filter aksi dan tanggal:

| Kelompok | Kode aksi |
| -------- | --------- |
| Login & sesi | `LOGIN_SUCCESS`, `LOGIN_FAILED`, `LOGIN_BLOCKED`, `LOGOUT`, `SESSION_REVOKED`, `SESSION_REPLACED`, `MFA_OTP_SENT`, `OTP_FAILED` |
| Akun & password | `REGISTER`, `PASSWORD_RESET`, `RESET_ANSWER_FAILED`, `CHANGE_PASSWORD`, `RESET_PASSWORD`, `EDIT_USER`, `EDIT_OFFICER`, `TOGGLE_STATUS` |
| Data perusahaan & TKA | `UPDATE_PROFILE`, `CREATE_TKA`, `SUBMIT_TKA`, `EDIT_TKA`, `REOPEN_TKA`, `DELETE_TKA`, `CHANGE_TKA_DENIED` (perubahan dicatat nilai **lama → baru**) |
| Dokumen | `REPLACE_BERKAS`, `UPLOAD_REJECTED`, `VIEW_BERKAS`, `DOWNLOAD_SURAT`, `UPLOAD_TTD` |
| Persetujuan & surat | `APPROVE`, `REJECT`, `UPDATE_NOMOR_SURAT` |
| Setelah surat terbit | `LAPOR_PINDAH_LOKASI`, `LAPOR_PERPANJANGAN`, `LAPOR_BERHENTI` (beserta data lama → baru) |
| Laporan | `CETAK_LAPORAN`, `CETAK_STATISTIK`, `EXPORT_TKA_CSV`, `EXPORT_TKA_XLSX`, `EXPORT_PERUSAHAAN_XLSX` |

**Rutinitas mingguan yang disarankan:** periksa `LOGIN_FAILED`, `OTP_FAILED`, `UPLOAD_REJECTED`, dan `CHANGE_TKA_DENIED` yang berulang dari IP yang sama; laporkan ke tim IT bila mencurigakan.

### 8.7 Isi halaman Beranda
Alamat, telepon, email, jam layanan, dan peta di Beranda diatur di `application/config/site.php`; teksnya di `application/language/{indonesian,english}/home_lang.php` (minta tim IT mengubahnya).

---

# BAGIAN C — PANDUAN TEKNIS

## 9. Arsitektur dan struktur folder

```
Browser ──HTTPS──► Apache (atau Vercel) ──► index.php (CodeIgniter 3)
                                              │
                  ┌───────────────────────────┼────────────────────────────┐
                  ▼                           ▼                            ▼
            Controllers                    Models                     Libraries
   (Auth, User, Admin, Approval,   (Tka, Berkas, User,        (Surat_service, Word/Excel/Pdf
    Operator, Statistik,            Approval_log, Admin_log,    generator, Rate_limit,
    Verifikasi, Chat, Files,        Mutasi, Statistik,          File_scanner, Supabase_storage,
    Cron, Tugas, Health, Home)      Chat, Notification, ...)    Pengingat_service, Pemberitahuan)
                  │                           │                            │
                  ▼                           ▼                            ▼
              Views (HTML)             MySQL / TiDB ◄── Cron        Email (SMTP), WhatsApp (Fonnte)
                                  (php index.php cron run  /  Vercel Cron → /tugas/harian)

  Berkas: folder uploads/ (server sendiri, ditolak akses langsung) ATAU Supabase Storage privat (Vercel)
  URL berkas: /berkas/{id_tka}/{nama_file} → controller Files (cek login & kepemilikan)
```

```
tkaremake/
├── .env.example          # Contoh pengaturan — salin menjadi .env
├── .htaccess             # Paksa HTTPS, blokir folder/file sensitif, header keamanan
├── index.php             # Pintu masuk aplikasi
├── api/index.php         # Pintu masuk khusus Vercel
├── vercel.json           # Konfigurasi deploy Vercel
├── composer.json         # Dependensi: PhpWord, PhpSpreadsheet, Dompdf, php-qrcode
├── composer.lock         # Versi dependensi yang dikunci (ikut di-commit)
├── database.sql          # Skema lengkap database (instalasi baru)
├── database/
│   ├── migrations/       # Perubahan skema untuk database yang sudah berjalan
│   └── db_user_least_privilege.sql   # User DB dengan hak minimum
├── scripts/              # backup.sh, set-permissions.sh, security-check.sh
├── docs/                 # Manual book, checklist keamanan, PDF serah terima
├── uploads/              # Berkas unggahan (TIDAK di-commit)
├── vendor/               # Hasil composer install (TIDAK di-commit)
└── application/
    ├── config/           # config, database, routes, constants, env_loader, site
    ├── core/MY_Controller.php   # Induk controller: login, role, sesi, audit, header keamanan
    ├── controllers/      # Logika halaman per peran
    ├── models/           # Akses database
    ├── libraries/        # Surat, ekspor, rate limit, pemindai berkas, storage
    ├── helpers/my_helper.php    # e(), action_url(), safe_internal_url(), audit_diff(), fitur_aktif(), sisa_hari(), dll.
    ├── language/         # Teks antarmuka (indonesian/, english/)
    ├── template/template_surat.docx
    └── views/            # admin/, approval/, operator/, user/, auth/, home/, statistik/, verifikasi/, partials/
```

| Controller  | Peran yang boleh        | Isi                                                     |
| ----------- | ----------------------- | ------------------------------------------------------- |
| `Home`      | publik                  | Beranda / profil layanan                                |
| `Auth`      | publik                  | Login, MFA, registrasi + OTP, lupa password + OTP       |
| `Dashboard` | semua yang login        | Mengarahkan ke dashboard sesuai peran                   |
| `User`      | `user`                  | Pengajuan TKA milik perusahaan sendiri                  |
| `Approval`  | kasi/kabid/sekdis/kadis | Persetujuan berjenjang                                  |
| `Operator`  | `operator`              | Nomor surat, notifikasi, chat                           |
| `Admin`     | `admin`                 | Seluruh pengelolaan, laporan, log aktivitas             |
| `Statistik` | admin, operator, pejabat | Statistik TKA dan cetak PDF (`/statistik`)             |
| `Verifikasi`| publik                  | Halaman QR verifikasi surat (`/verifikasi/{kode}`)       |
| `Tugas`     | Vercel Cron (token)     | `/tugas/harian`: pengingat masa berlaku, wajib `CRON_SECRET` |
| `Chat`      | user/admin/operator     | API chat (JSON)                                         |
| `Files`     | semua yang login        | Menyajikan berkas dengan pemeriksaan hak akses          |
| `Health`    | publik                  | `GET /health` untuk layanan monitoring                  |
| `Cron`      | hanya CLI               | Pemeriksa SLA + pengingat masa berlaku                  |
| `Language`  | publik                  | Ganti bahasa                                            |

| Library / model baru | Isi |
| -------------------- | --- |
| `Pengingat_service`  | Mencari dokumen yang akan habis (`akan_habis()`) dan mengirim pengingat per tahap (`kirim()`), dicatat di `pengingat_log` |
| `Pemberitahuan`      | Satu pintu kirim kabar ke pengguna: notifikasi aplikasi + email + WhatsApp (`ke_user()`) |
| `Mutasi_model`       | Laporan perubahan (pindah lokasi, perpanjangan, berhenti) beserta riwayatnya di `tka_mutasi` |
| `Statistik_model`    | Angka agregat untuk halaman statistik |

## 10. Instalasi di komputer lokal

**Prasyarat:** Laragon/XAMPP dengan PHP **8.1+** (ekstensi `mysqli`, `gd`, `zip`, `mbstring`, `fileinfo`, `openssl`), MySQL 8 / MariaDB 10.4+, Composer.

1. Letakkan folder proyek di `C:\laragon\www\tkaremake` (atau `htdocs` di XAMPP).
2. Jalankan `composer install`.
3. Salin `.env.example` menjadi `.env`, lalu isi minimal:
   ```
   CI_ENV=development
   APP_URL=http://localhost/tkaremake/
   ENCRYPTION_KEY=<php -r "echo bin2hex(random_bytes(32));">
   DB_NAME=experimen_tka
   SMTP_USER=<email pengirim OTP>
   SMTP_PASS=<App Password>
   ```
4. Buat database lalu impor skema:
   ```
   mysql -u root -e "CREATE DATABASE experimen_tka CHARACTER SET utf8mb4"
   mysql -u root experimen_tka < database.sql
   ```
5. Buat akun Admin pertama (13.3).
6. Nyalakan Apache & MySQL, buka `http://localhost/tkaremake/`.

> Localhost dan domain `.test` tetap boleh HTTP; domain lain otomatis dialihkan ke HTTPS.

## 11. Instalasi di server produksi

### 11.1 Hosting PHP sendiri (disarankan untuk data sungguhan)
1. Server Linux, Apache (`mod_rewrite`, `mod_headers`, `AllowOverride All`), PHP 8.3/8.4, MySQL 8.
2. Unggah kode (tanpa `.env`, `vendor/`, `uploads/` lokal), lalu `composer install --no-dev --optimize-autoloader`.
3. Buat `.env` dengan `CI_ENV=production`, `APP_URL=https://domain-anda/`, `ENCRYPTION_KEY` baru.
4. Database: impor `database.sql` (baru) atau jalankan semua migrasi (13.2). Buat user DB khusus dengan `database/db_user_least_privilege.sql` — **jangan pakai root**.
5. Izin file: `sudo bash scripts/set-permissions.sh www-data`.
6. **HTTPS wajib:** `sudo certbot --apache -d domain-anda`.
7. Sembunyikan versi server (`ServerTokens Prod`, `expose_php = Off`), aktifkan firewall — langkah lengkap di `docs/KEAMANAN_SERVER.md` bagian 9.
8. Pasang cron SLA & pengingat (Bab 14) dan backup harian (Bab 17).
9. Daftarkan `https://domain-anda/health` di layanan uptime monitor.
10. Cek hasil: `bash scripts/security-check.sh https://domain-anda/` → semua PASS.
11. Bila di belakang proxy/load balancer, isi `PROXY_IPS`.
12. Bila memakai **Nginx**, aturan `.htaccess` tidak berlaku — terjemahkan: tolak `/application`, `/system`, `/vendor`, `/database`, `/docs`, `/scripts`, `/uploads`, `/.env`, `/.git`, `*.sql`; arahkan URL lain ke `index.php`.

### 11.2 Vercel (mode demo)
1. Database TiDB Cloud → impor `database.sql` (atau jalankan migrasi).
2. Supabase → bucket **privat** `berkas`.
3. Impor repo ke Vercel (Framework Preset: *Other*), isi Environment Variables (Bab 12).
4. Isi `CRON_SECRET` (minimal 16 karakter acak) agar Vercel Cron bisa menjalankan pengingat harian (Bab 14). Opsional: `WA_TOKEN`.
5. Jalankan migrasi TiDB (13.2), lalu deploy. Koneksi database otomatis TLS (`isrgrootx1.pem`).

> Batasan: request maks. ±4,5 MB, filesystem hanya-baca, *cold start*, cron hanya sekali sehari untuk pengingat (tanpa pengingat/eskalasi SLA), ClamAV tidak tersedia. Untuk data sungguhan gunakan 11.1.
>
> Dependensi Composer dikunci di `composer.lock`. Setelah menambah library, jalankan `composer update <nama>` lalu commit `composer.json` **dan** `composer.lock`. Bila build Vercel gagal karena cache, **Redeploy** dengan mencentang mati *Use existing Build Cache*.

## 12. Daftar pengaturan (.env)

**File `.env` tidak boleh di-commit atau dikirim lewat chat/email biasa.**

| Variabel          | Wajib       | Keterangan                                                           |
| ----------------- | ----------- | -------------------------------------------------------------------- |
| `CI_ENV`          | Ya          | `production` di server, `development` di lokal                        |
| `APP_URL`         | Ya (server) | `https://sitlakeb.bekasikota.go.id/` — diakhiri `/`                   |
| `ENCRYPTION_KEY`  | Ya          | 64 karakter heksadesimal acak                                         |
| `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASS`, `DB_NAME` | Ya | Koneksi database; user khusus aplikasi, **bukan root** |
| `DB_SSL`          | Tidak       | Kosong = otomatis TLS bila host bukan localhost                       |
| `SMTP_HOST`, `SMTP_PORT`, `SMTP_CRYPTO` | Tidak | Bawaan `smtp.gmail.com`, `587`, `tls`                    |
| `SMTP_USER`, `SMTP_PASS` | Ya (OTP) | Email pengirim + **App Password** (bukan password login Gmail) |
| `SMTP_FROM_NAME`  | Tidak       | `"SITLAKEB TKA"`                                                      |
| `MFA_ROLES`       | Tidak       | Role wajib OTP saat login. Disarankan: `admin,operator,kasi,kabid,sekdis,kadis`. Kosong = MFA mati |
| `CLAMAV_BIN`      | Tidak       | Path pemindai antivirus, mis. `/usr/bin/clamdscan`                    |
| `CLAMAV_REQUIRED` | Tidak       | `true` = tolak unggahan bila antivirus tidak jalan                    |
| `SUPABASE_URL`, `SUPABASE_KEY`, `SUPABASE_BUCKET` | Vercel | Penyimpanan berkas di Supabase (key hanya di server) |
| `PROXY_IPS`       | Tidak       | IP proxy tepercaya, dipisah koma                                      |
| `CRON_SECRET`     | Vercel      | Minimal 16 karakter acak; Vercel Cron memanggil `/tugas/harian` dengan token ini |
| `WA_TOKEN`        | Tidak       | Token gateway WhatsApp (Fonnte). Kosong = WhatsApp mati               |
| `WA_API_URL`      | Tidak       | Bawaan `https://api.fonnte.com/send`                                  |

## 13. Database dan migrasi

### 13.1 Tabel

| Tabel              | Isi                                                                   |
| ------------------ | --------------------------------------------------------------------- |
| `users`            | Semua akun; password bcrypt; `session_token` (penanda sesi aktif)      |
| `tka`              | Data TKA, status pengajuan, `kode_verifikasi` (QR), `kitas_expiry`, `notifikasi_expiry`, `status_kerja` |
| `berkas`           | Nama berkas dokumen per TKA                                            |
| `approval_log`     | Riwayat keputusan + data SLA per tahap                                 |
| `approval_sla`     | Batas waktu per level                                                  |
| `escalation_log`   | Catatan eskalasi SLA                                                   |
| `notifications`    | Notifikasi per pengguna                                                |
| `tka_mutasi`       | Laporan perubahan setelah surat terbit (jenis, data lama/baru JSON, pelapor) |
| `pengingat_log`    | Tahap pengingat yang sudah terkirim (unik per TKA, dokumen, tanggal habis, tahap) |
| `chat_messages`    | Chat perusahaan ↔ Disnaker                                             |
| `surat_template`   | Nama, NIP, TTD Kepala Dinas (baris `id = 1`)                           |
| `admin_logs`       | **Audit log seluruh pengguna**                                         |
| `rate_limits`      | Penghitung percobaan login/OTP                                         |
| `security_attempts`| Penghitung salah jawab pertanyaan keamanan                            |
| `ci_sessions`      | Sesi login                                                             |

### 13.2 Migrasi (database yang sudah berjalan)
Jalankan **berurutan**, dengan akun DBA, **setelah backup**. Semua aman dijalankan ulang.

| File | Isi | Kapan |
| ---- | --- | ----- |
| `2026_12_10_security_hardening.sql` | Tabel `rate_limits`, perbaikan kolom, indeks | Sekali |
| `2026_12_11_audit_log.sql` | `admin_logs.admin_id` boleh kosong + indeks log | Sekali |
| `2026_12_12_single_session.sql` | Kolom `users.session_token` | **Wajib sebelum kode versi ini dipasang** — tanpa kolom ini semua halaman login error |
| `2026_12_14_verifikasi_pengingat_siklus.sql` | Kolom kode verifikasi, KITAS/notifikasi berlaku s/d, status kerja; tabel `tka_mutasi`, `pengingat_log` | Sekali. Sebelum dijalankan, fitur QR/pengingat/laporan perubahan otomatis disembunyikan |

```
mysql -u <dba> -p <nama_db> < database/migrations/2026_12_10_security_hardening.sql
mysql -u <dba> -p <nama_db> < database/migrations/2026_12_11_audit_log.sql
mysql -u <dba> -p <nama_db> < database/migrations/2026_12_12_single_session.sql
mysql -u <dba> -p <nama_db> < database/migrations/2026_12_14_verifikasi_pengingat_siklus.sql
```

> **TiDB (demo Vercel):** TiDB tidak mendukung *stored procedure*, jadi file di atas gagal di sana. Gunakan `database/migrations/tidb_2026_12_11-12.sql` lalu `tidb_2026_12_14.sql` lewat TiDB Cloud → SQL Editor.

### 13.3 Membuat akun Admin pertama
Buat hash password, lalu masukkan ke database:

```
php -r "echo password_hash('PasswordKuatAnda1', PASSWORD_DEFAULT);"
```

```sql
INSERT INTO users (nama, email, password, perusahaan, alamat, no_hp, role, is_active)
VALUES ('Administrator', 'admin@domain-anda', '<hash>', '-', '-', '-', 'admin', 1);
```

Setelah itu login, buat akun petugas lain lewat **Manajemen Petugas**, lalu hapus/nonaktifkan akun bawaan `admin@tka.com` dan semua akun demo.

## 14. Tugas terjadwal (SLA dan pengingat)

```
php index.php cron run
```
Fungsi: pengingat SLA, tandai terlambat, eskalasi ke Admin, bersihkan rate-limit & sesi kedaluwarsa. Hanya bisa lewat command line.

- **Linux:** `*/15 * * * * cd /var/www/sitlakeb && php index.php cron run >> /var/log/sitlakeb-cron.log 2>&1`
- **Windows (Task Scheduler):** Program `C:\laragon\bin\php\php-8.x\php.exe`, Argumen `index.php cron run`, *Start in* folder proyek, ulangi tiap 15 menit.

Cron yang sama juga mengirim **pengingat masa berlaku** dokumen TKA. Isi `APP_URL` agar tautan di email benar saat dijalankan dari command line.

**Vercel:** tidak ada command line; `vercel.json` menjadwalkan `/tugas/harian` sekali sehari (08.00 WIB) untuk pengingat. Isi `CRON_SECRET` di Environment Variables Vercel, tanpa itu alamat tersebut 404. Untuk menguji tanpa menunggu: Vercel → Settings → **Cron Jobs** → **Run**; respons yang benar `{"status":"ok","pengingat":N}`.

| Tahap pengingat | Kapan | Dikirim lewat |
| --------------- | ----- | ------------- |
| H-60, H-30, H-7 | 60/30/7 hari sebelum paspor, KITAS, atau notifikasi habis | Notifikasi aplikasi, email, WhatsApp |
| Hari-H / lewat  | Pada hari habis atau sesudahnya (sekali) | Notifikasi aplikasi, email, WhatsApp |

Hanya TKA berstatus SELESAI dan masih **Aktif bekerja** yang diingatkan.

## 15. Keamanan — ringkasan

Mengacu **OWASP Top 10, OWASP ASVS, OWASP WSTG, ISO/IEC 27001, NIST CSF**. Checklist lengkap per butir, status, dan hasil uji ada di **`docs/KEAMANAN_SERVER.md`**.

| Area | Yang diterapkan |
| ---- | --------------- |
| Autentikasi | bcrypt; rate limit 5/akun & 10/IP per 15 menit; pesan error seragam; OTP email saat registrasi, lupa password, dan MFA petugas |
| Sesi | Regenerasi ID saat login; idle 2 jam, maks. 8 jam; **satu akun satu perangkat**; dicabut saat akun nonaktif/role berubah/password berubah; cookie `HttpOnly`, `SameSite`, `Secure` |
| Hak akses | RBAC per controller; pejabat hanya tahapnya; cek kepemilikan (anti-IDOR); role dicek ulang ke DB tiap request |
| Input/output | Query Builder/binding (anti SQL injection); `e()` + XSS filter; CSRF token; token aksi untuk link; ekspor anti formula injection |
| Dokumen | Ekstensi, MIME, **magic bytes**, PDF tanpa skrip, gambar tanpa kode, ClamAV opsional; nama acak; `uploads/` tertutup; akses lewat `/berkas/` tercatat |
| Approval | Transisi status atomik; catatan wajib saat tolak; **SELESAI dikunci**; nomor surat hanya saat SELESAI |
| Audit | `admin_logs` untuk semua pengguna, perubahan data lama → baru; DB user aplikasi tidak bisa mengubah/menghapus log |
| Web & server | HTTPS paksa + HSTS; CSP, X-Frame-Options, nosniff, Referrer/Permissions-Policy; debug mati; folder sensitif 403; `/health`; skrip backup & permission |
| Verifikasi QR | Kode acak 128-bit (bukan ID); 20 percobaan gagal per 15 menit per IP; `noindex`; hanya data seperlunya (tanpa paspor/tanggal lahir) |
| Tugas terjadwal | `/cron/run` hanya CLI; `/tugas/harian` 404 tanpa token `CRON_SECRET` yang cocok (perbandingan `hash_equals`) |

**Hasil uji 11 Des 2026 (lokal):** seluruh uji autentikasi, sesi, CSRF, IDOR, upload berbahaya, kunci SELESAI, CSP, dan approval **lulus**. Uji lanjutan yang disarankan: sqlmap, uji XSS manual, OWASP ZAP, dan penetration test oleh BSSN/CSIRT daerah.

### 15.1 Masih harus dilakukan pemilik sistem
1. **Ganti App Password Gmail** yang pernah tertulis di kode (ada di riwayat git): cabut yang lama, buat baru, isi `.env`.
2. Ganti password database, kunci Supabase, dan `ENCRYPTION_KEY` untuk pemilik baru.
3. Bila repo pernah publik, pertimbangkan membersihkan riwayat git (`git filter-repo`).
4. Hapus akun demo & `admin@tka.com` di produksi.
5. Aktifkan `MFA_ROLES`, pasang ClamAV, atur `ServerTokens Prod`.

## 16. Pedoman pengembangan

| Situasi                          | Gunakan                                                                            |
| -------------------------------- | ---------------------------------------------------------------------------------- |
| Menampilkan data di view         | `<?= e($nilai) ?>`                                                                  |
| Query database                   | Query Builder atau binding `?` — jangan menyambung string                           |
| Controller yang perlu login      | `extends MY_Controller` + `$this->require_role(...)` di constructor                  |
| Form yang mengubah data          | `method="post"` + CSRF; controller `$this->require_post()`                          |
| Link hapus/reset/toggle          | `action_url(...)` + `$this->require_action_token()`                                 |
| Redirect dari input              | `safe_internal_url($url)`                                                           |
| Data TKA milik perusahaan        | `get_own_tka_or_404($id)`                                                           |
| Mengubah status pengajuan        | `Tka_model::transition_status($id, $dari, $ke)`                                     |
| Unggah berkas                    | Ikuti `User::store_upload()` (Upload + `File_scanner`)                              |
| Link ke berkas                   | `base_url('berkas/'.$tka_id.'/'.$file)` — **bukan** `uploads/`                       |
| Mencatat aktivitas               | `$this->audit('KODE_AKSI', 'tka', $id, 'keterangan')`; perubahan: `audit_diff($lama, $baru)` |
| Mengubah password akun           | `User_model::update_password()` (otomatis mengeluarkan sesi lain)                    |
| Rahasia/konfigurasi baru         | `.env.example` + `env('NAMA')`                                                       |
| Mengirim kabar ke pengguna       | `$this->pemberitahuan->ke_user($user_id, $judul, $pesan, $link, $tipe, ['wa' => TRUE])` |
| Fitur yang butuh kolom/tabel baru | Bungkus dengan `fitur_aktif('nama')` agar tersembunyi sampai migrasi dijalankan     |
| Teks antarmuka                   | Tambahkan ke `language/indonesian` **dan** `english`                                 |
| Perubahan struktur database      | File baru di `database/migrations/` **dan** perbarui `database.sql`                  |
| Skrip/CDN baru di view           | Tambahkan domainnya ke CSP di `MY_Controller::send_security_headers`                 |

**Tampilan:** urutan CSS `shared.css` → `<style>` halaman → `theme.css` (dimuat terakhir; token warna `--green`, `--ink`, `--muted`, `--line`, `--paper`). Halaman login memakai `auth.css`.

**Sebelum rilis:**
```
for f in $(find application -name "*.php"); do php -l "$f"; done
bash scripts/security-check.sh http://localhost/tkaremake
```
Lalu uji manual: login tiap peran, unggah → setujui 4 tahap → isi nomor surat → unduh surat → pindai QR; tolak → perbaiki; lapor perubahan (pindah lokasi, perpanjangan, berhenti); statistik + cetak PDF; chat; ekspor; laporan bulanan; `php index.php cron run` (pengingat tidak dobel saat dijalankan dua kali).

## 17. Pemeliharaan, backup, dan pemulihan

| Kegiatan                          | Frekuensi     | Cara                                                              |
| --------------------------------- | ------------- | ----------------------------------------------------------------- |
| Backup database + `uploads/`      | Harian        | `bash scripts/backup.sh` (cron 01:30), rotasi 14 hari             |
| Salin backup ke lokasi lain       | Harian        | rsync/rclone ke server/cloud lain                                 |
| Uji pemulihan                     | Per 3 bulan   | Pulihkan ke database & folder uji                                 |
| Periksa Log Aktivitas             | Mingguan      | Lihat 8.6                                                         |
| Cek log error `application/logs/` | Mingguan      | Cari `ERROR`; hapus log > 30 hari                                 |
| Cek keamanan setelah deploy       | Setiap deploy | `bash scripts/security-check.sh https://domain/`                  |
| `composer audit` / update         | Bulanan       | Uji di lingkungan uji dulu                                        |
| Update PHP/MySQL/OS               | Rilis keamanan | Tetap di versi yang didukung                                     |
| Tinjau akun aktif                 | Per 3 bulan   | Nonaktifkan petugas yang pindah/keluar                            |
| Retensi data pribadi              | Per tahun     | Arsipkan/hapus sesuai kebijakan dinas & UU PDP                    |

**Pemulihan:**
```
gunzip -c db-YYYYmmdd-HHMM.sql.gz | mysql -u USER -p NAMA_DB
tar -xzf uploads-YYYYmmdd-HHMM.tar.gz -C /var/www/sitlakeb
```
Target: data hilang maks. 24 jam (RPO), aplikasi pulih maks. 4 jam (RTO).

## 18. Pemecahan masalah (Troubleshooting)

| Gejala | Penyebab & solusi |
| ------ | ----------------- |
| Halaman putih / Error 500 | Baca `application/logs/log-<tanggal>.php`; sementara set `CI_ENV=development` di lokal |
| Error "Unknown column 'session_token'" | Migrasi `2026_12_12_single_session.sql` belum dijalankan |
| "The action you have requested is not allowed" | Token CSRF kedaluwarsa. Muat ulang halaman lalu kirim lagi |
| 403 saat klik hapus/reset | Token aksi tidak cocok. Muat ulang halaman daftar |
| Tiba-tiba keluar dengan pesan "login di perangkat lain" | Akun dipakai di perangkat/tab browser lain. Bila bukan Anda, ganti password |
| Tiba-tiba keluar "Akses akun Anda telah berubah" | Akun dinonaktifkan atau peran diubah Admin |
| OTP tidak masuk email | Cek `SMTP_USER`/`SMTP_PASS` (App Password), folder spam, log aplikasi |
| Tidak bisa login padahal password benar | Terkunci 15 menit (terlalu banyak salah) atau akun dinonaktifkan |
| Dokumen tidak bisa dibuka (404) | Berkas tidak ada, atau Anda bukan pemiliknya |
| Unggah ditolak "PDF berisi skrip…" | Simpan ulang lewat Print to PDF, unggah lagi |
| Unggah ditolak "Pemindai antivirus…" | `CLAMAV_REQUIRED=true` tetapi ClamAV tidak jalan — cek `systemctl status clamav-daemon` |
| Tidak bisa edit/hapus TKA | Status SELESAI dikunci (disengaja) |
| Tombol unduh surat tidak muncul | Belum SELESAI, nomor surat belum diisi, atau TTD Kadis belum diunggah |
| Semua URL selain beranda 404 | `mod_rewrite` / `AllowOverride All` belum aktif |
| CSS/JS dari CDN tidak termuat | Domain CDN belum ada di CSP (`MY_Controller`) atau `APP_URL` salah |
| Pengingat SLA tidak terkirim | Cron belum dipasang |
| QR, pengingat, atau tombol Lapor Perubahan tidak muncul | Migrasi `2026_12_14_...` / `tidb_2026_12_14.sql` belum dijalankan |
| Surat tidak ada QR | Surat diunduh sebelum migrasi; unduh ulang. Server butuh ekstensi PHP `gd` |
| Pindai QR → "tidak ditemukan" | Kode di alamat terpotong/diubah, atau surat belum SELESAI |
| Pindai QR → terlalu banyak percobaan | Batas 20 kode salah per 15 menit per IP; tunggu 15 menit |
| Pengingat masa berlaku tidak terkirim | Cron belum jalan; di Vercel `CRON_SECRET` kosong. Tanggal KITAS/notifikasi belum diisi, atau TKA berstatus Berhenti |
| WhatsApp tidak terkirim | `WA_TOKEN` kosong/salah, nomor HP di profil tidak valid, atau kuota Fonnte habis; lihat `application/logs/` |
| `/tugas/harian` 404 | Disengaja bila token tidak cocok; cek `CRON_SECRET` di Vercel |
| Build Vercel gagal di tahap Composer | `composer.lock` tidak sesuai `composer.json` atau cache lama; perbarui lock lalu Redeploy tanpa build cache |

## 19. Daftar periksa serah terima

**Dokumen & akses**
- [ ] Repository git dan akses pemilik baru
- [ ] File `.env` produksi diserahkan langsung/terenkripsi
- [ ] Akses hosting, database, domain/DNS, Gmail pengirim OTP, Supabase/Vercel
- [ ] Manual book (PDF & `docs/MANUAL_BOOK.md`), checklist keamanan, `readme.md`, berita acara

**Keamanan**
- [ ] App Password Gmail lama dicabut & diganti
- [ ] Password DB, kunci Supabase, `ENCRYPTION_KEY` diganti
- [ ] `CI_ENV=production`, HTTPS aktif, `security-check.sh` semua PASS
- [ ] User DB hak minimum dipakai (bukan root)
- [ ] `MFA_ROLES` diisi; ClamAV terpasang
- [ ] Akun demo & `admin@tka.com` dihapus; admin baru dibuat
- [ ] Akses developer lama dicabut

**Operasional**
- [ ] Semua migrasi dijalankan (termasuk `2026_12_14_...` / `tidb_2026_12_14.sql`)
- [ ] Cron (SLA + pengingat) & backup harian berjalan, pemulihan sudah diuji
- [ ] Vercel: `CRON_SECRET` terisi dan Cron Jobs berhasil dijalankan manual sekali
- [ ] `APP_URL` benar (dipakai tautan email pengingat dan QR surat)
- [ ] WhatsApp: `WA_TOKEN` terisi dan pesan uji masuk ke nomor petugas (opsional)
- [ ] `/health` terdaftar di uptime monitor
- [ ] TTD & data Kepala Dinas terisi, SLA sesuai kebijakan
- [ ] Uji coba alur lengkap bersama perwakilan tiap peran

## 20. Glosarium

| Istilah | Arti sederhana |
| ------- | -------------- |
| **TKA** | Tenaga Kerja Asing |
| **RPTKA** | Rencana Penggunaan Tenaga Kerja Asing — izin dari Kemnaker |
| **KITAS** | Kartu Izin Tinggal Terbatas untuk orang asing |
| **DKP-TKA** | Dana Kompensasi Penggunaan TKA |
| **SLA** | Batas waktu maksimal sebuah tahap harus diproses |
| **Eskalasi** | Pengajuan terlambat dilaporkan ke atasan/Admin |
| **OTP** | Kode sekali pakai yang dikirim ke email |
| **MFA** | Verifikasi dua langkah: password + kode OTP |
| **Sesi** | Status "sedang login" di satu perangkat |
| **Hash** | Cara menyimpan password yang tidak bisa dibalik |
| **Audit log** | Catatan siapa melakukan apa, kapan, dan dari mana |
| **CSRF** | Serangan yang memancing browser mengirim perintah tanpa sadar; dicegah token rahasia |
| **XSS** | Penyisipan skrip jahat ke halaman; dicegah dengan escape `e()` dan CSP |
| **CSP** | Aturan browser yang membatasi dari mana skrip boleh dimuat |
| **SQL Injection** | Penyisipan perintah database lewat isian form; dicegah Query Builder |
| **IDOR** | Mengakses data orang lain dengan mengganti angka ID di alamat; dicegah cek kepemilikan |
| **Brute force** | Menebak password berulang-ulang; dicegah pembatasan percobaan |
| **`.env`** | File pengaturan rahasia yang tidak boleh dibagikan |
| **Migrasi** | Skrip pembaruan struktur database tanpa menghapus data |
| **Cron** | Penjadwal perintah otomatis |
| **QR verifikasi** | Kode di surat yang bila dipindai membuka halaman pemeriksa keaslian surat |
| **Notifikasi (penggunaan TKA)** | Pengesahan RPTKA dari Kemnaker untuk mempekerjakan TKA tertentu; punya masa berlaku |
| **Laporan perubahan** | Laporan perusahaan setelah surat terbit: pindah lokasi, perpanjangan dokumen, atau TKA berhenti |
| **Status kerja** | Aktif bekerja / Berhenti, untuk TKA yang suratnya sudah terbit |
| **Fonnte** | Layanan pengirim pesan WhatsApp lewat API |
| **OWASP** | Organisasi internasional penerbit standar keamanan aplikasi web |
