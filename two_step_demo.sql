-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 05, 2026 at 11:10 AM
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `brand`
--

INSERT INTO `brand` (`brand_id`, `brand_name`) VALUES
(1, 'Converse'),
(2, 'Puma'),
(3, 'Nike'),
(4, 'Adidas'),
(5, 'New Balance'),
(6, 'Balenciaga');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` bigint(20) NOT NULL,
  `user_id` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `cart_items_id` bigint(20) NOT NULL,
  `cart_id` bigint(20) NOT NULL,
  `shoe_variant_id` bigint(20) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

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
(1, 'Black'),
(2, 'Blue'),
(3, 'Green'),
(4, 'Red'),
(5, 'Pink'),
(6, 'White'),
(7, 'Silver'),
(8, 'Cream'),
(9, 'Brown'),
(10, 'Yellow'),
(11, 'Orange'),
(12, 'Purple'),
(13, 'Grey');

-- --------------------------------------------------------

--
-- Table structure for table `customer_order`
--

CREATE TABLE `customer_order` (
  `customer_order_id` bigint(20) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `status_id` bigint(20) NOT NULL,
  `order_date_time` datetime NOT NULL,
  `cancelled_by_staff` tinyint(1) NOT NULL DEFAULT 0,
  `staff_cancel_notified` tinyint(1) NOT NULL DEFAULT 0,
  `staff_approved_notified` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_order`
--

INSERT INTO `customer_order` (`customer_order_id`, `user_id`, `status_id`, `order_date_time`, `cancelled_by_staff`, `staff_cancel_notified`) VALUES
(1, 3, 6, '2026-12-02 20:23:41', 0, 0),
(2, 3, 6, '2026-12-02 21:40:34', 0, 0),
(3, 3, 6, '2026-12-02 21:48:57', 1, 1),
(4, 4, 4, '2026-12-02 21:50:51', 0, 0),
(5, 3, 6, '2026-12-05 17:46:12', 1, 1),
(6, 3, 6, '2026-12-05 17:48:35', 1, 1),
(7, 3, 6, '2026-12-05 17:51:15', 1, 1),
(8, 3, 6, '2026-12-05 17:58:56', 1, 1);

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
(1, 'Unisex'),
(2, 'Men'),
(3, 'Women');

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
(1, 1, 1, 1),
(2, 2, 19, 1),
(3, 3, 7, 1),
(4, 4, 1, 1),
(5, 5, 10, 1),
(6, 5, 21, 1),
(7, 6, 13, 2),
(8, 7, 9, 1),
(9, 8, 10, 1);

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
  `shoe_name` varchar(255) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  `gender_target_id` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shoe`
--

INSERT INTO `shoe` (`shoe_id`, `brand_id`, `shoe_name`, `description`, `gender_target_id`) VALUES
(1, 1, 'Chuck Taylor All Star', '', 1),
(2, 2, 'Speedcat OG', '', 1),
(3, 3, 'Air Force 1', '', 2),
(4, 4, 'Samba OG', '', 1),
(5, 4, 'Tokyo Mary Jane', '', 3),
(6, 5, 'Flat Breeze', '', 3),
(7, 3, 'MAG Back to the Future', '', 2),
(8, 6, 'Track Trail Laces', '', 3);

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
  `status_id` bigint(20) NOT NULL,
  `image_path` varchar(255) NOT NULL DEFAULT 'images/logo.png'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shoe_variant`
--

INSERT INTO `shoe_variant` (`shoe_variant_id`, `shoe_id`, `shoe_price`, `size_id`, `color_id`, `quantity`, `status_id`, `image_path`) VALUES
(1, 1, 150.00, 6, 1, 0, 2, 'images/converse_chuck-taylor-all-star_black.webp'),
(2, 2, 274.50, 2, 4, 1, 1, 'images/puma_speedcat-og_red.jpg'),
(3, 2, 274.50, 2, 1, 4, 1, 'images/puma_speedcat-og_black.jpg'),
(4, 2, 274.50, 2, 5, 0, 2, 'images/puma_speedcat-og_pink.jpg'),
(5, 2, 274.50, 2, 2, 2, 1, 'images/puma_speedcat-og_blue.jpg'),
(6, 3, 609.00, 2, 1, 2, 1, 'images/nike_air-force-1_black.png'),
(7, 3, 609.00, 1, 2, 1, 1, 'images/nike_air-force-1_blue.png'),
(8, 3, 609.00, 3, 6, 1, 1, 'images/nike_air-force-1_white.png'),
(9, 4, 329.40, 4, 6, 1, 1, 'images/adidas_samba-og_white.jpg'),
(10, 4, 329.40, 6, 1, 1, 1, 'images/adidas_samba-og_black.jpg'),
(11, 5, 343.20, 1, 4, 3, 1, 'images/adidas_tokyo-mary-jane_red.png'),
(12, 5, 343.20, 3, 5, 3, 1, 'images/adidas_tokyo-mary-jane_pink.png'),
(13, 5, 343.20, 2, 2, 6, 1, 'images/adidas_tokyo-mary-jane_blue.png'),
(14, 5, 343.20, 4, 1, 0, 2, 'images/adidas_tokyo-mary-jane_black.png'),
(15, 6, 429.00, 5, 7, 2, 1, 'images/new-balance_flat-breeze_silver.webp'),
(16, 6, 429.00, 2, 1, 1, 1, 'images/new-balance_flat-breeze_black.webp'),
(17, 6, 429.00, 1, 4, 1, 1, 'images/new-balance_flat-breeze_red.webp'),
(18, 6, 429.00, 6, 6, 1, 1, 'images/new-balance_flat-breeze_white.webp'),
(19, 7, 176436.44, 2, 13, 1, 1, 'images/nike_mag-back-to-the-future_grey.webp'),
(20, 8, 5150.00, 1, 6, 1, 1, 'images/balenciaga_track-trail-laces_white.jpg'),
(21, 8, 5150.00, 3, 5, 3, 1, 'images/balenciaga_track-trail-laces_pink.jpg'),
(22, 8, 5150.00, 4, 1, 0, 2, 'images/balenciaga_track-trail-laces_black.jpg');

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
(4, 26, 9, 7, 40),
(5, 27, 10, 8, 41),
(6, 28, 11, 9, 42),
(7, 29, 12, 10, 43),
(8, 30, 13, 11, 44);

-- --------------------------------------------------------

--
-- Table structure for table `status`
--

CREATE TABLE `status` (
  `status_id` bigint(20) NOT NULL,
  `status` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `status`
--

INSERT INTO `status` (`status_id`, `status`) VALUES
(1, 'In Stock'),
(2, 'Out of Stock'),
(3, 'Discontinued'),
(4, 'Pending'),
(5, 'Completed'),
(6, 'Cancelled');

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

-- --------------------------------------------------------

--
-- Table structure for table `search`
--

CREATE TABLE `search` (
  `search_id` bigint(20) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `search` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`user_id`, `username`, `password`, `fullname`, `nric`, `address`, `phone`, `join_date`, `leave_date`, `role_id`) VALUES
(1, 'admin', '$2y$12$vZ4G6Wh9xxzBCwchZDg03uYMCoYJHPoRpY0.BMkSl6.aHwrpKwO8C', NULL, NULL, NULL, NULL, '2026-01-01 00:00:00', NULL, 1),
(2, 'mar', '$2y$12$wiaEW.5Hmj21tvMJISCsQO/RdhruNshK7IMDLzDkmWl/fVFKjetl6', 'Marzell Low Bin Shah Ridzman Low', NULL, NULL, NULL, '2026-12-02 20:14:01', NULL, 2),
(3, 'mad', '$2y$12$QpODnhk3RMGLbiVcm3i94uE/rGNefNe08c1XNs8.nt1phNrrdnOie', 'Muhammad Bin Abdul Aziz', NULL, 'No 9,Lorong Sri Berangan 1,Kg Changkat\r\nBerangan,33400,Lenggong,Perak', '01119419120', '2026-12-02 20:15:19', NULL, 3),
(4, 'errina', '$2y$12$0.APmEIN89acPywPYu3GwOvhBEZmRMOYypvvU6YzgHWnO1xu7Qsvy', 'Putri Errina Binti Ahmad Rosli', NULL, '11A  Lorong Jaya', '0103440315', '2026-12-02 21:39:13', NULL, 3);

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
  ADD UNIQUE KEY `cart_user_id_unique` (`user_id`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`cart_items_id`),
  ADD UNIQUE KEY `cart_items_cart_variant_unique` (`cart_id`,`shoe_variant_id`),
  ADD KEY `cart_items_shoe_variant_id_foreign` (`shoe_variant_id`);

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
-- Indexes for table `search`
--
ALTER TABLE `search`
  ADD PRIMARY KEY (`search_id`),
  ADD KEY `search_user_id_foreign` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `brand`
--
ALTER TABLE `brand`
  MODIFY `brand_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `cart_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `cart_items_id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `color`
--
ALTER TABLE `color`
  MODIFY `color_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `customer_order`
--
ALTER TABLE `customer_order`
  MODIFY `customer_order_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `gender_target`
--
ALTER TABLE `gender_target`
  MODIFY `gender_target_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `order_details`
--
ALTER TABLE `order_details`
  MODIFY `order_details_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `role`
--
ALTER TABLE `role`
  MODIFY `role_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `shoe`
--
ALTER TABLE `shoe`
  MODIFY `shoe_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `shoe_variant`
--
ALTER TABLE `shoe_variant`
  MODIFY `shoe_variant_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `size`
--
ALTER TABLE `size`
  MODIFY `size_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `status`
--
ALTER TABLE `status`
  MODIFY `status_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `user_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `search`
--
ALTER TABLE `search`
  MODIFY `search_id` bigint(20) NOT NULL AUTO_INCREMENT;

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

--
-- Constraints for table `search`
--
ALTER TABLE `search`
  ADD CONSTRAINT `search_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
