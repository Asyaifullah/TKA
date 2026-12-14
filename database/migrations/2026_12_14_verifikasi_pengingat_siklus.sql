-- =====================================================================
--  Migrasi: 2026-12-14 — QR verifikasi surat, pengingat masa berlaku,
--  siklus hidup TKA (pindah lokasi, perpanjangan, berhenti/pulang).
--
--  1) tka.kode_verifikasi   : kode acak di QR surat → /verifikasi/{kode}
--  2) tka.kitas_expiry,
--     tka.notifikasi_expiry : tanggal habis KITAS & notifikasi (pengingat)
--  3) tka.status_kerja,
--     tka.tanggal_berhenti,
--     tka.alasan_berhenti   : TKA masih bekerja atau sudah dilaporkan berhenti
--  4) tabel tka_mutasi      : riwayat laporan perubahan setelah SELESAI
--  5) tabel pengingat_log   : pengingat yang sudah dikirim (tidak dobel)
--
--  Untuk MySQL/MariaDB. Untuk TiDB pakai tidb_2026_12_14.sql.
--  Aman dijalankan ulang (idempoten). Kode lama tetap jalan bila migrasi
--  ini belum dijalankan; fiturnya saja yang belum aktif.
-- =====================================================================

DROP PROCEDURE IF EXISTS `tka_add_column_if_missing`;
DROP PROCEDURE IF EXISTS `tka_add_index_if_missing2`;
DELIMITER $$
CREATE PROCEDURE `tka_add_column_if_missing`(IN p_table VARCHAR(64), IN p_column VARCHAR(64), IN p_def VARCHAR(500))
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = p_table AND column_name = p_column
  ) THEN
    SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_def);
    PREPARE stmt FROM @ddl;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
  END IF;
END$$

CREATE PROCEDURE `tka_add_index_if_missing2`(IN p_table VARCHAR(64), IN p_index VARCHAR(64), IN p_def VARCHAR(255))
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.statistics
    WHERE table_schema = DATABASE() AND table_name = p_table AND index_name = p_index
  ) THEN
    SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD ', p_def);
    PREPARE stmt FROM @ddl;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
  END IF;
END$$
DELIMITER ;

CALL `tka_add_column_if_missing`('tka', 'kode_verifikasi',   "char(32) DEFAULT NULL COMMENT 'Kode QR verifikasi surat'");
CALL `tka_add_column_if_missing`('tka', 'kitas_expiry',      "date DEFAULT NULL COMMENT 'Masa berlaku KITAS'");
CALL `tka_add_column_if_missing`('tka', 'notifikasi_expiry', "date DEFAULT NULL COMMENT 'Masa berlaku notifikasi'");
CALL `tka_add_column_if_missing`('tka', 'status_kerja',      "enum('AKTIF','BERHENTI') NOT NULL DEFAULT 'AKTIF'");
CALL `tka_add_column_if_missing`('tka', 'tanggal_berhenti',  "date DEFAULT NULL");
CALL `tka_add_column_if_missing`('tka', 'alasan_berhenti',   "varchar(255) DEFAULT NULL");

CALL `tka_add_index_if_missing2`('tka', 'uniq_tka_kode_verifikasi', 'UNIQUE KEY `uniq_tka_kode_verifikasi` (`kode_verifikasi`)');
CALL `tka_add_index_if_missing2`('tka', 'idx_tka_status_kerja',     'KEY `idx_tka_status_kerja` (`status`, `status_kerja`)');

DROP PROCEDURE IF EXISTS `tka_add_column_if_missing`;
DROP PROCEDURE IF EXISTS `tka_add_index_if_missing2`;

CREATE TABLE IF NOT EXISTS `tka_mutasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tka_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL COMMENT 'Pelapor',
  `jenis` varchar(30) NOT NULL COMMENT 'PINDAH_LOKASI | PERPANJANGAN | BERHENTI',
  `data_lama` text DEFAULT NULL COMMENT 'JSON',
  `data_baru` text DEFAULT NULL COMMENT 'JSON',
  `keterangan` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_mutasi_tka` (`tka_id`, `created_at`),
  KEY `idx_mutasi_jenis` (`jenis`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pengingat_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tka_id` int(11) NOT NULL,
  `jenis` varchar(20) NOT NULL COMMENT 'PASPOR | KITAS | NOTIFIKASI',
  `tanggal_habis` date NOT NULL,
  `batas_hari` smallint(6) NOT NULL COMMENT '60, 30, 7, atau 0 (sudah habis)',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pengingat` (`tka_id`, `jenis`, `tanggal_habis`, `batas_hari`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SHOW COLUMNS FROM `tka` LIKE 'kode_verifikasi';
