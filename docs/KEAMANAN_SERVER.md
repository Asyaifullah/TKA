# Keamanan Server, Deployment & Pengujian — SITLAKEB TKA

Dokumen ini untuk admin server / tim IT yang men-deploy aplikasi.
Bagian **A** = sudah ditangani di kode. Bagian **B** = WAJIB dikerjakan di server
(tidak bisa diatur dari kode). Bagian **C** = rencana pengujian keamanan.

Setelah setiap deploy, jalankan:

```bash
bash scripts/security-check.sh https://alamat-aplikasi/
```

---

## A. Sudah ditangani di kode

| No | Kontrol | Di mana |
|----|---------|---------|
| 9.1 | Debug mode mati di production (default `CI_ENV=production`, `display_errors=0`, `db_debug` hanya di development) | `index.php`, `application/config/database.php` |
| 9.2 | File konfigurasi dilindungi: rahasia di `.env` (tidak di-commit), `.env`/`.sql`/`.json`/`.pem`/`.md`/`.sh`/backup ditolak Apache | `.htaccess`, `.gitignore` |
| 9.3 | Direktori aplikasi dibatasi: `application`, `system`, `vendor`, `database`, `docs`, `scripts`, `.git` → 403; listing folder mati; `uploads/` hanya lewat controller yang cek login & hak akses, PHP tidak dieksekusi di sana | `.htaccess`, `uploads/.htaccess`, `Files.php` |
| 9.4 | Library: `composer audit` bersih (Des 2026) | `composer.lock` |
| 9.6 | HTTPS: HTTP otomatis dialihkan ke HTTPS (kecuali localhost/.test), HSTS, cookie `Secure`+`HttpOnly`+`SameSite` | `.htaccess`, `MY_Controller.php`, `config.php` |
| 9.8 | Header `X-Powered-By` dihapus, `ServerSignature Off`, halaman error tidak menampilkan detail teknis | `.htaccess`, `MY_Controller.php` |
| 9.9 | Endpoint monitoring `GET /health` → `200 {"status":"ok"}` / `503` bila database mati | `Health.php` |
| 9.10 | Skrip backup database + uploads dengan rotasi 14 hari | `scripts/backup.sh` |
| 9.7 | Skrip pengatur izin file | `scripts/set-permissions.sh` |

---

## B. Wajib dikerjakan di server (checklist deploy)

### 9.1 Debug mode
- [ ] `.env` server: `CI_ENV=production`, `APP_URL=https://...` (diisi lengkap), `ENCRYPTION_KEY` acak 64 karakter.
- [ ] `php.ini`: `display_errors = Off`, `log_errors = On`.

### 9.4 Perbarui PHP & library
- [ ] PHP versi yang masih didukung (8.3/8.4) dan selalu update patch: `sudo apt update && sudo apt upgrade`.
- [ ] Deploy dengan `composer install --no-dev --optimize-autoloader` (paket test tidak ikut).
- [ ] Tiap bulan: `composer audit` dan `composer update` untuk paket yang rentan.

### 9.5 Firewall (Ubuntu, `ufw`)
```bash
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow 22/tcp      # SSH — lebih baik batasi ke IP kantor: ufw allow from 1.2.3.4 to any port 22
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw enable
```
- [ ] MySQL (3306) **jangan** dibuka ke internet; `bind-address = 127.0.0.1` di `my.cnf`.
- [ ] SSH: login pakai key, `PermitRootLogin no`, `PasswordAuthentication no`.
- [ ] Pasang `fail2ban` untuk SSH.

### 9.6 HTTPS
- [ ] Sertifikat gratis: `sudo certbot --apache -d sitlakeb.domain.go.id` (perpanjang otomatis).
- [ ] Cek nilai di https://www.ssllabs.com/ssltest/ — target **A**.

### 9.7 Permission file
```bash
sudo bash scripts/set-permissions.sh www-data
```
Hasilnya: kode 640/750 milik admin (web server hanya bisa baca); hanya `uploads/`,
`application/cache`, `application/logs` yang bisa ditulis web server. `.env` = 640.

### 9.8 Sembunyikan versi server
- [ ] Apache (`/etc/apache2/conf-available/security.conf`):
  ```apache
  ServerTokens Prod
  ServerSignature Off
  TraceEnable Off
  ```
- [ ] `php.ini`: `expose_php = Off`
- [ ] `sudo systemctl reload apache2`, lalu `security-check.sh` harus PASS di "header Server".

### 9.9 Monitoring
- [ ] Daftarkan `https://.../health` di UptimeRobot / Better Stack / Uptime Kuma (cek tiap 5 menit, notifikasi ke email/Telegram admin).
- [ ] Cron SLA berjalan: `*/15 * * * * cd /var/www/sitlakeb && php index.php cron run >> /var/log/sitlakeb-cron.log 2>&1`
- [ ] Pantau log: `application/logs/` (error aplikasi), `/var/log/apache2/error.log`.
- [ ] Pantau sisa disk (folder `uploads/` dan backup bertambah terus).

### 9.10 Backup & disaster recovery
- [ ] Jadwal harian: `30 1 * * * cd /var/www/sitlakeb && bash scripts/backup.sh >> /var/log/sitlakeb-backup.log 2>&1`
- [ ] Salin backup ke **lokasi lain** (server lain / cloud) — backup di server yang sama ikut hilang bila server rusak.
- [ ] **Uji pemulihan tiap 3 bulan** ke server/database uji:
  ```bash
  gunzip -c db-YYYYmmdd-HHMM.sql.gz | mysql -u USER -p NAMA_DB_UJI
  tar -xzf uploads-YYYYmmdd-HHMM.tar.gz -C /var/www/sitlakeb-uji
  ```
- [ ] Target: RPO (data hilang maks.) = 24 jam, RTO (waktu pulih) = 4 jam.
- [ ] Simpan salinan `.env` produksi di brankas sandi (bukan di git).
- [ ] Deploy di Vercel + TiDB + Supabase: aktifkan backup otomatis di TiDB Cloud & Supabase, `scripts/backup.sh` tidak berlaku.

---

## C. Pengujian keamanan (poin 10)

**Aturan:** jalankan uji aktif (ZAP active scan, sqlmap, upload berbahaya) **hanya ke
server staging / Laragon lokal**, bukan produksi — uji ini mengirim ribuan request dan
bisa mengotori data. Ke produksi cukup `security-check.sh`.

### Tahap 1 — Otomatis, bisa sekarang (gratis)

| Uji | Alat | Cara |
|-----|------|------|
| Konfigurasi & header | `scripts/security-check.sh` | Tiap deploy |
| Vulnerability assessment | **OWASP ZAP** (Baseline lalu Full Scan, login sebagai tiap role) | `docker run -t zaproxy/zap-stable zap-baseline.py -t https://staging/` |
| SQL Injection | **sqlmap** ke form login, pencarian, filter | `sqlmap -u "https://staging/..." --forms --crawl=2 --batch --level=2` |
| Library | `composer audit` | Bulanan |
| SSL/TLS | SSL Labs | Setelah pasang sertifikat |

### Tahap 2 — Manual (checklist per fitur, ±1 hari)

Siapkan 2 akun **perusahaan** (A & B), 1 **operator**, 1 **approver**, 1 **admin**.

| # | Uji | Langkah | Hasil yang benar |
|---|-----|---------|------------------|
| 10.1 | SQL Injection | Isi `' OR 1=1 -- ` dan `"` di login, pencarian, filter | Ditolak / error umum, tidak login, tidak ada pesan SQL |
| 10.2 | XSS | Isi `<script>alert(1)</script>` dan `"><img src=x onerror=alert(1)>` di nama perusahaan, nama TKA, chat, catatan approval | Teks tampil apa adanya, tidak ada popup — cek juga di PDF/Excel/Word ekspor |
| 10.3 | CSRF | Buat file HTML di situs lain yang mem-POST form ke aplikasi; buka link hapus tanpa `_t` | Ditolak 403 |
| 10.4 | Authentication | Salah password 10× (rate limit?), OTP salah/kedaluwarsa, reset password, logout lalu tombol Back | Terkunci sementara, OTP sekali pakai, Back tidak menampilkan data |
| 10.5 | Authorization | Login perusahaan lalu buka URL `/admin/...`, `/approval/...`, `/operator/...` | Ditolak |
| 10.6 | Session | Cookie berubah setelah login (session fixation); idle 2 jam → logout; logout menghapus sesi di server | Sesuai |
| 10.7 | File upload | Unggah `shell.php`, `shell.php.jpg`, gambar berisi kode PHP, file 10 MB, PDF palsu (txt diganti `.pdf`) | Ditolak; tidak ada yang bisa dieksekusi lewat URL |
| 10.8 | Access control (IDOR) | Perusahaan A ganti angka ID di URL detail TKA / berkas `uploads/...` milik B | 403/404, data B tidak tampil — **uji paling penting**, karena menyangkut data paspor/KTP |
| 10.9 | Vulnerability assessment | Hasil ZAP + sqlmap + composer audit dirangkum, perbaiki High/Medium | Tidak ada temuan High |
| 10.10 | Penetration testing | Pihak ketiga | Lihat Tahap 3 |

Catat hasil di tabel: *tanggal, penguji, PASS/FAIL, bukti screenshot*. Ini juga jadi
lampiran laporan serah terima.

### Tahap 3 — Penetration test (sebelum go-live resmi)

Untuk aplikasi pemerintah yang menyimpan data pribadi WNA, minta pentest dari pihak
independen: **CSIRT/Diskominfo daerah** atau **BSSN** (layanan penilaian kerentanan
untuk instansi pemerintah), atau konsultan bersertifikat. Serahkan hasil Tahap 1 & 2
supaya pentest fokus ke logika bisnis (alur approval, eskalasi, hak operator).
