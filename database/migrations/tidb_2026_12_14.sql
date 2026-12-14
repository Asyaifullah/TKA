-- =====================================================================
--  Migrasi TiDB: 2026-12-14 — QR verifikasi, pengingat masa berlaku,
--  siklus hidup TKA. Isi sama dengan 2026_12_14_verifikasi_pengingat_siklus.sql,
--  tanpa stored procedure (TiDB tidak mendukungnya).
--
--  Cara pakai: TiDB Cloud → SQL Editor → tempel seluruh isi file ini →
--  pilih semua (Ctrl+A) → Run. Aman dijalankan ulang.
-- =====================================================================

ALTER TABLE `tka` ADD COLUMN IF NOT EXISTS `kode_verifikasi` char(32) DEFAULT NULL COMMENT 'Kode QR verifikasi surat';
ALTER TABLE `tka` ADD COLUMN IF NOT EXISTS `kitas_expiry` date DEFAULT NULL COMMENT 'Masa berlaku KITAS';
ALTER TABLE `tka` ADD COLUMN IF NOT EXISTS `notifikasi_expiry` date DEFAULT NULL COMMENT 'Masa berlaku notifikasi';
ALTER TABLE `tka` ADD COLUMN IF NOT EXISTS `status_kerja` enum('AKTIF','BERHENTI') NOT NULL DEFAULT 'AKTIF';
ALTER TABLE `tka` ADD COLUMN IF NOT EXISTS `tanggal_berhenti` date DEFAULT NULL;
ALTER TABLE `tka` ADD COLUMN IF NOT EXISTS `alasan_berhenti` varchar(255) DEFAULT NULL;

-- TiDB tidak menerima "ADD UNIQUE INDEX IF NOT EXISTS"; pakai CREATE INDEX
CREATE UNIQUE INDEX IF NOT EXISTS `uniq_tka_kode_verifikasi` ON `tka` (`kode_verifikasi`);
CREATE INDEX IF NOT EXISTS `idx_tka_status_kerja` ON `tka` (`status`, `status_kerja`);

CREATE TABLE IF NOT EXISTS `tka_mutasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tka_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `jenis` varchar(30) NOT NULL,
  `data_lama` text DEFAULT NULL,
  `data_baru` text DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_mutasi_tka` (`tka_id`, `created_at`),
  KEY `idx_mutasi_jenis` (`jenis`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pengingat_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tka_id` int(11) NOT NULL,
  `jenis` varchar(20) NOT NULL,
  `tanggal_habis` date NOT NULL,
  `batas_hari` smallint(6) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_pengingat` (`tka_id`, `jenis`, `tanggal_habis`, `batas_hari`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SHOW COLUMNS FROM `tka` LIKE 'kode_verifikasi';
