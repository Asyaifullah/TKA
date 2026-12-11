-- =====================================================================
--  Migrasi: 2026-12-12 — Satu akun hanya boleh login di satu perangkat
--  Kolom users.session_token menyimpan hash penanda sesi yang aktif.
--  Login baru menggantinya (perangkat lama otomatis keluar); ganti/reset
--  password mengosongkannya (semua perangkat keluar).
--  WAJIB dijalankan sebelum kode versi ini di-deploy.
--  Aman dijalankan ulang (idempoten).
-- =====================================================================

DROP PROCEDURE IF EXISTS `tka_add_session_token`;
DELIMITER $$
CREATE PROCEDURE `tka_add_session_token`()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.columns
    WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'session_token'
  ) THEN
    ALTER TABLE `users`
      ADD COLUMN `session_token` char(64) DEFAULT NULL
      COMMENT 'SHA-256 penanda sesi aktif (satu akun = satu perangkat)';
  END IF;
END$$
DELIMITER ;

CALL `tka_add_session_token`();
DROP PROCEDURE IF EXISTS `tka_add_session_token`;
