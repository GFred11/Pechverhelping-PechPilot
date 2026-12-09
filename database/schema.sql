-- Schema van pechverhelping (zonder data)
CREATE DATABASE IF NOT EXISTS `pechverhelping`;
USE `pechverhelping`;

SET FOREIGN_KEY_CHECKS=0;

-- Tabel assistance_call
DROP TABLE IF EXISTS `assistance_call`;
CREATE TABLE `assistance_call` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fk_subscription_vehicle_id` int(11) DEFAULT NULL,
  `fk_employee_id` int(11) DEFAULT NULL,
  `status` enum('requested','assigned','en_route','on_site','completed','cancelled','accepted','solved','open') DEFAULT 'requested',
  `requested_at` datetime DEFAULT NULL,
  `accepted_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `breakdown_address` varchar(255) DEFAULT NULL,
  `latitude` decimal(9,6) DEFAULT NULL,
  `longitude` decimal(9,6) DEFAULT NULL,
  `problem_description` varchar(255) DEFAULT NULL,
  `call_no_in_year` int(11) DEFAULT NULL,
  `extra_fee_incl_vat` decimal(10,2) DEFAULT NULL COMMENT '0 or 80',
  `resolution_type` enum('repaired','towed','none') DEFAULT 'none',
  `tow_destination` varchar(255) DEFAULT NULL,
  `resolution_notes` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_subscription_vehicle_id` (`fk_subscription_vehicle_id`),
  KEY `fk_employee_id` (`fk_employee_id`),
  CONSTRAINT `assistance_call_ibfk_1` FOREIGN KEY (`fk_subscription_vehicle_id`) REFERENCES `subscription_vehicle` (`id`),
  CONSTRAINT `assistance_call_ibfk_2` FOREIGN KEY (`fk_subscription_vehicle_id`) REFERENCES `subscription_vehicle` (`id`),
  CONSTRAINT `assistance_call_ibfk_3` FOREIGN KEY (`fk_employee_id`) REFERENCES `employee` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabel categories
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabel customer
DROP TABLE IF EXISTS `customer`;
CREATE TABLE `customer` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fk_user_id` int(11) DEFAULT NULL,
  `customer_no` varchar(255) DEFAULT NULL,
  `street` varchar(255) DEFAULT NULL,
  `house_no` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `postal_code` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_user_id` (`fk_user_id`),
  CONSTRAINT `customer_ibfk_1` FOREIGN KEY (`fk_user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabel employee
DROP TABLE IF EXISTS `employee`;
CREATE TABLE `employee` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fk_user_id` int(11) DEFAULT NULL,
  `employee_no` varchar(255) DEFAULT NULL,
  `is_available` tinyint(1) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_user_id` (`fk_user_id`),
  CONSTRAINT `employee_ibfk_1` FOREIGN KEY (`fk_user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabel employee_payout
DROP TABLE IF EXISTS `employee_payout`;
CREATE TABLE `employee_payout` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fk_assistance_call_id` int(11) DEFAULT NULL,
  `fk_employee_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL COMMENT '100',
  `paid_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_assistance_call_id` (`fk_assistance_call_id`),
  KEY `fk_employee_id` (`fk_employee_id`),
  CONSTRAINT `employee_payout_ibfk_1` FOREIGN KEY (`fk_assistance_call_id`) REFERENCES `assistance_call` (`id`),
  CONSTRAINT `employee_payout_ibfk_2` FOREIGN KEY (`fk_employee_id`) REFERENCES `employee` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabel invoice
DROP TABLE IF EXISTS `invoice`;
CREATE TABLE `invoice` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_no` varchar(255) DEFAULT NULL,
  `fk_customer_id` int(11) DEFAULT NULL,
  `invoice_date` datetime DEFAULT NULL,
  `due_date` datetime DEFAULT NULL,
  `subtotal_excl_vat` decimal(10,2) DEFAULT NULL,
  `vat_amount` decimal(10,2) DEFAULT NULL,
  `total_incl_vat` decimal(10,2) DEFAULT NULL,
  `status` enum('paid','cancelled','open') DEFAULT 'open',
  PRIMARY KEY (`id`),
  KEY `fk_customer_id` (`fk_customer_id`),
  CONSTRAINT `invoice_ibfk_1` FOREIGN KEY (`fk_customer_id`) REFERENCES `customer` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabel invoice_line
DROP TABLE IF EXISTS `invoice_line`;
CREATE TABLE `invoice_line` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fk_subscription_id` int(11) DEFAULT NULL,
  `fk_invoice_id` int(11) DEFAULT NULL,
  `fk_assistance_call_id` int(11) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `unit_price_excl_vat` decimal(10,2) DEFAULT NULL,
  `vat_rate` decimal(5,2) DEFAULT NULL,
  `total_excl_vat` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_invoice_id` (`fk_invoice_id`),
  KEY `fk_subscription_id` (`fk_subscription_id`),
  KEY `fk_assistance_call_id` (`fk_assistance_call_id`),
  CONSTRAINT `invoice_line_ibfk_1` FOREIGN KEY (`fk_invoice_id`) REFERENCES `invoice` (`id`),
  CONSTRAINT `invoice_line_ibfk_2` FOREIGN KEY (`fk_subscription_id`) REFERENCES `subscription` (`id`),
  CONSTRAINT `invoice_line_ibfk_3` FOREIGN KEY (`fk_assistance_call_id`) REFERENCES `assistance_call` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabel payment
DROP TABLE IF EXISTS `payment`;
CREATE TABLE `payment` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fk_invoice_id` int(11) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `method` enum('none','card','transfer','online') DEFAULT 'none',
  `reference` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_invoice_id` (`fk_invoice_id`),
  CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`fk_invoice_id`) REFERENCES `invoice` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabel products
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(10) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabel subscription
DROP TABLE IF EXISTS `subscription`;
CREATE TABLE `subscription` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fk_customer_id` int(11) DEFAULT NULL,
  `status` enum('pending','active','expired','cancelled','inactive') DEFAULT 'inactive',
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `vat_rate` decimal(5,2) DEFAULT NULL,
  `included_calls` int(11) DEFAULT NULL,
  `cancellation_req_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_customer_id` (`fk_customer_id`),
  CONSTRAINT `subscription_ibfk_1` FOREIGN KEY (`fk_customer_id`) REFERENCES `customer` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabel subscription_vehicle
DROP TABLE IF EXISTS `subscription_vehicle`;
CREATE TABLE `subscription_vehicle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fk_vehicle_id` int(11) DEFAULT NULL,
  `fk_subscription_id` int(11) DEFAULT NULL,
  `discount_rate` decimal(5,2) DEFAULT NULL COMMENT '0 or 15',
  `annual_price_excl_vat` decimal(10,2) DEFAULT NULL COMMENT '200 or 170',
  PRIMARY KEY (`id`),
  KEY `fk_vehicle_id` (`fk_vehicle_id`),
  KEY `fk_subscription_id` (`fk_subscription_id`),
  CONSTRAINT `subscription_vehicle_ibfk_1` FOREIGN KEY (`fk_vehicle_id`) REFERENCES `vehicle` (`id`),
  CONSTRAINT `subscription_vehicle_ibfk_2` FOREIGN KEY (`fk_subscription_id`) REFERENCES `subscription` (`id`),
  CONSTRAINT `subscription_vehicle_ibfk_3` FOREIGN KEY (`fk_subscription_id`) REFERENCES `subscription` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabel users
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `role` enum('customer','employee','admin','user') DEFAULT 'user',
  `first_name` varchar(255) DEFAULT NULL,
  `last_name` varchar(255) DEFAULT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Tabel vehicle
DROP TABLE IF EXISTS `vehicle`;
CREATE TABLE `vehicle` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fk_customer_id` int(11) DEFAULT NULL,
  `licence_plate` varchar(255) DEFAULT NULL,
  `brand` varchar(255) DEFAULT NULL,
  `model` varchar(255) DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `fuel_type` enum('electricity','gasoline','diesel','LPG','CNG','none') DEFAULT 'none',
  `vehicle_type` enum('sedan','hatchback','SUV','coupe','estate car','MPV','motorcycle','quad','none') DEFAULT 'none',
  PRIMARY KEY (`id`),
  KEY `fk_customer_id` (`fk_customer_id`),
  CONSTRAINT `vehicle_ibfk_1` FOREIGN KEY (`fk_customer_id`) REFERENCES `customer` (`id`),
  CONSTRAINT `vehicle_ibfk_2` FOREIGN KEY (`fk_customer_id`) REFERENCES `customer` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

SET FOREIGN_KEY_CHECKS=1;
