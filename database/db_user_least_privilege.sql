-- =====================================================================
--  User database dengan HAK MINIMUM untuk aplikasi SITLAKEB TKA
--
--  Jalankan SEKALI sebagai root/DBA (ganti nama DB, host & password):
--    mysql -u root -p < database/db_user_least_privilege.sql
--  Lalu isi .env:  DB_USER=sitlakeb_app  DB_PASS=<password di bawah>
--
--  Prinsip:
--   - Aplikasi TIDAK memakai root dan tidak bisa CREATE/DROP/ALTER/GRANT.
--     Migrasi (database/migrations/*.sql) dijalankan admin dengan akun DBA.
--   - Audit log (admin_logs) hanya bisa DITAMBAH & DIBACA oleh aplikasi:
--     bila aplikasi dibobol, jejak audit tetap tidak bisa diubah/dihapus.
--   - Riwayat approval (approval_log) tidak bisa DIHAPUS oleh aplikasi.
--     (Hapus berantai karena FK CASCADE tetap dijalankan oleh MySQL.)
--   - 'localhost' = aplikasi & database satu server. Bila beda server,
--     ganti dengan IP server aplikasi, JANGAN '%'.
-- =====================================================================


CREATE USER IF NOT EXISTS 'sitlakeb_app'@'localhost'
    IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_ACAK_PANJANG';

-- Tabel data biasa: baca/tulis penuh
GRANT SELECT, INSERT, UPDATE, DELETE ON `experimen_tka`.`users`           TO 'sitlakeb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `experimen_tka`.`tka`             TO 'sitlakeb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `experimen_tka`.`berkas`          TO 'sitlakeb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `experimen_tka`.`notifications`   TO 'sitlakeb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `experimen_tka`.`chat_messages`   TO 'sitlakeb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `experimen_tka`.`ci_sessions`     TO 'sitlakeb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `experimen_tka`.`rate_limits`     TO 'sitlakeb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE, DELETE ON `experimen_tka`.`security_attempts` TO 'sitlakeb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE         ON `experimen_tka`.`surat_template`  TO 'sitlakeb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE         ON `experimen_tka`.`approval_sla`    TO 'sitlakeb_app'@'localhost';

-- Riwayat: approval_log butuh UPDATE untuk penanda SLA (warned/overdue/eskalasi), tanpa DELETE
GRANT SELECT, INSERT, UPDATE         ON `experimen_tka`.`approval_log`    TO 'sitlakeb_app'@'localhost';
GRANT SELECT, INSERT, UPDATE         ON `experimen_tka`.`escalation_log`  TO 'sitlakeb_app'@'localhost';

-- Audit log: hanya tambah & baca
GRANT SELECT, INSERT                 ON `experimen_tka`.`admin_logs`      TO 'sitlakeb_app'@'localhost';

FLUSH PRIVILEGES;

-- Cek hasil:  SHOW GRANTS FOR 'sitlakeb_app'@'localhost';
