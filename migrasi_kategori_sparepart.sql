-- =====================================================
-- MIGRASI: KATEGORI SPAREPART JADI TABEL TERPISAH (dengan CRUD)
-- Aman dijalankan berkali-kali (tiap langkah cek kondisi dulu).
-- WAJIB BACKUP DULU: mysqldump -u root -p service_elektronik > backup.sql
-- =====================================================

-- ---------- LANGKAH 1: Buat tabel kategori_sparepart kalau belum ada ----------
CREATE TABLE IF NOT EXISTS kategori_sparepart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(80) NOT NULL UNIQUE,
    keterangan VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------- LANGKAH 2: Kalau kolom lama "kategori" (teks bebas) masih ada di spareparts, migrasikan ----------
SET @kolom_lama_ada := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'spareparts' AND COLUMN_NAME = 'kategori'
);

-- 2a. Pindahkan setiap nilai kategori teks yang unik & tidak kosong ke tabel kategori_sparepart
SET @sql := IF(@kolom_lama_ada > 0,
    'INSERT INTO kategori_sparepart (nama)
     SELECT DISTINCT TRIM(kategori) FROM spareparts
     WHERE kategori IS NOT NULL AND TRIM(kategori) <> ""
       AND TRIM(kategori) NOT IN (SELECT nama FROM kategori_sparepart)',
    'SELECT "kolom kategori lama sudah tidak ada, dilewati" AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2b. Tambah kolom kategori_id kalau belum ada
SET @kolom_id_ada := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'spareparts' AND COLUMN_NAME = 'kategori_id'
);
SET @sql := IF(@kolom_id_ada = 0, 'ALTER TABLE spareparts ADD COLUMN kategori_id INT DEFAULT NULL AFTER nama', 'SELECT "kolom kategori_id sudah ada, dilewati"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2c. Isi kategori_id berdasarkan pencocokan nama teks lama -> tabel kategori_sparepart
SET @sql := IF(@kolom_lama_ada > 0,
    'UPDATE spareparts sp
     JOIN kategori_sparepart ks ON ks.nama = TRIM(sp.kategori)
     SET sp.kategori_id = ks.id
     WHERE sp.kategori IS NOT NULL AND TRIM(sp.kategori) <> ""',
    'SELECT "tidak perlu isi ulang kategori_id, kolom lama sudah tidak ada" AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------- LANGKAH 3: Hapus kolom teks lama & tambah foreign key ----------
SET @sql := IF(@kolom_lama_ada > 0, 'ALTER TABLE spareparts DROP COLUMN kategori', 'SELECT "kolom kategori lama sudah tidak ada, dilewati"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk_ada := (
    SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'spareparts'
      AND COLUMN_NAME = 'kategori_id' AND REFERENCED_TABLE_NAME = 'kategori_sparepart'
);
SET @sql := IF(@fk_ada = 0,
    'ALTER TABLE spareparts ADD CONSTRAINT fk_spareparts_kategori FOREIGN KEY (kategori_id) REFERENCES kategori_sparepart(id) ON DELETE SET NULL',
    'SELECT "foreign key kategori_id sudah ada, dilewati"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------- LANGKAH 4: Verifikasi ----------
SELECT
    (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='kategori_sparepart') AS harus_1_tabel_kategori_ada,
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='spareparts' AND COLUMN_NAME='kategori') AS harus_0_kolom_lama_hilang,
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='spareparts' AND COLUMN_NAME='kategori_id') AS harus_1_kolom_baru_ada,
    (SELECT COUNT(*) FROM kategori_sparepart) AS jumlah_kategori_terbentuk;

SELECT id, kode, nama, kategori_id FROM spareparts WHERE kategori_id IS NULL;
-- Baris yang muncul di atas berarti sparepart tsb belum punya kategori (wajar kalau memang
-- sebelumnya kolom kategorinya kosong). Bisa diisi manual lewat menu Edit Sparepart.
