-- =====================================================================
--  Migrasi: 2026-12-10 — Perbaikan keamanan & bug skema
--  Jalankan SEKALI pada database yang sudah ada (phpMyAdmin > tab SQL,
--  atau: mysql -u root -p nama_database < 2026_12_10_security_hardening.sql)
--  Aman dijalankan ulang (idempoten): setiap langkah memeriksa dulu
--  apakah perubahan sudah ada.
-- =====================================================================

-- 1) Tabel pembatas percobaan login/OTP (anti brute force)
CREATE TABLE IF NOT EXISTS `rate_limits` (
  `rl_key` varchar(120) NOT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `expires_at` int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (`rl_key`),
  KEY `idx_rl_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2) BUG: approval_log.status hanya menerima 'approve'/'reject', padahal aplikasi
--    juga mencatat tahap antrian (MENUNGGU_KASI, dst.) untuk SLA. Di MySQL 8
--    (strict mode) insert tersebut gagal. Ubah menjadi VARCHAR.
ALTER TABLE `approval_log`
  MODIFY `status` varchar(20) NOT NULL,
  MODIFY `role` varchar(20) NOT NULL DEFAULT '';

-- 3) BUG: notifikasi dari proses approval & cron tidak mengisi judul,
--    sedangkan kolom title NOT NULL tanpa default.
ALTER TABLE `notifications`
  MODIFY `title` varchar(255) NOT NULL DEFAULT '';

-- 4) Baris pengaturan surat (id = 1) wajib ada
INSERT INTO `surat_template` (`id`, `kepala_dinas`, `nip_kepala_dinas`)
SELECT 1, 'Kepala Dinas', '-' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `surat_template` WHERE `id` = 1);

-- 4b) Pengaturan SLA default per level (bila tabel masih kosong)
INSERT IGNORE INTO `approval_sla` (`level`, `nama_level`, `sla_jam`, `reminder_jam`) VALUES
  (1, 'Kasi', 24, 4), (2, 'Kabid', 24, 4), (3, 'Sekdis', 24, 4), (4, 'Kadis', 24, 4);

-- 5) Indeks untuk mempercepat dashboard, notifikasi, dan chat
DROP PROCEDURE IF EXISTS `tka_add_index_if_missing`;
DELIMITER $$
CREATE PROCEDURE `tka_add_index_if_missing`(IN p_table VARCHAR(64), IN p_index VARCHAR(64), IN p_cols VARCHAR(255))
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = p_table AND index_name = p_index
  ) THEN
    SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD KEY `', p_index, '` (', p_cols, ')');
    PREPARE stmt FROM @ddl;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
  END IF;
END$$
DELIMITER ;

CALL `tka_add_index_if_missing`('tka',           'idx_tka_status_created', '`status`, `created_at`');
CALL `tka_add_index_if_missing`('approval_log',  'idx_al_status_role',     '`status`, `role`');
CALL `tka_add_index_if_missing`('notifications', 'idx_notif_user_read',    '`user_id`, `is_read`');
CALL `tka_add_index_if_missing`('chat_messages', 'idx_chat_to_read',       '`to_user_id`, `is_read_admin`');
DROP PROCEDURE IF EXISTS `tka_add_index_if_missing`;

-- 6) Bersihkan sesi kedaluwarsa (opsional, aman)
DELETE FROM `ci_sessions` WHERE `timestamp` < UNIX_TIMESTAMP() - 86400;

-- CATATAN: jawaban pertanyaan keamanan lama (teks biasa) akan otomatis
-- di-hash oleh aplikasi saat pengguna berhasil menjawab berikutnya.
