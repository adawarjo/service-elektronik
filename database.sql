-- =====================================================
-- DATABASE: SISTEM PENCATATAN SERVICE ELEKTRONIC
-- =====================================================
CREATE DATABASE IF NOT EXISTS service_elektronik CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE service_elektronik;

-- =====================================================
-- TABEL PENGATURAN TOKO/TEMPAT SERVICE
-- =====================================================
CREATE TABLE settings (
    id INT PRIMARY KEY DEFAULT 1,
    nama_usaha VARCHAR(150) NOT NULL DEFAULT 'ServiceKu Elektronik',
    alamat TEXT DEFAULT NULL,
    telepon VARCHAR(30) DEFAULT NULL,
    whatsapp VARCHAR(30) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    jam_operasional VARCHAR(150) DEFAULT NULL,
    catatan_invoice TEXT DEFAULT NULL,
    logo VARCHAR(255) DEFAULT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO settings (id, nama_usaha, alamat, telepon, whatsapp, email, jam_operasional, catatan_invoice) VALUES
(1, 'ServiceKu Elektronik', 'Jl. Contoh Alamat No. 123, Kota Anda', '021-1234567', '081234567890', 'info@serviceku.test', 'Senin - Sabtu, 08.00 - 17.00', 'Terima kasih telah menggunakan jasa service kami. Simpan invoice ini sebagai bukti servis dan klaim garansi.');

-- =====================================================
-- TABEL USERS (Login Admin/Teknisi)
-- =====================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    role ENUM('admin','kasir','teknisi') NOT NULL DEFAULT 'kasir',
    remember_token VARCHAR(64) DEFAULT NULL,   -- utk fitur "Ingat Saya" (hash token, bukan token asli)
    remember_expires DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Default admin, username: admin | password: admin123
INSERT INTO users (username, password, nama_lengkap, role) VALUES
('admin', '$2b$10$9Iz.S0W6j5/eIGCdAM6jhuNPBcMXg/phR/n49yDUsS/AmSB1.LBP6', 'Administrator', 'admin');

-- =====================================================
-- TABEL PELANGGAN
-- =====================================================
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    telepon VARCHAR(30) NOT NULL,
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- TABEL KATEGORI SPAREPART
-- =====================================================
CREATE TABLE kategori_sparepart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(80) NOT NULL UNIQUE,
    keterangan VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- TABEL SPAREPART (STOK)
-- =====================================================
CREATE TABLE spareparts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(30) NOT NULL UNIQUE,
    nama VARCHAR(150) NOT NULL,
    kategori_id INT DEFAULT NULL,
    satuan VARCHAR(20) DEFAULT 'pcs',
    stok INT NOT NULL DEFAULT 0,
    stok_minimum INT NOT NULL DEFAULT 3,
    harga_beli DECIMAL(15,2) NOT NULL DEFAULT 0,
    harga_jual DECIMAL(15,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori_sparepart(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =====================================================
-- TABEL MUTASI STOK (Riwayat masuk/keluar barang)
-- =====================================================
CREATE TABLE stock_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sparepart_id INT NOT NULL,
    jenis ENUM('masuk','keluar','penyesuaian') NOT NULL,
    qty INT NOT NULL,
    keterangan VARCHAR(255) DEFAULT NULL,
    referensi VARCHAR(50) DEFAULT NULL, -- no invoice service jika keluar krn service
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    user_id INT DEFAULT NULL,
    FOREIGN KEY (sparepart_id) REFERENCES spareparts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABEL SERVICE (Header Invoice/Transaksi Servis)
-- 1 invoice bisa berisi banyak perangkat (lihat tabel service_devices)
-- =====================================================
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_no VARCHAR(30) NOT NULL UNIQUE,
    customer_id INT NOT NULL,
    tanggal_masuk DATE NOT NULL,
    tanggal_selesai DATE DEFAULT NULL,             -- tanggal selesai keseluruhan invoice (opsional)
    total_jasa DECIMAL(15,2) NOT NULL DEFAULT 0,   -- total biaya jasa semua perangkat
    total_sparepart DECIMAL(15,2) NOT NULL DEFAULT 0, -- total sparepart semua perangkat
    diskon_persen DECIMAL(5,2) NOT NULL DEFAULT 0,
    diskon_nominal DECIMAL(15,2) NOT NULL DEFAULT 0,
    total_biaya DECIMAL(15,2) NOT NULL DEFAULT 0,  -- total_jasa + total_sparepart - diskon
    status_bayar ENUM('belum_lunas','lunas','dp') NOT NULL DEFAULT 'belum_lunas',
    jumlah_bayar DECIMAL(15,2) NOT NULL DEFAULT 0,
    catatan TEXT,
    verify_token VARCHAR(64) DEFAULT NULL,         -- token acak utk verifikasi publik invoice (QR code TTE)
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB;

CREATE UNIQUE INDEX idx_services_verify_token ON services(verify_token);

-- =====================================================
-- TABEL PERANGKAT DALAM SATU INVOICE
-- Satu invoice bisa punya banyak baris di sini (1 pelanggan, banyak barang diservis)
-- =====================================================
CREATE TABLE service_devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    jenis_perangkat VARCHAR(100) NOT NULL,       -- TV, Laptop, HP, Kulkas, dll
    merk VARCHAR(100) DEFAULT NULL,
    nomor_seri VARCHAR(100) DEFAULT NULL,        -- SN/IMEI perangkat, bisa diisi via scan barcode
    kerusakan TEXT NOT NULL,
    teknisi VARCHAR(100) DEFAULT NULL,
    status ENUM('diterima','proses','menunggu_sparepart','selesai','diambil','batal') NOT NULL DEFAULT 'diterima',
    biaya_jasa DECIMAL(15,2) NOT NULL DEFAULT 0,   -- biaya jasa untuk perangkat ini
    garansi_hari INT NOT NULL DEFAULT 0,           -- masa garansi (hari), 0 = tanpa garansi
    tanggal_selesai DATE DEFAULT NULL,             -- tanggal selesai perangkat ini (bisa beda2 per barang)
    catatan TEXT,
    urutan INT NOT NULL DEFAULT 0,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_service_devices_nomor_seri ON service_devices(nomor_seri);

-- =====================================================
-- TABEL DETAIL SPAREPART YANG DIPAKAI PER PERANGKAT
-- =====================================================
CREATE TABLE service_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_device_id INT NOT NULL,
    sparepart_id INT NOT NULL,
    qty INT NOT NULL DEFAULT 1,
    harga_satuan DECIMAL(15,2) NOT NULL DEFAULT 0,
    subtotal DECIMAL(15,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (service_device_id) REFERENCES service_devices(id) ON DELETE CASCADE,
    FOREIGN KEY (sparepart_id) REFERENCES spareparts(id)
) ENGINE=InnoDB;

-- =====================================================
-- TABEL PEMBAYARAN (histori pembayaran / DP / pelunasan)
-- =====================================================
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    jumlah DECIMAL(15,2) NOT NULL,
    metode ENUM('tunai','transfer','qris','lainnya') NOT NULL DEFAULT 'tunai',
    keterangan VARCHAR(255) DEFAULT NULL,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================
-- TABEL PENGELUARAN OPERASIONAL (untuk laporan keuangan)
-- =====================================================
CREATE TABLE expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tanggal DATE NOT NULL,
    kategori VARCHAR(80) NOT NULL,   -- listrik, sewa, gaji, pembelian sparepart, lainnya
    deskripsi VARCHAR(255) DEFAULT NULL,
    jumlah DECIMAL(15,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- SAMPLE DATA
-- =====================================================
INSERT INTO customers (nama, telepon, alamat) VALUES
('Budi Santoso', '081234567890', 'Jl. Merdeka No. 10'),
('Siti Aminah', '082345678901', 'Jl. Kenanga No. 5'),
('Andi Wijaya', '083456789012', 'Jl. Melati No. 3');

INSERT INTO kategori_sparepart (nama, keterangan) VALUES
('TV', 'Sparepart untuk televisi'),
('Laptop', 'Sparepart untuk laptop/notebook'),
('HP', 'Sparepart untuk handphone/smartphone'),
('Kulkas', 'Sparepart untuk kulkas/lemari es'),
('Mesin Cuci', 'Sparepart untuk mesin cuci'),
('Elektronik Umum', 'Komponen umum lintas perangkat');

INSERT INTO spareparts (kode, nama, kategori_id, satuan, stok, stok_minimum, harga_beli, harga_jual) VALUES
('SP-001', 'LCD TV 32 inch', (SELECT id FROM kategori_sparepart WHERE nama='TV'), 'pcs', 5, 2, 450000, 650000),
('SP-002', 'Flexible Cable LCD', (SELECT id FROM kategori_sparepart WHERE nama='TV'), 'pcs', 15, 5, 25000, 45000),
('SP-003', 'Baterai Laptop ASUS', (SELECT id FROM kategori_sparepart WHERE nama='Laptop'), 'pcs', 8, 3, 300000, 450000),
('SP-004', 'Keyboard Laptop Universal', (SELECT id FROM kategori_sparepart WHERE nama='Laptop'), 'pcs', 10, 3, 80000, 150000),
('SP-005', 'LCD HP Samsung A12', (SELECT id FROM kategori_sparepart WHERE nama='HP'), 'pcs', 6, 2, 250000, 400000),
('SP-006', 'Kapasitor 400V', (SELECT id FROM kategori_sparepart WHERE nama='Elektronik Umum'), 'pcs', 50, 10, 2000, 5000),
('SP-007', 'Kompresor Kulkas 1/6PK', (SELECT id FROM kategori_sparepart WHERE nama='Kulkas'), 'pcs', 3, 1, 550000, 800000),
('SP-008', 'Thermal Paste', (SELECT id FROM kategori_sparepart WHERE nama='Laptop'), 'tube', 20, 5, 10000, 25000);

INSERT INTO expenses (tanggal, kategori, deskripsi, jumlah) VALUES
(CURDATE(), 'Listrik', 'Bayar listrik toko bulan ini', 350000),
(CURDATE(), 'Sewa', 'Sewa ruko bulanan', 1500000);
