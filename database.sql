-- ============================================
-- Sistem Kasir Restoran
-- Database: db_resto
-- ============================================

CREATE DATABASE IF NOT EXISTS db_resto CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_resto;

-- -----------------------------------------------
-- Table: kategori
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `kategori` (
  `id_kategori` INT(13) NOT NULL AUTO_INCREMENT,
  `nama_kategori` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`id_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`) VALUES
(1, 'Makanan'),
(2, 'Minuman'),
(3, 'Dessert'),
(4, 'Snack');

-- -----------------------------------------------
-- Table: karyawan
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `karyawan` (
  `id_karyawan` INT(13) NOT NULL AUTO_INCREMENT,
  `nama_karyawan` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `jabatan` ENUM('manager','kasir','pramusaji') NOT NULL DEFAULT 'kasir',
  `no_hp` VARCHAR(50) DEFAULT NULL,
  `alamat` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id_karyawan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `karyawan` (`id_karyawan`, `nama_karyawan`, `password`, `jabatan`, `no_hp`, `alamat`) VALUES
(1, 'Admin Manager', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager', '081234567890', 'Jl. Merdeka No. 1'),
(2, 'Budi Kasir', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'kasir', '081234567891', 'Jl. Sudirman No. 5'),
(3, 'Sari Pramusaji', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'pramusaji', '081234567892', 'Jl. Gatot Subroto No. 8');
-- Default password for all: "password"

-- -----------------------------------------------
-- Table: menu
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `menu` (
  `id_menu` INT(13) NOT NULL AUTO_INCREMENT,
  `nama_menu` VARCHAR(50) NOT NULL,
  `harga` VARCHAR(50) NOT NULL,
  `status` ENUM('ready','habis') NOT NULL DEFAULT 'ready',
  `id_kategori` INT(13) NOT NULL,
  `deskripsi` TEXT DEFAULT NULL,
  PRIMARY KEY (`id_menu`),
  KEY `fk_menu_kategori` (`id_kategori`),
  CONSTRAINT `fk_menu_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `menu` (`id_menu`, `nama_menu`, `harga`, `status`, `id_kategori`, `deskripsi`) VALUES
(1, 'Nasi Goreng Spesial', '25000', 'ready', 1, 'Nasi goreng dengan telur, ayam, dan sayuran'),
(2, 'Ayam Bakar', '35000', 'ready', 1, 'Ayam bakar bumbu kecang manis'),
(3, 'Mie Goreng', '22000', 'ready', 1, 'Mie goreng dengan bakso dan sayuran'),
(4, 'Soto Ayam', '20000', 'ready', 1, 'Soto ayam kuah bening'),
(5, 'Rendang Sapi', '45000', 'ready', 1, 'Rendang sapi pedas khas Padang'),
(6, 'Es Teh Manis', '8000', 'ready', 2, 'Teh manis dingin segar'),
(7, 'Jus Jeruk', '15000', 'ready', 2, 'Jus jeruk segar tanpa pengawet'),
(8, 'Air Mineral', '5000', 'ready', 2, 'Air mineral botol 600ml'),
(9, 'Es Kopi Susu', '20000', 'ready', 2, 'Kopi susu dingin kekinian'),
(10, 'Lemon Tea', '12000', 'ready', 2, 'Teh lemon segar'),
(11, 'Es Krim', '18000', 'ready', 3, 'Es krim vanilla/cokelat/stroberi'),
(12, 'Pudding Cokelat', '12000', 'ready', 3, 'Pudding cokelat lembut'),
(13, 'Kentang Goreng', '18000', 'ready', 4, 'Kentang goreng crispy'),
(14, 'Pisang Goreng', '12000', 'ready', 4, 'Pisang goreng tepung crispy');

-- -----------------------------------------------
-- Table: stok_menu
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `stok_menu` (
  `id_stok` INT(13) NOT NULL AUTO_INCREMENT,
  `id_menu` INT(13) NOT NULL,
  `id_karyawan` INT(13) NOT NULL,
  `jumlah_stok` VARCHAR(50) NOT NULL DEFAULT '0',
  `tgl_update` DATE NOT NULL,
  PRIMARY KEY (`id_stok`),
  KEY `fk_stok_menu` (`id_menu`),
  KEY `fk_stok_karyawan` (`id_karyawan`),
  CONSTRAINT `fk_stok_menu` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`),
  CONSTRAINT `fk_stok_karyawan` FOREIGN KEY (`id_karyawan`) REFERENCES `karyawan` (`id_karyawan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `stok_menu` (`id_menu`, `id_karyawan`, `jumlah_stok`, `tgl_update`) VALUES
(1, 1, '50', '2026-02-23'),
(2, 1, '30', '2026-02-23'),
(3, 1, '40', '2026-02-23'),
(4, 1, '25', '2026-02-23'),
(5, 1, '20', '2026-02-23'),
(6, 1, '100', '2026-02-23'),
(7, 1, '50', '2026-02-23'),
(8, 1, '200', '2026-02-23'),
(9, 1, '40', '2026-02-23'),
(10, 1, '60', '2026-02-23'),
(11, 1, '30', '2026-02-23'),
(12, 1, '25', '2026-02-23'),
(13, 1, '80', '2026-02-23'),
(14, 1, '60', '2026-02-23');

-- -----------------------------------------------
-- Table: meja
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `meja` (
  `id_meja` INT(13) NOT NULL AUTO_INCREMENT,
  `no_meja` VARCHAR(50) NOT NULL,
  `status` ENUM('terisi','kosong') NOT NULL DEFAULT 'kosong',
  PRIMARY KEY (`id_meja`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `meja` (`id_meja`, `no_meja`, `status`) VALUES
(1, 'Meja 01', 'kosong'),
(2, 'Meja 02', 'kosong'),
(3, 'Meja 03', 'kosong'),
(4, 'Meja 04', 'kosong'),
(5, 'Meja 05', 'kosong'),
(6, 'Meja 06', 'kosong'),
(7, 'Meja 07', 'kosong'),
(8, 'Meja 08', 'kosong'),
(9, 'Meja 09', 'kosong'),
(10, 'Meja 10', 'kosong');

-- -----------------------------------------------
-- Table: pesanan
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `pesanan` (
  `id_pesanan` INT(13) NOT NULL AUTO_INCREMENT,
  `id_meja` INT(13) DEFAULT NULL,
  `status` ENUM('proses','selesai') NOT NULL DEFAULT 'proses',
  `nama_pemesan` VARCHAR(50) DEFAULT NULL,
  `total` VARCHAR(50) NOT NULL DEFAULT '0',
  `tgl_transaksi` DATE NOT NULL,
  `id_karyawan` INT(13) NOT NULL,
  PRIMARY KEY (`id_pesanan`),
  KEY `fk_pesanan_meja` (`id_meja`),
  KEY `fk_pesanan_karyawan` (`id_karyawan`),
  CONSTRAINT `fk_pesanan_meja` FOREIGN KEY (`id_meja`) REFERENCES `meja` (`id_meja`),
  CONSTRAINT `fk_pesanan_karyawan` FOREIGN KEY (`id_karyawan`) REFERENCES `karyawan` (`id_karyawan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Table: detail_pesanan
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `detail_pesanan` (
  `id_detail` INT(13) NOT NULL AUTO_INCREMENT,
  `id_pesanan` INT(13) NOT NULL,
  `status` ENUM('take away','dine in') NOT NULL DEFAULT 'dine in',
  `sub_total` VARCHAR(50) NOT NULL DEFAULT '0',
  `jumlah` VARCHAR(50) NOT NULL DEFAULT '1',
  `catatan` TEXT DEFAULT NULL,
  `id_menu` INT(13) NOT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `fk_detail_pesanan` (`id_pesanan`),
  KEY `fk_detail_menu` (`id_menu`),
  CONSTRAINT `fk_detail_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`),
  CONSTRAINT `fk_detail_menu` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Table: pembayaran
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `pembayaran` (
  `id_pembayaran` INT(13) NOT NULL AUTO_INCREMENT,
  `id_pesanan` INT(13) NOT NULL,
  `metode_pembayaran` ENUM('tunai','qris') NOT NULL DEFAULT 'tunai',
  `status_pembayaran` ENUM('lunas','belum') NOT NULL DEFAULT 'belum',
  PRIMARY KEY (`id_pembayaran`),
  KEY `fk_pembayaran_pesanan` (`id_pesanan`),
  CONSTRAINT `fk_pembayaran_pesanan` FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
