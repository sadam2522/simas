-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 23, 2025 at 05:26 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `laporan_masyarakat`
--

-- --------------------------------------------------------

--
-- Table structure for table `laporan`
--

CREATE TABLE `laporan` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `isi` text NOT NULL,
  `lokasi` varchar(255) DEFAULT NULL,
  `tanggal_kejadian` date DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL,
  `status` enum('diterima','diproses','selesai','ditolak') DEFAULT 'diterima',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `laporan`
--

INSERT INTO `laporan` (`id`, `user_id`, `judul`, `isi`, `lokasi`, `tanggal_kejadian`, `gambar`, `status`, `created_at`, `updated_at`) VALUES
(9, 9, 'Kerusakan Jalan Utama di Kawasan Perbatasan Atambua', 'MEngganggu Perjalanan', 'Jalan Negara Atambua – Motaain, Kecamatan Atambua Barat, Kabupaten Belu, Nusa Tenggara Timur.', '2025-08-21', NULL, 'diproses', '2025-08-23 14:52:30', '2025-08-23 15:19:55');

-- --------------------------------------------------------

--
-- Table structure for table `laporan_perangkat`
--

CREATE TABLE `laporan_perangkat` (
  `id` int(11) NOT NULL,
  `laporan_id` int(11) NOT NULL,
  `perangkat_daerah_id` int(11) NOT NULL,
  `status` enum('diterima','diproses','selesai','ditolak') DEFAULT 'diterima',
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `laporan_perangkat`
--

INSERT INTO `laporan_perangkat` (`id`, `laporan_id`, `perangkat_daerah_id`, `status`, `catatan`, `created_at`, `updated_at`) VALUES
(20, 9, 1, 'selesai', 'Selesai', '2025-08-23 14:54:13', '2025-08-23 14:56:49');

-- --------------------------------------------------------

--
-- Table structure for table `perangkat_daerah`
--

CREATE TABLE `perangkat_daerah` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `id_user` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `perangkat_daerah`
--

INSERT INTO `perangkat_daerah` (`id`, `nama`, `deskripsi`, `created_at`, `id_user`) VALUES
(1, 'Dinas Pekerjaan Umum dan Penataan Ruang', 'Menangani pengelolaan dan peningkatan mutu infrastruktur, meliputi perencanaan pembangunan dan perbaikan jalan, jembatan, gedung, serta fasilitas umum, pengawasan pelaksanaan konstruksi, pembinaan tenaga teknis, dan pengembangan sarana-prasarana tata ruang.', '2025-08-23 01:54:28', 4),
(2, 'Dinas Pendidikan', 'Mengelola dan meningkatkan mutu layanan kesehatan, termasuk perencanaan program kesehatan, pengawasan fasilitas dan tenaga medis, serta pengembangan sarana-prasarana kesehatan.', '2025-08-23 01:54:28', NULL),
(4, 'Dinas Kesehatan', 'Menangani pengelolaan dan peningkatan mutu layanan kesehatan, meliputi perencanaan program kesehatan, pengawasan fasilitas kesehatan, pembinaan tenaga medis dan kesehatan, serta pengembangan sarana-prasarana kesehatan masyarakat.', '2025-08-23 01:54:28', 8);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user','perangkat_daerah') NOT NULL DEFAULT 'user',
  `perangkat_daerah_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `password`, `role`, `perangkat_daerah_id`, `created_at`, `updated_at`) VALUES
(4, 'elton', 'elton@gmail.com', '$2y$10$BnDLiYX0M4AOrgc5XS1fSuAnL4LJQNad.Y14MguFqX7f.jAjRQcdO', 'admin', NULL, '2025-08-23 02:20:45', '2025-08-23 03:15:23'),
(7, 'Dinas Pekerjaan Umum dan Penataan Ruang', 'pupr@gmail.com', '$2y$10$dANz0QvzYTKjo.Y75v77SeXOMezXta.SUTTuaPhFI247511q7mRre', 'perangkat_daerah', 1, '2025-08-23 03:20:17', '2025-08-23 14:53:56'),
(8, 'Dinas Kesehatan', 'dinaskesehatan@gmail.com', '$2y$10$BlAYH.DnOqnC41t8eJFVmeJg/KZszYHoBgXolcVTcXUffXfgqoVWW', 'perangkat_daerah', 4, '2025-08-23 04:06:20', '2025-08-23 14:19:12'),
(9, 'eltonn', 'elton1@gmail.com', '$2y$10$EY2zs.7TVZQ8I6mbhVsE..J3/1PatfqB6x8As/NUiqfrgR7yNtZhK', 'user', NULL, '2025-08-23 11:05:17', '2025-08-23 11:45:29'),
(11, 'Dinas Pendidikan', 'dinaspendidikan@gmail.com', '$2y$10$gBsUJ7.zQaALXK0BeHP5Ne8QcRW33aIESFIWo51UEEz9Dd7uc3pei', 'perangkat_daerah', 2, '2025-08-23 14:17:47', '2025-08-23 14:18:39');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `laporan`
--
ALTER TABLE `laporan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `laporan_perangkat`
--
ALTER TABLE `laporan_perangkat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `laporan_id` (`laporan_id`),
  ADD KEY `perangkat_daerah_id` (`perangkat_daerah_id`);

--
-- Indexes for table `perangkat_daerah`
--
ALTER TABLE `perangkat_daerah`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_users_perangkat_daerah` (`perangkat_daerah_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `laporan`
--
ALTER TABLE `laporan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `laporan_perangkat`
--
ALTER TABLE `laporan_perangkat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `perangkat_daerah`
--
ALTER TABLE `perangkat_daerah`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `laporan`
--
ALTER TABLE `laporan`
  ADD CONSTRAINT `laporan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `laporan_perangkat`
--
ALTER TABLE `laporan_perangkat`
  ADD CONSTRAINT `laporan_perangkat_ibfk_1` FOREIGN KEY (`laporan_id`) REFERENCES `laporan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `laporan_perangkat_ibfk_2` FOREIGN KEY (`perangkat_daerah_id`) REFERENCES `perangkat_daerah` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_user_perangkat` FOREIGN KEY (`perangkat_daerah_id`) REFERENCES `perangkat_daerah` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_users_perangkat_daerah` FOREIGN KEY (`perangkat_daerah_id`) REFERENCES `perangkat_daerah` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
