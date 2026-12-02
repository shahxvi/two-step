-- Clean first-time deployment schema for the two-step application.
-- Run against an empty database. Reference data is retained; demo users,
-- shoes, variants, carts, and orders are intentionally not included.

-- CREATE DATABASE IF NOT EXISTS `two_step`
--   DEFAULT CHARACTER SET utf8mb4
--   COLLATE utf8mb4_general_ci;
-- USE `two_step`;

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

CREATE TABLE `brand` (
  `brand_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `brand_name` varchar(255) NOT NULL,
  `brand_country` bigint(20) NOT NULL,
  PRIMARY KEY (`brand_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `cart` (
  `cart_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `shoe_id` bigint(20) NOT NULL,
  `shoe_variant_id` int(11) NOT NULL,
  `user_id` bigint(20) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`cart_id`),
  KEY `cart_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `cart_items` (
  `cart_items_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `cart_id` bigint(20) NOT NULL,
  `shoe_variant_id` bigint(20) NOT NULL,
  PRIMARY KEY (`cart_items_id`),
  KEY `cart_items_cart_id_foreign` (`cart_id`),
  KEY `cart_items_shoe_variant_id_foreign` (`shoe_variant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `category` (
  `category_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(255) NOT NULL,
  PRIMARY KEY (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `color` (
  `color_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `color_name` varchar(255) NOT NULL,
  PRIMARY KEY (`color_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `customer_order` (
  `customer_order_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) NOT NULL,
  `status_id` bigint(20) NOT NULL,
  `order_date_time` datetime NOT NULL,
  PRIMARY KEY (`customer_order_id`),
  KEY `customer_order_status_id_foreign` (`status_id`),
  KEY `customer_order_user_id_foreign` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `gender_target` (
  `gender_target_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `gender` varchar(255) NOT NULL,
  PRIMARY KEY (`gender_target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `order_details` (
  `order_details_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `customer_order_id` bigint(20) NOT NULL,
  `shoe_variant_id` bigint(20) NOT NULL,
  `quantity` bigint(20) NOT NULL,
  PRIMARY KEY (`order_details_id`),
  KEY `order_details_customer_order_id_foreign` (`customer_order_id`),
  KEY `order_details_shoe_variant_id_foreign` (`shoe_variant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `role` (
  `role_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `role_name` varchar(255) NOT NULL,
  PRIMARY KEY (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `shoe` (
  `shoe_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `brand_id` bigint(20) NOT NULL,
  `category_id` bigint(20) NOT NULL,
  `shoe_name` varchar(255) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  `gender_target_id` bigint(20) NOT NULL,
  `image_path` varchar(255) NOT NULL DEFAULT 'images/logo.png',
  PRIMARY KEY (`shoe_id`),
  KEY `shoe_category_id_foreign` (`category_id`),
  KEY `shoe_brand_id_foreign` (`brand_id`),
  KEY `shoe_gender_target_id_foreign` (`gender_target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `shoe_variant` (
  `shoe_variant_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `shoe_id` bigint(20) NOT NULL,
  `shoe_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `size_id` bigint(20) NOT NULL,
  `color_id` bigint(20) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `status_id` bigint(20) NOT NULL,
  PRIMARY KEY (`shoe_variant_id`),
  UNIQUE KEY `shoe_variant_shoe_size_color_unique` (`shoe_id`,`size_id`,`color_id`),
  KEY `shoe_variant_shoe_id_foreign` (`shoe_id`),
  KEY `shoe_variant_size_id_foreign` (`size_id`),
  KEY `shoe_variant_color_id_foreign` (`color_id`),
  KEY `shoe_variant_status_id_foreign` (`status_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `size` (
  `size_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `size_cm` bigint(20) NOT NULL,
  `size_us` bigint(20) NOT NULL,
  `size_uk` bigint(20) NOT NULL,
  `size_eu` bigint(20) NOT NULL,
  PRIMARY KEY (`size_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `status` (
  `status_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `status` varchar(255) NOT NULL,
  `status_description` text NOT NULL,
  PRIMARY KEY (`status_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `user` (
  `user_id` bigint(20) NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fullname` varchar(255) DEFAULT NULL,
  `nric` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `join_date` datetime DEFAULT NULL,
  `leave_date` datetime DEFAULT NULL,
  `role_id` bigint(20) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  KEY `user_role_id_foreign` (`role_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `user` (`user_id`, `username`, `password`, `fullname`, `nric`, `address`, `phone`, `join_date`, `leave_date`, `role_id`) VALUES
(1, 'shah', '$2y$10$7Q0Z5g6J8F9G1H2I3J4K5L6M7N8O9P0Q1R2S3T4U5V6W7X8Y9Z0A', 'Admin User', NULL, NULL, NULL, '2026-01-01 00:00:00', NULL, 1),
(2, 'mar', '$2y$10$7Q0Z5g6J8F9G1H2I3J4K5L6M7N8O9P0Q1R2S3T4U5V6W7X8Y9Z0A', 'Staff User', NULL, NULL, NULL, '2026-01-01 00:00:00', NULL, 2),
(3, 'mad', '$2y$10$7Q0Z5g6J8F9G1H2I3J4K5L6M7N8O9P0Q1R2S3T4U5V6W7X8Y9Z0A', 'Customer User', NULL, NULL, NULL, '2026-01-01 00:00:00', NULL, 3);

INSERT INTO `category` (`category_id`, `category_name`) VALUES
(1, 'Sport Shoes'),
(2, 'Casual'),
(3, 'Ballerina'),
(4, 'High Top');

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
(12, 'Purple');

INSERT INTO `gender_target` (`gender_target_id`, `gender`) VALUES
(1, 'Unisex'),
(2, 'Men'),
(3, 'Women');

INSERT INTO `role` (`role_id`, `role_name`) VALUES
(1, 'admin'),
(2, 'staff'),
(3, 'customer');

INSERT INTO `size` (`size_id`, `size_cm`, `size_us`, `size_uk`, `size_eu`) VALUES
(1, 23, 6, 4, 37),
(2, 24, 7, 5, 38),
(3, 25, 8, 6, 38),
(4, 26, 9, 7, 40),
(5, 27, 10, 8, 41),
(6, 28, 11, 9, 42),
(7, 29, 12, 10, 43),
(8, 30, 13, 11, 44);

INSERT INTO `status` (`status_id`, `status`) VALUES
(1, 'In Stock'),
(2, 'Out of Stock'),
(3, 'Discontinued'),
(4, 'Pending'),
(5, 'Completed');

ALTER TABLE `cart`
  ADD CONSTRAINT `cart_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`);

ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_cart_id_foreign` FOREIGN KEY (`cart_id`) REFERENCES `cart` (`cart_id`),
  ADD CONSTRAINT `cart_items_shoe_variant_id_foreign` FOREIGN KEY (`shoe_variant_id`) REFERENCES `shoe_variant` (`shoe_variant_id`);

ALTER TABLE `customer_order`
  ADD CONSTRAINT `customer_order_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`),
  ADD CONSTRAINT `customer_order_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`);

ALTER TABLE `order_details`
  ADD CONSTRAINT `order_details_customer_order_id_foreign` FOREIGN KEY (`customer_order_id`) REFERENCES `customer_order` (`customer_order_id`),
  ADD CONSTRAINT `order_details_shoe_variant_id_foreign` FOREIGN KEY (`shoe_variant_id`) REFERENCES `shoe_variant` (`shoe_variant_id`);

ALTER TABLE `shoe`
  ADD CONSTRAINT `shoe_brand_id_foreign` FOREIGN KEY (`brand_id`) REFERENCES `brand` (`brand_id`),
  ADD CONSTRAINT `shoe_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `category` (`category_id`),
  ADD CONSTRAINT `shoe_gender_target_id_foreign` FOREIGN KEY (`gender_target_id`) REFERENCES `gender_target` (`gender_target_id`);

ALTER TABLE `shoe_variant`
  ADD CONSTRAINT `shoe_variant_color_id_foreign` FOREIGN KEY (`color_id`) REFERENCES `color` (`color_id`),
  ADD CONSTRAINT `shoe_variant_shoe_id_foreign` FOREIGN KEY (`shoe_id`) REFERENCES `shoe` (`shoe_id`),
  ADD CONSTRAINT `shoe_variant_size_id_foreign` FOREIGN KEY (`size_id`) REFERENCES `size` (`size_id`),
  ADD CONSTRAINT `shoe_variant_status_id_foreign` FOREIGN KEY (`status_id`) REFERENCES `status` (`status_id`);

ALTER TABLE `user`
  ADD CONSTRAINT `user_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `role` (`role_id`);
