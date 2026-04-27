-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Apr 22, 2026 at 01:56 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `perpustakaan_percobaan`
--

-- --------------------------------------------------------

--
-- Table structure for table `buku`
--

CREATE TABLE `buku` (
  `id_buku` int NOT NULL,
  `id_kategori` int DEFAULT NULL,
  `judul` varchar(255) NOT NULL,
  `penulis` varchar(255) NOT NULL,
  `penerbit` varchar(255) DEFAULT NULL,
  `tahun_terbit` varchar(4) NOT NULL,
  `deskripsi` text NOT NULL,
  `stok` int UNSIGNED NOT NULL DEFAULT '1',
  `cover` varchar(255) DEFAULT 'default-book.jpg',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `buku`
--

INSERT INTO `buku` (`id_buku`, `id_kategori`, `judul`, `penulis`, `penerbit`, `tahun_terbit`, `deskripsi`, `stok`, `cover`, `created_at`, `updated_at`) VALUES
(4, 2, 'Belajar PHP', 'Fiko Naufal', 'SMKN 40 Jakarta', '2026', 'Buku Pembelajaran PHP untuk siswa dan siswi SMKN 40 Jakarta', 3, '69c242a9f2076_1774338729.jpg', '2026-03-24 14:52:09', '2026-03-28 12:58:09'),
(5, 2, 'Belajar Laravel', 'Ibu Aini', 'SMKN 40 Jakarta', '2026', 'Buku Pembelajaran Laravel untuk siswa dan siswi SMKN 40 Jakarta', 5, '69c243172256f_1774338839.jpg', '2026-03-24 14:53:59', '2026-03-25 16:14:36'),
(6, 2, 'Belajar C#', 'Bapak Ardan', 'SMKN 40 Jakarta', '2026', 'Buku Panduan untuk siswa dan siswi belajar dan mendalami bahasa pemrograman C#', 0, '69c2469ede323.jpg', '2026-03-24 14:55:33', '2026-04-01 09:00:10'),
(7, 4, 'Pelangi Tanpa Hujan', 'Rapmian Ambarita', 'Deepublish', '2021', '\"Pelangi Tanpa Hujan\" adalah kumpulan cerita pendek karya Rapmian Ambarita, seorang guru, yang diterbitkan oleh Deepublish pada November 2021. Buku setebal 72 halaman ini berisi 12 kisah yang bersumber dari pengalaman mendidik, menyajikan cerita menyentuh hati tentang kehidupan, pendidikan, dan keresahan seorang pendidik.', 5, '69c2521118e93_1774342673.jpg', '2026-03-24 15:57:53', '2026-03-30 13:50:26'),
(8, 5, 'Biografi Sukarno', 'John D. Legge', 'Bentara Aksara Cahaya ( BACA )', '2023', '\"Sukarno: Sebuah Biografi Politik\" karya John D. Legge adalah studi akademis klasik yang menganalisis perjalanan hidup, ideologi, dan gaya kepemimpinan Soekarno. Buku ini menyoroti perannya dari masa pergerakan nasional, perjuangan kemerdekaan, hingga masa kepresidenan, serta kompleksitas karakter Soekarno sebagai tokoh karismatik dan kontroversial', 1, '69c28aefe1d25_1774357231.jpg', '2026-03-24 20:00:31', '2026-03-28 14:59:36');

-- --------------------------------------------------------

--
-- Table structure for table `first_login`
--

CREATE TABLE `first_login` (
  `id_first_login` int NOT NULL,
  `id_user` int NOT NULL,
  `username` varchar(255) NOT NULL,
  `first_login_time` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int NOT NULL,
  `id_kategori_parent` int DEFAULT NULL,
  `nama_kategori` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `deskripsi` text,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `id_kategori_parent`, `nama_kategori`, `status`, `deskripsi`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Non-Fiksi', 'active', 'Buku yang berisi pengetahuan atau sebuah buku cerita yang memang berdasarkan cerita asli', '2026-03-24 15:41:45', '2026-03-24 15:51:50'),
(2, 1, 'Kejuruan', 'active', 'Buku kejuruan SMK', '2026-03-24 15:41:45', '2026-03-24 15:41:45'),
(3, NULL, 'Fiksi', 'active', 'Buku yang menceritakan sebuah cerita khayalan', '2026-03-24 15:41:45', '2026-03-26 16:53:49'),
(4, 3, 'Cerita Pendek', 'active', 'Buku Fiksi Cerita Pendek atau yang biasa disebut sebagai Cerpen', '2026-03-24 15:54:27', '2026-03-24 15:58:27'),
(5, 1, 'Biografi', 'active', 'Buku yang menceritakan tentang kehidupan seseorang yang ditulis oleh orang lain', '2026-03-24 19:55:07', '2026-03-24 19:56:17');

-- --------------------------------------------------------

--
-- Table structure for table `login_logs`
--

CREATE TABLE `login_logs` (
  `id_log` int NOT NULL,
  `id_user` int NOT NULL,
  `username` varchar(255) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `level` varchar(20) NOT NULL,
  `login_time` datetime DEFAULT CURRENT_TIMESTAMP,
  `logout_time` datetime DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id_notifikasi` int NOT NULL,
  `tujuan_role` enum('admin','anggota') NOT NULL,
  `tujuan_id` int DEFAULT NULL,
  `pengirim_role` enum('admin','anggota','sistem') DEFAULT 'sistem',
  `pengirim_id` int DEFAULT NULL,
  `judul` varchar(255) NOT NULL,
  `pesan` text NOT NULL,
  `jenis` varchar(50) DEFAULT NULL,
  `referensi_id` int DEFAULT NULL,
  `dibaca` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_peminjaman` int NOT NULL,
  `id_user` int NOT NULL,
  `id_buku` int NOT NULL,
  `tanggal_peminjaman` date NOT NULL,
  `tanggal_pengembalian` date NOT NULL,
  `tanggal_dikembalikan` date DEFAULT NULL,
  `status_peminjaman` enum('dipinjam','dikembalikan') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `penalty_requests`
--

CREATE TABLE `penalty_requests` (
  `id` int NOT NULL,
  `id_user` int NOT NULL,
  `id_peminjaman` int DEFAULT NULL,
  `jenis` varchar(50) NOT NULL DEFAULT 'late_violation',
  `due_date` date DEFAULT NULL,
  `status` enum('pending','blocked','resolved') NOT NULL DEFAULT 'pending',
  `blocked_until` datetime DEFAULT NULL,
  `is_permanent` tinyint(1) NOT NULL DEFAULT '0',
  `admin_id` int DEFAULT NULL,
  `admin_note` text,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id_user` int NOT NULL,
  `nama` varchar(255) NOT NULL,
  `jenis_kelamin` enum('Laki-Laki','Perempuan') DEFAULT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `alamat` varchar(255) NOT NULL,
  `nomor_handphone` varchar(15) NOT NULL,
  `level` enum('admin','anggota') NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id_user`, `nama`, `jenis_kelamin`, `username`, `password`, `email`, `alamat`, `nomor_handphone`, `level`, `created_at`) VALUES
(1, 'Fiko Naufal', 'Laki-Laki', 'Fiko', 'FikoNaufal30', 'fikoziha@gmail.com', 'Jl.Kesatrian VII', '087700556867', 'admin', '2026-03-11 00:04:01');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `buku`
--
ALTER TABLE `buku`
  ADD PRIMARY KEY (`id_buku`),
  ADD KEY `idx_id_kategori` (`id_kategori`),
  ADD KEY `idx_judul` (`judul`),
  ADD KEY `idx_penulis` (`penulis`),
  ADD KEY `idx_penerbit` (`penerbit`),
  ADD KEY `idx_tahun_terbit` (`tahun_terbit`);

--
-- Indexes for table `first_login`
--
ALTER TABLE `first_login`
  ADD PRIMARY KEY (`id_first_login`),
  ADD UNIQUE KEY `uni_id_user` (`id_user`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD KEY `idx_kategori_parent` (`id_kategori_parent`);

--
-- Indexes for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `idx_id_user_log` (`id_user`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `idx_tujuan_role` (`tujuan_role`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_peminjaman`),
  ADD KEY `idx_id_user_pinjam` (`id_user`),
  ADD KEY `idx_id_buku_pinjam` (`id_buku`);

--
-- Indexes for table `penalty_requests`
--
ALTER TABLE `penalty_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`id_user`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id_user`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `buku`
--
ALTER TABLE `buku`
  MODIFY `id_buku` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `first_login`
--
ALTER TABLE `first_login`
  MODIFY `id_first_login` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `login_logs`
--
ALTER TABLE `login_logs`
  MODIFY `id_log` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=131;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id_notifikasi` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=255;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_peminjaman` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `penalty_requests`
--
ALTER TABLE `penalty_requests`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id_user` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `buku`
--
ALTER TABLE `buku`
  ADD CONSTRAINT `fk_buku_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `first_login`
--
ALTER TABLE `first_login`
  ADD CONSTRAINT `fk_first_login_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `kategori`
--
ALTER TABLE `kategori`
  ADD CONSTRAINT `fk_kategori_parent` FOREIGN KEY (`id_kategori_parent`) REFERENCES `kategori` (`id_kategori`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD CONSTRAINT `fk_login_logs_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `fk_peminjaman_buku` FOREIGN KEY (`id_buku`) REFERENCES `buku` (`id_buku`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_peminjaman_user` FOREIGN KEY (`id_user`) REFERENCES `user` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
