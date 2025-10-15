-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 12, 2025 at 01:15 PM
-- Server version: 10.4.27-MariaDB
-- PHP Version: 8.2.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

--
-- Database: `db_ayam_geprek`
--
CREATE DATABASE IF NOT EXISTS `ayam_geprek_2` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `ayam_geprek_2`;

-- --------------------------------------------------------

--
-- Table structure for table `cabang`
--

CREATE TABLE `cabang` (
  `id_cabang` int(11) NOT NULL,
  `nama_cabang` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cabang`
--

INSERT INTO `cabang` (`id_cabang`, `nama_cabang`) VALUES
(1, 'Surabaya Pusat'),
(2, 'Gresik Kota'),
(3, 'Sidoarjo Jaya');

-- --------------------------------------------------------

--
-- Table structure for table `detail_penjualan`
--

CREATE TABLE `detail_penjualan` (
  `id_detail` int(11) NOT NULL,
  `id_penjualan` int(11) NOT NULL,
  `id_menu` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `subtotal` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `menu`
--

CREATE TABLE `menu` (
  `id_menu` int(11) NOT NULL,
  `nama_menu` varchar(100) NOT NULL,
  `kategori` enum('makanan','minuman','lainnya') NOT NULL,
  `harga` int(11) NOT NULL,
  `status` enum('tersedia','habis') NOT NULL DEFAULT 'tersedia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu`
--

INSERT INTO `menu` (`id_menu`, `nama_menu`, `kategori`, `harga`, `status`) VALUES
(1, 'Ayam Geprek Original', 'makanan', 15000, 'tersedia'),
(2, 'Ayam Geprek Mozzarella', 'makanan', 20000, 'tersedia'),
(3, 'Nasi Putih', 'makanan', 5000, 'tersedia'),
(4, 'Es Teh Manis', 'minuman', 4000, 'tersedia'),
(5, 'Es Jeruk', 'minuman', 5000, 'tersedia');

-- --------------------------------------------------------

--
-- Table structure for table `penjualan`
--

CREATE TABLE `penjualan` (
  `id_penjualan` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_cabang` int(11) NOT NULL,
  `waktu_pesan` datetime NOT NULL DEFAULT current_timestamp(),
  `total_harga` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `role` enum('admin','karyawan') NOT NULL,
  `id_cabang` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--
-- Password untuk admin adalah 'admin123'
-- Password untuk budi adalah 'karyawan123'
INSERT INTO `users` (`id_user`, `username`, `password`, `nama_lengkap`, `role`, `id_cabang`) VALUES
(1, 'admin', '$2y$10$E.R54a.6jK48.2g0b.X.d.qXVd8DsL2o3wD6o.i./a.g/l0zY5lDC', 'Owner Utama', 'admin', NULL),
(2, 'budi', '$2y$10$wTf2z.c7K1zX.fE9F3k69.H3a.mX2L4p9y1B.qG6a/1eG8o.j/x.W', 'Budi Santoso', 'karyawan', 1),
(3, 'citra', '$2y$10$wTf2z.c7K1zX.fE9F3k69.H3a.mX2L4p9y1B.qG6a/1eG8o.j/x.W', 'Citra Lestari', 'karyawan', 2);

--
-- Indexes for dumped tables
--

ALTER TABLE `cabang` ADD PRIMARY KEY (`id_cabang`);
ALTER TABLE `detail_penjualan` ADD PRIMARY KEY (`id_detail`), ADD KEY `id_penjualan` (`id_penjualan`), ADD KEY `id_menu` (`id_menu`);
ALTER TABLE `menu` ADD PRIMARY KEY (`id_menu`);
ALTER TABLE `penjualan` ADD PRIMARY KEY (`id_penjualan`), ADD KEY `id_user` (`id_user`), ADD KEY `id_cabang` (`id_cabang`);
ALTER TABLE `users` ADD PRIMARY KEY (`id_user`), ADD UNIQUE KEY `username` (`username`), ADD KEY `id_cabang` (`id_cabang`);

--
-- AUTO_INCREMENT for dumped tables
--

ALTER TABLE `cabang` MODIFY `id_cabang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
ALTER TABLE `detail_penjualan` MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `menu` MODIFY `id_menu` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
ALTER TABLE `penjualan` MODIFY `id_penjualan` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `users` MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

ALTER TABLE `detail_penjualan`
  ADD CONSTRAINT `detail_penjualan_ibfk_1` FOREIGN KEY (`id_penjualan`) REFERENCES `penjualan` (`id_penjualan`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_penjualan_ibfk_2` FOREIGN KEY (`id_menu`) REFERENCES `menu` (`id_menu`);

ALTER TABLE `penjualan`
  ADD CONSTRAINT `penjualan_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`),
  ADD CONSTRAINT `penjualan_ibfk_2` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id_cabang`);

ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`id_cabang`) REFERENCES `cabang` (`id_cabang`);
COMMIT;

ALTER TABLE `users`
ADD COLUMN `status` ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif' AFTER `id_cabang`;
