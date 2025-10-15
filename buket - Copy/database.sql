-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 08, 2025 at 12:00 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

--
-- Database: `amelia_collection`
--
CREATE DATABASE IF NOT EXISTS `amelia_collection` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `amelia_collection`;

-- --------------------------------------------------------

--
-- Table structure for table `about_us`
--

CREATE TABLE `about_us` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `text` text NOT NULL,
  `ownerName` varchar(255) NOT NULL,
  `imageUrl` mediumtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `about_us`
--

INSERT INTO `about_us` (`id`, `title`, `text`, `ownerName`, `imageUrl`) VALUES
(1, 'Dirangkai dengan Penuh Cinta', 'Amelia Collection lahir dari kecintaan kami terhadap keindahan dan seni merangkai. Kami percaya setiap hadiah memiliki cerita dan setiap buket adalah pesan cinta yang tulus.\n\nDimulai dari usaha rumahan kecil, kini kami hadir untuk menjadi bagian dari hari-hari istimewa Anda, memberikan sentuhan personal dalam setiap rangkaian.', 'Amelia', 'https://placehold.co/600x400/8A9A5B/FFFFFF?text=Owner+Florist');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'Buket Bunga'),
(2, 'Buket Snack'),
(3, 'Buket Uang'),
(4, 'Hadiah Lainnya');

-- --------------------------------------------------------

--
-- Table structure for table `contact_info`
--

CREATE TABLE `contact_info` (
  `id` int(11) NOT NULL,
  `address` varchar(255) NOT NULL,
  `addressLink` varchar(500) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `social` varchar(100) NOT NULL,
  `socialLink` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_info`
--

INSERT INTO `contact_info` (`id`, `address`, `addressLink`, `phone`, `social`, `socialLink`) VALUES
(1, 'Jl. Mawar No. 12, Surabaya', 'https://maps.app.goo.gl/w1WpjecHgRBPGft56', '+6281234567890', '@amelia_collection', 'https://www.instagram.com/ameelia.collection/');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category_id` int(11) NOT NULL,
  `description` text NOT NULL,
  `price` int(11) NOT NULL,
  `stock` int(11) NOT NULL,
  `imageUrl` mediumtext DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `category_id`, `description`, `price`, `stock`, `imageUrl`, `details`) VALUES
(1, 'Buket Mawar Merah Klasik', 1, 'Simbol cinta abadi yang dirangkai dari 12 mawar merah segar pilihan.', 250000, 10, 'https://placehold.co/400x400/FF6347/FFFFFF?text=Buket+Mawar', '{\"color\":\"Merah\",\"stems\":\"12 Tangkai Mawar\",\"wrapper\":\"Kertas Tahan Air (Krem)\",\"extras\":\"Daun Eukaliptus & Pita Satin Merah\"}'),
(2, 'Buket Snack Cokelat', 2, 'Kombinasi aneka snack cokelat favorit yang cocok untuk hadiah ulang tahun atau penyemangat.', 150000, 20, 'https://placehold.co/400x400/D2691E/FFFFFF?text=Buket+Snack', '{\"color\":\"Cokelat & Emas\",\"stems\":\"10 Macam Snack\",\"wrapper\":\"Cellophane Bening\",\"extras\":\"Pita Emas & Kartu Ucapan\"}');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`) VALUES
(1, 'admin', '$2y$10$fA1.v8.s0s2c9vP8tN3.WOzSTe1xDW2cs1zl3Tvbz9V2O2S5N7mGe'); -- Password default: password123

--
-- Indexes for dumped tables
--

--
-- Indexes for table `about_us`
--
ALTER TABLE `about_us`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `contact_info`
--
ALTER TABLE `contact_info`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;