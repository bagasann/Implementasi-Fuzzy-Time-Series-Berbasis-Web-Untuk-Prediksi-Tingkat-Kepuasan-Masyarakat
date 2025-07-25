-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 07 Jul 2025 pada 16.50
-- Versi server: 10.4.24-MariaDB
-- Versi PHP: 7.4.29

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `analisis_skm`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `indicators`
--

CREATE TABLE `indicators` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `indicators`
--

INSERT INTO `indicators` (`id`, `name`) VALUES
(1, 'Persyaratan pelayanan'),
(2, 'Sistem, Mekanisme, dan Prosedur'),
(3, 'Kecepatan waktu Penyelesaian'),
(4, 'Kesesuaian Biaya/Tarif'),
(5, 'Produk hasil pelayanan'),
(6, 'Kompetensi Pelaksana'),
(7, 'Perilaku Pelaksana'),
(8, 'Penanganan Pengaduan, Saran dan Masukan'),
(9, 'Sarana dan prasarana');

-- --------------------------------------------------------

--
-- Struktur dari tabel `institutions`
--

CREATE TABLE `institutions` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `institutions`
--

INSERT INTO `institutions` (`id`, `name`) VALUES
(1, 'ATR/BPN'),
(2, 'BANK BANDUNG'),
(3, 'BANK BJB'),
(4, 'BAPENDA JABAR'),
(5, 'BAPENDA KOTA BANDUNG'),
(6, 'BBPOM BANDUNG'),
(7, 'BNN KOTA BANDUNG'),
(8, 'BPJS KESEHATAN'),
(9, 'BPJS KETENAGAKERJAAN'),
(10, 'CS MPP KOTA BANDUNG'),
(11, 'DICIPTABINTAR KOTA BANDUNG'),
(12, 'DINAS KESEHATAN KOTA BANDUNG'),
(13, 'DISDAGIN KOTA BANDUNG'),
(14, 'DISDUKCAPIL KOTA BANDUNG'),
(15, 'DISKOMINFO KOTA BANDUNG'),
(16, 'DISNAKER KOTA BANDUNG'),
(17, 'DLH KOTA BANDUNG'),
(18, 'DPMPTSP KOTA BANDUNG'),
(19, 'KADIN KOTA BANDUNG'),
(20, 'KANTOR IMIGRASI KELAS I TPI BANDUNG'),
(21, 'KANTOR KEMENTRIAN AGAMA KOTA BANDUNG'),
(22, 'KEMENKUM'),
(23, 'KPPBC TMP A BANDUNG'),
(24, 'LAYANAN PENGADAAN SECARA ELEKTRONIK(LPSE)'),
(25, 'PENGADILAN AGAMA BANDUNG'),
(26, 'PERUMDA TIRTAWENING KOTA BANDUNG'),
(27, 'POLRESTABES KOTA BANDUNG'),
(28, 'PT PLN'),
(29, 'PT POS BANDUNG');

-- --------------------------------------------------------

--
-- Struktur dari tabel `questions`
--

CREATE TABLE `questions` (
  `id` int(11) NOT NULL,
  `indicator_id` int(11) NOT NULL,
  `question_text` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `questions`
--

INSERT INTO `questions` (`id`, `indicator_id`, `question_text`) VALUES
(1, 1, 'Bagaimana Persyaratan pelayanan yang baru saja anda terima:'),
(2, 2, 'Bagaimana Sistem, Mekanisme, dan Prosedur pelayanan yang baru saja anda terima:'),
(3, 3, 'Bagaimana kecepatan waktu Penyelesaian pelayanannya:'),
(4, 4, 'Bagaimana Kesesuaian Biaya/Tarif pelayanannya:'),
(5, 5, 'Bagaimana produk hasil pelayanan yang diterima, apakah sesuai dengan ketentuan yang telah ditetapkan:'),
(6, 6, 'Bagaimana Kompetensi Pelaksana pelayanannya:'),
(7, 7, 'Bagaimana Perilaku Pelaksana dalam pelayanannya:'),
(8, 8, 'Bagaimana Penanganan Pengaduan, Saran dan Masukan pelayanan Mal Pelayanan Publik:'),
(9, 9, 'Bagaimana Sarana dan prasarana pelayanan Mal Pelayanan Publik:');

-- --------------------------------------------------------

--
-- Struktur dari tabel `queues`
--

CREATE TABLE `queues` (
  `id` int(11) NOT NULL,
  `institution_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `status` enum('belum_selesai','selesai') DEFAULT 'belum_selesai',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `no_antrian` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `queues`
--

INSERT INTO `queues` (`id`, `institution_id`, `name`, `status`, `created_at`, `no_antrian`) VALUES
(1, 11, '', 'selesai', '2025-07-06 10:42:37', 1),
(2, 11, '', 'selesai', '2025-07-06 10:42:53', 2),
(3, 11, '', 'selesai', '2025-07-06 10:45:06', 3),
(4, 11, '', 'selesai', '2025-07-06 12:49:24', 4),
(5, 11, '', 'belum_selesai', '2025-07-06 16:00:58', 5),
(6, 11, '', 'selesai', '2025-07-07 12:41:01', 1),
(7, 11, '', 'selesai', '2025-07-07 12:41:12', 2);

-- --------------------------------------------------------

--
-- Struktur dari tabel `surveys`
--

CREATE TABLE `surveys` (
  `id` int(11) NOT NULL,
  `institution_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `nilai` float DEFAULT NULL,
  `grade` varchar(2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `surveys`
--

INSERT INTO `surveys` (`id`, `institution_id`, `created_at`, `nilai`, `grade`) VALUES
(10, 11, '2025-07-07 13:27:30', 3.56, 'A'),
(11, 11, '2025-07-07 13:29:41', 3.78, 'A'),
(12, 11, '2025-04-01 02:12:00', 3.85, 'A'),
(13, 10, '2025-04-01 03:15:00', 3.7, 'A'),
(14, 18, '2025-04-02 04:20:00', 3.95, 'A'),
(15, 14, '2025-04-02 06:05:00', 2.3, 'C'),
(16, 3, '2025-04-03 02:30:00', 3.6, 'A'),
(17, 11, '2025-04-04 03:45:00', 3.25, 'B'),
(18, 14, '2025-04-07 04:10:00', 3.8, 'A'),
(19, 18, '2025-04-08 07:00:00', 2.1, 'C'),
(20, 10, '2025-04-09 08:00:00', 3.5, 'A'),
(21, 5, '2025-04-10 02:00:00', 3.9, 'A'),
(22, 11, '2025-04-11 02:12:00', 3.85, 'A'),
(23, 10, '2025-04-14 03:15:00', 3.7, 'A'),
(24, 18, '2025-04-15 04:20:00', 3.95, 'A'),
(25, 14, '2025-04-16 06:05:00', 2.3, 'C'),
(26, 4, '2025-04-17 02:30:00', 3.6, 'A'),
(27, 11, '2025-04-18 03:45:00', 3.25, 'B'),
(28, 14, '2025-04-21 04:10:00', 3.8, 'A'),
(29, 18, '2025-04-22 07:00:00', 2.1, 'C'),
(30, 10, '2025-04-23 08:00:00', 3.5, 'A'),
(31, 6, '2025-04-24 02:00:00', 3.9, 'A'),
(32, 11, '2025-04-29 02:12:00', 3.85, 'A'),
(33, 10, '2025-04-29 03:15:00', 3.7, 'A'),
(34, 18, '2025-04-30 04:20:00', 3.95, 'A'),
(35, 14, '2025-04-30 06:05:00', 2.3, 'C'),
(36, 11, '2025-04-01 02:12:00', 3.85, 'A'),
(37, 10, '2025-04-01 03:15:00', 3.7, 'A'),
(38, 18, '2025-04-02 04:20:00', 3.95, 'A'),
(39, 14, '2025-04-02 06:05:00', 2.3, 'C'),
(40, 3, '2025-04-03 02:30:00', 3.6, 'A'),
(41, 11, '2025-04-04 03:45:00', 3.25, 'B'),
(42, 14, '2025-04-07 04:10:00', 3.8, 'A'),
(43, 18, '2025-04-08 07:00:00', 2.1, 'C'),
(44, 10, '2025-04-09 08:00:00', 3.5, 'A'),
(45, 5, '2025-04-10 02:00:00', 3.9, 'A'),
(46, 11, '2025-04-11 02:12:00', 3.85, 'A'),
(47, 10, '2025-04-14 03:15:00', 3.7, 'A'),
(48, 18, '2025-04-15 04:20:00', 3.95, 'A'),
(49, 14, '2025-04-16 06:05:00', 2.3, 'C'),
(50, 4, '2025-04-17 02:30:00', 3.6, 'A'),
(51, 11, '2025-04-18 03:45:00', 3.25, 'B'),
(52, 14, '2025-04-21 04:10:00', 3.8, 'A'),
(53, 18, '2025-04-22 07:00:00', 2.1, 'C'),
(54, 10, '2025-04-23 08:00:00', 3.5, 'A'),
(55, 6, '2025-04-24 02:00:00', 3.9, 'A'),
(56, 11, '2025-04-29 02:12:00', 3.85, 'A'),
(57, 10, '2025-04-29 03:15:00', 3.7, 'A'),
(58, 18, '2025-04-30 04:20:00', 3.95, 'A'),
(59, 11, '2025-04-01 02:12:00', 3.85, 'A'),
(60, 10, '2025-04-01 03:15:00', 3.7, 'A'),
(61, 18, '2025-04-02 04:20:00', 3.95, 'A'),
(62, 14, '2025-04-02 06:05:00', 2.3, 'C'),
(63, 3, '2025-04-03 02:30:00', 3.6, 'A'),
(64, 11, '2025-04-04 03:45:00', 3.25, 'B'),
(65, 14, '2025-04-07 04:10:00', 3.8, 'A'),
(66, 18, '2025-04-08 07:00:00', 2.1, 'C'),
(67, 10, '2025-04-09 08:00:00', 3.5, 'A'),
(68, 5, '2025-04-10 02:00:00', 3.9, 'A'),
(69, 11, '2025-04-11 02:12:00', 3.85, 'A'),
(70, 10, '2025-04-14 03:15:00', 3.7, 'A'),
(71, 18, '2025-04-15 04:20:00', 3.95, 'A'),
(72, 14, '2025-04-16 06:05:00', 2.3, 'C'),
(73, 4, '2025-04-17 02:30:00', 3.6, 'A'),
(74, 11, '2025-04-18 03:45:00', 3.25, 'B'),
(75, 14, '2025-04-21 04:10:00', 3.8, 'A'),
(76, 18, '2025-04-22 07:00:00', 2.1, 'C'),
(77, 10, '2025-04-23 08:00:00', 3.5, 'A'),
(78, 6, '2025-04-24 02:00:00', 3.9, 'A'),
(79, 11, '2025-04-29 02:12:00', 3.85, 'A'),
(80, 10, '2025-04-29 03:15:00', 3.7, 'A'),
(81, 18, '2025-04-30 04:20:00', 3.95, 'A'),
(82, 14, '2025-04-30 06:05:00', 2.3, 'C'),
(83, 11, '2025-04-01 02:12:00', 3.85, 'A'),
(84, 10, '2025-04-01 03:15:00', 3.7, 'A'),
(85, 18, '2025-04-02 04:20:00', 3.95, 'A'),
(86, 14, '2025-04-02 06:05:00', 2.3, 'C'),
(87, 3, '2025-04-03 02:30:00', 3.6, 'A'),
(88, 11, '2025-04-04 03:45:00', 3.25, 'B'),
(89, 14, '2025-04-07 04:10:00', 3.8, 'A'),
(90, 18, '2025-04-08 07:00:00', 2.1, 'C'),
(91, 10, '2025-04-09 08:00:00', 3.5, 'A'),
(92, 5, '2025-04-10 02:00:00', 3.9, 'A'),
(93, 11, '2025-04-11 02:12:00', 3.85, 'A'),
(94, 10, '2025-04-14 03:15:00', 3.7, 'A'),
(95, 18, '2025-04-15 04:20:00', 3.95, 'A'),
(96, 14, '2025-04-16 06:05:00', 2.3, 'C'),
(97, 4, '2025-04-17 02:30:00', 3.6, 'A'),
(98, 11, '2025-04-18 03:45:00', 3.25, 'B'),
(99, 14, '2025-04-21 04:10:00', 3.8, 'A'),
(100, 18, '2025-04-22 07:00:00', 2.1, 'C'),
(101, 10, '2025-04-23 08:00:00', 3.5, 'A'),
(102, 6, '2025-04-24 02:00:00', 3.9, 'A'),
(103, 11, '2025-04-29 02:12:00', 3.85, 'A'),
(104, 10, '2025-04-29 03:15:00', 3.7, 'A'),
(105, 18, '2025-04-30 04:20:00', 3.95, 'A'),
(106, 14, '2025-04-30 06:05:00', 3.95, 'A'),
(107, 14, '2025-05-01 02:12:00', 3.8, 'A'),
(108, 11, '2025-05-01 03:15:00', 3.6, 'A'),
(109, 18, '2025-05-02 04:20:00', 3.95, 'A'),
(110, 10, '2025-05-02 06:05:00', 2.4, 'C'),
(111, 3, '2025-05-05 02:30:00', 3.7, 'A'),
(112, 11, '2025-05-05 03:45:00', 3.3, 'B'),
(113, 18, '2025-05-06 04:10:00', 3.85, 'A'),
(114, 14, '2025-05-06 07:00:00', 2.2, 'C'),
(115, 10, '2025-05-07 08:00:00', 3.55, 'A'),
(116, 5, '2025-05-07 02:00:00', 3.9, 'A'),
(117, 11, '2025-05-08 02:12:00', 3.85, 'A'),
(118, 10, '2025-05-08 03:15:00', 3.7, 'A'),
(119, 18, '2025-05-09 04:20:00', 3.95, 'A'),
(120, 14, '2025-05-09 06:05:00', 2.3, 'C'),
(121, 4, '2025-05-12 02:30:00', 3.6, 'A'),
(122, 11, '2025-05-12 03:45:00', 3.25, 'B'),
(123, 14, '2025-05-13 04:10:00', 3.8, 'A'),
(124, 18, '2025-05-13 07:00:00', 2.1, 'C'),
(125, 10, '2025-05-14 08:00:00', 3.5, 'A'),
(126, 6, '2025-05-14 02:00:00', 3.9, 'A'),
(127, 11, '2025-05-15 02:12:00', 3.85, 'A'),
(128, 10, '2025-05-15 03:15:00', 3.7, 'A'),
(129, 18, '2025-05-18 04:20:00', 3.95, 'A'),
(130, 14, '2025-05-18 06:05:00', 2.3, 'C'),
(131, 7, '2025-05-19 02:30:00', 3.6, 'A'),
(132, 8, '2025-05-19 03:45:00', 3.25, 'B'),
(133, 9, '2025-05-20 04:10:00', 3.8, 'A'),
(134, 12, '2025-05-20 07:00:00', 2.1, 'C'),
(135, 13, '2025-05-21 08:00:00', 3.5, 'A'),
(136, 15, '2025-05-21 02:00:00', 3.9, 'A'),
(137, 16, '2025-05-22 02:12:00', 3.85, 'A'),
(138, 17, '2025-05-22 03:15:00', 3.7, 'A'),
(139, 19, '2025-05-25 04:20:00', 3.95, 'A'),
(140, 20, '2025-05-25 06:05:00', 2.3, 'C'),
(141, 21, '2025-05-26 02:30:00', 3.6, 'A'),
(142, 22, '2025-05-26 03:45:00', 3.25, 'B'),
(143, 23, '2025-05-27 04:10:00', 3.8, 'A'),
(144, 24, '2025-05-27 07:00:00', 2.1, 'C'),
(145, 25, '2025-05-28 08:00:00', 3.5, 'A'),
(146, 26, '2025-05-28 02:00:00', 3.9, 'A'),
(147, 27, '2025-05-29 02:12:00', 3.85, 'A'),
(148, 28, '2025-05-29 03:15:00', 3.7, 'A'),
(149, 29, '2025-05-29 04:20:00', 3.95, 'A'),
(150, 11, '2025-05-29 06:05:00', 2.3, 'C'),
(151, 1, '2025-05-01 02:12:00', 3.8, 'A'),
(152, 2, '2025-05-01 03:15:00', 3.6, 'A'),
(153, 3, '2025-05-02 04:20:00', 3.95, 'A'),
(154, 4, '2025-05-02 06:05:00', 2.4, 'C'),
(155, 5, '2025-05-05 02:30:00', 3.7, 'A'),
(156, 6, '2025-05-05 03:45:00', 3.3, 'B'),
(157, 7, '2025-05-06 04:10:00', 3.85, 'A'),
(158, 8, '2025-05-06 07:00:00', 2.2, 'C'),
(159, 9, '2025-05-07 08:00:00', 3.55, 'A'),
(160, 10, '2025-05-07 02:00:00', 3.9, 'A'),
(161, 11, '2025-05-08 02:12:00', 3.85, 'A'),
(162, 12, '2025-05-08 03:15:00', 3.7, 'A'),
(163, 13, '2025-05-09 04:20:00', 3.95, 'A'),
(164, 14, '2025-05-09 06:05:00', 2.3, 'C'),
(165, 15, '2025-05-12 02:30:00', 3.6, 'A'),
(166, 16, '2025-05-12 03:45:00', 3.25, 'B'),
(167, 17, '2025-05-13 04:10:00', 3.8, 'A'),
(168, 18, '2025-05-13 07:00:00', 2.1, 'C'),
(169, 19, '2025-05-14 08:00:00', 3.5, 'A'),
(170, 20, '2025-05-14 02:00:00', 3.9, 'A'),
(171, 21, '2025-05-15 02:12:00', 3.85, 'A'),
(172, 22, '2025-05-15 03:15:00', 3.7, 'A'),
(173, 23, '2025-05-18 04:20:00', 3.95, 'A'),
(174, 24, '2025-05-18 06:05:00', 2.3, 'C'),
(175, 25, '2025-05-19 02:30:00', 3.6, 'A'),
(176, 26, '2025-05-19 03:45:00', 3.25, 'B'),
(177, 27, '2025-05-20 04:10:00', 3.8, 'A'),
(178, 28, '2025-05-20 07:00:00', 2.1, 'C'),
(179, 29, '2025-05-21 08:00:00', 3.5, 'A'),
(180, 15, '2025-05-21 02:00:00', 3.9, 'A'),
(181, 16, '2025-05-22 02:12:00', 3.85, 'A'),
(182, 17, '2025-05-22 03:15:00', 3.7, 'A'),
(183, 19, '2025-05-25 04:20:00', 3.95, 'A'),
(184, 20, '2025-05-25 06:05:00', 2.3, 'C'),
(185, 21, '2025-05-26 02:30:00', 3.6, 'A'),
(186, 22, '2025-05-26 03:45:00', 3.25, 'B'),
(187, 23, '2025-05-27 04:10:00', 3.8, 'A'),
(188, 24, '2025-05-27 07:00:00', 2.1, 'C'),
(189, 25, '2025-05-28 08:00:00', 3.5, 'A'),
(190, 26, '2025-05-28 02:00:00', 3.9, 'A'),
(191, 27, '2025-05-29 02:12:00', 3.85, 'A'),
(192, 28, '2025-05-29 03:15:00', 3.7, 'A'),
(193, 29, '2025-05-29 04:20:00', 3.95, 'A'),
(194, 11, '2025-05-29 06:05:00', 2.3, 'C'),
(195, 18, '2025-06-02 02:12:00', 3.75, 'A'),
(196, 10, '2025-06-02 03:15:00', 3.6, 'A'),
(197, 11, '2025-06-03 04:20:00', 3.9, 'A'),
(198, 14, '2025-06-03 06:05:00', 2.5, 'C'),
(199, 6, '2025-06-04 02:30:00', 3.65, 'A'),
(200, 18, '2025-06-04 03:45:00', 3.2, 'B'),
(201, 10, '2025-06-05 04:10:00', 3.8, 'A'),
(202, 11, '2025-06-05 07:00:00', 2, 'C'),
(203, 14, '2025-06-08 08:00:00', 3.55, 'A'),
(204, 8, '2025-06-08 02:00:00', 3.95, 'A'),
(205, 11, '2025-06-09 02:12:00', 3.85, 'A'),
(206, 10, '2025-06-09 03:15:00', 3.7, 'A'),
(207, 18, '2025-06-10 04:20:00', 3.95, 'A'),
(208, 14, '2025-06-10 06:05:00', 2.3, 'C'),
(209, 4, '2025-06-11 02:30:00', 3.6, 'A'),
(210, 11, '2025-06-11 03:45:00', 3.25, 'B'),
(211, 14, '2025-06-12 04:10:00', 3.8, 'A'),
(212, 18, '2025-06-12 07:00:00', 2.1, 'C'),
(213, 10, '2025-06-15 08:00:00', 3.5, 'A'),
(214, 5, '2025-06-15 02:00:00', 3.9, 'A'),
(215, 11, '2025-06-16 02:12:00', 3.85, 'A'),
(216, 10, '2025-06-16 03:15:00', 3.7, 'A'),
(217, 18, '2025-06-17 04:20:00', 3.95, 'A'),
(218, 14, '2025-06-17 06:05:00', 2.3, 'C'),
(219, 7, '2025-06-18 02:30:00', 3.6, 'A'),
(220, 8, '2025-06-18 03:45:00', 3.25, 'B'),
(221, 9, '2025-06-19 04:10:00', 3.8, 'A'),
(222, 12, '2025-06-19 07:00:00', 2.1, 'C'),
(223, 13, '2025-06-22 08:00:00', 3.5, 'A'),
(224, 15, '2025-06-22 02:00:00', 3.9, 'A'),
(225, 16, '2025-06-23 02:12:00', 3.85, 'A'),
(226, 17, '2025-06-23 03:15:00', 3.7, 'A'),
(227, 19, '2025-06-24 04:20:00', 3.95, 'A'),
(228, 20, '2025-06-24 06:05:00', 2.3, 'C'),
(229, 21, '2025-06-25 02:30:00', 3.6, 'A'),
(230, 22, '2025-06-25 03:45:00', 3.25, 'B'),
(231, 23, '2025-06-26 04:10:00', 3.8, 'A'),
(232, 24, '2025-06-26 07:00:00', 2.1, 'C'),
(233, 25, '2025-06-29 08:00:00', 3.5, 'A'),
(234, 26, '2025-06-29 02:00:00', 3.9, 'A'),
(235, 27, '2025-06-30 02:12:00', 3.85, 'A'),
(236, 28, '2025-06-30 03:15:00', 3.7, 'A'),
(237, 29, '2025-06-30 04:20:00', 3.95, 'A'),
(238, 11, '2025-06-30 06:05:00', 2.3, 'C'),
(239, 18, '2025-06-02 02:12:00', 3.75, 'A'),
(240, 10, '2025-06-02 03:15:00', 3.6, 'A'),
(241, 11, '2025-06-03 04:20:00', 3.9, 'A'),
(242, 14, '2025-06-03 06:05:00', 2.5, 'C'),
(243, 6, '2025-06-04 02:30:00', 3.65, 'A'),
(244, 18, '2025-06-04 03:45:00', 3.2, 'B'),
(245, 10, '2025-06-05 04:10:00', 3.8, 'A'),
(246, 11, '2025-06-05 07:00:00', 2, 'C'),
(247, 14, '2025-06-08 08:00:00', 3.55, 'A'),
(248, 8, '2025-06-08 02:00:00', 3.95, 'A'),
(249, 11, '2025-06-09 02:12:00', 3.85, 'A'),
(250, 10, '2025-06-09 03:15:00', 3.7, 'A'),
(251, 18, '2025-06-10 04:20:00', 3.95, 'A'),
(252, 14, '2025-06-10 06:05:00', 2.3, 'C'),
(253, 4, '2025-06-11 02:30:00', 3.6, 'A'),
(254, 29, '2025-06-11 03:45:00', 3.25, 'B'),
(255, 28, '2025-06-12 04:10:00', 3.8, 'A'),
(256, 27, '2025-06-12 07:00:00', 2.1, 'C'),
(257, 26, '2025-06-15 08:00:00', 3.5, 'A'),
(258, 25, '2025-06-15 02:00:00', 3.9, 'A'),
(259, 24, '2025-06-16 02:12:00', 3.85, 'A'),
(260, 23, '2025-06-16 03:15:00', 3.7, 'A'),
(261, 22, '2025-06-17 04:20:00', 3.95, 'A'),
(262, 21, '2025-06-17 06:05:00', 2.3, 'C'),
(263, 20, '2025-06-18 02:30:00', 3.6, 'A'),
(264, 19, '2025-06-18 03:45:00', 3.25, 'B'),
(265, 18, '2025-06-19 04:10:00', 3.8, 'A'),
(266, 17, '2025-06-19 07:00:00', 2.1, 'C'),
(267, 16, '2025-06-22 08:00:00', 3.5, 'A'),
(268, 15, '2025-06-22 02:00:00', 3.9, 'A'),
(269, 14, '2025-06-23 02:12:00', 3.85, 'A'),
(270, 13, '2025-06-23 03:15:00', 3.7, 'A'),
(271, 12, '2025-06-24 04:20:00', 3.95, 'A'),
(272, 11, '2025-06-24 06:05:00', 2.3, 'C'),
(273, 10, '2025-06-25 02:30:00', 3.6, 'A'),
(274, 9, '2025-06-25 03:45:00', 3.25, 'B'),
(275, 8, '2025-06-26 04:10:00', 3.8, 'A'),
(276, 7, '2025-06-26 07:00:00', 2.1, 'C'),
(277, 6, '2025-06-29 08:00:00', 3.5, 'A'),
(278, 5, '2025-06-29 02:00:00', 3.9, 'A'),
(279, 4, '2025-06-30 02:12:00', 3.85, 'A'),
(280, 3, '2025-06-30 03:15:00', 3.7, 'A'),
(281, 2, '2025-06-30 04:20:00', 3.95, 'A'),
(282, 1, '2025-06-30 06:05:00', 2.3, 'C');

-- --------------------------------------------------------

--
-- Struktur dari tabel `survey_results`
--

CREATE TABLE `survey_results` (
  `id` int(11) NOT NULL,
  `survey_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `answer` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `survey_results`
--

INSERT INTO `survey_results` (`id`, `survey_id`, `question_id`, `answer`) VALUES
(98, 10, 1, 4),
(99, 10, 2, 4),
(100, 10, 3, 3),
(101, 10, 4, 3),
(102, 10, 5, 4),
(103, 10, 6, 3),
(104, 10, 7, 4),
(105, 10, 8, 4),
(106, 10, 9, 3),
(107, 11, 1, 4),
(108, 11, 2, 3),
(109, 11, 3, 4),
(110, 11, 4, 4),
(111, 11, 5, 3),
(112, 11, 6, 4),
(113, 11, 7, 4),
(114, 11, 8, 4),
(115, 11, 9, 4);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `role` enum('admin','operator') NOT NULL,
  `institution_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `nip` varchar(30) DEFAULT NULL,
  `alamat` varchar(255) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `name`, `role`, `institution_id`, `created_at`, `nip`, `alamat`, `no_hp`) VALUES
(1, 'admin', '$2y$10$.W3Es8khrwPTNkEomMviuOZ.kQjMaZRb1LWj0uRHG8IbOSIHlfQ6y', 'Bagas Arya N', 'admin', NULL, '2025-06-12 10:52:52', NULL, NULL, NULL),
(2, 'bagasan', '$2y$10$uJorPL3KzSNtNBSCQiAH7Osw.1w8T31NLOUkAQfvjSwWLp/zp1djW', 'Bagas Arya Nugraha', 'operator', 11, '2025-07-05 13:08:21', '21110355', 'Cibaduyut', '08993646841');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `indicators`
--
ALTER TABLE `indicators`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `institutions`
--
ALTER TABLE `institutions`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `indicator_id` (`indicator_id`);

--
-- Indeks untuk tabel `queues`
--
ALTER TABLE `queues`
  ADD PRIMARY KEY (`id`),
  ADD KEY `institution_id` (`institution_id`);

--
-- Indeks untuk tabel `surveys`
--
ALTER TABLE `surveys`
  ADD PRIMARY KEY (`id`),
  ADD KEY `institution_id` (`institution_id`);

--
-- Indeks untuk tabel `survey_results`
--
ALTER TABLE `survey_results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `survey_id` (`survey_id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `indicators`
--
ALTER TABLE `indicators`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `institutions`
--
ALTER TABLE `institutions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT untuk tabel `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `queues`
--
ALTER TABLE `queues`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `surveys`
--
ALTER TABLE `surveys`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=283;

--
-- AUTO_INCREMENT untuk tabel `survey_results`
--
ALTER TABLE `survey_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=116;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `questions_ibfk_1` FOREIGN KEY (`indicator_id`) REFERENCES `indicators` (`id`);

--
-- Ketidakleluasaan untuk tabel `queues`
--
ALTER TABLE `queues`
  ADD CONSTRAINT `queues_ibfk_1` FOREIGN KEY (`institution_id`) REFERENCES `institutions` (`id`);

--
-- Ketidakleluasaan untuk tabel `surveys`
--
ALTER TABLE `surveys`
  ADD CONSTRAINT `surveys_ibfk_1` FOREIGN KEY (`institution_id`) REFERENCES `institutions` (`id`);

--
-- Ketidakleluasaan untuk tabel `survey_results`
--
ALTER TABLE `survey_results`
  ADD CONSTRAINT `survey_results_ibfk_1` FOREIGN KEY (`survey_id`) REFERENCES `surveys` (`id`),
  ADD CONSTRAINT `survey_results_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
