# Checklist Keamanan Aplikasi — SITLAKEB TKA

Dokumen ini untuk tim IT / admin server dan bahan laporan serah terima.
Status: ✅ sudah di kode · 🖥️ wajib dikerjakan di server · 🧪 diverifikasi lewat pengujian (bagian 10).

Setelah setiap deploy, jalankan:

```bash
bash scripts/security-check.sh https://alamat-aplikasi/
```

**Migrasi yang wajib dijalankan** (urut, dengan akun DBA, di database produksi):

1. `database/migrations/2026_12_10_security_hardening.sql` — tabel rate limit, perbaikan skema
2. `database/migrations/2026_12_11_audit_log.sql` — audit log untuk semua pengguna + indeks
3. `database/migrations/2026_12_12_single_session.sql` — satu akun satu perangkat (**wajib sebelum deploy kode**)
4. `database/migrations/2026_12_14_verifikasi_pengingat_siklus.sql` — QR verifikasi, pengingat masa berlaku, laporan perubahan (sebelum dijalankan, fitur ini otomatis disembunyikan)

TiDB (demo Vercel): `tidb_2026_12_11-12.sql` lalu `tidb_2026_12_14.sql`.

---

## 1. Standar acuan

| Standar | Penerapan |
|---------|-----------|
| OWASP Top 10 (2021/2025) | A01 Access Control → bagian 3; A02 Crypto → bcrypt, HTTPS; A03 Injection → bagian 4–5; A05 Misconfiguration → bagian 9; A07 Auth → bagian 2; A08 Integrity → bagian 6–7; A09 Logging → bagian 8 |
| OWASP ASVS 4.0 (Level 2) | V2 Authentication, V3 Session, V4 Access Control, V5 Validation, V7 Logging, V12 Files, V14 Config |
| OWASP WSTG | Rencana uji bagian 10 mengikuti kategori WSTG (ATHN, ATHZ, SESS, INPV, BUSL) |
| ISO/IEC 27001:2022 | A.5.15 kontrol akses, A.8.5 autentikasi aman, A.8.13 backup, A.8.15 logging, A.8.16 monitoring, A.8.28 secure coding |
| NIST CSF 2.0 | Identify (dokumen ini) · Protect (bagian 2–7, 9) · Detect (bagian 8, monitoring) · Respond/Recover (backup & DR) |

---

## 2. Authentication & manajemen akun

| Kontrol | Status | Di mana |
|---------|--------|---------|
| Password hashing bcrypt (`password_hash`, rehash otomatis) | ✅ | `Auth::do_login` |
| Validasi login, pesan error seragam (anti tebak email), waktu respons sama | ✅ | `Auth::do_login` |
| Brute force: maks. 5 gagal/akun & 10/IP per 15 menit | ✅ | `Rate_limit`, `Auth` |
| Kebijakan kekuatan password | ✅ | `password_policy_error()` |
| Session timeout: menganggur 2 jam, **maks. 8 jam sejak login** | ✅ | `config.php`, `SESSION_ABSOLUTE_SECONDS` |
| Session ID diganti setelah login / ganti password / reset | ✅ | `sess_regenerate(TRUE)` |
| Logout menghancurkan session di server | ✅ | `Auth::logout` |
| Reset password: pertanyaan keamanan **+ OTP 6 digit ke email** (acak kriptografis, 3 menit, sekali pakai, maks. 5 salah) | ✅ | `Auth::check_security_answer` → `challenge` |
| Akun nonaktif tidak bisa login; **akun yang dinonaktifkan/diubah role saat sedang login langsung dikeluarkan** | ✅ | `MY_Controller::require_login` |
| **Satu akun = satu perangkat**: login baru mengeluarkan perangkat lama (dengan pesan & audit `SESSION_REPLACED`) | ✅ | `users.session_token`, `Auth::complete_login` |
| Ganti password: perangkat lain keluar, perangkat yang dipakai tetap login. Reset oleh admin / lupa password: semua perangkat keluar | ✅ | `User_model::update_password`, `Admin::reset_*` |
| Reset password oleh admin: **tidak ada password default**, dibuat password sementara acak (mis. `Tka7-xK9mPq2r`) yang tampil sekali ke admin | ✅ | `generate_temp_password()` |
| MFA (OTP email) untuk role tertentu | ✅ (diaktifkan lewat `.env`) | `MFA_ROLES` |

🖥️ Aktifkan MFA di produksi setelah SMTP terbukti jalan dan email tiap petugas benar:
`MFA_ROLES=admin,operator,kasi,kabid,sekdis,kadis`

---

## 3. Authorization & hak akses

| Kontrol | Status | Di mana |
|---------|--------|---------|
| RBAC: `user`, `kasi`, `kabid`, `sekdis`, `kadis`, `operator`, `admin` | ✅ | `require_role()` di constructor tiap controller |
| Akses berdasarkan jabatan & tahap: pejabat hanya melihat/memproses pengajuan di tahapnya | ✅ | `Approval` (`STATUS_BY_ROLE`) |
| Validasi di server (bukan hanya tombol disembunyikan) | ✅ | semua controller |
| Cegah privilege escalation: role dibaca ulang dari DB tiap request, form tidak bisa mengubah role sendiri | ✅ | `require_login`, `Admin::update_officer` (hanya admin) |
| Dokumen hanya bisa dibuka pemilik & petugas Disnaker (cegah IDOR) | ✅ | `Files::can_access_folder`, `get_own_tka_or_404` |
| Aksi lewat link (hapus/reset/aktifkan) wajib token; aksi data wajib POST + CSRF | ✅ | `require_action_token`, `require_post` |

---

## 4. Keamanan database

| Kontrol | Status | Di mana |
|---------|--------|---------|
| SQL Injection: Query Builder / query binding `?` di semua query | ✅ | model & controller (tidak ada input yang disambung ke SQL) |
| Validasi input server-side (`form_validation`, whitelist kolom berkas) | ✅ | controller, `Tka_model::detail_rules` |
| Hak akses DB minimum; **audit log hanya INSERT/SELECT, riwayat approval tanpa DELETE** | 🖥️ | `database/db_user_least_privilege.sql` |
| Kredensial DB di `.env` (tidak di-commit), koneksi TLS untuk DB cloud | ✅ | `.env`, `database.php` |
| Backup berkala | 🖥️ | `scripts/backup.sh` (lihat bagian 9) |
| Uji pemulihan | 🖥️ | tiap 3 bulan (bagian 9) |
| Audit perubahan data: nilai **lama → baru** dicatat | ✅ | `audit_diff()` di User/Admin/Operator |

---

## 5. Keamanan aplikasi web

| Kontrol | Status | Di mana |
|---------|--------|---------|
| XSS: output di-escape `e()`, `global_xss_filtering` | ✅ | view, `config.php` |
| CSRF: token CodeIgniter di semua POST, token aksi untuk link | ✅ | `config.php`, `MY_Controller` |
| HTTPS + HSTS, HTTP dialihkan ke HTTPS | ✅ / 🖥️ sertifikat | `.htaccess`, `MY_Controller` |
| Cookie session `HttpOnly`, `SameSite=Lax`, `Secure` (otomatis di HTTPS) | ✅ | `config.php` |
| Security headers: nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy | ✅ | `MY_Controller::send_security_headers` |
| CSP: skrip/style/font hanya dari aplikasi + CDN yang dipakai; data tidak bisa dikirim ke domain lain | ✅ | idem (masih `'unsafe-inline'`, lihat catatan) |
| Error handling: detail error hanya ke log, tidak ke pengguna | ✅ | `index.php`, `db_debug` |
| Rate limiting: login, registrasi, OTP, lupa password, verifikasi QR (20 kode salah / 15 menit / IP) | ✅ | `Rate_limit`, `Verifikasi` |
| Halaman verifikasi publik: kode acak 128-bit (bukan ID berurutan), `X-Robots-Tag: noindex`, hanya data seperlunya (tanpa paspor, tanggal lahir, alamat) | ✅ | `Verifikasi`, `Surat_service::pastikan_kode_verifikasi` |
| Endpoint terjadwal: `/cron/run` hanya CLI; `/tugas/harian` 404 tanpa `Authorization: Bearer CRON_SECRET` (min. 16 karakter, `hash_equals`) | ✅ / 🖥️ isi `CRON_SECRET` | `Cron`, `Tugas` |
| Statistik hanya untuk petugas & pejabat; berisi angka agregat, tanpa data pribadi | ✅ | `Statistik` |

Catatan CSP: `'unsafe-inline'` masih perlu karena banyak view memakai `<script>` dan
`onclick` inline. Perbaikan lanjutan: pindahkan skrip ke file `.js` lalu hapus
`'unsafe-inline'` dari `script-src`.

---

## 6. Keamanan dokumen TKA

| Kontrol | Status | Di mana |
|---------|--------|---------|
| Validasi ekstensi (PDF / JPG / PNG) | ✅ | `User::store_upload` |
| Validasi MIME dari isi file + **magic bytes** | ✅ | library Upload (`detect_mime`) + `File_scanner` |
| PDF berisi JavaScript / aksi otomatis / file tersemat ditolak | ✅ | `File_scanner::check_pdf` |
| Gambar berisi kode PHP/skrip (polyglot) ditolak | ✅ | `File_scanner::check_image` |
| Batas ukuran: PDF 2 MB, gambar 200 KB, TTD 1 MB | ✅ | `User`, `Admin` |
| Nama file diganti acak otomatis | ✅ | `store_upload` |
| Penyimpanan tidak bisa diakses langsung: `uploads/` ditolak Apache, berkas hanya lewat `/berkas/...` | ✅ | `uploads/.htaccess`, `Files` |
| Unduhan dibatasi sesuai kewenangan | ✅ | `Files::can_access_folder` |
| File di folder unggahan tidak bisa dieksekusi | ✅ | `uploads/.htaccess` |
| Antivirus ClamAV | 🖥️ pasang ClamAV lalu isi `CLAMAV_BIN` | `File_scanner::antivirus` |
| Log unggah, ganti, tolak, buka/unduh berkas | ✅ | `CREATE_TKA`, `REPLACE_BERKAS`, `UPLOAD_REJECTED`, `VIEW_BERKAS`, `DOWNLOAD_SURAT` |
| Backup dokumen | 🖥️ | `scripts/backup.sh` (folder `uploads/`) |

🖥️ ClamAV di Ubuntu:
```bash
sudo apt install clamav clamav-daemon && sudo systemctl enable --now clamav-daemon
# .env
CLAMAV_BIN=/usr/bin/clamdscan
CLAMAV_REQUIRED=true
```

---

## 7. Keamanan alur persetujuan

| Kontrol | Status | Di mana |
|---------|--------|---------|
| Berjenjang Kasi → Kabid → Sekdis → Kadis | ✅ | `NEXT_STATUS_BY_ROLE` |
| Hanya pejabat dengan role tahap tersebut, akun aktif | ✅ | `Approval::__construct`, `require_login` |
| Perubahan status atomik (cegah double approve / race condition / lompat tahap) | ✅ | `Tka_model::transition_status` |
| Identitas & waktu pemberi persetujuan dicatat | ✅ | `approval_log.user_id`, `created_at` |
| Riwayat status lengkap + catatan wajib saat menolak | ✅ | `approval_log`, `Approval::process` |
| Manipulasi status: status tidak bisa diisi dari form; perusahaan hanya bisa DRAFT → MENUNGGU_KASI dan DITOLAK → DRAFT | ✅ | `User`, `Tka_model` |
| **Data TKA SELESAI dikunci**: tidak bisa diedit atau dihapus (juga oleh admin) | ✅ | `Admin::_deny_if_final` |
| **Nomor surat hanya untuk TKA SELESAI** (Admin & Operator) | ✅ | `update_nomor_surat` |
| Perusahaan hanya bisa mengubah data sebelum diproses Kasi | ✅ | `User::update_tka`, `update_berkas` |
| Laporan perubahan setelah SELESAI: hanya TKA milik sendiri, hanya kolom yang diizinkan per jenis, data lama → baru disimpan di `tka_mutasi`; status Berhenti final dan tidak bisa dilaporkan ulang | ✅ | `User::simpan_perubahan`, `Mutasi_model::catat` |

---

## 8. Audit log & monitoring

Semua tercatat di tabel `admin_logs` (pelaku, role, aksi, target, keterangan, IP, waktu)
dan bisa dilihat admin di menu **Log Aktivitas** (filter per aksi & tanggal).

| Peristiwa | Kode aksi |
|-----------|-----------|
| Login berhasil / gagal / akun nonaktif | `LOGIN_SUCCESS`, `LOGIN_FAILED`, `LOGIN_BLOCKED` |
| OTP (MFA / reset) dikirim / salah | `MFA_OTP_SENT`, `RESET_OTP_SENT`, `OTP_FAILED` |
| Logout, session dicabut, digantikan perangkat lain | `LOGOUT`, `SESSION_REVOKED`, `SESSION_REPLACED` |
| Registrasi, reset & ganti password | `REGISTER`, `PASSWORD_RESET`, `RESET_ANSWER_FAILED`, `CHANGE_PASSWORD(_FAILED)` |
| Perubahan data perusahaan (lama → baru) | `UPDATE_PROFILE`, `EDIT_USER` |
| Perubahan data TKA (lama → baru) | `CREATE_TKA`, `SUBMIT_TKA`, `EDIT_TKA`, `REOPEN_TKA`, `DELETE_TKA`, `CHANGE_TKA_DENIED` |
| Unggah / unduh dokumen | `REPLACE_BERKAS`, `UPLOAD_REJECTED`, `VIEW_BERKAS`, `DOWNLOAD_SURAT` |
| Persetujuan Kasi / Kabid / Sekdis / Kadis | `APPROVE`, `REJECT` + tabel `approval_log` (per level) |
| Laporan perubahan TKA setelah surat terbit (lama → baru) | `LAPOR_PINDAH_LOKASI`, `LAPOR_PERPANJANGAN`, `LAPOR_BERHENTI` + tabel `tka_mutasi` |
| Cetak laporan & statistik | `CETAK_LAPORAN`, `CETAK_STATISTIK` |
| Aktivitas administrator | `EDIT_OFFICER`, `TOGGLE_STATUS`, `RESET_PASSWORD`, `UPLOAD_TTD`, `UPDATE_NOMOR_SURAT`, ekspor, dll. |

Password, OTP, dan jawaban keamanan **tidak pernah** ditulis ke log.

🖥️ Retensi: simpan log minimal 1 tahun (ikut backup database). Bila tabel terlalu besar,
arsipkan baris > 1 tahun ke tabel/file arsip — jangan dihapus tanpa persetujuan pimpinan.

---

## 9. Keamanan server & deployment

| Kontrol | Status | Di mana |
|---------|--------|---------|
| Debug mati di production (default `CI_ENV=production`) | ✅ | `index.php` |
| File konfigurasi & rahasia ditolak web server | ✅ | `.htaccess` |
| Folder aplikasi (`application`, `system`, `vendor`, `database`, `docs`, `scripts`, `.git`) → 403 | ✅ | `.htaccess` |
| PHP & library terbaru (`composer audit` bersih Des 2026) | ✅ / 🖥️ rutin | |
| Firewall | 🖥️ | di bawah |
| HTTPS | ✅ redirect / 🖥️ sertifikat | |
| Permission file & folder | 🖥️ | `scripts/set-permissions.sh` |
| Sembunyikan versi server | ✅ PHP / 🖥️ Apache | |
| Monitoring (`/health`) | ✅ / 🖥️ daftarkan | `Health.php` |
| Backup & DR | 🖥️ | `scripts/backup.sh` |

### Checklist server

**Debug & PHP**
- [ ] `.env`: `CI_ENV=production`, `APP_URL=https://...`, `ENCRYPTION_KEY` acak 64 karakter.
- [ ] `php.ini`: `display_errors = Off`, `log_errors = On`, `expose_php = Off`.
- [ ] PHP 8.3/8.4 dengan update patch rutin; deploy `composer install --no-dev --optimize-autoloader`; `composer audit` tiap bulan.

**Firewall (Ubuntu `ufw`)**
```bash
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow from <IP_KANTOR> to any port 22 proto tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```
- [ ] MySQL tidak dibuka ke internet (`bind-address = 127.0.0.1`).
- [ ] SSH pakai key, `PermitRootLogin no`, `PasswordAuthentication no`, pasang `fail2ban`.

**HTTPS**
- [ ] `sudo certbot --apache -d sitlakeb.domain.go.id`, lalu cek SSL Labs (target A).

**Permission**
- [ ] `sudo bash scripts/set-permissions.sh www-data`

**Sembunyikan versi** (`/etc/apache2/conf-available/security.conf`)
```apache
ServerTokens Prod
ServerSignature Off
TraceEnable Off
```

**Database**
- [ ] Buat user aplikasi dengan `database/db_user_least_privilege.sql`, isi `DB_USER`/`DB_PASS` di `.env`. Jangan pakai root.

**Monitoring & alerting**
- [ ] Daftarkan `https://.../health` di UptimeRobot / Better Stack / Uptime Kuma (tiap 5 menit, notifikasi email/Telegram).
- [ ] Cron SLA: `*/15 * * * * cd /var/www/sitlakeb && php index.php cron run >> /var/log/sitlakeb-cron.log 2>&1`
- [ ] Pantau `application/logs/`, `/var/log/apache2/error.log`, sisa disk.
- [ ] Mingguan: admin memeriksa menu Log Aktivitas, terutama `LOGIN_FAILED`, `OTP_FAILED`, `UPLOAD_REJECTED`, `CHANGE_TKA_DENIED` yang berulang dari IP sama.

**Backup & disaster recovery**
- [ ] Harian: `30 1 * * * cd /var/www/sitlakeb && bash scripts/backup.sh >> /var/log/sitlakeb-backup.log 2>&1`
- [ ] Salin hasil backup ke lokasi lain (server/cloud lain).
- [ ] Uji pemulihan tiap 3 bulan ke database uji:
  ```bash
  gunzip -c db-YYYYmmdd-HHMM.sql.gz | mysql -u USER -p NAMA_DB_UJI
  tar -xzf uploads-YYYYmmdd-HHMM.tar.gz -C /var/www/sitlakeb-uji
  ```
- [ ] Target RPO 24 jam, RTO 4 jam. Simpan salinan `.env` di brankas sandi.
- [ ] Deploy Vercel + TiDB + Supabase: aktifkan backup otomatis TiDB Cloud & Supabase.

---

## 10. Pengujian keamanan

**Aturan:** uji aktif (ZAP active scan, sqlmap, upload berbahaya) hanya ke **staging /
Laragon lokal**, bukan produksi. Ke produksi cukup `security-check.sh`.

### Sudah diuji (11 Des 2026, Laragon lokal)

| Uji | Hasil |
|-----|-------|
| `security-check.sh`: file rahasia, folder internal, halaman wajib login, header, cookie, debug | PASS (kecuali header `Server` → perlu `ServerTokens Prod` di server) |
| Login salah / akun nonaktif / berhasil / logout tercatat di audit log | PASS |
| Brute force 6× → terkunci 15 menit | PASS |
| Akun dinonaktifkan & role diubah saat sedang login → langsung dikeluarkan | PASS |
| Login di perangkat kedua → perangkat pertama keluar dengan pesan; perangkat lama yang menekan logout tidak mengeluarkan perangkat baru; ganti password → perangkat lain keluar, perangkat sendiri tetap; password lama ditolak | PASS |
| CSRF: POST tanpa token → 403 | PASS |
| IDOR: perusahaan membuka berkas perusahaan lain → 404; `/uploads/...` langsung → 403; path traversal → 404 | PASS |
| Upload: PDF ber-JavaScript, JS tersembunyi di object stream, `.php` diganti `.pdf`, PNG berisi PHP, GIF diganti `.jpg` → ditolak | PASS |
| Upload: 22 dokumen asli yang ada → tidak ada yang salah tolak | PASS |
| TKA SELESAI tidak bisa diedit/dihapus; nomor surat hanya saat SELESAI | PASS |
| CSP: halaman perusahaan, admin, kasi, operator, beranda tanpa pelanggaran; skrip & kirim data ke domain asing diblokir | PASS |
| Alur approval Kasi → Kabid tercatat dengan identitas & waktu | PASS |

### Diuji 14 Des 2026 (fitur QR, pengingat, laporan perubahan, statistik)

| Uji | Hasil |
|-----|-------|
| QR di PDF dipindai → URL verifikasi benar → "Surat Sah"; kode salah / bukan heksadesimal → 404 | PASS |
| `/tugas/harian` tanpa token / token salah → 404; `/cron/run` lewat HTTP → 404 | PASS |
| Pengingat dijalankan dua kali → kiriman kedua 0 (tidak dobel); email & WhatsApp diuji ke server tiruan | PASS |
| Laporan berhenti tanpa konfirmasi, alasan di luar daftar, atau tanggal terlalu jauh → ditolak, status tetap Aktif | PASS |
| TKA berhenti → QR "Surat Tidak Berlaku Lagi"; form laporan tidak bisa dibuka lagi | PASS |
| `/statistik` oleh perusahaan & tamu → dialihkan ke login; parameter tahun berisi SQL → diabaikan | PASS |

### Tahap berikutnya

| # | Uji | Alat / cara |
|---|-----|-------------|
| 10.1 | SQL Injection | `sqlmap -u "https://staging/..." --forms --crawl=2 --batch --level=2` |
| 10.2 | XSS | Isi `<script>alert(1)</script>` dan `"><img src=x onerror=alert(1)>` di nama perusahaan, nama TKA, chat, catatan approval; cek juga PDF/Excel/Word ekspor |
| 10.4 | Authentication | Uji MFA & reset password via OTP email (butuh SMTP aktif) |
| 10.9 | Vulnerability assessment | **OWASP ZAP** baseline + full scan dengan login tiap role: `docker run -t zaproxy/zap-stable zap-baseline.py -t https://staging/` |
| 10.10 | Penetration testing | Pihak independen: **CSIRT/Diskominfo daerah** atau **BSSN** (instansi pemerintah), sebelum go-live resmi. Serahkan hasil di atas supaya pentest fokus ke logika bisnis approval. |

Catat setiap uji: tanggal, penguji, PASS/FAIL, bukti screenshot — lampirkan di laporan serah terima.

---

## Prioritas penerapan

| Prioritas | Komponen | Status |
|-----------|----------|--------|
| P0 | Authentication & Authorization | ✅ |
| P0 | RBAC berdasarkan jabatan | ✅ |
| P0 | SQL Injection Prevention | ✅ · 🧪 sqlmap |
| P0 | XSS & CSRF Protection | ✅ · 🧪 uji XSS manual |
| P0 | HTTPS & Session Security | ✅ · 🖥️ sertifikat |
| P0 | Proteksi dokumen TKA | ✅ · 🖥️ ClamAV |
| P0 | Validasi persetujuan berjenjang | ✅ |
| P0 | Audit Log | ✅ · 🖥️ jalankan migrasi 2026_12_11 |
| P0 | Database Backup | 🖥️ jadwalkan `backup.sh` |
| P1 | MFA | ✅ · 🖥️ isi `MFA_ROLES` |
| P1 | Security Headers | ✅ |
| P1 | Vulnerability Scanning | 🧪 ZAP + `composer audit` |
| P1 | Penetration Testing | 🧪 BSSN / CSIRT |
| P1 | Monitoring & Alerting | ✅ `/health` · 🖥️ daftarkan uptime monitor |
