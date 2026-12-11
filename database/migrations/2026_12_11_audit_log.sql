-- =====================================================================
--  Migrasi: 2026-12-11 — Audit log seluruh pengguna
--  Tabel admin_logs sekarang mencatat aktivitas SEMUA pengguna (login,
--  logout, perubahan data, unggah/unduh berkas, approval), jadi cepat
--  bertambah. Tambah indeks agar halaman log & pencarian tetap cepat.
--  Aman dijalankan ulang (idempoten).
-- =====================================================================

-- 1) Pelaku boleh kosong (NULL): login gagal / tamu belum punya ID, dan
--    FK fk_adminlog_admin memakai ON DELETE SET NULL (log tetap ada saat
--    akun dihapus). Di sebagian database lama kolom ini masih NOT NULL.
ALTER TABLE `admin_logs` MODIFY `admin_id` int(11) DEFAULT NULL;

-- 2) Indeks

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

CALL `tka_add_index_if_missing`('admin_logs', 'idx_logs_created', '`created_at`');
CALL `tka_add_index_if_missing`('admin_logs', 'idx_logs_action',  '`action`, `created_at`');
CALL `tka_add_index_if_missing`('admin_logs', 'idx_logs_target',  '`target_type`, `target_id`');

DROP PROCEDURE IF EXISTS `tka_add_index_if_missing`;
