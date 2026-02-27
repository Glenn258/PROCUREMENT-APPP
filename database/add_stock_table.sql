-- ============================================
-- Tabel: stok_barang
-- Menyimpan data stok barang perusahaan
-- ============================================

USE `procurement_db`;

CREATE TABLE IF NOT EXISTS `stok_barang` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_barang` VARCHAR(50) NOT NULL COMMENT 'Kode unik barang',
  `nama_barang` VARCHAR(200) NOT NULL COMMENT 'Nama barang',
  `jumlah_tersedia` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Jumlah barang yang tersedia',
  `satuan` VARCHAR(50) NULL COMMENT 'Satuan barang (unit, pcs, box, dll)',
  `lokasi` VARCHAR(200) NULL COMMENT 'Lokasi penyimpanan',
  `keterangan` TEXT NULL COMMENT 'Keterangan tambahan',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_kode_barang` (`kode_barang`),
  KEY `idx_nama_barang` (`nama_barang`),
  KEY `idx_jumlah_tersedia` (`jumlah_tersedia`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample data
INSERT INTO `stok_barang` (`kode_barang`, `nama_barang`, `jumlah_tersedia`, `satuan`, `lokasi`, `keterangan`) VALUES
('BRG-001', 'Mouse Wireless Logitech M185', 15, 'unit', 'Gudang A - Rak 1', 'Mouse wireless untuk keperluan kantor'),
('BRG-002', 'Keyboard USB Standard', 20, 'unit', 'Gudang A - Rak 1', 'Keyboard standar untuk workstation'),
('BRG-003', 'Monitor LED 24 inch', 8, 'unit', 'Gudang B - Rak 3', 'Monitor LED full HD 1920x1080'),
('BRG-004', 'Printer HP LaserJet', 3, 'unit', 'Gudang B - Rak 2', 'Printer laser hitam putih'),
('BRG-005', 'Kertas A4 80gsm', 50, 'rim', 'Gudang C - Rak 1', 'Kertas A4 untuk keperluan cetak dokumen');

-- ============================================
-- Selesai
-- ============================================
