-- =====================================================
-- DIAGNOSTIK + PERBAIKAN OTOMATIS MIGRASI MULTI-PERANGKAT
-- Jalankan ini jika setelah migrasi Anda masih gagal menyimpan
-- transaksi service ("tidak bisa menyimpan perangkat").
--
-- Skrip ini AMAN dijalankan berkali-kali (setiap langkah mengecek
-- dulu apakah sudah beres sebelum mengubah apa pun).
-- TETAP disarankan backup dulu: mysqldump -u root -p service_elektronik > backup.sql
-- =====================================================

-- ---------- LANGKAH 0: DIAGNOSTIK (lihat dulu kondisi Anda saat ini) ----------
SELECT
    (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='service_devices') AS tabel_service_devices_ada,
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='service_items' AND COLUMN_NAME='service_id') AS kolom_service_id_masih_ada,
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='service_items' AND COLUMN_NAME='service_device_id') AS kolom_service_device_id_ada,
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='services' AND COLUMN_NAME='jenis_perangkat') AS kolom_lama_jenis_perangkat_masih_ada,
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='services' AND COLUMN_NAME='total_jasa') AS kolom_total_jasa_ada;
-- Baca hasilnya: kalau "kolom_service_id_masih_ada" = 1, itu penyebab utama gagal simpan.
-- Lanjutkan ke langkah-langkah di bawah, skrip akan otomatis memperbaiki apa pun yang belum beres.

-- ---------- LANGKAH 1: Pastikan tabel service_devices ada ----------
CREATE TABLE IF NOT EXISTS service_devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    jenis_perangkat VARCHAR(100) NOT NULL,
    merk VARCHAR(100) DEFAULT NULL,
    nomor_seri VARCHAR(100) DEFAULT NULL,
    kerusakan TEXT NOT NULL,
    teknisi VARCHAR(100) DEFAULT NULL,
    status ENUM('diterima','proses','menunggu_sparepart','selesai','diambil','batal') NOT NULL DEFAULT 'diterima',
    biaya_jasa DECIMAL(15,2) NOT NULL DEFAULT 0,
    garansi_hari INT NOT NULL DEFAULT 0,
    tanggal_selesai DATE DEFAULT NULL,
    catatan TEXT,
    urutan INT NOT NULL DEFAULT 0,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Buat index nomor_seri kalau belum ada (supaya aman diulang, tidak pakai CREATE INDEX polos)
SET @index_ada := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'service_devices' AND INDEX_NAME = 'idx_service_devices_nomor_seri'
);
SET @sql := IF(@index_ada = 0,
    'CREATE INDEX idx_service_devices_nomor_seri ON service_devices(nomor_seri)',
    'SELECT "index nomor_seri sudah ada, dilewati"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------- LANGKAH 2: Kalau service_devices baru dibuat & masih kosong padahal ada data invoice lama, pindahkan ----------
-- (dibungkus dynamic SQL supaya query TIDAK divalidasi/parse kalau kolom jenis_perangkat sudah tidak ada di services -
--  MySQL tetap mengecek nama kolom di SELECT list walau ada WHERE EXISTS, makanya harus begini)
SET @kolom_lama_ada := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='services' AND COLUMN_NAME='jenis_perangkat');
SET @sql := IF(@kolom_lama_ada > 0,
    'INSERT INTO service_devices (service_id, jenis_perangkat, merk, nomor_seri, kerusakan, teknisi, status, biaya_jasa, garansi_hari, tanggal_selesai, urutan)
     SELECT s.id, s.jenis_perangkat, s.merk, s.nomor_seri, s.kerusakan, s.teknisi, s.status, s.biaya_jasa, s.garansi_hari, s.tanggal_selesai, 0
     FROM services s
     WHERE NOT EXISTS (SELECT 1 FROM service_devices sd WHERE sd.service_id = s.id)',
    'SELECT "kolom jenis_perangkat sudah tidak ada di services (sudah termigrasi), dilewati" AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------- LANGKAH 3: Tambah kolom service_device_id di service_items kalau belum ada ----------
SET @kolom_ada := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='service_items' AND COLUMN_NAME='service_device_id');
SET @sql := IF(@kolom_ada = 0, 'ALTER TABLE service_items ADD COLUMN service_device_id INT NULL AFTER id', 'SELECT "kolom service_device_id sudah ada, dilewati"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------- LANGKAH 4: Isi service_device_id dari mapping service_id -> service_devices (kalau kolom service_id lama masih ada) ----------
SET @kolom_service_id_ada := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='service_items' AND COLUMN_NAME='service_id');
SET @sql := IF(@kolom_service_id_ada > 0,
    'UPDATE service_items si JOIN service_devices sd ON sd.service_id = si.service_id SET si.service_device_id = sd.id WHERE si.service_device_id IS NULL',
    'SELECT "kolom service_id lama sudah tidak ada, dilewati"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Cek dulu sebelum lanjut: pastikan TIDAK ADA baris yang masih NULL
SELECT COUNT(*) AS baris_belum_termapping FROM service_items WHERE service_device_id IS NULL;
-- Kalau hasilnya lebih dari 0, STOP, jangan lanjut ke langkah 5 & 6 (hubungi untuk bantuan lanjutan).

-- ---------- LANGKAH 5: Cari & hapus foreign key LAMA (service_id -> services) secara otomatis, apa pun namanya ----------
SET @fk_name := (
    SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'service_items'
      AND COLUMN_NAME = 'service_id' AND REFERENCED_TABLE_NAME = 'services'
    LIMIT 1
);
SET @sql := IF(@fk_name IS NOT NULL,
    CONCAT('ALTER TABLE service_items DROP FOREIGN KEY `', @fk_name, '`'),
    'SELECT "tidak ada foreign key lama ke services, dilewati"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------- LANGKAH 6: Jadikan service_device_id wajib diisi, hapus kolom service_id lama, tambah FK baru ----------
SET @kolom_service_id_ada2 := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='service_items' AND COLUMN_NAME='service_id');

SET @sql := 'ALTER TABLE service_items MODIFY service_device_id INT NOT NULL';
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF(@kolom_service_id_ada2 > 0, 'ALTER TABLE service_items DROP COLUMN service_id', 'SELECT "kolom service_id sudah tidak ada, dilewati"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @fk_baru_ada := (
    SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'service_items'
      AND COLUMN_NAME = 'service_device_id' AND REFERENCED_TABLE_NAME = 'service_devices'
);
SET @sql := IF(@fk_baru_ada = 0,
    'ALTER TABLE service_items ADD CONSTRAINT fk_service_items_device FOREIGN KEY (service_device_id) REFERENCES service_devices(id) ON DELETE CASCADE',
    'SELECT "foreign key ke service_devices sudah ada, dilewati"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------- LANGKAH 7: Rapikan tabel services (rename biaya_jasa -> total_jasa, hapus kolom yang sudah pindah) ----------
SET @kolom_biaya_jasa_ada := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='services' AND COLUMN_NAME='biaya_jasa');
SET @sql := IF(@kolom_biaya_jasa_ada > 0, 'ALTER TABLE services CHANGE biaya_jasa total_jasa DECIMAL(15,2) NOT NULL DEFAULT 0', 'SELECT "kolom total_jasa sudah beres, dilewati"');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='services' AND COLUMN_NAME='jenis_perangkat') > 0, 'ALTER TABLE services DROP COLUMN jenis_perangkat', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='services' AND COLUMN_NAME='merk') > 0, 'ALTER TABLE services DROP COLUMN merk', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='services' AND COLUMN_NAME='nomor_seri') > 0, 'ALTER TABLE services DROP COLUMN nomor_seri', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='services' AND COLUMN_NAME='kerusakan') > 0, 'ALTER TABLE services DROP COLUMN kerusakan', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='services' AND COLUMN_NAME='teknisi') > 0, 'ALTER TABLE services DROP COLUMN teknisi', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='services' AND COLUMN_NAME='status') > 0, 'ALTER TABLE services DROP COLUMN status', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql := IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='services' AND COLUMN_NAME='garansi_hari') > 0, 'ALTER TABLE services DROP COLUMN garansi_hari', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------- LANGKAH 8: Verifikasi akhir ----------
SELECT
    (SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='service_devices') AS harus_1_service_devices_ada,
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='service_items' AND COLUMN_NAME='service_id') AS harus_0_service_id_lama_hilang,
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='service_items' AND COLUMN_NAME='service_device_id') AS harus_1_service_device_id_ada,
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='services' AND COLUMN_NAME='jenis_perangkat') AS harus_0_kolom_lama_hilang,
    (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='services' AND COLUMN_NAME='total_jasa') AS harus_1_total_jasa_ada;
-- Kalau semua angka sudah sesuai keterangan nama kolomnya (harus_1 = 1, harus_0 = 0), migrasi selesai dengan benar.
-- Coba lagi simpan transaksi service di aplikasi.

-- =====================================================
-- BONUS: Cek sparepart yang harga jualnya masih 0 (kemungkinan penyebab
-- "sparepart tidak ada harga jual" saat memilihnya di form transaksi)
-- =====================================================
SELECT id, kode, nama, harga_beli, harga_jual, stok
FROM spareparts
WHERE harga_jual = 0 OR harga_jual IS NULL
ORDER BY nama;
-- Kalau ada baris muncul di sini, itu memang datanya belum diisi harga jualnya.
-- Perbaiki lewat menu Stok Sparepart > Edit pada tiap item yang tampil di atas,
-- atau update massal lewat Import CSV (kolom harga_jual wajib berisi angka > 0).

