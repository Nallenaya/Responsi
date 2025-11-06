-- Database: toko_sembako
CREATE DATABASE IF NOT EXISTS toko_sembako;
USE toko_sembako;

-- Tabel User untuk autentikasi
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Kategori Barang
CREATE TABLE kategori (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nama_kategori VARCHAR(50) NOT NULL,
    deskripsi TEXT
);

-- Tabel Barang
CREATE TABLE barang (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_barang VARCHAR(20) UNIQUE NOT NULL,
    nama_barang VARCHAR(100) NOT NULL,
    kategori_id INT,
    harga_modal DECIMAL(10,2) NOT NULL,
    harga_jual DECIMAL(10,2) NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    stok_minimum INT DEFAULT 10,
    satuan VARCHAR(20) DEFAULT 'pcs',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON DELETE SET NULL
);

-- Tabel Transaksi Penjualan
CREATE TABLE transaksi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    kode_transaksi VARCHAR(30) UNIQUE NOT NULL,
    tanggal_transaksi DATETIME DEFAULT CURRENT_TIMESTAMP,
    total_belanja DECIMAL(12,2) NOT NULL,
    total_modal DECIMAL(12,2) NOT NULL,
    keuntungan DECIMAL(12,2) NOT NULL,
    user_id INT,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Tabel Detail Transaksi
CREATE TABLE detail_transaksi (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaksi_id INT NOT NULL,
    barang_id INT NOT NULL,
    jumlah INT NOT NULL,
    harga_modal DECIMAL(10,2) NOT NULL,
    harga_jual DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    keuntungan DECIMAL(12,2) NOT NULL,
    FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE,
    FOREIGN KEY (barang_id) REFERENCES barang(id)
);

-- Tabel Riwayat Stok (untuk tracking perubahan stok)
CREATE TABLE riwayat_stok (
    id INT PRIMARY KEY AUTO_INCREMENT,
    barang_id INT NOT NULL,
    jenis VARCHAR(20) NOT NULL, -- 'masuk', 'keluar', 'penyesuaian'
    jumlah INT NOT NULL,
    stok_sebelum INT NOT NULL,
    stok_sesudah INT NOT NULL,
    keterangan TEXT,
    tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    user_id INT,
    FOREIGN KEY (barang_id) REFERENCES barang(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ============================================
-- INSERT DATA AWAL
-- ============================================

-- Insert User
INSERT INTO users (username, password, nama_lengkap) VALUES 
('pakbintang', '$2y$10$7rLSvRVyTfcGbPRg21TQ9.CmKcKhRLfAm9vIvLhDzqGpnXR9.F3Qm', 'Pak Bintang');

-- Insert Kategori
INSERT INTO kategori (nama_kategori, deskripsi) VALUES 
('Beras & Tepung', 'Produk beras, tepung, dan sejenisnya'),
('Minyak Goreng', 'Minyak goreng berbagai merek'),
('Gula & Kopi', 'Gula pasir, gula merah, kopi, teh'),
('Bumbu Dapur', 'Garam, penyedap, bumbu masak'),
('Mie Instan', 'Mie instan berbagai varian'),
('Minuman', 'Minuman kemasan, sirup'),
('Snack & Biskuit', 'Makanan ringan dan biskuit'),
('Kebutuhan Rumah', 'Sabun, deterjen, dan lainnya');

-- Insert Barang Sample
INSERT INTO barang (kode_barang, nama_barang, kategori_id, harga_modal, harga_jual, stok, stok_minimum, satuan) VALUES 
('BRG001', 'Beras Premium 5kg', 1, 55000, 62000, 50, 10, 'karung'),
('BRG002', 'Minyak Goreng Fortune 2L', 2, 28000, 32000, 30, 15, 'botol'),
('BRG003', 'Gula Pasir 1kg', 3, 13000, 15000, 40, 20, 'kg'),
('BRG004', 'Indomie Goreng', 5, 2500, 3000, 100, 50, 'bungkus'),
('BRG005', 'Kopi Kapal Api Special', 3, 12000, 14000, 25, 10, 'bungkus'),
('BRG006', 'Tepung Terigu Segitiga Biru 1kg', 1, 10000, 12000, 35, 15, 'kg'),
('BRG007', 'Garam Beryodium 500g', 4, 3000, 4000, 60, 20, 'bungkus'),
('BRG008', 'Mie Sedaap Goreng', 5, 2500, 3000, 80, 50, 'bungkus'),
('BRG009', 'Teh Celup Sariwangi', 3, 8000, 10000, 45, 15, 'kotak'),
('BRG010', 'Sabun Lifebuoy', 8, 4000, 5500, 30, 10, 'batang'),
('BRG011', 'Beras IR64 5kg', 1, 50000, 56000, 45, 10, 'karung'),
('BRG012', 'Minyak Goreng Tropical 2L', 2, 27000, 31000, 25, 15, 'botol'),
('BRG013', 'Gula Merah 500g', 3, 8000, 10000, 50, 20, 'bungkus'),
('BRG014', 'Indomie Soto', 5, 2500, 3000, 90, 50, 'bungkus'),
('BRG015', 'Kecap Bango Manis 220ml', 4, 12000, 14500, 30, 10, 'botol');

-- Insert Riwayat Stok Awal (untuk tracking)
INSERT INTO riwayat_stok (barang_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan, user_id)
SELECT id, 'masuk', stok, 0, stok, 'Stok awal sistem', 1 FROM barang;

-- ============================================
-- CONTOH DATA TRANSAKSI (OPTIONAL)
-- ============================================

-- Transaksi hari ini
INSERT INTO transaksi (kode_transaksi, tanggal_transaksi, total_belanja, total_modal, keuntungan, user_id) VALUES
('TRX20250106001', NOW(), 50000, 42500, 7500, 1),
('TRX20250106002', NOW(), 95000, 83000, 12000, 1);

-- Detail Transaksi 1
INSERT INTO detail_transaksi (transaksi_id, barang_id, jumlah, harga_modal, harga_jual, subtotal, keuntungan) VALUES
(1, 4, 10, 2500, 3000, 30000, 5000),  -- Indomie Goreng 10 bungkus
(1, 9, 2, 8000, 10000, 20000, 4000);  -- Teh Sariwangi 2 kotak

-- Detail Transaksi 2
INSERT INTO detail_transaksi (transaksi_id, barang_id, jumlah, harga_modal, harga_jual, subtotal, keuntungan) VALUES
(2, 2, 1, 28000, 32000, 32000, 4000),  -- Minyak Fortune 1 botol
(2, 3, 1, 13000, 15000, 15000, 2000),  -- Gula Pasir 1 kg
(2, 5, 1, 12000, 14000, 14000, 2000),  -- Kopi Kapal Api 1 bungkus
(2, 7, 10, 3000, 4000, 40000, 10000);  -- Garam 10 bungkus

-- Update stok setelah transaksi
UPDATE barang SET stok = stok - 10 WHERE id = 4;  -- Indomie Goreng
UPDATE barang SET stok = stok - 2 WHERE id = 9;   -- Teh Sariwangi
UPDATE barang SET stok = stok - 1 WHERE id = 2;   -- Minyak Fortune
UPDATE barang SET stok = stok - 1 WHERE id = 3;   -- Gula Pasir
UPDATE barang SET stok = stok - 1 WHERE id = 5;   -- Kopi Kapal Api
UPDATE barang SET stok = stok - 10 WHERE id = 7;  -- Garam

-- Catat riwayat stok untuk transaksi
INSERT INTO riwayat_stok (barang_id, jenis, jumlah, stok_sebelum, stok_sesudah, keterangan, user_id) VALUES
(4, 'keluar', 10, 100, 90, 'Penjualan - TRX20250106001', 1),
(9, 'keluar', 2, 45, 43, 'Penjualan - TRX20250106001', 1),
(2, 'keluar', 1, 30, 29, 'Penjualan - TRX20250106002', 1),
(3, 'keluar', 1, 40, 39, 'Penjualan - TRX20250106002', 1),
(5, 'keluar', 1, 25, 24, 'Penjualan - TRX20250106002', 1),
(7, 'keluar', 10, 60, 50, 'Penjualan - TRX20250106002', 1);

-- ============================================
-- VERIFIKASI DATA
-- ============================================

-- Cek total barang
SELECT COUNT(*) as total_barang FROM barang;

-- Cek total kategori
SELECT COUNT(*) as total_kategori FROM kategori;

-- Cek transaksi hari ini
SELECT COUNT(*) as transaksi_hari_ini, 
       SUM(total_belanja) as total_penjualan,
       SUM(keuntungan) as total_keuntungan
FROM transaksi 
WHERE DATE(tanggal_transaksi) = CURDATE();

-- Cek barang dengan stok menipis
SELECT nama_barang, stok, stok_minimum 
FROM barang 
WHERE stok <= stok_minimum;

-- ============================================
-- INFORMASI LOGIN
-- ============================================
-- Username: pakbintang
-- Password: bintang123
-- ============================================