-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Waktu pembuatan: 16 Jul 2026 pada 16.28
-- Versi server: 10.6.27-MariaDB-cll-lve
-- Versi PHP: 8.4.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `apotekk1_capstone`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `driver_locations`
--

CREATE TABLE `driver_locations` (
  `id` int(11) NOT NULL,
  `driver_name` varchar(100) DEFAULT NULL,
  `latitude` varchar(50) DEFAULT NULL,
  `longitude` varchar(50) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data untuk tabel `driver_locations`
--

INSERT INTO `driver_locations` (`id`, `driver_name`, `latitude`, `longitude`, `updated_at`) VALUES
(1, 'Antonio', '-6.288798254052985', '107.15366567795458', '2026-07-05 04:45:08'),
(2, 'Courier', '-6.288816435365465', '107.15346859048834', '2026-06-26 12:26:33'),
(3, 'ojak', '-6.288758883032982', '107.15383528408704', '2026-07-13 15:45:28');

-- --------------------------------------------------------

--
-- Struktur dari tabel `inventory`
--

CREATE TABLE `inventory` (
  `id` int(11) NOT NULL,
  `product_name` varchar(150) DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `stock` int(11) DEFAULT NULL,
  `price` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `stock_limit` int(11) DEFAULT NULL,
  `expiry_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `inventory`
--

INSERT INTO `inventory` (`id`, `product_name`, `category`, `stock`, `price`, `created_at`, `stock_limit`, `expiry_date`) VALUES
(1, 'Mixagrip Flu', 'Tablet', 15, 5000, '2026-04-18 15:57:08', 10, '2026-06-30'),
(2, 'Paracetamol Tablet', 'Tablet', 23, 3000, '2026-04-18 15:57:08', 10, '2026-06-08'),
(3, 'Panadol Biru', 'Tablet', 5, 16000, '2026-04-18 15:57:08', 10, '2026-07-28'),
(4, 'Bodrex Migran', 'Tablet', 26, 3000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(5, 'Polysilane', 'Tablet', 38, 5000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(6, 'Mixagrip Flu & batuk', 'Tablet', 44, 5004, '2026-04-18 15:57:08', 10, '2030-06-28'),
(7, 'Procold Flu', 'Tablet', 45, 5000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(8, 'Procold Flu & Batuk', 'Tablet', 48, 7000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(9, 'Decolsin', 'Tablet', 50, 5000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(10, 'Demacolin', 'Tablet', 47, 5000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(11, 'Bodrex Flu & Batuk\r\n', 'Tablet', 38, 5000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(12, 'Paramex Migran', 'Tablet', 43, 5000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(13, 'Paramex Flu & Batuk', 'Tablet', 23, 5000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(14, 'Sanaflu', 'Tablet', 41, 4000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(15, 'Inza Flu', 'Tablet', 37, 4000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(16, 'Inza Flu & batuk', 'Tablet', 50, 5000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(17, 'CTM', 'Tablet', 48, 3000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(18, 'Antimo', 'Tablet', 48, 7000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(19, 'Paratusin', 'Tablet', 42, 20000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(20, 'Norit', 'Tablet', 46, 5000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(21, 'Promag', 'Tablet', 49, 11000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(22, 'Sanmol', 'Tablet', 50, 4000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(23, 'Sanmol Syrup', 'Syrup', 46, 25000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(24, 'Tempra 15ml', 'Syrup', 50, 33000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(25, 'Actifed Syrup', 'Syrup', 50, 33000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(26, 'Paracetamol Syrup', 'Syrup', 50, 8000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(27, 'Siladex', 'Syrup', 44, 19000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(28, 'Paratusin Syrup', 'Syrup', 48, 49000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(29, 'Vicks F44', 'Syrup', 49, 26000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(30, 'OBH Combi', 'Syrup', 49, 23000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(31, 'Woods', 'Syrup', 50, 26000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(32, 'Hufagrip', 'Syrup', 50, 21000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(33, 'Anakonidin', 'Syrup', 52, 19000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(34, 'Oralit', 'Syrup', 50, 500, '2026-04-18 15:57:08', 10, '2030-06-28'),
(35, 'Antangin', 'Syrup', 46, 5000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(36, 'Tolak Angin', 'Syrup', 34, 5000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(37, 'Komik Herbal', 'Syrup', 42, 2000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(38, 'Herbakof', 'Syrup', 49, 21000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(39, 'Insto', 'Tetes', 59, 18000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(40, 'Rohto', 'Tetes', 48, 17000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(41, 'Betadine', 'Larutan', 35, 9000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(42, 'Redoxon', 'Larutan', 62, 25000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(43, 'Madu TJ', 'Suplemen', 44, 29000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(44, 'Curcuma Plus Imun', 'Suplemen', 50, 28000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(45, 'Vicee', 'Suplemen', 43, 25000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(46, 'Scotts Emulation', 'Suplemen', 48, 60000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(47, 'Kasa Steril', 'Non Obat', 42, 7000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(48, 'Kapas', 'Non Obat', 40, 10000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(49, 'Handsaplas', 'Non Obat', 50, 10000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(50, 'Masker Medis/box', 'Non Obat', 49, 25000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(51, 'Test Kehamilan', 'Non Obat', 50, 6000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(52, 'Polident', 'Non Obat', 0, 43000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(53, 'Kondom Durex Close Fit', 'Non Obat', 50, 32000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(54, 'Kondom Sutra Merah', 'Non Obat', 50, 50000, '2026-04-18 15:57:08', 10, '2030-06-28'),
(55, 'Sakatonik ABC\r\n', 'Suplemen', 20, 25000, '2026-05-29 17:35:41', NULL, '2030-06-28'),
(56, 'FreshCare Minyak Angin Roll On Lavender', 'Non Obat', 50, 16000, '2026-06-19 12:16:35', 10, '2030-06-28'),
(57, 'Youvit Multivitamin', 'Suplemen', 50, 32000, '2026-06-19 12:16:35', 10, '2030-06-28'),
(58, 'FreshCare Inhaler Matcha', 'Non Obat', 50, 16000, '2026-06-19 12:16:35', 10, '2030-06-28'),
(59, 'Minyak Kayu Putih Konicare 60ml', 'Non Obat', 50, 22000, '2026-06-19 12:16:35', 10, '2030-06-28'),
(60, 'Imboost Extra Vit C & D3', 'Suplemen', 50, 38000, '2026-06-19 12:16:35', 10, '2030-06-28'),
(61, 'Otopain Ear Drops', 'Tetes', 50, 42000, '2026-06-19 12:16:35', 10, '2030-06-28'),
(69, 'product percobaan', 'Tablet', 120, 20000, '2026-07-16 12:40:27', 10, '2026-11-16');

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `related_order_id` int(11) DEFAULT NULL,
  `customer_id` int(11) NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `notifications`
--

INSERT INTO `notifications` (`id`, `type`, `message`, `related_order_id`, `customer_id`, `is_read`, `created_at`) VALUES
(1, 'order', 'New online order from Fazkia', 93, 0, 1, '2026-06-25 08:54:21'),
(2, 'order', 'Test notification', 999, 0, 1, '2026-06-25 09:27:15'),
(3, 'order', 'Test notification', 999, 0, 1, '2026-06-25 09:32:01'),
(4, 'order', 'Test notification', 999, 0, 1, '2026-06-25 09:32:53'),
(5, 'order', 'New online order from Fazkia', 94, 0, 1, '2026-06-25 11:54:50'),
(6, '', '🚚 Your order is on the way.', NULL, 12, 1, '2026-06-25 12:50:01'),
(7, '', '🚚 Your order is on the way.', NULL, 12, 1, '2026-06-25 12:50:48'),
(8, 'order', 'New online order from Fazkia', 95, 0, 1, '2026-06-25 13:05:05'),
(9, '', '🚚 Your order is on the way.', NULL, 12, 1, '2026-06-25 13:56:54'),
(10, '', '🚚 Your order is on the way.', NULL, 12, 1, '2026-06-25 13:57:20'),
(11, 'order', 'New online order from Fazkia', 96, 0, 1, '2026-06-25 14:13:48'),
(12, 'delivery', 'Your order is on the way.', 96, 12, 1, '2026-06-25 14:14:30'),
(13, 'delivered', 'Your order has been successfully delivered.', 96, 12, 1, '2026-06-25 14:15:09'),
(14, 'order', 'New online order from Fazkia', 97, 0, 1, '2026-06-25 16:11:37'),
(15, 'delivery', 'Your order is on the way.', 97, 12, 1, '2026-06-25 16:21:46'),
(16, 'delivered', 'Your order has been successfully delivered.', 97, 12, 1, '2026-06-25 16:22:07'),
(17, 'delivered', 'Your order has been successfully delivered.', 20, 12, 1, '2026-06-25 16:22:33'),
(18, 'delivered', 'Your order has been successfully delivered.', 23, 12, 1, '2026-06-25 16:22:53'),
(19, 'delivery', 'Your order is on the way.', 24, 12, 1, '2026-06-25 16:23:03'),
(20, 'delivered', 'Your order has been successfully delivered.', 24, 12, 1, '2026-06-25 16:23:13'),
(21, 'order', 'New online order from Fazkia', 98, 0, 1, '2026-06-25 16:45:39'),
(22, 'order', 'New online order from Fazkia', 99, 0, 1, '2026-06-25 16:55:47'),
(23, 'delivery', 'Your order is on the way.', 99, 12, 1, '2026-06-25 17:08:46'),
(24, 'delivered', 'Your order has been successfully delivered.', 99, 12, 1, '2026-06-25 17:10:35'),
(25, 'delivery', 'Your order is on the way.', 98, 12, 1, '2026-06-26 08:33:09'),
(26, 'delivered', 'Your order has been successfully delivered.', 98, 12, 1, '2026-06-26 12:26:39'),
(27, 'order', 'New online order from Fazkia', 100, 0, 1, '2026-06-26 14:55:41'),
(28, 'order', 'New online order from Fazkia', 101, 0, 1, '2026-06-26 15:10:48'),
(29, 'delivery', 'Your order is on the way.', 101, 12, 1, '2026-06-26 15:22:35'),
(30, 'order', 'New online order from Fazkia', 102, 0, 1, '2026-06-26 15:24:41'),
(31, 'delivery', 'Your order is on the way.', 102, 12, 1, '2026-06-26 15:33:08'),
(32, 'order', 'New online order from Fazkia', 103, 0, 1, '2026-07-03 16:49:56'),
(33, 'order', 'New online order from Fazkia', 104, 0, 1, '2026-07-03 18:46:34'),
(34, 'order', 'New online order from Fazkia', 105, 0, 1, '2026-07-03 18:51:41'),
(35, 'delivery', 'Your order is on the way.', 100, 12, 1, '2026-07-05 04:41:33'),
(36, 'delivery', 'Your order is on the way.', 26, 12, 1, '2026-07-05 04:41:58'),
(37, 'delivery', 'Your order is on the way.', 28, 13, 0, '2026-07-05 04:43:07'),
(38, 'delivery', 'Your order is on the way.', 29, 4, 0, '2026-07-05 04:43:28'),
(39, 'delivery', 'Your order is on the way.', 31, 4, 0, '2026-07-05 04:43:47'),
(40, 'delivery', 'Your order is on the way.', 43, 4, 0, '2026-07-05 04:44:18'),
(41, 'delivery', 'Your order is on the way.', 34, 12, 1, '2026-07-05 04:44:34'),
(42, 'delivery', 'Your order is on the way.', 33, 4, 0, '2026-07-05 04:44:54'),
(43, 'delivery', 'Your order is on the way.', 32, 4, 0, '2026-07-05 04:45:15'),
(44, 'order', 'New online order from Iqlima Zahra Rinjani', 106, 0, 1, '2026-07-13 13:32:24'),
(45, 'order', 'New online order from Iqlima Zahra Rinjani', 107, 0, 1, '2026-07-13 13:55:57'),
(46, 'order', 'New online order from Iqlima Zahra Rinjani', 108, 0, 1, '2026-07-13 14:05:44'),
(47, 'order', 'New online order from Fazkia', 109, 0, 1, '2026-07-13 14:26:41'),
(48, 'order', 'New online order from Fazkia', 110, 0, 1, '2026-07-13 14:29:01'),
(49, 'delivery', 'Your order is on the way.', 108, 18, 1, '2026-07-13 14:48:59'),
(50, 'delivery', 'Your order is on the way.', 110, 12, 1, '2026-07-13 14:50:33'),
(51, 'delivery', 'Your order is on the way.', 107, 18, 1, '2026-07-13 15:07:23');

-- --------------------------------------------------------

--
-- Struktur dari tabel `order_detail`
--

CREATE TABLE `order_detail` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `price` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `order_detail`
--

INSERT INTO `order_detail` (`id`, `sale_id`, `product_id`, `qty`, `price`) VALUES
(1, 1, 4, 1, 3000),
(2, 2, 3, 1, 16000),
(3, 3, 4, 1, 3000),
(4, 4, 3, 1, 16000),
(5, 4, 1, 1, 5000),
(6, 5, 3, 1, 16000),
(7, 5, 1, 1, 5000),
(8, 6, 3, 1, 16000),
(9, 6, 1, 1, 5000),
(10, 7, 3, 1, 16000),
(11, 7, 1, 1, 5000),
(12, 8, 30, 1, 23000),
(13, 9, 4, 2, 3000),
(14, 10, 3, 1, 16000),
(15, 11, 3, 1, 16000),
(16, 12, 3, 1, 16000),
(17, 13, 3, 1, 16000),
(18, 14, 3, 1, 16000),
(19, 15, 3, 1, 16000),
(20, 16, 19, 1, 20000),
(21, 17, 3, 1, 16000),
(22, 18, 3, 2, 16000),
(23, 19, 27, 1, 19000),
(24, 20, 11, 2, 5000),
(25, 21, 19, 1, 20000),
(26, 22, 11, 3, 5000),
(27, 23, 12, 2, 5000),
(28, 24, 23, 1, 25000),
(29, 25, 28, 1, 49000),
(30, 26, 28, 1, 49000),
(31, 27, 27, 1, 19000),
(32, 28, 48, 1, 10000),
(33, 29, 3, 1, 16000),
(34, 30, 38, 1, 21000),
(35, 31, 38, 1, 21000),
(36, 32, 23, 1, 25000),
(37, 33, 23, 1, 25000),
(38, 34, 15, 4, 4000),
(39, 35, 15, 4, 4000),
(40, 36, 32, 1, 21000),
(41, 37, 32, 1, 21000),
(42, 38, 32, 1, 21000),
(43, 39, 6, 1, 5000),
(44, 39, 43, 1, 29000),
(45, 40, 6, 1, 5000),
(46, 40, 43, 1, 29000),
(47, 41, 46, 1, 60000),
(48, 42, 46, 1, 60000),
(49, 43, 5, 1, 5000),
(50, 44, 3, 1, 16000),
(51, 44, 2, 1, 3000),
(52, 45, 19, 1, 20000),
(53, 46, 19, 1, 20000),
(54, 47, 4, 4, 3000),
(55, 48, 41, 1, 9000),
(56, 48, 48, 1, 10000),
(57, 49, 2, 1, 3000),
(58, 50, 17, 2, 3000),
(59, 51, 17, 2, 3000),
(60, 52, 17, 2, 3000),
(61, 53, 17, 2, 3000),
(62, 54, 20, 2, 5000),
(63, 55, 3, 5, 16000),
(64, 56, 47, 3, 7000),
(65, 57, 47, 3, 7000),
(66, 58, 47, 3, 7000),
(67, 59, 47, 3, 7000),
(68, 60, 47, 3, 7000),
(69, 61, 1, 2, 5000),
(70, 62, 1, 2, 5000),
(71, 63, 1, 2, 5000),
(72, 64, 1, 2, 5000),
(73, 65, 1, 2, 5000),
(74, 66, 52, 1, 43000),
(75, 67, 52, 1, 43000),
(76, 68, 52, 1, 43000),
(77, 69, 52, 1, 43000),
(78, 70, 53, 1, 32000),
(79, 71, 3, 1, 16000),
(80, 72, 2, 2, 3000),
(81, 73, 3, 1, 16000),
(82, 74, 3, 1, 16000),
(83, 75, 3, 1, 16000),
(84, 76, 3, 1, 16000),
(85, 77, 5, 2, 5000),
(86, 78, 3, 1, 16000),
(87, 79, 19, 3, 20000),
(88, 80, 12, 2, 5000),
(89, 81, 2, 1, 3000),
(90, 82, 2, 3, 3000),
(91, 83, 41, 2, 9000),
(92, 84, 48, 5, 10000),
(93, 85, 12, 5, 5000),
(94, 85, 4, 7, 3000),
(95, 86, 14, 6, 4000),
(96, 87, 6, 3, 5004),
(97, 88, 37, 8, 2000),
(98, 89, 13, 2, 5000),
(120, 111, 7, 1, 5000),
(121, 111, 48, 1, 10000),
(122, 112, 48, 1, 10000),
(123, 113, 48, 1, 10000),
(124, 114, 48, 1, 10000),
(125, 115, 31, 1, 26000);

-- --------------------------------------------------------

--
-- Struktur dari tabel `product_details`
--

CREATE TABLE `product_details` (
  `id` int(11) NOT NULL,
  `inventory_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `product_details`
--

INSERT INTO `product_details` (`id`, `inventory_id`, `description`, `image`) VALUES
(1, 1, 'Meredakan gejala flu seperti demam, sakit kepala, hidung tersumbat, dan bersin-bersin.\r\n⚠️ Gunakan sesuai petunjuk pada kemasan.', 'mixagrip_flu.png'),
(2, 2, 'Menurunkan demam dan meredakan nyeri. \r\n⚠️ Tidak dianjurkan melebihi dosis.', 'paracetamol_tablet.png'),
(3, 3, 'Membantu meredakan sakit kepala, nyeri ringan, dan demam.\r\n⚠️ Gunakan sesuai aturan pakai.', 'panadolbiru.png'),
(4, 4, 'Membantu meredakan sakit kepala dan migran.\r\n⚠️ Gunakan sesuai petunjuk.', 'bodrex.png'),
(5, 5, 'Membantu meredakan gejala maag, perut kembung, dan kelebihan asam lambung.\r\n⚠️ Gunakan sesuai aturan pakai.', 'polysilane.png'),
(6, 6, 'Membantu meredakan gejala flu yang disertai batuk.\r\n⚠️ Gunakan sesuai petunjuk.', 'mixagripflu_batuk.png'),
(7, 7, 'Membantu meredakan gejala flu seperti demam, sakit kepala, dan hidung tersumbat.\r\n⚠️ Hindari penggunaan berlebihan.', 'procoldflu.png'),
(8, 8, 'Meredakan flu dan batuk. \r\n⚠️ Gunakan sesuai aturan pakai.', 'procoldflu_batuk.png'),
(9, 9, 'Meredakan flu dan hidung tersumbat. \r\n⚠️ Gunakan sesuai petunjuk.', 'decolsin_tablet.png'),
(10, 10, 'Meredakan gejala flu. \r\n⚠️ Gunakan sesuai aturan pakai.', 'demacolin.png'),
(11, 11, 'Meredakan sakit kepala dan flu. \r\n⚠️ Gunakan sesuai petunjuk.', 'bodrexflu.png'),
(12, 12, 'Meredakan sakit kepala dan migren. \r\n⚠️ Tidak dianjurkan penggunaan berlebihan.', 'paramex_migren.png'),
(13, 13, 'Meredakan flu dan batuk. \r\n⚠️ Gunakan sesuai aturan pakai.', 'paramexflu_batuk.png'),
(14, 14, 'Meredakan flu ringan. \r\n⚠️ Gunakan sesuai petunjuk.', 'sanaflu.png'),
(15, 15, 'Meredakan flu dan demam. \r\n⚠️ Gunakan sesuai aturan pakai.', 'inza_flu.png'),
(16, 16, 'Meredakan flu dan batuk. \r\n⚠️ Gunakan sesuai petunjuk.', 'inzaflu_batuk.png'),
(17, 17, 'Mengurangi gejala alergi. \r\n⚠️ Dapat menyebabkan kantuk.', 'CTM.png'),
(18, 18, 'Mencegah mabuk perjalanan. \r\n⚠️ Dapat menyebabkan kantuk.', 'antimo.png'),
(19, 19, 'Meredakan batuk dan flu. \r\n⚠️ Gunakan sesuai aturan pakai.\r\n', 'paratusin_tablet.png'),
(20, 20, 'Mengatasi diare. \r\n⚠️ Gunakan sesuai petunjuk.', 'norit.png'),
(21, 21, 'Meredakan sakit maag. \r\n⚠️ Konsumsi sesuai anjuran.', 'promag.png'),
(22, 22, 'Menurunkan demam dan nyeri. \r\n⚠️ Gunakan sesuai aturan pakai.', 'sanmol_tablet.png'),
(23, 23, 'Menurunkan demam pada anak. \r\n⚠️ Gunakan sesuai petunjuk.', 'sanmol_sirup.png'),
(24, 24, 'Menurunkan demam anak. \r\n⚠️ Gunakan sesuai aturan pakai.', 'tempra.png'),
(25, 25, 'Meredakan batuk dan pilek. \r\n⚠️ Gunakan sesuai petunjuk.', 'actifed.png'),
(26, 26, 'Menurunkan demam. \r\n⚠️ Gunakan sesuai aturan pakai.', 'paracetamol_sirup.png'),
(27, 27, 'Meredakan batuk berdahak. \r\n⚠️ Gunakan sesuai petunjuk.', 'siladex.png'),
(28, 28, 'Meredakan batuk dan flu. \r\n⚠️ Gunakan sesuai aturan pakai.', 'paratusin_sirup.png'),
(29, 29, 'Meredakan batuk dan tenggorokan gatal. \r\n⚠️ Gunakan sesuai petunjuk.', 'vicks.png'),
(30, 30, 'Meredakan batuk berdahak. \r\n⚠️ Gunakan sesuai aturan pakai.', 'combi.png'),
(31, 31, 'Meredakan batuk. \r\n⚠️ Gunakan sesuai petunjuk.', 'woods.png'),
(32, 32, 'Meredakan flu anak. \r\n⚠️ Gunakan sesuai aturan pakai.', 'hufagrip.png'),
(33, 33, 'Meredakan batuk anak. \r\n⚠️ Gunakan sesuai petunjuk.', 'anakonidin.png'),
(34, 34, 'Mengganti cairan tubuh saat diare. \r\n⚠️ Gunakan sesuai anjuran.', 'oralit.png'),
(35, 35, 'Meringankan masuk angin. \r\n⚠️ Konsumsi sesuai petunjuk.', 'antangin.png'),
(36, 36, 'Meredakan masuk angin. \r\n⚠️ Gunakan sesuai aturan pakai.', 'tolakangin.png'),
(37, 37, 'Meredakan batuk praktis. \r\n⚠️ Gunakan sesuai petunjuk.', 'komix.png'),
(38, 38, 'Meredakan batuk herbal. \r\n⚠️ Gunakan sesuai anjuran.', 'herbakof.png'),
(39, 39, 'Meredakan mata kering. \r\n⚠️ Gunakan secukupnya.', 'insto.png'),
(40, 40, 'Menyegarkan mata lelah. \r\n⚠️ Hindari penggunaan berlebihan.', 'Rohto.png'),
(41, 41, 'Antiseptik untuk luka. \r\n⚠️ Hanya untuk pemakaian luar.', 'betadine.png'),
(42, 42, 'Vitamin C untuk daya tahan tubuh. \r\n⚠️ Gunakan sesuai anjuran.\r\n', 'redoxon.png'),
(43, 43, 'Menjaga daya tahan tubuh. \r\n⚠️ Konsumsi teratur.', 'madu.png'),
(44, 44, 'Meningkatkan nafsu makan anak. \r\n⚠️ Gunakan sesuai petunjuk.', 'curcuma.png'),
(45, 45, 'Vitamin C untuk kesehatan. \r\n⚠️ Konsumsi sesuai anjuran.', 'vicee.png'),
(46, 46, 'Suplemen minyak ikan. \r\n⚠️ Gunakan sesuai petunjuk.', 'scotts.png'),
(47, 47, 'Untuk membersihkan luka. \r\n⚠️ Gunakan dalam kondisi bersih.', 'kasa.png'),
(48, 48, 'Untuk membersihkan luka. \r\n⚠️ Gunakan secukupnya.', 'kapas.png'),
(49, 49, 'Melindungi luka kecil. \r\n⚠️ Ganti secara berkala.', 'plester.png'),
(50, 50, 'Melindungi dari debu dan kuman. \r\n⚠️ Gunakan dengan benar.', 'mask.png'),
(51, 51, 'Alat tes kehamilan. \r\n⚠️ Gunakan sesuai petunjuk.', 'testpack.png'),
(52, 52, 'Pembersih gigi palsu. \r\n⚠️ Gunakan sesuai petunjuk.', 'polident.png'),
(53, 53, 'Alat kontrasepsi. \r\n⚠️ Gunakan dengan benar.', 'durex.png'),
(54, 54, 'Alat kontrasepsi. \r\n⚠️ Gunakan dengan benar.', 'sutra.png'),
(55, 55, 'Membantu menjaga kesehatan dan daya tahan tubuh anak.\r\n⚠️ Konsumsi sesuai anjuran.\r\n', 'Sakatonik.png'),
(56, 56, 'Minyak angin aromaterapi roll on dengan aroma lavender yang membantu memberikan sensasi relaksasi, menyegarkan tubuh, serta membantu meredakan pusing dan mual.', 'freshcare.png'),
(57, 57, 'Suplemen multivitamin gummy dengan berbagai vitamin dan mineral yang membantu memenuhi kebutuhan nutrisi harian dan menjaga daya tahan tubuh.', 'youvit.png'),
(58, 58, 'Minyak angin aromaterapi roll on dengan aroma matcha yang menyegarkan untuk membantu meredakan pusing, mual, dan memberikan rasa nyaman saat beraktivitas.', 'match.png'),
(59, 59, 'Minyak kayu putih yang membantu menghangatkan tubuh, meredakan perut kembung, masuk angin, serta memberikan rasa nyaman saat cuaca dingin.', 'kayuputih.png'),
(60, 60, 'Suplemen kesehatan yang mengandung Echinacea dan Zinc untuk membantu memelihara daya tahan tubuh dan mendukung kesehatan sehari-hari.', 'imboost.png'),
(61, 61, 'Tetes telinga yang digunakan untuk membantu meredakan gangguan pada telinga sesuai petunjuk penggunaan dan anjuran tenaga kesehatan.', 'otopain.png');

-- --------------------------------------------------------

--
-- Struktur dari tabel `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `id` int(11) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `shipment_type` varchar(50) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `budget_estimate` decimal(12,2) DEFAULT NULL,
  `order_date` date DEFAULT NULL,
  `expected_arrival_date` date DEFAULT NULL,
  `total_amount` decimal(12,2) DEFAULT NULL,
  `po_status` varchar(30) DEFAULT 'open',
  `shipment_status` varchar(30) DEFAULT 'not_shipped',
  `shipment_date` date DEFAULT NULL,
  `courier` varchar(100) DEFAULT NULL,
  `tracking_number` varchar(100) DEFAULT NULL,
  `receiving_status` varchar(30) DEFAULT 'not_received',
  `qc_status` varchar(30) DEFAULT 'not_checked',
  `payment_term` varchar(50) DEFAULT 'direct_after_qc',
  `payment_status` varchar(30) DEFAULT 'unpaid',
  `payment_due_date` date DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_reference` varchar(100) DEFAULT NULL,
  `amount_paid` decimal(12,2) DEFAULT 0.00,
  `payment_notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `purchase_orders`
--

INSERT INTO `purchase_orders` (`id`, `supplier_id`, `user_id`, `shipment_type`, `reference_no`, `notes`, `budget_estimate`, `order_date`, `expected_arrival_date`, `total_amount`, `po_status`, `shipment_status`, `shipment_date`, `courier`, `tracking_number`, `receiving_status`, `qc_status`, `payment_term`, `payment_status`, `payment_due_date`, `payment_date`, `payment_method`, `payment_reference`, `amount_paid`, `payment_notes`) VALUES
(1, 1, 1, 'Express Delivery', '', '', 230000.00, '2026-04-27', '2026-04-30', 233000.00, 'released', 'delivered', '2026-05-30', 'JNE', '01020304', 'partially_received', 'pending_review', 'direct_after_qc', 'unpaid', NULL, NULL, NULL, NULL, 0.00, NULL),
(2, 1, 1, 'Regular Delivery', 'APTKEL#002', '', 200000.00, '2026-04-28', '2026-04-29', 20000.00, 'closed', 'delivered', '2026-05-02', 'jnt', '', 'received', 'checked', 'direct_after_qc', 'unpaid', NULL, NULL, NULL, NULL, 0.00, NULL),
(3, 1, 1, 'Express Delivery', 'APTKEL#003', '', 200000.00, '2026-05-02', '2026-05-10', 90000.00, 'closed', 'delivered', '2026-05-10', 'jnt', '123', 'received', 'checked', 'direct_after_qc', 'unpaid', NULL, NULL, NULL, NULL, 0.00, NULL),
(4, 1, 1, 'Regular Delivery', 'APTKEL#004', '', 100000.00, '2026-05-02', '2026-05-05', 90000.00, 'closed', 'delivered', '2026-05-05', 'jnt', '123', 'received', 'checked', 'direct_after_qc', 'unpaid', NULL, NULL, NULL, NULL, 0.00, NULL),
(5, 1, 1, 'Express Delivery', 'APTKEL#005', '', 230000.00, '2026-05-06', '2026-05-14', 200000.00, 'closed', 'delivered', '2026-05-12', 'jnt', '123', 'partially_received', 'checked', 'direct_after_qc', 'paid', NULL, '2026-05-17', 'Bank Transfer', '12345890', 200000.00, ''),
(6, 1, 1, 'Express Delivery', 'APTKEL#006', '', 220000.00, '2026-05-23', '2026-05-25', 120000.00, 'closed', 'delivered', '2026-05-26', 'jne', '1972728182', 'partially_received', 'checked', 'credit_21_working_days', 'paid', '2026-06-23', '2026-05-26', 'Cash', 'bca', 120000.00, ''),
(7, 2, 1, 'Express Delivery', 'APTKEL#007', 'Urgent medicine stock', 200000.00, '2026-05-29', '2026-07-01', 228000.00, 'closed', 'delivered', '2026-05-31', 'DHL', 'ABC-DE-1234567', 'partially_received', 'checked', 'direct_after_qc', 'paid', NULL, '2026-05-29', 'Bank Transfer', 'BCA-123456789', 228.00, 'Done'),
(8, 2, 1, 'Regular Delivery', 'APTKEL#008dsd', '', 500000.00, '2026-05-30', '2026-06-02', 451000.00, 'closed', 'delivered', '2026-04-30', 'JNE', 'ABC-DE-1234567', 'received', 'checked', 'direct_after_qc', 'paid', NULL, '2026-05-30', 'Bank Transfer', 'BCA-123456789', 451.00, ''),
(9, 2, 1, 'Express Delivery', 'APTKEL#009', 'Note', 230000.00, '2026-06-16', '2026-06-18', 564000.00, 'closed', 'delivered', '2026-06-17', 'jnt', '8765432', 'partially_received', 'checked', 'credit_21_working_days', 'paid', '2026-07-15', '2026-06-24', 'Bank Transfer', '09876542', 564.00, ''),
(10, 2, 1, 'Regular Delivery', 'APTKEL#010', 'note', 500000.00, '2026-06-23', '2026-06-27', 452000.00, 'closed', 'delivered', '2026-06-25', 'JNE', '12341234', 'partially_received', 'checked', 'direct_after_qc', 'paid', NULL, '2026-06-26', 'Bank Transfer', '1234567788990', 452.00, ''),
(11, 2, 1, 'Express Delivery', 'APTKEL#011', '', 100000.00, '2026-06-24', '2026-06-25', 43000.00, 'open', 'not_shipped', NULL, NULL, NULL, 'not_received', 'not_checked', 'direct_after_qc', 'unpaid', NULL, NULL, NULL, NULL, 0.00, NULL),
(12, 2, 1, 'Regular Delivery', 'APTKEL#012', 'Notes', 500000.00, '2026-06-25', '2026-06-27', 289000.00, 'closed', 'delivered', '2026-06-26', 'DHL', '12341234', 'partially_received', 'checked', 'direct_after_qc', 'paid', NULL, '2026-06-27', 'Bank Transfer', '1234567788990', 289.00, '');

-- --------------------------------------------------------

--
-- Struktur dari tabel `purchase_order_details`
--

CREATE TABLE `purchase_order_details` (
  `id` int(11) NOT NULL,
  `purchase_order_id` int(11) DEFAULT NULL,
  `inventory_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `purchase_price` decimal(10,2) DEFAULT NULL,
  `subtotal` decimal(12,2) DEFAULT NULL,
  `received_quantity` int(11) DEFAULT 0,
  `damaged_quantity` int(11) DEFAULT 0,
  `missing_quantity` int(11) DEFAULT 0,
  `receiving_notes` text DEFAULT NULL,
  `qc_decision` varchar(50) DEFAULT NULL,
  `qc_notes` text DEFAULT NULL,
  `stock_updated` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `purchase_order_details`
--

INSERT INTO `purchase_order_details` (`id`, `purchase_order_id`, `inventory_id`, `quantity`, `purchase_price`, `subtotal`, `received_quantity`, `damaged_quantity`, `missing_quantity`, `receiving_notes`, `qc_decision`, `qc_notes`, `stock_updated`) VALUES
(1, 2, 48, 2, 10000.00, 20000.00, 2, 0, 0, '', 'accepted', '', 0),
(2, 1, 41, 2, 9000.00, 18000.00, 2, 0, 0, '', NULL, NULL, 0),
(3, 1, 43, 5, 29000.00, 145000.00, 5, 0, 0, '', NULL, NULL, 0),
(4, 3, 48, 9, 10000.00, 90000.00, 9, 0, 0, '', 'accepted', '', 1),
(5, 4, 41, 10, 9000.00, 90000.00, 10, 0, 0, '', 'accepted', '', 0),
(6, 5, 49, 12, 10000.00, 120000.00, 12, 0, 0, '', 'accepted', '', 0),
(7, 5, 48, 8, 10000.00, 80000.00, 0, 0, 8, '', 'accepted', '', 0),
(8, 1, 1, 8, 5000.00, 40000.00, 6, 0, 2, '', NULL, NULL, 0),
(9, 1, 2, 10, 3000.00, 30000.00, 6, 2, 2, '', NULL, NULL, 0),
(10, 6, 1, 8, 5000.00, 40000.00, 0, 0, 8, '', 'accepted', '', 0),
(11, 6, 2, 10, 3000.00, 30000.00, 0, 0, 10, '', 'accepted', '', 0),
(12, 6, 42, 2, 25000.00, 50000.00, 0, 0, 2, '', 'accepted', '', 0),
(13, 7, 46, 2, 60000.00, 120000.00, 2, 0, 0, '', 'accepted', '', 1),
(14, 7, 33, 2, 19000.00, 38000.00, 2, 0, 0, '', 'accepted', '', 1),
(15, 7, 1, 8, 5000.00, 40000.00, 8, 0, 0, '', 'accepted', '', 1),
(16, 7, 2, 10, 3000.00, 30000.00, 9, 1, 0, '', 'accepted', 'Supplier will send the new product', 1),
(17, 8, 41, 2, 9000.00, 18000.00, 2, 0, 0, '', 'accepted', '', 1),
(20, 8, 2, 1, 3000.00, 3000.00, 1, 0, 0, '', 'accepted', '', 1),
(21, 8, 52, 10, 43000.00, 430000.00, 10, 0, 0, '', 'rejected', '', 0),
(22, 9, 1, 10, 5000.00, 50000.00, 10, 0, 0, '', 'accepted', '', 1),
(23, 9, 52, 10, 43000.00, 430000.00, 9, 0, 1, '', 'accepted', '', 1),
(24, 9, 47, 12, 7000.00, 84000.00, 10, 2, 0, '', 'accepted', '', 1),
(25, 10, 42, 12, 25000.00, 300000.00, 12, 0, 0, '', 'accepted', '', 1),
(26, 10, 1, 10, 5000.00, 50000.00, 8, 0, 2, '', 'accepted', '', 1),
(27, 10, 3, 1, 16000.00, 16000.00, 0, 0, 1, '', 'accepted', '', 0),
(28, 10, 52, 2, 43000.00, 86000.00, 1, 1, 0, '', 'accepted', '', 1),
(29, 11, 52, 1, 43000.00, 43000.00, 0, 0, 0, NULL, NULL, NULL, 0),
(30, 12, 39, 10, 18000.00, 180000.00, 10, 0, 0, '', 'accepted', '', 1),
(31, 12, 1, 10, 5000.00, 50000.00, 5, 5, 0, 'Damage box', 'accepted', '', 1),
(32, 12, 3, 1, 16000.00, 16000.00, 1, 0, 0, '', 'accepted', '', 1),
(33, 12, 52, 1, 43000.00, 43000.00, 1, 0, 0, '', 'accepted', '', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `customer_name` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `total` int(11) DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `source` varchar(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `confirmed_at` datetime DEFAULT NULL,
  `delivery_at` datetime DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `receiver_name` varchar(100) DEFAULT NULL,
  `user_id` varchar(100) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'pending',
  `driver_id` int(11) DEFAULT NULL,
  `payment_status` varchar(20) DEFAULT 'pending',
  `midtrans_order_id` varchar(100) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `order_status` varchar(50) NOT NULL DEFAULT 'waiting_confirmation',
  `driver_name` varchar(100) DEFAULT NULL,
  `driver_phone` varchar(20) DEFAULT NULL,
  `proof_photo` varchar(255) DEFAULT NULL,
  `delivery_fee` int(11) NOT NULL DEFAULT 0,
  `receiver_phone` varchar(20) DEFAULT NULL,
  `nearby_notified` tinyint(1) DEFAULT 0,
  `last_notified_at` datetime DEFAULT NULL,
  `latitude` varchar(50) DEFAULT NULL,
  `longitude` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `sales`
--

INSERT INTO `sales` (`id`, `customer_name`, `address`, `total`, `payment_method`, `source`, `created_at`, `confirmed_at`, `delivery_at`, `delivered_at`, `receiver_name`, `user_id`, `status`, `driver_id`, `payment_status`, `midtrans_order_id`, `transaction_id`, `order_status`, `driver_name`, `driver_phone`, `proof_photo`, `delivery_fee`, `receiver_phone`, `nearby_notified`, `last_notified_at`, `latitude`, `longitude`) VALUES
(1, 'Aisyia', 'jl danau', 8000, 'Midtrans', 'customer', '2026-05-18 20:16:30', NULL, NULL, NULL, 'asia', '7', 'pending', NULL, 'pending', 'ORDER-1779110190', NULL, 'pending', NULL, NULL, NULL, 5000, '081313631497', 0, NULL, NULL, NULL),
(2, 'naysila tri', 'jati baru cikarang utara', 21000, 'Midtrans', 'customer', '2026-05-18 20:17:06', NULL, NULL, NULL, 'Nadiya Dwi Anggrayani', '4', 'done', 2, 'pending', 'ORDER-1779110226', NULL, 'delivered', 'dina', NULL, 'uploads/1779110555.jpg', 5000, '08123456', 0, NULL, NULL, NULL),
(3, 'Aisyia', 'jl danau', 8000, 'Midtrans', 'customer', '2026-05-18 20:18:12', NULL, NULL, NULL, 'asia', '7', 'delivery', 2, 'pending', 'ORDER-1779110292', NULL, 'out_for_delivery', 'dina', NULL, NULL, 5000, '081313631497', 0, NULL, NULL, NULL),
(4, 'Aisyia', 'Jl. Danau Matano', 26000, 'Midtrans', 'customer', '2026-05-18 20:24:55', NULL, NULL, NULL, 'Aisyia Munir', '7', 'pending', NULL, 'pending', 'ORDER-1779110695', NULL, 'pending', NULL, NULL, NULL, 5000, '081313631497', 0, NULL, NULL, NULL),
(5, 'Aisyia', 'Jl. Danau Matano', 26000, 'Midtrans', 'customer', '2026-05-18 20:25:39', NULL, NULL, NULL, 'Aisyia Munir', '7', 'pending', NULL, 'pending', 'ORDER-1779110739', NULL, 'pending', NULL, NULL, NULL, 5000, '081313631497', 0, NULL, NULL, NULL),
(6, 'Aisyia', 'Jl. Danau Matano', 26000, 'Midtrans', 'customer', '2026-05-18 20:26:57', NULL, NULL, NULL, 'Aisyia Munir', '7', 'pending', NULL, 'pending', 'ORDER-1779110817', NULL, 'pending', NULL, NULL, NULL, 5000, '081313631497', 0, NULL, NULL, NULL),
(7, 'Aisyia', 'Jl. Danau Matano', 26000, 'Midtrans', 'customer', '2026-05-18 20:27:27', NULL, NULL, NULL, 'Aisyia Munir', '7', 'pending', NULL, 'pending', 'ORDER-1779110847', NULL, 'pending', NULL, NULL, NULL, 5000, '081313631497', 0, NULL, NULL, NULL),
(8, 'naysila tri', 'Jl. Danau Matano', 33000, 'Midtrans', 'customer', '2026-05-18 20:34:53', NULL, NULL, NULL, 'Fani', '4', 'pending', NULL, 'pending', 'ORDER-1779111293', NULL, 'pending', NULL, NULL, NULL, 10000, '086789765643', 0, NULL, NULL, NULL),
(9, 'naysila tri', 'Jl', 11000, 'Midtrans', 'customer', '2026-05-20 19:52:29', NULL, NULL, NULL, 'Naysila', '4', 'pending', NULL, 'pending', 'ORDER-1779281549', NULL, 'pending', NULL, NULL, NULL, 5000, '0895', 0, NULL, NULL, NULL),
(10, 'naysila tri', 'jati baru cikarang utara', 21000, 'Midtrans', 'customer', '2026-05-21 13:14:29', NULL, NULL, NULL, 'Nadiya Dwi Anggrayani', '4', 'pending', NULL, 'pending', 'ORDER-1779344069', NULL, 'pending', NULL, NULL, NULL, 5000, '08123456', 0, NULL, NULL, NULL),
(11, 'naysila tri', 'cikarang utara', 21000, 'Midtrans', 'customer', '2026-05-21 13:15:38', NULL, NULL, NULL, 'Nadiya Dwi Anggrayani', '4', 'pending', NULL, 'pending', 'ORDER-1779344138', NULL, 'pending', NULL, NULL, NULL, 5000, '08123638322', 0, NULL, NULL, NULL),
(12, 'naysila tri', 'ajakana', 21000, 'Midtrans', 'customer', '2026-05-21 13:27:32', NULL, NULL, NULL, 'naanad', '4', 'pending', NULL, 'pending', 'ORDER-1779344852', NULL, 'pending', NULL, NULL, NULL, 5000, '081828299', 0, NULL, NULL, NULL),
(13, 'naysila tri', 'ajakana', 21000, 'Midtrans', 'customer', '2026-05-21 13:30:43', NULL, NULL, NULL, 'naanad', '4', 'pending', NULL, 'pending', 'ORDER-1779345043', NULL, 'pending', NULL, NULL, NULL, 5000, '081828299', 0, NULL, NULL, NULL),
(14, 'naysila tri', 'cikarang utara', 21000, 'Midtrans', 'customer', '2026-05-21 13:46:45', NULL, NULL, NULL, 'Nadiya Dwi Anggrayani', '4', 'pending', NULL, 'pending', 'ORDER-1779346005', NULL, 'pending', NULL, NULL, NULL, 5000, '0821234561', 0, NULL, NULL, NULL),
(15, 'naysila tri', 'cikarang utara', 21000, 'Midtrans', 'customer', '2026-05-21 13:50:42', NULL, NULL, NULL, 'Nadiya Dwi Anggrayani', '4', 'done', 2, 'pending', 'ORDER-1779346242', NULL, 'delivered', 'dina', NULL, 'uploads/1779349956.jpg', 5000, '0821234561', 0, NULL, NULL, NULL),
(16, 'Kahfi', 'Jl. Danau Matano, Towuti', 30000, 'Midtrans', 'customer', '2026-05-22 12:53:22', NULL, NULL, NULL, 'Kafka', '8', 'pending', NULL, 'pending', 'ORDER-1779429202', NULL, 'pending', NULL, NULL, NULL, 10000, '082145679876', 0, NULL, NULL, NULL),
(17, 'Kahfi', 'cikarang utara', 21000, 'QRIS', 'customer', '2026-05-22 16:30:07', NULL, NULL, NULL, 'Nadiya Dwi Anggrayani', '8', 'process', 6, 'success', 'ORDER-1779442207', '826bd1ce-f249-46c2-9015-e6a01d48aeac', 'confirmed', 'ojak', NULL, NULL, 5000, '08123456', 0, NULL, NULL, NULL),
(18, 'Fazkia', 'Langkea Raya, Towuti, Kabupaten Luwu Timur, Sulawesi Selatan', 42000, 'BCA VA', 'customer', '2026-05-23 23:15:07', NULL, NULL, NULL, 'Fazkia', '12', 'done', 11, 'success', 'ORDER-1779552907', '342a388c-d60d-49a5-828b-7ff6579b8772', 'delivered', 'Antonio', NULL, 'uploads/1779553169.jpg', 10000, '081313631497', 0, NULL, NULL, NULL),
(19, 'Fazkia', 'Langkea Raya, Towuti, Kabupaten Luwu Timur, Sulawesi Selatan', 29000, 'BCA VA', 'customer', '2026-05-23 23:37:02', NULL, NULL, NULL, 'Fazkia', '12', 'done', 11, 'success', 'ORDER-1779554222', 'cde8090a-4943-40b2-bf11-ccee5ad89834', 'delivered', 'Antonio', NULL, 'uploads/1779554876.jpg', 10000, '081313631497', 0, NULL, NULL, NULL),
(20, 'Fazkia', 'Langkea Raya, Towuti, Kabupaten Luwu Timur, Sulawesi Selatan', 20000, 'BCA VA', 'customer', '2026-05-23 23:49:16', '2026-06-16 01:30:54', '2026-06-16 01:31:05', '2026-06-25 23:22:33', 'Fazkia', '12', 'done', 11, 'success', 'ORDER-1779554956', 'f826a6cb-977e-43e4-a677-7bf937fcfdfb', 'delivered', 'Antonio', NULL, 'uploads/delivery_20_1782404553.jpg', 10000, '081313631497', 1, '2026-06-16 01:30:28', NULL, NULL),
(21, 'Fazkia', 'Langkea Raya, Towuti, Kabupaten Luwu Timur, Sulawesi Selatan', 30000, 'BCA VA', 'customer', '2026-05-23 23:51:08', '2026-06-16 19:47:53', '2026-06-16 19:48:07', '2026-06-16 19:49:05', 'Fazkia', '12', 'done', 11, 'success', 'ORDER-1779555068', '3624309d-cefa-43c0-8045-f1c36ecc0946', 'delivered', 'Antonio', NULL, 'uploads/delivery_21_1781614145.jpg', 10000, '081313631497', 1, '2026-06-16 19:47:42', NULL, NULL),
(22, 'Fazkia', 'Langkea Raya, Towuti, Kabupaten Luwu Timur, Sulawesi Selatan', 20000, 'BCA VA', 'customer', '2026-05-24 00:17:29', '2026-06-16 09:24:14', '2026-06-16 09:24:18', '2026-06-16 09:46:13', 'Zaskia', '12', 'done', 11, 'success', 'ORDER-1779556649', 'aa69715b-a89c-4fd1-bd24-4b1e5b1fdefd', 'delivered', 'Antonio', NULL, 'uploads/delivery_22_1781577973.jpg', 5000, '081313631497', 1, '2026-06-16 09:24:02', NULL, NULL),
(23, 'Fazkia', 'Langkea Raya, Towuti, Kabupaten Luwu Timur, Sulawesi Selatan', 20000, 'BCA VA', 'customer', '2026-05-24 00:29:03', '2026-06-15 10:35:25', '2026-06-16 00:47:29', '2026-06-25 23:22:53', 'keyza', '12', 'done', 11, 'success', 'ORDER-1779557343', '8ab28292-a3b5-49a4-a814-69b3ffea0a20', 'delivered', 'Antonio', NULL, 'uploads/delivery_23_1782404573.jpg', 10000, '082112624767', 1, NULL, NULL, NULL),
(24, 'Fazkia', 'Langkea No 19, Towuti, Kabupaten Luwu Timur, Sulawesi Selatan', 35000, 'BNI VA', 'customer', '2026-05-24 13:21:34', '2026-06-14 22:34:47', '2026-06-25 23:23:03', '2026-06-25 23:23:13', 'Kayza', '12', 'done', 11, 'success', 'ORDER-1779603694', 'c6c2715a-7ba8-4bbb-9a86-2bea1b90ef3b', 'delivered', 'Antonio', NULL, 'uploads/delivery_24_1782404593.jpg', 10000, '082112656874', 1, NULL, NULL, NULL),
(25, 'Fazkia', 'Langkea Raya, Towuti, Kabupaten Luwu Timur, Sulawesi Selatan', 59000, 'BCA VA', 'customer', '2026-05-24 13:40:54', NULL, NULL, NULL, 'Catalina', '12', 'pending', NULL, 'failed', 'ORDER-1779604854', NULL, 'pending', NULL, NULL, NULL, 10000, '082112789657', 0, NULL, NULL, NULL),
(26, 'Fazkia', 'Lengkea Raya No 170', 59000, 'BCA VA', 'customer', '2026-05-24 13:53:36', '2026-06-15 23:54:41', '2026-07-05 11:41:58', '2026-07-05 11:42:18', 'Lanj', '12', 'done', 11, 'success', 'ORDER-1779605616', '3192f8db-e179-43f0-abaa-9833569d900c', 'delivered', 'Antonio', NULL, 'uploads/delivery_26_1783226538.jpg', 10000, '082117686457', 1, '2026-06-15 23:49:59', NULL, NULL),
(27, 'Dapil', 'Kopi kenangan nuha', 24000, 'BCA VA', 'customer', '2026-05-24 22:57:21', NULL, NULL, NULL, 'Frenkie de Jong', '13', 'done', 11, 'success', 'ORDER-1779638241', '32200857-e1b0-4ac5-bc0e-afd876ef1639', 'delivered', 'Antonio', NULL, 'uploads/1779638498.jpg', 5000, '081382221885', 0, NULL, NULL, NULL),
(28, 'Dapil', 'hokben sorowako', 15000, 'BCA VA', 'customer', '2026-05-24 23:04:03', '2026-06-15 10:34:04', '2026-07-05 11:43:07', '2026-07-05 11:43:20', 'Dina Ramadhani', '13', 'done', 11, 'success', 'ORDER-1779638643', '2728cf52-5f99-4934-a0dd-a39f02b0d02c', 'delivered', 'Antonio', NULL, 'uploads/delivery_28_1783226600.jpg', 5000, '081382221885', 1, NULL, NULL, NULL),
(29, 'naysila tri', 'cikarang utara', 21000, 'QRIS', 'customer', '2026-05-26 11:52:06', NULL, '2026-07-05 11:43:28', '2026-07-05 11:43:39', 'Nadiya Dwi Anggrayani', '4', 'done', 11, 'success', 'ORDER-1779771126', '45a56790-cd7b-4dee-9fe0-a236e8f10d50', 'delivered', 'Antonio', NULL, 'uploads/delivery_29_1783226619.jpg', 5000, '08123456', 1, NULL, NULL, NULL),
(30, 'naysila tri', 'Jl. Ebony Raya No.1, Sorowako, Kec. Nuha, Kabupaten Luwu Timur, Sulawesi Selatan 92984', 26000, 'Midtrans', 'customer', '2026-05-29 16:56:29', NULL, NULL, NULL, 'nadiya dwi', '4', 'pending', NULL, 'pending', 'ORDER-1780048589', NULL, 'pending', NULL, NULL, NULL, 5000, 'nadiya dwi', 0, NULL, NULL, NULL),
(31, 'naysila tri', 'Jl. Ebony Raya No.1, Sorowako, Kec. Nuha, Kabupaten Luwu Timur, Sulawesi Selatan 92984', 26000, 'BCA VA', 'customer', '2026-05-29 16:57:01', '2026-06-14 22:34:21', '2026-07-05 11:43:47', '2026-07-05 11:44:01', 'nadiya dwi', '4', 'done', 11, 'success', 'ORDER-1780048621', 'ddfcc819-b3a7-4845-9443-b182add6ee05', 'delivered', 'Antonio', NULL, 'uploads/delivery_31_1783226641.jpg', 5000, 'nadiya dwi', 1, NULL, NULL, NULL),
(32, 'naysila tri', 'Jl. Ebony Raya No.1, Sorowako, Kec. Nuha, Kabupaten Luwu Timur, Sulawesi Selatan 92984', 30000, 'BCA VA', 'customer', '2026-05-29 17:01:50', '2026-06-14 22:08:31', '2026-07-05 11:45:15', '2026-07-05 11:45:26', 'nadiya', '4', 'done', 11, 'success', 'ORDER-1780048910', 'f069e76f-93d6-46dc-a995-58cee8a677a3', 'delivered', 'Antonio', NULL, 'uploads/delivery_32_1783226726.jpg', 5000, '08775273738', 1, NULL, NULL, NULL),
(33, 'naysila tri', 'Jl. Ebony Raya No.1, Sorowako, Kec. Nuha, Kabupaten Luwu Timur, Sulawesi Selatan 92984', 30000, 'BCA VA', 'customer', '2026-05-29 17:04:55', NULL, '2026-07-05 11:44:54', '2026-07-05 11:45:09', 'nadiya', '4', 'done', 11, 'success', 'ORDER-1780049095', '6b2d2ea0-e6ac-4f97-b215-af36c8dce493', 'delivered', 'Antonio', NULL, 'uploads/delivery_33_1783226709.jpg', 5000, '087765342717', 1, NULL, NULL, NULL),
(34, 'Fazkia', 'Langkea Raya, Towuti, Kabupaten Luwu Timur, Sulawesi Selatan', 26000, 'GoPay', 'customer', '2026-05-29 22:51:17', NULL, '2026-07-05 11:44:33', '2026-07-05 11:44:47', 'Sheinaz', '12', 'done', 11, 'success', 'ORDER-1780069877', '2358ceba-d3c1-4d5a-97ee-0f260a320cdc', 'delivered', 'Antonio', NULL, 'uploads/delivery_34_1783226687.jpg', 10000, '081313631497', 1, NULL, NULL, NULL),
(35, 'Fazkia', 'Langkea Raya, Towuti, Kabupaten Luwu Timur, Sulawesi Selatan', 26000, 'BCA VA', 'customer', '2026-05-29 22:52:52', NULL, NULL, NULL, 'Sheinaz', '12', 'done', 11, 'success', 'ORDER-1780069972', '8e8aa2c0-74a6-4f57-9a05-e63465f2aea1', 'delivered', 'Antonio', NULL, 'uploads/1780071608.jpg', 10000, '081313631497', 0, NULL, NULL, NULL),
(36, 'naysila tri', 'Jl. Ebony Raya No.1, Sorowako, Kec. Nuha, Kabupaten Luwu Timur, Sulawesi Selatan 92984', 26000, 'GoPay', 'customer', '2026-05-29 23:31:30', NULL, NULL, NULL, 'nadiya', '4', 'pending', NULL, 'failed', 'ORDER-1780072290', NULL, 'pending', NULL, NULL, NULL, 5000, '08775273738', 0, NULL, NULL, NULL),
(37, 'naysila tri', 'Jl. Ebony Raya No.1, Sorowako, Kec. Nuha, Kabupaten Luwu Timur, Sulawesi Selatan 92984', 26000, 'BCA VA', 'customer', '2026-05-29 23:31:45', NULL, NULL, NULL, 'nadiya', '4', 'pending', NULL, 'failed', 'ORDER-1780072305', NULL, 'pending', NULL, NULL, NULL, 5000, '08775273738', 0, NULL, NULL, NULL),
(38, 'naysila tri', 'Jl. Ebony Raya No.1, Sorowako, Kec. Nuha, Kabupaten Luwu Timur, Sulawesi Selatan 92984', 26000, 'QRIS', 'customer', '2026-05-29 23:32:23', NULL, NULL, NULL, 'nadiya', '4', 'pending', NULL, 'failed', 'ORDER-1780072343', NULL, 'pending', NULL, NULL, NULL, 5000, '08775273738', 0, NULL, NULL, NULL),
(39, 'Sheinaz', NULL, 34000, 'Cash', 'pos', '2026-05-30 07:50:52', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1780102252', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(40, 'Sheinaz', NULL, 34000, 'Cash', 'pos', '2026-05-30 07:58:29', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1780102709', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(41, 'Sheinaz', NULL, 60000, 'Cash', 'pos', '2026-05-30 08:02:42', NULL, NULL, NULL, NULL, NULL, 'process', 11, 'success', 'POS-1780102962', NULL, 'confirmed', 'Antonio', NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(42, 'Sheinaz', NULL, 60000, 'Cash', 'pos', '2026-05-30 13:46:25', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1780123585', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(43, 'naysila tri', 'soworowakk', 10000, 'BCA VA', 'customer', '2026-05-30 14:12:22', NULL, '2026-07-05 11:44:18', '2026-07-05 11:44:28', 'nadiya', '4', 'done', 11, 'success', 'ORDER-1780125142', 'bd157665-418d-4b81-87e8-d53dc798cd51', 'delivered', 'Antonio', NULL, 'uploads/delivery_43_1783226668.jpg', 5000, '0878625171', 1, NULL, NULL, NULL),
(44, 'Fazkia', 'Langkea Raya, Towuti, Kabupaten Luwu Timur, Sulawesi Selatan', 29000, 'BCA VA', 'customer', '2026-06-12 13:36:07', NULL, '2026-06-14 22:07:06', '2026-06-14 22:07:32', 'Jahira', '12', 'done', 11, 'success', 'ORDER-1781246167', '121372cd-723b-4b47-9a87-16a9b06b0030', 'delivered', 'Antonio', NULL, 'uploads/1781449652.jpg', 10000, '081313631497', 0, NULL, NULL, NULL),
(45, 'Fazkia', 'Langkea Raya, Towuti, Kabupaten Luwu Timur, Sulawesi Selatan', 30000, 'BCA VA', 'customer', '2026-06-14 22:28:40', '2026-06-14 22:29:40', '2026-06-14 22:29:45', '2026-06-14 22:30:25', 'Fazkia', '12', 'done', 11, 'success', 'ORDER-1781450920', '786e4b70-bd77-4976-bbf0-d563e1296fce', 'delivered', 'Antonio', NULL, 'uploads/1781451025.jpg', 10000, '081313631497', 0, NULL, NULL, NULL),
(46, 'Fazkia', 'Langkea Raya, Towuti, Kabupaten Luwu Timur, Sulawesi Selatan', 25000, 'BCA VA', 'customer', '2026-06-14 22:48:22', '2026-06-14 22:48:59', '2026-06-14 22:49:32', '2026-07-05 11:44:11', 'Daffa', '12', 'done', 11, 'success', 'ORDER-1781452102', '9c32fc65-b433-4e04-9766-439069ba1871', 'delivered', 'Antonio', NULL, 'uploads/delivery_46_1783226651.jpg', 5000, '081382221885', 1, NULL, NULL, NULL),
(47, 'naysila tri', 'sorowako', 17000, 'BCA VA', 'customer', '2026-06-16 16:19:48', '2026-06-16 16:23:20', '2026-06-16 16:23:34', '2026-06-16 16:27:02', 'naysila tri', '4', 'done', 11, 'success', 'ORDER-1781601588', '7d8a875a-9e41-4578-a78b-ac936555eead', 'delivered', 'Antonio', NULL, 'uploads/delivery_47_1781602022.jpg', 5000, '081313631497', 1, '2026-06-16 16:22:54', NULL, NULL),
(48, 'nadiya', NULL, 19000, 'Cash', 'pos', '2026-06-16 16:45:16', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1781603116', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(49, 'nadiya', NULL, 3000, 'Bank Transfer', 'pos', '2026-06-16 16:46:29', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'pending', 'POS-1781603189', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(50, 'Afina', 'Kp Jati Baru', 11000, 'Midtrans', 'customer', '2026-06-16 19:22:00', NULL, NULL, NULL, 'Afina', '17', 'pending', NULL, 'pending', 'ORDER-1781612520', NULL, 'pending', NULL, NULL, NULL, 5000, '08985257224', 0, NULL, NULL, NULL),
(51, 'Afina', 'Kp Jati Baru', 11000, 'Midtrans', 'customer', '2026-06-16 19:22:07', NULL, NULL, NULL, 'Afina', '17', 'pending', NULL, 'pending', 'ORDER-1781612527', NULL, 'pending', NULL, NULL, NULL, 5000, '08985257224', 0, NULL, NULL, NULL),
(52, 'Afina', 'Kp Jati Baru', 11000, 'Midtrans', 'customer', '2026-06-16 19:22:13', NULL, NULL, NULL, 'Afina', '17', 'pending', NULL, 'pending', 'ORDER-1781612533', NULL, 'pending', NULL, NULL, NULL, 5000, '08985257224', 0, NULL, NULL, NULL),
(53, 'Afina', 'Kp Jati Baru', 11000, 'BCA VA', 'customer', '2026-06-16 19:22:23', '2026-06-16 19:33:07', '2026-06-16 19:33:23', '2026-06-16 19:34:29', 'Afina', '17', 'done', 11, 'success', 'ORDER-1781612543', 'c5b1b3a6-b632-4968-944b-c7c45108f0ac', 'delivered', 'Antonio', NULL, 'uploads/delivery_53_1781613269.jpg', 5000, '08985257224', 1, '2026-06-16 19:33:04', NULL, NULL),
(54, 'naysila tri', 'cikarang', 20000, 'BCA VA', 'customer', '2026-06-17 08:00:13', '2026-06-17 08:06:31', '2026-06-17 08:06:35', '2026-07-05 11:43:00', 'naysila tri', '4', 'done', 11, 'success', 'ORDER-1781658013', 'de7c0208-7432-4da8-b993-01da4eedbe78', 'delivered', 'Antonio', NULL, 'uploads/delivery_54_1783226580.jpg', 10000, '088855324689', 1, '2026-06-17 08:06:13', NULL, NULL),
(55, 'naysila tri', 'cikarang', 85000, 'BCA VA', 'customer', '2026-06-17 08:30:51', '2026-06-17 08:31:45', '2026-06-17 08:32:00', '2026-06-18 11:08:57', 'naysila tri', '4', 'done', 11, 'success', 'ORDER-1781659851', '3a5b54c1-46d2-4ffb-9203-64b2699eb675', 'delivered', 'Antonio', NULL, 'uploads/delivery_55_1781755737.jpg', 5000, '088855324689', 1, '2026-06-17 08:31:42', NULL, NULL),
(56, 'Sheinaz', NULL, 21000, 'Cash', 'pos', '2026-06-17 10:31:52', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1781667112', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(57, 'Sheinaz', NULL, 21000, 'Cash', 'pos', '2026-06-17 10:35:25', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1781667325', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(58, 'Sheinaz', NULL, 21000, 'Cash', 'pos', '2026-06-17 10:45:46', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1781667946', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(59, 'Sheinaz', NULL, 21000, 'Cash', 'pos', '2026-06-17 10:50:00', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1781668200', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(60, 'Sheinaz', NULL, 21000, 'Cash', 'pos', '2026-06-17 10:54:57', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1781668497', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(61, 'Sheinaz', NULL, 10000, 'Cash', 'pos', '2026-06-17 23:08:25', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1781712505', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(62, 'Sheinaz', NULL, 10000, 'Cash', 'pos', '2026-06-17 23:15:07', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1781712907', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(63, 'Sheinaz', NULL, 10000, 'Cash', 'pos', '2026-06-17 23:18:38', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1781713118', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(64, 'Sheinaz', NULL, 10000, 'Cash', 'pos', '2026-06-17 23:23:00', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1781713380', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(65, 'Sheinaz', NULL, 10000, 'Cash', 'pos', '2026-06-17 23:24:19', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1781713459', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(66, 'Zelika', 'Jl. Melawai', 48000, 'QRIS', 'customer', '2026-06-18 09:49:45', NULL, NULL, NULL, 'Zelika', '19', 'pending', NULL, 'failed', 'ORDER-1781750985', NULL, 'pending', NULL, NULL, NULL, 5000, '080808080808', 0, NULL, NULL, NULL),
(67, 'Zelika', 'Jl. Melawai', 48000, 'QRIS', 'customer', '2026-06-18 09:51:02', NULL, NULL, NULL, 'Zelika', '19', 'pending', NULL, 'failed', 'ORDER-1781751062', NULL, 'pending', NULL, NULL, NULL, 5000, '080808080808', 0, NULL, NULL, NULL),
(68, 'Zelika', 'Jl. Melawai', 48000, 'QRIS', 'customer', '2026-06-18 09:51:40', NULL, NULL, NULL, 'Zelika', '19', 'pending', NULL, 'failed', 'ORDER-1781751100', NULL, 'pending', NULL, NULL, NULL, 5000, '080808080808', 0, NULL, NULL, NULL),
(69, 'Zelika', 'Jl. Melawai', 48000, 'akulaku', 'customer', '2026-06-18 09:51:51', '2026-06-18 11:10:07', '2026-06-18 11:15:51', '2026-07-05 11:42:48', 'Zelika', '19', 'done', 11, 'success', 'ORDER-1781751111', 'd71451e3-3c60-4fa5-ad9b-0e28b46f76c3', 'delivered', 'Antonio', NULL, 'uploads/delivery_69_1783226568.jpg', 5000, '080808080808', 1, '2026-06-18 11:08:21', NULL, NULL),
(70, 'Zelika', 'Jl. Melawai', 37000, 'Midtrans', 'customer', '2026-06-18 09:54:09', NULL, NULL, NULL, 'Zelika', '19', 'pending', NULL, 'pending', 'ORDER-1781751249', NULL, 'pending', NULL, NULL, NULL, 5000, '080808080808', 0, NULL, NULL, NULL),
(71, 'naysila tri', 'cikarang', 26000, 'Midtrans', 'customer', '2026-06-18 10:35:11', NULL, NULL, NULL, 'naysila tri', '4', 'pending', NULL, 'pending', 'ORDER-1781753711', NULL, 'pending', NULL, NULL, NULL, 10000, '088855324689', 0, NULL, NULL, NULL),
(72, 'aisiya', NULL, 6000, 'Cash', 'pos', '2026-06-18 10:50:42', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1781754642', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(73, 'naysila tri', 'cikarang', 26000, 'BCA VA', 'customer', '2026-06-18 11:17:14', '2026-06-18 11:20:32', '2026-06-18 11:20:43', '2026-06-18 11:21:01', 'naysila tri', '4', 'done', 11, 'success', 'ORDER-1781756234', '412c8d53-54d2-4125-98db-ae11587d44ad', 'delivered', 'Antonio', NULL, 'uploads/delivery_73_1781756461.jpg', 10000, '088855324689', 1, '2026-06-18 11:18:17', NULL, NULL),
(74, 'naysila tri', 'cikarang', 21000, 'ShopeePay', 'customer', '2026-06-18 15:20:40', NULL, NULL, NULL, 'naysila tri', '4', 'pending', NULL, 'failed', 'ORDER-1781770840', NULL, 'pending', NULL, NULL, NULL, 5000, '088855324689', 0, NULL, NULL, NULL),
(75, 'naysila tri', 'cikarang', 21000, 'QRIS', 'customer', '2026-06-18 15:21:03', NULL, NULL, NULL, 'naysila tri', '4', 'pending', NULL, 'failed', 'ORDER-1781770863', NULL, 'pending', NULL, NULL, NULL, 5000, '088855324689', 0, NULL, NULL, NULL),
(76, 'naysila tri', 'cikarang', 21000, 'BCA VA', 'customer', '2026-06-18 15:22:08', '2026-06-18 15:24:35', '2026-06-18 15:24:44', '2026-06-18 15:25:09', 'naysila tri', '4', 'done', 11, 'success', 'ORDER-1781770928', '5b609a33-7933-4f5e-9062-99505d87a944', 'delivered', 'Antonio', NULL, 'uploads/delivery_76_1781771109.jpg', 5000, '088855324689', 1, '2026-06-18 15:24:30', NULL, NULL),
(77, 'Fazkia', 'Kota Jababeka, Simpangan, Kab Bekasi, West Java, 17533, Indonesia', 22000, 'BCA VA', 'customer', '2026-06-22 16:17:05', '2026-06-22 16:18:32', '2026-06-22 16:23:31', '2026-06-22 17:21:41', 'Fazkia', '12', 'done', 11, 'success', 'ORDER-1782119825', '50d8827b-a9b4-44ef-9410-2a1b2928823e', 'delivered', 'Antonio', NULL, 'uploads/delivery_77_1782123701.jpg', 12000, '081313631497', 1, '2026-06-22 16:18:24', '', ''),
(78, 'naysila tri', 'Cikarang Kota, Cikarang, Kab Bekasi, West Java, Java, 17383, Indonesia', 21000, 'QRIS', 'customer', '2026-06-22 20:08:25', '2026-06-22 22:04:04', '2026-06-22 22:04:12', '2026-06-29 15:21:48', 'naysila tri', '4', 'done', 11, 'success', 'ORDER-1782133705', 'f471af42-fa3c-4860-acde-657e57efd8ea', 'delivered', 'Antonio', NULL, 'uploads/delivery_78_1782721308.jpg', 5000, '088855324689', 1, '2026-06-22 22:03:51', '-6.269222126077243', '107.15364656303862'),
(79, 'naysila tri', 'Cikarang Kota, Cikarang, Kab Bekasi, West Java, 17383, Indonesia', 65000, 'QRIS', 'customer', '2026-06-22 20:58:47', '2026-06-24 22:35:08', '2026-06-24 22:35:14', '2026-06-24 22:35:39', 'naysila tri', '4', 'done', 11, 'success', 'ORDER-1782136727', '00ee6fa2-29e1-4739-811b-803aef813cc4', 'delivered', 'Antonio', NULL, 'uploads/delivery_79_1782315339.jpg', 5000, '088855324689', 1, '2026-06-24 22:35:00', '-6.269222126077243', '107.15364656303862'),
(80, ' ', NULL, 10000, 'Bank Transfer', 'pos', '2026-06-25 13:24:31', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'pending', 'POS-1782368671', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(81, 'shakila', NULL, 3000, 'Cash', 'pos', '2026-06-25 14:19:23', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1782371963', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(82, 'nadiya', NULL, 9000, 'BRI VA', 'pos', '2026-06-25 14:47:17', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1782373637', '31226f76-5613-4000-9b2e-3f583e77df94', 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(83, 'nanad', NULL, 18000, 'Cash', 'pos', '2026-06-25 14:49:56', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1782373796', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(84, 'afni', NULL, 50000, 'Cash', 'pos', '2026-06-25 14:52:01', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1782373921', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(85, 'Umum', NULL, 46000, 'QRIS', 'pos', '2026-06-25 14:53:31', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1782374011', '86872bf9-3aea-4bbc-a627-37f65e8e5d1e', 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(86, 'sita', NULL, 24000, 'BCA VA', 'pos', '2026-06-25 15:00:36', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1782374436', 'cd10659d-6173-4955-9bcf-39de86f3e032', 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(87, 'naysila tri', 'Jalan Bekasi Raya, Lippo Cikarang, Sukaresmi, Kab Bekasi, West Java, Java, 17550, Indonesia', 20012, 'BCA VA', 'customer', '2026-06-25 15:26:37', '2026-06-25 18:53:21', '2026-06-25 18:53:24', '2026-06-25 18:53:41', 'naysila tri', '4', 'done', 11, 'success', 'ORDER-1782375997', 'fc716c17-f740-429a-bf40-0d1458c4a78a', 'delivered', 'Antonio', NULL, 'uploads/delivery_87_1782388421.jpg', 5000, '088855324689', 1, '2026-06-25 18:52:44', '', ''),
(88, 'Sheinaz', NULL, 16000, 'BCA VA', 'pos', '2026-06-25 15:39:10', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1782376750', 'cc6c7b50-264b-4b73-97e0-aadab4fa2ec9', 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(89, 'Zea', NULL, 10000, 'Bank Transfer', 'pos', '2026-06-25 15:47:05', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'pending', 'POS-1782377225', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(111, 'Bintang', NULL, 15000, 'Bank Transfer', 'pos', '2026-07-15 12:04:46', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'pending', 'POS-1784091886', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(112, 'Bintang', NULL, 10000, 'Cash', 'pos', '2026-07-16 13:08:08', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1784182088', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(113, 'Bintang', NULL, 10000, 'Cash', 'pos', '2026-07-16 13:11:38', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1784182298', NULL, 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(114, 'Bintang', NULL, 10000, 'BCA VA', 'pos', '2026-07-16 13:25:10', NULL, NULL, NULL, NULL, NULL, 'pending', NULL, 'success', 'POS-1784183110', '431de8b4-9320-431a-9910-8e01bc79dce2', 'waiting_confirmation', NULL, NULL, NULL, 0, NULL, 0, NULL, NULL, NULL),
(115, 'maheswari salsabil', 'test', 26000, 'Midtrans', 'customer', '2026-07-16 16:26:48', NULL, NULL, NULL, 'maheswari salsabil', '24', 'pending', NULL, 'pending', 'ORDER-1784194008', NULL, 'pending', NULL, NULL, NULL, 0, '08525728728', 0, NULL, '', '');

-- --------------------------------------------------------

--
-- Struktur dari tabel `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `name` varchar(150) DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `suppliers`
--

INSERT INTO `suppliers` (`id`, `name`, `contact_person`, `phone`, `email`, `address`) VALUES
(1, 'nadiya dwi', 'naddd', '088855324689', 'nadiyadwi251@gmail.com', 'Kp. Jati Baru RT 14 RW 06 Cikarang Utara Kabupaten Bekasi'),
(2, 'Kalbe Farma', 'Karin', '081234567891', 'kalbe.farma@company.com', 'Kawasan Industri Delta Silicon, Jl. M.H. Thamrin Blok A3-1, Lippo Cikarang, Bekasi'),
(3, 'PT. Obat', '081', '180', 'email@gmail.com', 'Jl. Kampus Hijau');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','cust','driver') DEFAULT 'cust',
  `gender` varchar(10) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `gender`, `phone`, `birth_date`, `age`, `address`) VALUES
(1, 'nadiya', 'nadiya@gmail.com', '202cb962ac59075b964b07152d234b70', 'cust', NULL, NULL, NULL, NULL, NULL),
(2, 'dina', 'dina@gmail.com', '1234', 'admin', 'P', '', '2026-10-03', 0, ''),
(3, 'nanad', 'nanad@gmail.com', '123', 'cust', 'P', '', '0000-00-00', 0, ''),
(4, 'naysila tri', 'naysila@gmail.com', '123', 'cust', 'P', '088855324689', '2025-02-11', 17, 'cikarang'),
(5, 'Naufal', 'naufal@gmail.com', '123', 'cust', 'L', '08877765544', '2005-02-01', 21, ''),
(6, 'ojak', 'ojak@gmail.com', '123', 'driver', NULL, NULL, NULL, NULL, NULL),
(7, 'Aisyia', 'aisyamnr@gmail.com', 'setpass', 'cust', 'P', '+6281313631497', '2004-03-15', 22, 'Jl. Danau Matano'),
(11, 'Antonio', 'Antonio@gmail.com', '098', 'driver', 'L', '082112624616', '2000-10-23', 25, 'Apotek Keluarga, Jl. Danau Matano No.2, Sorowako, Kec. Nuha, Kabupaten Luwu Timur, Sulawesi Selatan 92983'),
(12, 'Fazkia', 'Fazkia@gmail.com', '0987', 'cust', 'P', '081313631497', '2002-05-23', 24, 'Langkea Raya, Towuti, Kabupaten Luwu Timur, Sulawesi Selatan'),
(14, 'fatiya Riyani', 'fatiyariyani@gmail.com', '123456', 'cust', 'P', '0877754389', '2005-01-25', 21, 'sorowako '),
(15, 'Nadiya Dwi', 'dwianggrayaninadiya25@gmail.com', 'nanad', 'cust', 'P', '081228560213', '2005-09-16', 20, 'cikarang utara'),
(16, 'Diva Saharani', 'divasaharani212@gmail.com', '22maret2005', 'cust', 'P', '081285491936', '2005-03-22', 21, 'Jl. Turus Asri'),
(17, 'Afina', 'afinadwisaputri@gmail.com', 'Afinadwis', 'cust', 'P', '08985257224', '2004-01-15', 22, 'Kp Jati Baru'),
(18, 'Iqlima Zahra Rinjani', 'iklimazahra75159@gmail.com', 'Zahra024', 'cust', 'P', '089665108713', '2005-12-24', 20, '-'),
(19, 'Zelika', 'zelika123@gmail.com', 'zelika123', 'cust', 'P', '080808080808', '2002-06-22', 23, ''),
(20, 'Frangelica', 'frangelicamuaya05@gmail.com', 'Banana123!', 'cust', 'P', '085211556086', '2005-07-16', 20, 'JAkarta Timur'),
(21, 'Dythia Julyansyah', 'dythiafadhillah@gmail.com', 'hL51@yh1', 'cust', 'P', '081283083505', '2000-07-15', 25, 'Dormintory Pontada'),
(22, 'Malik', 'malik@gmail.com', 'malik123', 'admin', NULL, NULL, NULL, NULL, NULL),
(23, 'Fauzyya Pratiwi', 'fzyy.pratiwi@gmail.com', 'waltiwi01', 'cust', 'P', '082193023760', '2005-01-30', 21, ''),
(24, 'maheswari salsabil', 'riskaatika@gmail.com', '12345', 'cust', 'P', '08525728728', '2012-02-15', 14, 'test');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `driver_locations`
--
ALTER TABLE `driver_locations`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `order_detail`
--
ALTER TABLE `order_detail`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indeks untuk tabel `product_details`
--
ALTER TABLE `product_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `inventory_id` (`inventory_id`);

--
-- Indeks untuk tabel `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `purchase_order_details`
--
ALTER TABLE `purchase_order_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `purchase_order_id` (`purchase_order_id`),
  ADD KEY `inventory_id` (`inventory_id`);

--
-- Indeks untuk tabel `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `driver_locations`
--
ALTER TABLE `driver_locations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `inventory`
--
ALTER TABLE `inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT untuk tabel `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=52;

--
-- AUTO_INCREMENT untuk tabel `order_detail`
--
ALTER TABLE `order_detail`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=126;

--
-- AUTO_INCREMENT untuk tabel `product_details`
--
ALTER TABLE `product_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=62;

--
-- AUTO_INCREMENT untuk tabel `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT untuk tabel `purchase_order_details`
--
ALTER TABLE `purchase_order_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT untuk tabel `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=116;

--
-- AUTO_INCREMENT untuk tabel `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `order_detail`
--
ALTER TABLE `order_detail`
  ADD CONSTRAINT `order_detail_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`),
  ADD CONSTRAINT `order_detail_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `inventory` (`id`);

--
-- Ketidakleluasaan untuk tabel `product_details`
--
ALTER TABLE `product_details`
  ADD CONSTRAINT `product_details_ibfk_1` FOREIGN KEY (`inventory_id`) REFERENCES `inventory` (`id`);

--
-- Ketidakleluasaan untuk tabel `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `purchase_orders_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`),
  ADD CONSTRAINT `purchase_orders_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `purchase_order_details`
--
ALTER TABLE `purchase_order_details`
  ADD CONSTRAINT `purchase_order_details_ibfk_1` FOREIGN KEY (`purchase_order_id`) REFERENCES `purchase_orders` (`id`),
  ADD CONSTRAINT `purchase_order_details_ibfk_2` FOREIGN KEY (`inventory_id`) REFERENCES `product_details` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
