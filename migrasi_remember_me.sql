-- =====================================================
-- MIGRASI: TAMBAH KOLOM REMEMBER TOKEN (fitur "Ingat Saya" saat login)
-- Aman dijalankan berkali-kali.
-- WAJIB backup dulu: mysqldump -u root -p service_elektronik > backup.sql
-- =====================================================

SET @kolom_token_ada := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'remember_token'
);
SET @sql := IF(@kolom_token_ada = 0,
    'ALTER TABLE users ADD COLUMN remember_token VARCHAR(64) DEFAULT NULL AFTER role',
    'SELECT "kolom remember_token sudah ada, dilewati"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @kolom_exp_ada := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'remember_expires'
);
SET @sql := IF(@kolom_exp_ada = 0,
    'ALTER TABLE users ADD COLUMN remember_expires DATETIME DEFAULT NULL AFTER remember_token',
    'SELECT "kolom remember_expires sudah ada, dilewati"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Verifikasi akhir
SELECT COUNT(*) AS harus_1_kolom_remember_token_ada
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'remember_token';
