-- =====================================================
-- MIGRASI: TAMBAH KOLOM TOKEN VERIFIKASI (untuk Invoice TTE + QR Code)
-- Aman dijalankan berkali-kali.
-- WAJIB backup dulu: mysqldump -u root -p service_elektronik > backup.sql
-- =====================================================

-- LANGKAH 1: Tambah kolom verify_token kalau belum ada
SET @kolom_ada := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'verify_token'
);
SET @sql := IF(@kolom_ada = 0,
    'ALTER TABLE services ADD COLUMN verify_token VARCHAR(64) DEFAULT NULL AFTER catatan',
    'SELECT "kolom verify_token sudah ada, dilewati"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- LANGKAH 2: Tambah unique index kalau belum ada
SET @index_ada := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND INDEX_NAME = 'idx_services_verify_token'
);
SET @sql := IF(@index_ada = 0,
    'CREATE UNIQUE INDEX idx_services_verify_token ON services(verify_token)',
    'SELECT "index verify_token sudah ada, dilewati"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- LANGKAH 3: Isi token untuk invoice LAMA yang belum punya token
-- (MySQL 8.0+/MariaDB 10.2+ punya fungsi UUID() bawaan, aman dipakai)
UPDATE services SET verify_token = REPLACE(UUID(), '-', '') WHERE verify_token IS NULL;

-- LANGKAH 4: Verifikasi akhir
SELECT COUNT(*) AS jumlah_invoice_belum_ada_token FROM services WHERE verify_token IS NULL;
-- Hasil di atas harus 0. Kalau sudah 0, migrasi selesai dengan benar.
