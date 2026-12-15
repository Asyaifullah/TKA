# BERITA ACARA SERAH TERIMA APLIKASI

**SITLAKEB TKA — Sistem Informasi Pelaporan dan Monitoring Tenaga Kerja Asing**<br>
Dinas Tenaga Kerja Kota Bekasi

Nomor: ........................................

Pada hari ini ............................ tanggal ........ bulan ............................ tahun ................, yang bertanda tangan di bawah ini:

| | Pihak Pertama (yang menyerahkan) | Pihak Kedua (yang menerima) |
| --- | --- | --- |
| Nama | Agun Syaifullah | |
| Jabatan / Instansi | Pengembang aplikasi | Dinas Tenaga Kerja Kota Bekasi |
| NIP / NIK | | |

Pihak Pertama menyerahkan kepada Pihak Kedua, dan Pihak Kedua menerima dari Pihak Pertama, aplikasi SITLAKEB TKA beserta kelengkapannya sebagai berikut:

| No | Item yang diserahkan | Keterangan | Diterima (✓) |
| -- | -------------------- | ---------- | ------------ |
| 1 | Kode sumber aplikasi | Repository git, cabang `main` | |
| 2 | Skema & migrasi database | `database.sql`, `database/migrations/` (4 file MySQL + 2 file TiDB), `database/db_user_least_privilege.sql` | |
| 3 | Skrip server | `scripts/backup.sh`, `scripts/set-permissions.sh`, `scripts/security-check.sh` | |
| 4 | Manual Book | `Manual_Book_SITLAKEB_TKA.pdf` / `.docx` | |
| 5 | Checklist Keamanan & Hasil Uji | `Checklist_Keamanan_SITLAKEB_TKA.pdf` | |
| 6 | Template surat keterangan | `application/template/template_surat.docx` | |
| 7 | File konfigurasi produksi (`.env`) | Diserahkan langsung / terenkripsi, **tidak** lewat email/chat | |
| 8 | Akses hosting, database, domain, email pengirim OTP | Kredensial diserahkan langsung | |
| 9 | Akun Admin awal | Password diganti oleh Pihak Kedua saat serah terima | |

**Kondisi aplikasi saat diserahkan**

- Fungsi utama (registrasi, pengajuan, persetujuan 4 tahap, nomor surat, unduh surat, laporan, chat, notifikasi) berjalan.
- Fitur lanjutan (QR verifikasi surat, pengingat masa berlaku dokumen, laporan perubahan TKA, statistik pimpinan, notifikasi WhatsApp opsional) berjalan.
- Kontrol keamanan sesuai checklist telah diterapkan dan diuji di lingkungan lokal pada 11 dan 14 Desember 2026.
- Hal yang masih menjadi tanggung jawab Pihak Kedua tercantum di Manual Book Bab 15.1 dan Bab 19.

Dengan ditandatanganinya berita acara ini, tanggung jawab pengelolaan, keamanan kredensial, dan pemeliharaan aplikasi beralih kepada Pihak Kedua.

| Pihak Pertama | Pihak Kedua | Mengetahui |
| :-----------: | :---------: | :--------: |
| <br><br><br><br>( Agun Syaifullah ) | <br><br><br><br>( ................................ ) | <br><br><br><br>( ................................ ) |
