-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 22, 2026 at 10:55 AM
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
-- Database: `fruits_marketplace`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `event_type` varchar(100) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `event_type`, `ip_address`, `user_agent`, `metadata`, `created_at`) VALUES
(1, 6, 'user_registration', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"username\":\"buyer\",\"email\":\"buyer@fruits.com\",\"role\":\"buyer\"}', '2026-01-19 13:20:06'),
(2, 7, 'user_registration', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"username\":\"seller\",\"email\":\"seller@fruits.com\",\"role\":\"seller\"}', '2026-01-19 13:20:59'),
(3, 7, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-19 13:26:37'),
(4, 6, 'cart_update', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"6\",\"quantity\":\"1\",\"action\":\"add\"}', '2026-01-19 13:27:04'),
(5, 6, 'cart_remove', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"6\"}', '2026-01-19 13:27:24'),
(6, 6, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-19 13:28:48'),
(7, 7, 'product_added', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"16\",\"product_name\":\"Apple\",\"seller_id\":7}', '2026-01-19 13:46:44'),
(8, 7, 'product_updated', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"16\",\"product_name\":\"Apple\",\"seller_id\":7}', '2026-01-19 13:47:05'),
(9, 7, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-19 13:49:34'),
(10, 6, 'cart_update', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"16\",\"quantity\":\"1\",\"action\":\"add\"}', '2026-01-19 13:49:57'),
(11, 6, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-19 13:50:29'),
(12, 7, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-19 13:53:14'),
(13, 7, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-19 14:16:03'),
(14, 6, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-19 14:48:00'),
(15, 6, 'password_changed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-19 14:51:27'),
(16, 6, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-19 14:51:38'),
(17, 6, 'order_placed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"order_id\":\"6\",\"order_number\":\"ORD-20260119-C20DB0C7\",\"total_amount\":275,\"item_count\":1}', '2026-01-19 14:54:24'),
(18, 6, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-19 15:19:50'),
(19, 7, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-19 15:42:06'),
(20, 1, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-19 15:52:11'),
(21, 1, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-19 15:53:36'),
(22, 1, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', '[]', '2026-01-19 17:02:08'),
(23, 1, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-20 03:32:00'),
(24, 1, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-20 03:34:17'),
(25, 6, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-20 03:35:32'),
(26, 1, 'user_deleted_by_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"deleted_user_id\":\"4\",\"deleted_username\":\"buyer1\",\"deleted_email\":\"buyer1@email.com\",\"admin_id\":1}', '2026-01-20 03:35:54'),
(27, 1, 'user_deleted_by_admin', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"deleted_user_id\":\"5\",\"deleted_username\":\"buyer2\",\"deleted_email\":\"buyer2@email.com\",\"admin_id\":1}', '2026-01-20 03:36:00'),
(28, 1, 'product_deleted', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":1,\"product_name\":\"Fresh Organic Apples\",\"deleted_by\":1,\"role\":\"admin\"}', '2026-01-20 03:38:15'),
(29, 1, 'product_deleted', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":2,\"product_name\":\"Sweet Strawberries\",\"deleted_by\":1,\"role\":\"admin\"}', '2026-01-20 03:38:18'),
(30, 1, 'product_deleted', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":3,\"product_name\":\"Fresh Carrots\",\"deleted_by\":1,\"role\":\"admin\"}', '2026-01-20 03:38:22'),
(31, 1, 'product_deleted', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":7,\"product_name\":\"Spinach\",\"deleted_by\":1,\"role\":\"admin\"}', '2026-01-20 03:38:24'),
(32, 1, 'product_deleted', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":9,\"product_name\":\"Bananas\",\"deleted_by\":1,\"role\":\"admin\"}', '2026-01-20 03:38:28'),
(33, 1, 'product_deleted', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":4,\"product_name\":\"Organic Avocados\",\"deleted_by\":1,\"role\":\"admin\"}', '2026-01-20 03:38:33'),
(34, 1, 'product_deleted', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":5,\"product_name\":\"Blueberries\",\"deleted_by\":1,\"role\":\"admin\"}', '2026-01-20 03:38:36'),
(35, 1, 'product_deleted', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":6,\"product_name\":\"Mangoes\",\"deleted_by\":1,\"role\":\"admin\"}', '2026-01-20 03:38:39'),
(36, 1, 'product_deleted', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":8,\"product_name\":\"Potatoes\",\"deleted_by\":1,\"role\":\"admin\"}', '2026-01-20 03:38:42'),
(37, 1, 'product_deleted', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":10,\"product_name\":\"Broccoli\",\"deleted_by\":1,\"role\":\"admin\"}', '2026-01-20 03:38:44'),
(38, 1, 'admin_product_added', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"17\",\"product_name\":\"Mangoes\",\"seller_id\":2}', '2026-01-20 04:01:05'),
(39, 1, 'admin_product_added', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"18\",\"product_name\":\"Cauliflower\",\"seller_id\":3}', '2026-01-20 04:02:34'),
(40, 1, 'admin_product_added', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"19\",\"product_name\":\"Pineapple\",\"seller_id\":2}', '2026-01-20 04:04:25'),
(41, 1, 'admin_product_added', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"20\",\"product_name\":\"Litchi\",\"seller_id\":2}', '2026-01-20 04:05:06'),
(42, 1, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-20 04:05:55'),
(43, 1, 'admin_product_added', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"21\",\"product_name\":\"Brocolli\",\"seller_id\":3}', '2026-01-20 04:06:44'),
(44, 1, 'admin_password_reset', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"target_user_id\":2,\"target_username\":\"john_farmer\",\"target_role\":\"seller\",\"admin_id\":1}', '2026-01-20 04:16:53'),
(45, 1, 'admin_password_reset', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"target_user_id\":3,\"target_username\":\"sara_gardens\",\"target_role\":\"seller\",\"admin_id\":1}', '2026-01-20 04:17:35'),
(46, 1, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-20 04:21:31'),
(47, 6, 'cart_update', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"20\",\"quantity\":\"2\",\"action\":\"add\"}', '2026-01-20 04:21:49'),
(48, 6, 'cart_update', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"18\",\"quantity\":\"1\",\"action\":\"add\"}', '2026-01-20 04:21:51'),
(49, 6, 'order_placed', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"order_id\":\"7\",\"order_number\":\"ORD-20260119-6693AF13\",\"total_amount\":134.6,\"item_count\":2}', '2026-01-20 04:22:00'),
(50, 6, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-20 04:22:23'),
(51, 6, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-20 04:26:43'),
(52, 1, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', '[]', '2026-01-20 04:46:23'),
(53, 6, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-20 05:20:33'),
(54, 1, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-21 08:06:01'),
(55, 1, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-21 08:29:28'),
(56, 6, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-21 08:30:38'),
(57, 7, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-21 08:34:08'),
(58, 1, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-21 09:12:40'),
(59, 6, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-21 09:19:17'),
(60, 1, 'admin_product_added', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"24\",\"product_name\":\"Spinach\",\"seller_id\":2}', '2026-01-21 09:45:56'),
(61, 1, 'product_deleted', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":24,\"product_name\":\"Spinach\",\"deleted_by\":1,\"role\":\"admin\"}', '2026-01-21 09:46:17'),
(62, 1, 'admin_product_added', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"25\",\"product_name\":\"Spinach\",\"seller_id\":3}', '2026-01-21 09:47:23'),
(63, 1, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-21 10:07:33'),
(64, 1, 'admin_product_added', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":\"26\",\"product_name\":\"<script>alert(\\\"XSS_TEST\\\")<\\/script>\",\"seller_id\":2}', '2026-01-21 10:08:32'),
(65, 1, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-21 10:09:05'),
(66, 6, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-21 10:10:35'),
(67, 1, 'product_deleted', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '{\"product_id\":26,\"product_name\":\"<script>alert(\\\"XSS_TEST\\\")<\\/script>\",\"deleted_by\":1,\"role\":\"admin\"}', '2026-01-21 10:39:33'),
(68, 1, 'logout', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', '[]', '2026-01-21 10:39:39');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `buyer_id`, `created_at`, `updated_at`) VALUES
(3, 6, '2026-01-19 13:20:06', '2026-01-19 13:20:06');

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `id` int(11) NOT NULL,
  `cart_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Fresh Fruits', 'fresh-fruits', 'Seasonal and tropical fruits', '2026-01-19 10:52:07', '2026-01-19 10:52:07'),
(2, 'Organic Vegetables', 'organic-vegetables', 'Fresh organic vegetables and greens', '2026-01-19 10:52:07', '2026-01-19 10:52:07'),
(3, 'Organic Produce', 'organic-produce', 'Certified organic fruits and vegetables', '2026-01-19 10:52:07', '2026-01-19 10:52:07'),
(4, 'Fresh Berries', 'fresh-berries', 'Fresh berries and small fruits', '2026-01-19 10:52:07', '2026-01-19 10:52:07'),
(5, 'Tropical Fruits', 'tropical-fruits', 'Exotic fruits from around the world', '2026-01-19 10:52:07', '2026-01-19 10:52:07'),
(6, 'Leafy Greens', 'leafy-greens', 'Fresh salad greens and herbs', '2026-01-19 10:52:07', '2026-01-19 10:52:07'),
(7, 'Root Vegetables', 'root-vegetables', 'Potatoes, carrots, and other root vegetables', '2026-01-19 10:52:07', '2026-01-19 10:52:07');

-- --------------------------------------------------------

--
-- Table structure for table `mfa_otps`
--

CREATE TABLE `mfa_otps` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used` tinyint(1) NOT NULL DEFAULT 0,
  `attempt_count` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `mfa_otps`
--

INSERT INTO `mfa_otps` (`id`, `user_id`, `otp_hash`, `expires_at`, `used`, `attempt_count`, `created_at`) VALUES
(5, 6, '$2y$10$TU4eBeyWdbymb9uekhl.hO3v9ikwdowwUQW1tZd6Da14agbgd6tSS', '2026-01-21 05:12:17', 1, 1, '2026-01-21 10:09:17');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(20) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
  `shipping_address` text NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_status` enum('pending','paid','failed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `buyer_id`, `total_amount`, `status`, `shipping_address`, `payment_method`, `payment_status`, `created_at`, `updated_at`) VALUES
(6, 'ORD-20260119-C20DB0C', 6, 275.00, 'pending', 'Kathmandu', 'cod', 'pending', '2026-01-19 14:54:24', '2026-01-19 14:54:24'),
(7, 'ORD-20260119-6693AF1', 6, 134.60, 'pending', 'Kathmandu', 'cod', 'pending', '2026-01-20 04:22:00', '2026-01-20 04:22:00');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price_at_purchase` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `seller_id`, `quantity`, `price_at_purchase`, `subtotal`) VALUES
(1, 6, 16, 7, 1, 250.00, 250.00),
(2, 7, 20, 2, 2, 35.00, 70.00),
(3, 7, 18, 3, 1, 50.00, 50.00);

-- --------------------------------------------------------

--
-- Table structure for table `password_history`
--

CREATE TABLE `password_history` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_history`
--

INSERT INTO `password_history` (`id`, `user_id`, `password_hash`, `created_at`) VALUES
(1, 6, '$2y$12$7K1BrUgGmpiJeCj5rzOg9e7c3cW.YYHW8dh/k1T.KWKTICEmxYmei', '2026-01-19 14:51:27'),
(2, 1, '$2y$10$VYQN2H5B5LzB8Z8jKJmZQuJQ8cW9rL9N8cW9rL9N8cW9rL9N8cW9rL', '2026-01-19 15:51:04'),
(3, 2, '$2y$10$VYQN2H5B5LzB8Z8jKJmZQuJQ8cW9rL9N8cW9rL9N8cW9rL9N8cW9rL', '2026-01-20 04:16:53'),
(4, 3, '$2y$10$VYQN2H5B5LzB8Z8jKJmZQuJQ8cW9rL9N8cW9rL9N8cW9rL9N8cW9rL', '2026-01-20 04:17:35');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `image_path` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `seller_id`, `category_id`, `name`, `description`, `price`, `stock`, `image_path`, `is_active`, `created_at`, `updated_at`) VALUES
(16, 7, 1, 'Apple', 'Locally Harvested Fresh Apples', 250.00, 99, '/uploads/product_images/product_16_c4d6d3e39c807576.jpg', 1, '2026-01-19 13:46:44', '2026-01-19 14:54:24'),
(17, 2, 1, 'Mangoes', 'Fresh Mangoes', 180.00, 300, '/uploads/product_images/product_17_08f4f5cee6805b71.jpg', 1, '2026-01-20 04:01:04', '2026-01-20 04:01:05'),
(18, 3, 2, 'Cauliflower', 'Organic Vegetables harvested directly from Home.', 50.00, 274, '/uploads/product_images/product_18_492d347961003e0f.webp', 1, '2026-01-20 04:02:34', '2026-01-20 04:22:00'),
(19, 2, 4, 'Pineapple', 'Pineapples harvested directly from the fields.', 81.00, 80, '/uploads/product_images/product_19_8e9bb763149a3ed8.jpg', 1, '2026-01-20 04:04:25', '2026-01-20 04:04:25'),
(20, 2, 4, 'Litchi', 'Litchies brought from the fields fresh.', 35.00, 698, '/uploads/product_images/product_20_bb2de8455d85a137.jpg', 1, '2026-01-20 04:05:06', '2026-01-20 04:22:00'),
(21, 3, 3, 'Brocolli', 'Organic brocollis farmed and brought directly from house.', 40.00, 91, '/uploads/product_images/product_21_321c392ff9f75f83.jpg', 1, '2026-01-20 04:06:44', '2026-01-20 04:06:44'),
(25, 3, 6, 'Spinach', 'Fresh', 12.00, 5, '/uploads/product_images/product_25_3cbbf125b1e4cea2.jpg', 1, '2026-01-21 09:47:23', '2026-01-21 09:47:23');

-- --------------------------------------------------------

--
-- Table structure for table `security_logs`
--

CREATE TABLE `security_logs` (
  `id` int(11) NOT NULL,
  `event_type` enum('failed_login','successful_login','password_change','account_lockout','account_unlock','mfa_attempt') NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `security_logs`
--

INSERT INTO `security_logs` (`id`, `event_type`, `user_id`, `ip_address`, `user_agent`, `details`, `created_at`) VALUES
(1, 'failed_login', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Username not found: buyer@example.com', '2026-01-19 13:18:21'),
(2, 'successful_login', 7, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-19 13:21:19'),
(3, 'successful_login', 6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-19 13:26:54'),
(4, 'successful_login', 7, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-19 13:28:58'),
(5, 'successful_login', 6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-19 13:49:47'),
(6, 'successful_login', 7, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-19 13:50:41'),
(7, 'failed_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Failed login attempt', '2026-01-19 13:53:28'),
(8, 'successful_login', 7, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-19 13:56:28'),
(9, 'successful_login', 6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-19 14:16:18'),
(10, 'successful_login', 6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-19 14:48:12'),
(11, 'password_change', 6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Password changed via buyer panel', '2026-01-19 14:51:27'),
(12, 'successful_login', 6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-19 14:51:50'),
(13, 'successful_login', 7, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-19 15:20:07'),
(14, 'failed_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Failed login attempt', '2026-01-19 15:47:26'),
(15, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-19 15:51:32'),
(16, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-19 15:52:23'),
(17, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-19 15:53:50'),
(18, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'User logged in', '2026-01-19 16:25:33'),
(19, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', 'User logged in', '2026-01-19 17:02:21'),
(20, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-20 03:00:42'),
(21, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-20 03:32:10'),
(22, 'failed_login', 6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Failed login attempt', '2026-01-20 03:34:46'),
(23, 'failed_login', 6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Failed login attempt', '2026-01-20 03:35:01'),
(24, 'successful_login', 6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-20 03:35:15'),
(25, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-20 03:35:44'),
(26, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-20 04:06:09'),
(27, 'successful_login', 6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-20 04:21:42'),
(28, 'successful_login', 6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'User logged in', '2026-01-20 04:26:26'),
(29, 'failed_login', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Username not found: aef', '2026-01-20 04:50:13'),
(30, 'failed_login', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Username not found: aeffefa', '2026-01-20 04:50:16'),
(31, 'failed_login', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Username not found: aeffefa', '2026-01-20 04:50:17'),
(32, 'failed_login', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Username not found: aeffefa', '2026-01-20 05:20:01'),
(33, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Admin login', '2026-01-20 05:20:42'),
(34, 'failed_login', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Username not found: aee', '2026-01-21 07:58:15'),
(35, 'failed_login', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Username not found: aee', '2026-01-21 07:58:18'),
(36, 'failed_login', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Username not found: aee', '2026-01-21 07:58:22'),
(37, 'failed_login', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Username not found: aee', '2026-01-21 08:01:43'),
(38, 'failed_login', NULL, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Username not found: aee', '2026-01-21 08:01:48'),
(39, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Admin login', '2026-01-21 08:02:36'),
(40, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Admin login', '2026-01-21 08:28:19'),
(41, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Admin login', '2026-01-21 09:08:53'),
(42, 'failed_login', 6, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Incorrect password', '2026-01-21 09:13:51'),
(43, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Admin login', '2026-01-21 09:19:26'),
(44, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Admin login', '2026-01-21 10:07:42'),
(45, 'successful_login', 1, '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36', 'Admin login', '2026-01-21 10:39:27');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','seller','buyer') NOT NULL DEFAULT 'buyer',
  `profile_photo` varchar(255) DEFAULT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login_at` timestamp NULL DEFAULT NULL,
  `password_changed_at` timestamp NULL DEFAULT NULL,
  `failed_attempts` int(11) DEFAULT 0,
  `lockout_until` timestamp NULL DEFAULT NULL,
  `status` enum('active','inactive','locked') DEFAULT 'active',
  `mfa_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `mfa_secret` varchar(64) DEFAULT NULL,
  `mfa_method` varchar(20) NOT NULL DEFAULT 'email'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `phone`, `password_hash`, `role`, `profile_photo`, `full_name`, `address`, `created_at`, `updated_at`, `last_login_at`, `password_changed_at`, `failed_attempts`, `lockout_until`, `status`, `mfa_enabled`, `mfa_secret`, `mfa_method`) VALUES
(1, 'admin', 'admin@freshfruits.com', NULL, '$2y$10$HPNsfPi9ilGVxMPo4GBBbOIN7kgFm5wlIfixm00sFlQD2F2ZJy0w.', 'admin', NULL, 'System Administrator', NULL, '2026-01-19 10:52:07', '2026-01-21 10:39:27', '2026-01-21 10:39:27', '2026-01-19 16:10:05', 0, NULL, 'active', 0, NULL, 'email'),
(2, 'john_farmer', 'john@freshfruits.com', '+1234567891', '$2y$12$2wd9yAShHL3vEVE5Zfu.DOUZsKItsuZRVrSNlgLJddKOEfOtQ72Wq', 'seller', NULL, 'John Farmer', '456 Farm Road, Countryside', '2026-01-19 10:52:07', '2026-01-20 05:12:01', NULL, '2026-01-20 04:16:53', 0, NULL, 'active', 1, NULL, 'email'),
(3, 'sara_gardens', 'sara@freshfruits.com', '+1234567892', '$2y$12$QQx/lIabdM1LLdaNtJxwUeEeh6dR.VsrizLSCmLN4naQT5JkGUTIi', 'seller', NULL, 'Sara Gardens', '789 Garden Lane, Greenville', '2026-01-19 10:52:07', '2026-01-20 05:12:01', NULL, '2026-01-20 04:17:35', 0, NULL, 'active', 1, NULL, 'email'),
(6, 'buyer', 'buyer@fruits.com', '9876543210', '$2y$12$DQkeZsMpE7BknKhIt29YI.gdLRt/GXggH1CHFsaVQ7VjzOe4E0pUC', 'buyer', NULL, 'Buyer 1', 'Kathmandu', '2026-01-19 13:20:06', '2026-01-21 10:09:17', '2026-01-21 10:09:17', '2026-01-19 14:51:27', 0, NULL, 'active', 1, NULL, 'email'),
(7, 'seller', 'seller@fruits.com', '9999999999', '$2y$12$2QDBsG9I4IbUz/eeA0/b..CUs/gRdX4b4Lk/WsKRa6TeKGF/dmLgi', 'seller', NULL, 'seller 1', 'Kathmandu', '2026-01-19 13:20:59', '2026-01-21 08:30:49', '2026-01-21 08:30:49', '2026-01-19 13:20:59', 0, NULL, 'active', 1, NULL, 'email');

--
-- Triggers `users`
--
DELIMITER $$
CREATE TRIGGER `after_password_update` AFTER UPDATE ON `users` FOR EACH ROW BEGIN
    IF NEW.password_hash != OLD.password_hash THEN
        INSERT INTO password_history (user_id, password_hash) 
        VALUES (NEW.id, OLD.password_hash);
    END IF;
END
$$
DELIMITER ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_event_type` (`event_type`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_buyer_cart` (`buyer_id`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_cart_product` (`cart_id`,`product_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_cart_id` (`cart_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `idx_slug` (`slug`);

--
-- Indexes for table `mfa_otps`
--
ALTER TABLE `mfa_otps`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `expires_at` (`expires_at`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `idx_buyer_id` (`buyer_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_order_number` (`order_number`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_seller_id` (`seller_id`);

--
-- Indexes for table `password_history`
--
ALTER TABLE `password_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_seller_id` (`seller_id`),
  ADD KEY `idx_category_id` (`category_id`),
  ADD KEY `idx_is_active` (`is_active`);
ALTER TABLE `products` ADD FULLTEXT KEY `idx_product_search` (`name`,`description`);

--
-- Indexes for table `security_logs`
--
ALTER TABLE `security_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_event_type` (`event_type`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_ip_address` (`ip_address`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `mfa_otps`
--
ALTER TABLE `mfa_otps`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `password_history`
--
ALTER TABLE `password_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `security_logs`
--
ALTER TABLE `security_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_ibfk_1` FOREIGN KEY (`cart_id`) REFERENCES `cart` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `mfa_otps`
--
ALTER TABLE `mfa_otps`
  ADD CONSTRAINT `fk_mfa_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`),
  ADD CONSTRAINT `order_items_ibfk_3` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `password_history`
--
ALTER TABLE `password_history`
  ADD CONSTRAINT `password_history_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `products_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
