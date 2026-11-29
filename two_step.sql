-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 29, 2026 at 05:55 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `two-step`
--

-- --------------------------------------------------------

--
-- Table structure for table `brand`
--

CREATE TABLE `brand` (
  `brand_id` bigint(20) NOT NULL,
  `brand_name` varchar(255) NOT NULL,
  `brand_country` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `brand`
--

INSERT INTO `brand` (`brand_id`, `brand_name`, `brand_country`) VALUES
(1, 'Puma', 0),
(2, 'Nike', 0),
(3, 'Adidas', 0),
(4, 'New Balance', 0);

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` bigint(20) NOT NULL,
  `shoe_id` bigint(20) NOT NULL,
  `shoe_variant_id` int(11) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `cart_items_id` bigint(20) NOT NULL,
  `cart_id` bigint(20) NOT NULL,
  `shoe_variant_id` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `category`
--

CREATE TABLE `category` (
  `category_id` bigint(20) NOT NULL,
  `category_name` varchar(255) NOT NULL,
  `category_description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `category`
--

INSERT INTO `category` (`category_id`, `category_name`, `category_description`) VALUES
(1, 'Sport Shoes', 'Sporty and suitable for either running nor jogging '),
(2, 'Casual', 'Comfortable for everyday routines'),
(3, 'Ballerina', 'Chic and stylish flat slip-ons'),
(4, 'High Top', 'Trendy elevated platform sneakers');

-- --------------------------------------------------------

--
-- Table structure for table `color`
--

CREATE TABLE `color` (
  `color_id` bigint(20) NOT NULL,
  `color_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `color`
--

INSERT INTO `color` (`color_id`, `color_name`) VALUES
(1, 'Silver'),
(2, 'Cream'),
(3, 'Pink'),
(4, 'Black'),
(5, 'White'),
(6, 'Red'),
(7, 'Neon Yellow');

-- --------------------------------------------------------

--
-- Table structure for table `customer_order`
--

CREATE TABLE `customer_order` (
  `customer_order_id` bigint(20) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `status_id` bigint(20) NOT NULL,
  `order_date_time` datetime NOT NULL,
  `is_completed` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_order`
--

INSERT INTO `customer_order` (`customer_order_id`, `user_id`, `status_id`, `order_date_time`, `is_completed`) VALUES
(5, 3, 1, '2026-11-19 11:41:18', 0),
(6, 3, 1, '2026-11-30 00:54:22', 0);

-- --------------------------------------------------------

--
-- Table structure for table `gender_target`
--

CREATE TABLE `gender_target` (
  `gender_target_id` bigint(20) NOT NULL,
  `gender` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gender_target`
--

INSERT INTO `gender_target` (`gender_target_id`, `gender`) VALUES
(1, 'Women'),
(2, 'Men'),
(3, 'Unisex');

-- --------------------------------------------------------

--
-- Table structure for table `order_details`
--

CREATE TABLE `order_details` (
  `order_details_id` bigint(20) NOT NULL,
  `customer_order_id` bigint(20) NOT NULL,
  `shoe_variant_id` bigint(20) NOT NULL,
  `quantity` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_details`
--

INSERT INTO `order_details` (`order_details_id`, `customer_order_id`, `shoe_variant_id`, `quantity`) VALUES
(7, 6, 94, 1);

-- --------------------------------------------------------

--
-- Table structure for table `role`
--

CREATE TABLE `role` (
  `role_id` bigint(20) NOT NULL,
  `role_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `role`
--

INSERT INTO `role` (`role_id`, `role_name`) VALUES
(1, 'admin'),
(2, 'staff'),
(3, 'customer');

-- --------------------------------------------------------

--
-- Table structure for table `shoe`
--

CREATE TABLE `shoe` (
  `shoe_id` bigint(20) NOT NULL,
  `brand_id` bigint(20) NOT NULL,
  `category_id` bigint(20) NOT NULL,
  `shoe_name` varchar(255) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  `gender_target_id` bigint(20) NOT NULL,
  `image_path` varchar(255) NOT NULL DEFAULT 'images/logo.png'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shoe`
--

INSERT INTO `shoe` (`shoe_id`, `brand_id`, `category_id`, `shoe_name`, `description`, `gender_target_id`, `image_path`) VALUES
(1, 4, 2, '530', 'New Balance 530', 3, 'images/silver_plate.png'),
(2, 2, 1, 'Cream Cookie', 'Daily walk classic', 3, 'images/dream_cookie.png'),
(3, 3, 2, 'Gazelle', 'Adidas Gazelle', 3, 'images/red_velvet.png'),
(4, 1, 2, 'Speedcat OG - Pink', 'Puma Speedcat OG', 1, 'images/white_cat.png'),
(6, 1, 1, 'Speedcat OG - Hot Pink', 'Puma Speedcat OG', 1, 'images/pink_barbie.png'),
(7, 1, 3, 'Speedcat Ballet', 'Puma Speedcat Ballet', 1, 'images/blackpink_ballerina.png'),
(8, 2, 4, 'Star White', 'High tall stars', 1, 'images/star_white.png'),
(9, 1, 3, 'Dots Creamy', 'Pokadot Ballerina', 1, 'images/dots_creamy.png');

-- --------------------------------------------------------

--
-- Table structure for table `shoe_variant`
--

CREATE TABLE `shoe_variant` (
  `shoe_variant_id` bigint(20) NOT NULL,
  `shoe_id` bigint(20) NOT NULL,
  `shoe_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `size_id` bigint(20) NOT NULL,
  `color_id` bigint(20) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `status_id` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shoe_variant`
--

INSERT INTO `shoe_variant` (`shoe_variant_id`, `shoe_id`, `shoe_price`, `size_id`, `color_id`, `quantity`, `status_id`) VALUES
(1, 1, 519.00, 1, 1, 1, 1),
(2, 1, 519.00, 1, 2, 1, 1),
(3, 1, 519.00, 1, 3, 1, 1),
(4, 1, 519.00, 1, 4, 1, 1),
(5, 1, 519.00, 1, 5, 1, 1),
(6, 1, 519.00, 1, 6, 1, 1),
(7, 1, 519.00, 1, 7, 1, 1),
(8, 1, 524.00, 2, 1, 1, 1),
(9, 1, 524.00, 2, 2, 1, 1),
(10, 1, 524.00, 2, 3, 1, 1),
(11, 1, 524.00, 2, 4, 1, 1),
(12, 1, 524.00, 2, 5, 1, 1),
(13, 1, 524.00, 2, 6, 1, 1),
(14, 1, 524.00, 2, 7, 1, 1),
(15, 1, 529.00, 3, 1, 1, 1),
(16, 1, 529.00, 3, 2, 1, 1),
(17, 1, 529.00, 3, 3, 1, 1),
(18, 1, 529.00, 3, 4, 1, 1),
(19, 1, 529.00, 3, 5, 0, 2),
(20, 1, 529.00, 3, 6, 1, 1),
(21, 1, 529.00, 3, 7, 1, 1),
(22, 1, 534.00, 4, 1, 1, 1),
(23, 1, 534.00, 4, 2, 1, 1),
(24, 1, 534.00, 4, 3, 1, 1),
(25, 1, 534.00, 4, 4, 1, 1),
(26, 1, 534.00, 4, 5, 1, 1),
(27, 1, 534.00, 4, 6, 1, 1),
(28, 1, 534.00, 4, 7, 1, 1),
(29, 2, 500.00, 1, 1, 1, 1),
(30, 2, 500.00, 1, 2, 1, 1),
(31, 2, 500.00, 1, 3, 1, 1),
(32, 2, 500.00, 1, 4, 0, 2),
(33, 2, 500.00, 1, 5, 1, 1),
(34, 2, 500.00, 1, 6, 1, 1),
(35, 2, 500.00, 1, 7, 1, 1),
(36, 2, 505.00, 2, 1, 1, 1),
(37, 2, 505.00, 2, 2, 1, 1),
(38, 2, 505.00, 2, 3, 1, 1),
(39, 2, 505.00, 2, 4, 1, 1),
(40, 2, 505.00, 2, 5, 1, 1),
(41, 2, 505.00, 2, 6, 1, 1),
(42, 2, 505.00, 2, 7, 1, 1),
(43, 2, 510.00, 3, 1, 1, 1),
(44, 2, 510.00, 3, 2, 1, 1),
(45, 2, 510.00, 3, 3, 1, 1),
(46, 2, 510.00, 3, 4, 1, 1),
(47, 2, 510.00, 3, 5, 1, 1),
(48, 2, 510.00, 3, 6, 1, 1),
(49, 2, 510.00, 3, 7, 1, 1),
(50, 2, 515.00, 4, 1, 1, 1),
(51, 2, 515.00, 4, 2, 1, 1),
(52, 2, 515.00, 4, 3, 1, 1),
(53, 2, 515.00, 4, 4, 1, 1),
(54, 2, 515.00, 4, 5, 1, 1),
(55, 2, 515.00, 4, 6, 1, 1),
(56, 2, 515.00, 4, 7, 1, 1),
(57, 3, 569.00, 1, 1, 1, 1),
(58, 3, 569.00, 1, 2, 1, 1),
(59, 3, 569.00, 1, 3, 1, 1),
(60, 3, 569.00, 1, 4, 1, 1),
(61, 3, 569.00, 1, 5, 1, 1),
(62, 3, 569.00, 1, 6, 1, 1),
(63, 3, 569.00, 1, 7, 1, 1),
(64, 3, 574.00, 2, 1, 1, 1),
(65, 3, 574.00, 2, 2, 1, 1),
(66, 3, 574.00, 2, 3, 1, 1),
(67, 3, 574.00, 2, 4, 1, 1),
(68, 3, 574.00, 2, 5, 1, 1),
(69, 3, 574.00, 2, 6, 1, 1),
(70, 3, 574.00, 2, 7, 0, 2),
(71, 3, 579.00, 3, 1, 1, 1),
(72, 3, 579.00, 3, 2, 1, 1),
(73, 3, 579.00, 3, 3, 1, 1),
(74, 3, 579.00, 3, 4, 1, 1),
(75, 3, 579.00, 3, 5, 1, 1),
(76, 3, 579.00, 3, 6, 1, 1),
(77, 3, 579.00, 3, 7, 1, 1),
(78, 3, 584.00, 4, 1, 1, 1),
(79, 3, 584.00, 4, 2, 1, 1),
(80, 3, 584.00, 4, 3, 1, 1),
(81, 3, 584.00, 4, 4, 1, 1),
(82, 3, 584.00, 4, 5, 1, 1),
(83, 3, 584.00, 4, 6, 1, 1),
(84, 3, 584.00, 4, 7, 1, 1),
(85, 4, 549.00, 1, 1, 1, 1),
(86, 4, 549.00, 1, 2, 1, 1),
(87, 4, 549.00, 1, 3, 1, 1),
(88, 4, 549.00, 1, 4, 1, 1),
(89, 4, 549.00, 1, 5, 1, 1),
(90, 4, 549.00, 1, 6, 1, 1),
(91, 4, 549.00, 1, 7, 1, 1),
(92, 4, 554.00, 2, 1, 1, 1),
(93, 4, 554.00, 2, 2, 1, 1),
(94, 4, 554.00, 2, 3, 0, 2),
(95, 4, 554.00, 2, 4, 1, 1),
(96, 4, 554.00, 2, 5, 1, 1),
(97, 4, 554.00, 2, 6, 1, 1),
(98, 4, 554.00, 2, 7, 1, 1),
(99, 4, 559.00, 3, 1, 1, 1),
(100, 4, 559.00, 3, 2, 1, 1),
(101, 4, 559.00, 3, 3, 1, 1),
(102, 4, 559.00, 3, 4, 1, 1),
(103, 4, 559.00, 3, 5, 1, 1),
(104, 4, 559.00, 3, 6, 1, 1),
(105, 4, 559.00, 3, 7, 0, 2),
(106, 4, 564.00, 4, 1, 1, 1),
(107, 4, 564.00, 4, 2, 1, 1),
(108, 4, 564.00, 4, 3, 1, 1),
(109, 4, 564.00, 4, 4, 1, 1),
(110, 4, 564.00, 4, 5, 1, 1),
(111, 4, 564.00, 4, 6, 1, 1),
(112, 4, 564.00, 4, 7, 1, 1),
(113, 6, 549.00, 1, 1, 1, 1),
(114, 6, 549.00, 1, 2, 1, 1),
(115, 6, 549.00, 1, 3, 1, 1),
(116, 6, 549.00, 1, 4, 1, 1),
(117, 6, 549.00, 1, 5, 1, 1),
(118, 6, 549.00, 1, 6, 1, 1),
(119, 6, 549.00, 1, 7, 1, 1),
(120, 6, 554.00, 2, 1, 1, 1),
(121, 6, 554.00, 2, 2, 1, 1),
(122, 6, 554.00, 2, 3, 1, 1),
(123, 6, 554.00, 2, 4, 1, 1),
(124, 6, 554.00, 2, 5, 1, 1),
(125, 6, 554.00, 2, 6, 1, 1),
(126, 6, 554.00, 2, 7, 1, 1),
(127, 6, 559.00, 3, 1, 1, 1),
(128, 6, 559.00, 3, 2, 1, 1),
(129, 6, 559.00, 3, 3, 1, 1),
(130, 6, 559.00, 3, 4, 1, 1),
(131, 6, 559.00, 3, 5, 1, 1),
(132, 6, 559.00, 3, 6, 1, 1),
(133, 6, 559.00, 3, 7, 1, 1),
(134, 6, 564.00, 4, 1, 1, 1),
(135, 6, 564.00, 4, 2, 1, 1),
(136, 6, 564.00, 4, 3, 1, 1),
(137, 6, 564.00, 4, 4, 1, 1),
(138, 6, 564.00, 4, 5, 1, 1),
(139, 6, 564.00, 4, 6, 1, 1),
(140, 6, 564.00, 4, 7, 0, 2),
(141, 7, 379.00, 1, 1, 1, 1),
(142, 7, 379.00, 1, 2, 1, 1),
(143, 7, 379.00, 1, 3, 1, 1),
(144, 7, 379.00, 1, 4, 1, 1),
(145, 7, 379.00, 1, 5, 1, 1),
(146, 7, 379.00, 1, 6, 1, 1),
(147, 7, 379.00, 1, 7, 1, 1),
(148, 7, 384.00, 2, 1, 1, 1),
(149, 7, 384.00, 2, 2, 1, 1),
(150, 7, 384.00, 2, 3, 1, 1),
(151, 7, 384.00, 2, 4, 1, 1),
(152, 7, 384.00, 2, 5, 1, 1),
(153, 7, 384.00, 2, 6, 1, 1),
(154, 7, 384.00, 2, 7, 1, 1),
(155, 7, 389.00, 3, 1, 1, 1),
(156, 7, 389.00, 3, 2, 1, 1),
(157, 7, 389.00, 3, 3, 1, 1),
(158, 7, 389.00, 3, 4, 1, 1),
(159, 7, 389.00, 3, 5, 1, 1),
(160, 7, 389.00, 3, 6, 1, 1),
(161, 7, 389.00, 3, 7, 1, 1),
(162, 7, 394.00, 4, 1, 1, 1),
(163, 7, 394.00, 4, 2, 1, 1),
(164, 7, 394.00, 4, 3, 1, 1),
(165, 7, 394.00, 4, 4, 1, 1),
(166, 7, 394.00, 4, 5, 0, 2),
(167, 7, 394.00, 4, 6, 1, 1),
(168, 7, 394.00, 4, 7, 1, 1),
(169, 8, 550.00, 1, 1, 1, 1),
(170, 8, 550.00, 1, 2, 1, 1),
(171, 8, 550.00, 1, 3, 1, 1),
(172, 8, 550.00, 1, 4, 1, 1),
(173, 8, 550.00, 1, 5, 1, 1),
(174, 8, 550.00, 1, 6, 1, 1),
(175, 8, 550.00, 1, 7, 0, 2),
(176, 8, 555.00, 2, 1, 1, 1),
(177, 8, 555.00, 2, 2, 1, 1),
(178, 8, 555.00, 2, 3, 1, 1),
(179, 8, 555.00, 2, 4, 1, 1),
(180, 8, 555.00, 2, 5, 1, 1),
(181, 8, 555.00, 2, 6, 1, 1),
(182, 8, 555.00, 2, 7, 1, 1),
(183, 8, 560.00, 3, 1, 0, 2),
(184, 8, 560.00, 3, 2, 1, 1),
(185, 8, 560.00, 3, 3, 1, 1),
(186, 8, 560.00, 3, 4, 1, 1),
(187, 8, 560.00, 3, 5, 1, 1),
(188, 8, 560.00, 3, 6, 1, 1),
(189, 8, 560.00, 3, 7, 1, 1),
(190, 8, 565.00, 4, 1, 1, 1),
(191, 8, 565.00, 4, 2, 1, 1),
(192, 8, 565.00, 4, 3, 1, 1),
(193, 8, 565.00, 4, 4, 1, 1),
(194, 8, 565.00, 4, 5, 1, 1),
(195, 8, 565.00, 4, 6, 1, 1),
(196, 8, 565.00, 4, 7, 1, 1),
(197, 9, 700.00, 1, 1, 1, 1),
(198, 9, 700.00, 1, 2, 1, 1),
(199, 9, 700.00, 1, 3, 1, 1),
(200, 9, 700.00, 1, 4, 1, 1),
(201, 9, 700.00, 1, 5, 1, 1),
(202, 9, 700.00, 1, 6, 1, 1),
(203, 9, 700.00, 1, 7, 1, 1),
(204, 9, 705.00, 2, 1, 1, 1),
(205, 9, 705.00, 2, 2, 1, 1),
(206, 9, 705.00, 2, 3, 1, 1),
(207, 9, 705.00, 2, 4, 1, 1),
(208, 9, 705.00, 2, 5, 1, 1),
(209, 9, 705.00, 2, 6, 1, 1),
(210, 9, 705.00, 2, 7, 0, 2),
(211, 9, 710.00, 3, 1, 1, 1),
(212, 9, 710.00, 3, 2, 1, 1),
(213, 9, 710.00, 3, 3, 1, 1),
(214, 9, 710.00, 3, 4, 0, 2),
(215, 9, 710.00, 3, 5, 1, 1),
(216, 9, 710.00, 3, 6, 1, 1),
(217, 9, 710.00, 3, 7, 1, 1),
(218, 9, 715.00, 4, 1, 1, 1),
(219, 9, 715.00, 4, 2, 1, 1),
(220, 9, 715.00, 4, 3, 1, 1),
(221, 9, 715.00, 4, 4, 1, 1),
(222, 9, 715.00, 4, 5, 1, 1),
(223, 9, 715.00, 4, 6, 1, 1),
(224, 9, 715.00, 4, 7, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `size`
--

CREATE TABLE `size` (
  `size_id` bigint(20) NOT NULL,
  `size_cm` bigint(20) NOT NULL,
  `size_us` bigint(20) NOT NULL,
  `size_uk` bigint(20) NOT NULL,
  `size_eu` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `size`
--

INSERT INTO `size` (`size_id`, `size_cm`, `size_us`, `size_uk`, `size_eu`) VALUES
(1, 23, 6, 4, 37),
(2, 24, 7, 5, 38),
(3, 25, 8, 6, 38),
(4, 26, 9, 7, 40);

-- --------------------------------------------------------

--
-- Table structure for table `status`
--

CREATE TABLE `status` (
  `status_id` bigint(20) NOT NULL,
  `status` varchar(255) NOT NULL,
  `status_description` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `status`
--

INSERT INTO `status` (`status_id`, `status`, `status_description`) VALUES
(1, 'In Stock', 'Shoe ready to buy.'),
(2, 'Out of Stock', 'This stock size/color is finished.'),
(3, 'Discontinued', 'This shoe no longer sold.');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `user_id` bigint(20) NOT NULL,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fullname` varchar(255) DEFAULT NULL,
  `nric` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `join_date` datetime DEFAULT NULL,
  `leave_date` datetime DEFAULT NULL,
  `role_id` bigint(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`user_id`, `username`, `password`, `fullname`, `nric`, `address`, `phone`, `join_date`, `leave_date`, `role_id`) VALUES
(3, 'mad', '123456', 'Muhammad Bin Abdul Aziz', NULL, 'No 9,Lorong Sri Berangan 1,Kg Changkat\r\nBerangan,33400,Lenggong,Perak', '01119419120', NULL, NULL, 3),
(7, 'mar', '123456', NULL, NULL, NULL, NULL, NULL, NULL, 2),
(8, 'shahxvi', '482377', NULL, NULL, NULL, NULL, NULL, NULL, 1),
(9, 'MarCelo', '123456', NULL, NULL, NULL, NULL, NULL, NULL, 3);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `brand`
--
ALTER TABLE `brand`
  ADD PRIMARY KEY (`brand_id`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `cart_user_id_foreign` (`user_id`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`cart_items_id`),
  ADD KEY `cart_items_cart_id_foreign` (`cart_id`),
  ADD KEY `cart_items_shoe_variant_id_foreign` (`shoe_variant_id`);

--
-- Indexes for table `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `color`
--
ALTER TABLE `color`
  ADD PRIMARY KEY (`color_id`);

--
-- Indexes for table `customer_order`
--
ALTER TABLE `customer_order`
  ADD PRIMARY KEY (`customer_order_id`),
  ADD KEY `customer_order_status_id_foreign` (`status_id`),
  ADD KEY `customer_order_user_id_foreign` (`user_id`);

--
-- Indexes for table `gender_target`
--
ALTER TABLE `gender_target`
  ADD PRIMARY KEY (`gender_target_id`);

--
-- Indexes for table `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`order_details_id`),
  ADD KEY `order_details_customer_order_id_foreign` (`customer_order_id`),
  ADD KEY `order_details_shoe_variant_id_foreign` (`shoe_variant_id`);

--
-- Indexes for table `role`
--
ALTER TABLE `role`
  ADD PRIMARY KEY (`role_id`);

--
-- Indexes for table `shoe`
--
ALTER TABLE `shoe`
  ADD PRIMARY KEY (`shoe_id`),
  ADD KEY `shoe_category_id_foreign` (`category_id`),
  ADD KEY `shoe_brand_id_foreign` (`brand_id`),
  ADD KEY `shoe_gender_target_id_foreign` (`gender_target_id`);

--
-- Indexes for table `shoe_variant`
--
ALTER TABLE `shoe_variant`
  ADD PRIMARY KEY (`shoe_variant_id`),
  ADD UNIQUE KEY `shoe_variant_shoe_size_color_unique` (`shoe_id`,`size_id`,`color_id`),
  ADD KEY `shoe_variant_shoe_id_foreign` (`shoe_id`),
  ADD KEY `shoe_variant_size_id_foreign` (`size_id`),
  ADD KEY `shoe_variant_color_id_foreign` (`color_id`),
  ADD KEY `shoe_variant_status_id_foreign` (`status_id`);

--
-- Indexes for table `size`
--
ALTER TABLE `size`
  ADD PRIMARY KEY (`size_id`);

--
-- Indexes for table `status`
--
ALTER TABLE `status`
  ADD PRIMARY KEY (`status_id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`user_id`),
  ADD KEY `user_role_id_foreign` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `brand`
--
ALTER TABLE `brand`
  MODIFY `brand_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `cart_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `cart_items_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `category`
--
ALTER TABLE `category`
  MODIFY `category_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `color`
--
ALTER TABLE `color`
  MODIFY `color_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `customer_order`
--
ALTER TABLE `customer_order`
  MODIFY `customer_order_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `gender_target`
--
ALTER TABLE `gender_target`
  MODIFY `gender_target_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `order_details`
--
ALTER TABLE `order_details`
  MODIFY `order_details_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `role`
--
ALTER TABLE `role`
  MODIFY `role_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `shoe`
--
ALTER TABLE `shoe`
  MODIFY `shoe_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `shoe_variant`
--
ALTER TABLE `shoe_variant`
  MODIFY `shoe_variant_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=225;

--
-- AUTO_INCREMENT for table `size`
--
ALTER TABLE `size`
  MODIFY `size_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `status`
--
ALTER TABLE `status`
  MODIFY `status_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `user_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`);

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_cart_id_foreign` FOREIGN KEY (`cart_id`) REFERENCES `cart` (`cart_id`),
  ADD CONSTRAINT `cart_items_shoe_variant_id_foreign` FOREIGN KEY (`shoe_variant_id`) REFERENCES `shoe_variant` (`shoe_variant_id`);

--
-- Constraints for table `customer_order`
--
ALTER TABLE `customer_order`
  ADD CONSTRAINT `customer_order_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`),
  ADD CONSTRAINT `customer_order_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`);

--
-- Constraints for table `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `order_details_customer_order_id_foreign` FOREIGN KEY (`customer_order_id`) REFERENCES `customer_order` (`customer_order_id`),
  ADD CONSTRAINT `order_details_shoe_variant_id_foreign` FOREIGN KEY (`shoe_variant_id`) REFERENCES `shoe_variant` (`shoe_variant_id`);

--
-- Constraints for table `shoe`
--
ALTER TABLE `shoe`
  ADD CONSTRAINT `shoe_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brand` (`brand_id`),
  ADD CONSTRAINT `shoe_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `category` (`category_id`),
  ADD CONSTRAINT `shoe_gender_target_id_foreign` FOREIGN KEY (`gender_target_id`) REFERENCES `gender_target` (`gender_target_id`);

--
-- Constraints for table `shoe_variant`
--
ALTER TABLE `shoe_variant`
  ADD CONSTRAINT `shoe_variant_color_id_foreign` FOREIGN KEY (`color_id`) REFERENCES `color` (`color_id`),
  ADD CONSTRAINT `shoe_variant_shoe_id_foreign` FOREIGN KEY (`shoe_id`) REFERENCES `shoe` (`shoe_id`),
  ADD CONSTRAINT `shoe_variant_size_id_foreign` FOREIGN KEY (`size_id`) REFERENCES `size` (`size_id`),
  ADD CONSTRAINT `shoe_variant_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`);

--
-- Constraints for table `user`
--
ALTER TABLE `user`
  ADD CONSTRAINT `user_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `role` (`role_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
