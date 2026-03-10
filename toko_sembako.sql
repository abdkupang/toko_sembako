-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Mar 10, 2026 at 06:57 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `toko_sembako`
--

-- --------------------------------------------------------

--
-- Table structure for table `barang`
--

CREATE TABLE `barang` (
  `id_barang` int NOT NULL,
  `kode_barang` varchar(20) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `satuan` varchar(20) DEFAULT NULL,
  `harga_beli` decimal(15,2) NOT NULL,
  `harga_jual` decimal(15,2) NOT NULL,
  `stok` int DEFAULT '0',
  `gambar` varchar(255) DEFAULT NULL,
  `id_gudang` int DEFAULT NULL,
  `tanggal_input` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `barang`
--

INSERT INTO `barang` (`id_barang`, `kode_barang`, `nama_barang`, `kategori`, `satuan`, `harga_beli`, `harga_jual`, `stok`, `gambar`, `id_gudang`, `tanggal_input`) VALUES
(1, 'BRS001', 'Beras Bulog', 'beras', 'kilo', '9000.00', '12000.00', 63, NULL, 1, '2026-01-08 08:46:18'),
(3, 'MYK001', 'Minyak Bimoli', 'minyak', 'liter', '90000.00', '120000.00', 347, 'barang_695f5cf485f65.png', 1, '2026-01-08 07:29:56'),
(4, 'TLR001', 'Telur ayam', 'telur', 'butir', '1200.00', '2500.00', 800, 'barang_695f69aa5f09b.jpg', 1, '2026-01-08 08:24:10');

-- --------------------------------------------------------

--
-- Table structure for table `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id_detail` int NOT NULL,
  `id_transaksi` int NOT NULL,
  `id_barang` int NOT NULL,
  `jumlah` int NOT NULL,
  `harga_satuan` decimal(15,2) NOT NULL,
  `subtotal` decimal(15,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`id_detail`, `id_transaksi`, `id_barang`, `jumlah`, `harga_satuan`, `subtotal`) VALUES
(6, 6, 3, 1, '24000.00', '24000.00'),
(7, 7, 3, 5, '24000.00', '120000.00'),
(8, 8, 3, 2, '120000.00', '240000.00'),
(9, 9, 3, 50, '120000.00', '6000000.00'),
(10, 10, 4, 50, '2500.00', '125000.00');

-- --------------------------------------------------------

--
-- Table structure for table `gudang`
--

CREATE TABLE `gudang` (
  `id_gudang` int NOT NULL,
  `id_user` int NOT NULL,
  `nama_perusahaan` varchar(100) DEFAULT NULL,
  `kontak_person` varchar(100) DEFAULT NULL,
  `no_telp` varchar(20) DEFAULT NULL,
  `alamat` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `gudang`
--

INSERT INTO `gudang` (`id_gudang`, `id_user`, `nama_perusahaan`, `kontak_person`, `no_telp`, `alamat`) VALUES
(1, 2, 'PT Abadi nan Jaya', '911', '082196481822', 'Makassar');

-- --------------------------------------------------------

--
-- Table structure for table `laporan_penjualan`
--

CREATE TABLE `laporan_penjualan` (
  `id_laporan` int NOT NULL,
  `periode` varchar(20) DEFAULT NULL,
  `tanggal_awal` date DEFAULT NULL,
  `tanggal_akhir` date DEFAULT NULL,
  `total_penjualan` decimal(15,2) DEFAULT NULL,
  `total_pendapatan` decimal(15,2) DEFAULT NULL,
  `dibuat_oleh` int DEFAULT NULL,
  `tanggal_dibuat` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permintaan_restok`
--

CREATE TABLE `permintaan_restok` (
  `id_permintaan` int NOT NULL,
  `id_admin` int NOT NULL,
  `id_gudang` int NOT NULL,
  `id_barang` int NOT NULL,
  `jumlah_permintaan` int NOT NULL,
  `tanggal_permintaan` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('Menunggu','Dikirim','Ditolak') DEFAULT 'Menunggu',
  `tanggal_pengiriman` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `permintaan_restok`
--

INSERT INTO `permintaan_restok` (`id_permintaan`, `id_admin`, `id_gudang`, `id_barang`, `jumlah_permintaan`, `tanggal_permintaan`, `status`, `tanggal_pengiriman`) VALUES
(6, 4, 1, 3, 10, '2026-01-08 07:35:59', 'Menunggu', NULL),
(7, 4, 1, 3, 10, '2026-01-08 07:43:31', 'Dikirim', '2026-01-08'),
(8, 1, 1, 1, 50, '2026-01-08 00:59:36', 'Dikirim', '2026-01-08'),
(9, 1, 1, 1, 5, '2026-01-08 01:00:02', 'Menunggu', NULL),
(10, 1, 1, 1, 5, '2026-01-08 01:00:09', 'Dikirim', '2026-01-08'),
(11, 4, 1, 1, 5, '2026-01-08 09:38:11', 'Menunggu', NULL),
(12, 4, 1, 1, 5, '2026-01-08 09:38:16', 'Dikirim', '2026-01-08');

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_stok`
--

CREATE TABLE `riwayat_stok` (
  `id_riwayat` int NOT NULL,
  `id_barang` int NOT NULL,
  `tanggal` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `perubahan_stok` int NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `id_user` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `riwayat_stok`
--

INSERT INTO `riwayat_stok` (`id_riwayat`, `id_barang`, `tanggal`, `perubahan_stok`, `keterangan`, `id_user`) VALUES
(6, 3, '2026-01-08 07:41:51', -5, 'Pengiriman pesanan pelanggan', 2),
(7, 1, '2026-01-08 08:59:36', 0, 'Pengajuan restok untuk barang \'Beras Bulog\' sebanyak +50 (diaju oleh gudang ID 1)', 1),
(8, 1, '2026-01-08 09:00:02', 0, 'Pengajuan restok untuk barang \'Beras Bulog\' sebanyak +5 (diaju oleh gudang ID 1)', 1),
(9, 1, '2026-01-08 09:00:09', 0, 'Pengajuan restok untuk barang \'Beras Bulog\' sebanyak +5 (diaju oleh gudang ID 1)', 1),
(10, 1, '2026-01-08 09:38:11', 0, 'Pengajuan restok \'Beras Bulog\' sebanyak 5 unit', 2),
(11, 1, '2026-01-08 09:38:16', 0, 'Pengajuan restok \'Beras Bulog\' sebanyak 5 unit', 2),
(12, 4, '2026-01-08 10:46:27', -50, 'Pengiriman pesanan pelanggan', 2),
(13, 3, '2026-01-08 10:46:29', -50, 'Pengiriman pesanan pelanggan', 2),
(14, 1, '2026-01-08 10:48:19', 50, 'Barang masuk dari gudang, pengiriman tanggal 2026-01-08 (+50)', 2),
(15, 1, '2026-01-08 10:56:26', 5, 'Barang masuk dari gudang, pengiriman tanggal 2026-01-08 (+5)', 2),
(16, 3, '2026-01-08 10:56:50', -50, 'Pengiriman pesanan pelanggan (Transaksi ID 9)', 2),
(17, 1, '2026-01-08 10:57:09', 5, 'Barang masuk dari gudang, pengiriman tanggal 2026-01-08 (+5)', 2),
(18, 3, '2026-01-08 11:17:53', -5, 'Pengiriman pesanan pelanggan (Transaksi ID 7)', 2),
(19, 3, '2026-01-08 11:18:16', 10, 'Barang masuk dari gudang, pengiriman tanggal 2026-01-08 (+10)', 2),
(20, 3, '2026-01-08 11:18:29', -1, 'Pengiriman pesanan pelanggan (Transaksi ID 6)', 2);

-- --------------------------------------------------------

--
-- Stand-in structure for view `stok_menipis`
-- (See below for the actual view)
--
CREATE TABLE `stok_menipis` (
`id_barang` int
,`nama_barang` varchar(100)
,`stok` int
,`satuan` varchar(20)
);

-- --------------------------------------------------------

--
-- Table structure for table `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` int NOT NULL,
  `kode_transaksi` varchar(30) NOT NULL,
  `id_user` int NOT NULL,
  `tanggal_transaksi` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `total_harga` decimal(15,2) DEFAULT '0.00',
  `dibayar` decimal(15,2) DEFAULT '0.00',
  `kembalian` decimal(15,2) DEFAULT '0.00',
  `metode_pembayaran` enum('Tunai','Transfer','QRIS') DEFAULT 'Tunai',
  `status_transaksi` enum('Menunggu Konfirmasi Admin','Diproses','Dikirim','Selesai') DEFAULT 'Menunggu Konfirmasi Admin',
  `alamat` text,
  `metode_pengambilan` enum('Diantarkan','Diambil di Kantor Kurir') NOT NULL DEFAULT 'Diantarkan'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `kode_transaksi`, `id_user`, `tanggal_transaksi`, `total_harga`, `dibayar`, `kembalian`, `metode_pembayaran`, `status_transaksi`, `alamat`, `metode_pengambilan`) VALUES
(6, 'TRX-695F5729A2F4E', 1, '2026-01-08 07:05:13', '24000.00', '0.00', '0.00', 'Tunai', 'Dikirim', 'makassar', 'Diantarkan'),
(7, 'TRX-695F57DC5CD96', 1, '2026-01-08 07:08:12', '120000.00', '0.00', '0.00', 'Tunai', 'Dikirim', 'Makassar', 'Diantarkan'),
(8, 'TRX-695F5FE25DA0D', 1, '2026-01-08 07:42:26', '240000.00', '0.00', '0.00', 'Tunai', 'Menunggu Konfirmasi Admin', 'makassar', 'Diantarkan'),
(9, 'TRX-695F6794192CB', 1, '2026-01-08 08:15:16', '6000000.00', '0.00', '0.00', 'Tunai', 'Dikirim', 'Gowa', 'Diantarkan'),
(10, 'TRX-695F69BFE8457', 1, '2026-01-08 08:24:31', '125000.00', '0.00', '0.00', 'Tunai', 'Dikirim', 'Perintis Kemerdekaan 7', 'Diantarkan');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id_user` int NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` text,
  `role` enum('Admin','Pelanggan','Gudang') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `status` enum('Aktif','Nonaktif') DEFAULT 'Aktif',
  `tanggal_daftar` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id_user`, `nama_lengkap`, `username`, `password`, `email`, `no_hp`, `alamat`, `role`, `status`, `tanggal_daftar`) VALUES
(1, 'Pelanggan', 'pelanggan', '$2y$10$j9o/ZXVPwOp.Trjy.lwWfeyXyC3LOwIccdEWu.teq5LBXXavL5Hjm', 'pelanggan@gmail.com', '082196481822', 'Makassar', 'Pelanggan', 'Aktif', '2025-10-13 09:35:08'),
(2, 'Akmal Syamil', 'akmal', '$2y$10$RshdP19HMwYyLULZWLKE8euo8z/li1zdLGNKXxEOXqDNah6y3ZXyO', 'akmal@gmail.com', '08123456789', 'maros', 'Gudang', 'Aktif', '2025-10-13 09:40:39'),
(4, 'Elsi', 'elsi', '$2y$10$KHlwxNXo7qP3HFE4H01uguOyoe7toXPDmWcwKRlsK/ag2DSWsO2aG', 'elsi@gmail.com', '0912837128782', 'maros', 'Admin', 'Aktif', '2025-10-13 09:42:53');

-- --------------------------------------------------------

--
-- Structure for view `stok_menipis`
--
DROP TABLE IF EXISTS `stok_menipis`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `stok_menipis`  AS SELECT `barang`.`id_barang` AS `id_barang`, `barang`.`nama_barang` AS `nama_barang`, `barang`.`stok` AS `stok`, `barang`.`satuan` AS `satuan` FROM `barang` WHERE (`barang`.`stok` <= 5)  ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD UNIQUE KEY `kode_barang` (`kode_barang`),
  ADD KEY `id_gudang` (`id_gudang`);

--
-- Indexes for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `id_transaksi` (`id_transaksi`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indexes for table `gudang`
--
ALTER TABLE `gudang`
  ADD PRIMARY KEY (`id_gudang`),
  ADD UNIQUE KEY `uk_gudang_user` (`id_user`);

--
-- Indexes for table `laporan_penjualan`
--
ALTER TABLE `laporan_penjualan`
  ADD PRIMARY KEY (`id_laporan`),
  ADD KEY `dibuat_oleh` (`dibuat_oleh`);

--
-- Indexes for table `permintaan_restok`
--
ALTER TABLE `permintaan_restok`
  ADD PRIMARY KEY (`id_permintaan`),
  ADD KEY `id_admin` (`id_admin`),
  ADD KEY `id_gudang` (`id_gudang`),
  ADD KEY `id_barang` (`id_barang`);

--
-- Indexes for table `riwayat_stok`
--
ALTER TABLE `riwayat_stok`
  ADD PRIMARY KEY (`id_riwayat`),
  ADD KEY `id_barang` (`id_barang`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD UNIQUE KEY `kode_transaksi` (`kode_transaksi`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id_detail` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `gudang`
--
ALTER TABLE `gudang`
  MODIFY `id_gudang` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `laporan_penjualan`
--
ALTER TABLE `laporan_penjualan`
  MODIFY `id_laporan` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permintaan_restok`
--
ALTER TABLE `permintaan_restok`
  MODIFY `id_permintaan` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `riwayat_stok`
--
ALTER TABLE `riwayat_stok`
  MODIFY `id_riwayat` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `fk_barang_gudang` FOREIGN KEY (`id_gudang`) REFERENCES `gudang` (`id_gudang`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `fk_detail_transaksi_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_transaksi_transaksi` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `gudang`
--
ALTER TABLE `gudang`
  ADD CONSTRAINT `fk_gudang_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `laporan_penjualan`
--
ALTER TABLE `laporan_penjualan`
  ADD CONSTRAINT `laporan_penjualan_ibfk_1` FOREIGN KEY (`dibuat_oleh`) REFERENCES `user` (`id_user`) ON DELETE SET NULL;

--
-- Constraints for table `permintaan_restok`
--
ALTER TABLE `permintaan_restok`
  ADD CONSTRAINT `fk_permintaan_restok_gudang` FOREIGN KEY (`id_gudang`) REFERENCES `gudang` (`id_gudang`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `permintaan_restok_ibfk_1` FOREIGN KEY (`id_admin`) REFERENCES `user` (`id_user`) ON DELETE CASCADE,
  ADD CONSTRAINT `permintaan_restok_ibfk_3` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE;

--
-- Constraints for table `riwayat_stok`
--
ALTER TABLE `riwayat_stok`
  ADD CONSTRAINT `riwayat_stok_ibfk_1` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON DELETE CASCADE,
  ADD CONSTRAINT `riwayat_stok_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE SET NULL;

--
-- Constraints for table `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `transaksi_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
