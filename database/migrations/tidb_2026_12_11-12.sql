-- =====================================================================
--  Migrasi 2026-12-11 (audit log) + 2026-12-12 (satu akun satu perangkat)
--  VERSI TiDB (demo Vercel). TiDB tidak mendukung stored procedure, jadi
--  file MySQL di folder ini tidak bisa dipakai di sana.
--  Jalankan di TiDB Cloud > SQL Editor (pilih database aplikasi dulu).
--  Aman dijalankan ulang.
-- =====================================================================

-- 2026_12_12: penanda sesi aktif (WAJIB, tanpa ini satu akun bisa login di banyak perangkat)
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `session_token` char(64) DEFAULT NULL
  COMMENT 'SHA-256 penanda sesi aktif (satu akun = satu perangkat)';

-- 2026_12_11: audit log untuk semua pengguna (login gagal tidak punya admin_id)
ALTER TABLE `admin_logs` MODIFY `admin_id` int(11) DEFAULT NULL;
ALTER TABLE `admin_logs` ADD INDEX IF NOT EXISTS `idx_logs_created` (`created_at`);
ALTER TABLE `admin_logs` ADD INDEX IF NOT EXISTS `idx_logs_action` (`action`, `created_at`);
ALTER TABLE `admin_logs` ADD INDEX IF NOT EXISTS `idx_logs_target` (`target_type`, `target_id`);

-- Cek hasil: harus muncul satu baris session_token
SHOW COLUMNS FROM `users` LIKE 'session_token';
