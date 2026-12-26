-- ============================================================================
-- PharmacyX / Online Pharmacy Portal - Hostinger MySQL / MariaDB Import
-- ============================================================================
-- Compatible with: MySQL 8.0+ / MariaDB 10.4+ (Hostinger phpMyAdmin)
-- Encoding: utf8mb4 / utf8mb4_unicode_ci
--
-- IMPORTANT:
--   1. In Hostinger hPanel -> Databases -> MySQL Databases, create your
--      database and user first.
--   2. Select that database in phpMyAdmin, then import this file.
--      (No CREATE DATABASE / USE statement is included intentionally.)
--   3. Existing seeded accounts use legacy plaintext values solely to keep
--      existing accounts functional during migration. On first successful
--      login, the application automatically re-hashes them using bcrypt
--      (password_hash PASSWORD_DEFAULT). Immediately change or disable all
--      demo accounts after going live.
--   4. Do NOT commit or store database credentials in this file.
-- ============================================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- Table structure for table `User_info`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `User_info` (
  `user_name` varchar(100) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone_no` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `profilepic_url` varchar(255) DEFAULT NULL,
  `acc_status` enum('Active','Inactive') NOT NULL DEFAULT 'Active',
  `user_type` enum('Admin','Manager','Customer') NOT NULL DEFAULT 'Customer',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_name`),
  UNIQUE KEY `uniq_email` (`email`),
  KEY `idx_user_type_status` (`user_type`, `acc_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `Products`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `Products` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT,
  `product_name` varchar(255) NOT NULL,
  `product_description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stock_quantity` int(11) NOT NULL DEFAULT 0,
  `image_url` varchar(255) DEFAULT NULL,
  `expire_date` date DEFAULT NULL,
  PRIMARY KEY (`product_id`),
  KEY `idx_product_name` (`product_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=27;

-- --------------------------------------------------------
-- Table structure for table `Orders`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `Orders` (
  `order_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_name` varchar(100) DEFAULT NULL,
  `order_status` enum('Pending','Shipped','Delivered') NOT NULL DEFAULT 'Pending',
  `order_type` enum('Prescription','General') NOT NULL DEFAULT 'General',
  `qty` int(11) NOT NULL DEFAULT 1,
  `receiver_name` varchar(255) DEFAULT NULL,
  `street` varchar(150) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `prescription_url` varchar(255) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `Order_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `order_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_id`),
  KEY `idx_orders_user_name` (`user_name`),
  KEY `idx_orders_product_id` (`product_id`),
  KEY `idx_orders_status` (`order_status`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_name`) REFERENCES `User_info` (`user_name`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_product` FOREIGN KEY (`product_id`) REFERENCES `Products` (`product_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=21;

-- --------------------------------------------------------
-- Table structure for table `Payment`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `Payment` (
  `payment_id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `bank` varchar(100) DEFAULT NULL,
  `remark` text DEFAULT NULL,
  `payment_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `receipt_url` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`payment_id`),
  KEY `idx_payment_order_id` (`order_id`),
  CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `Orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=7;

-- --------------------------------------------------------
-- Table structure for table `Messages`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `Messages` (
  `message_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_name` varchar(100) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `message_text` text NOT NULL,
  `contact_no` varchar(20) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `Uploads_url` varchar(255) DEFAULT NULL,
  `response_text` text DEFAULT NULL,
  `message_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`message_id`),
  KEY `idx_messages_user_name` (`user_name`),
  CONSTRAINT `fk_user_name` FOREIGN KEY (`user_name`) REFERENCES `User_info` (`user_name`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=38;

-- --------------------------------------------------------
-- Table structure for table `login_attempts` (rate limiting)
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `attempt_id` int(11) NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `user_name` varchar(100) NOT NULL DEFAULT '',
  `attempted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`attempt_id`),
  KEY `idx_ip_time` (`ip_address`, `attempted_at`),
  KEY `idx_user_time` (`user_name`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `password_resets` (SMTP reset flow)
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `password_resets` (
  `reset_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_name` varchar(100) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`reset_id`),
  UNIQUE KEY `uniq_token_hash` (`token_hash`),
  KEY `idx_reset_user` (`user_name`),
  CONSTRAINT `fk_reset_user` FOREIGN KEY (`user_name`) REFERENCES `User_info` (`user_name`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Dumping data (preserving original repository records)
-- NOTE: Invalid '0000-00-00' expire_date values normalized to NULL
-- for strict MySQL 8.0 / MariaDB NO_ZERO_DATE compatibility.
-- --------------------------------------------------------

INSERT IGNORE INTO `User_info` (`user_name`, `first_name`, `last_name`, `email`, `phone_no`, `password`, `profilepic_url`, `acc_status`, `user_type`) VALUES
('admin01', 'Moditha', 'Marasingha', 'moditha2003@gmail.com', '0716899555', 'mod123', 'WhatsApp Image 2023-10-02 at 8.12.10 PM.jpeg', 'Active', 'Admin'),
('manager01', 'Hasindu', 'Sankalpa', 'sam.wilson@pharmacyx.com', '0772245566', 'managerPass02', 'propic4.jpeg', 'Active', 'Manager'),
('manager02', 'Medhani', 'Paboda', 'medhani@gmail.com', NULL, 'managerPass03', 'propic2.png', 'Active', 'Manager'),
('Nipun12', 'Nipun', 'Munasingha', 'nipun@gmail.com', NULL, '1234', NULL, 'Active', 'Customer'),
('ThimiraT', 'Thimira', 'Thathsarana', 'thimira@gmail.com', '0774545787', 'Thimira1234', NULL, 'Inactive', 'Customer'),
('user01', 'Kulanya', 'Lisaldi', 'alice.johnson@gmail.com', '1234567891', 'userPass01', 'propic5.jpeg', 'Active', 'Customer'),
('user02', 'Deshan', 'GGD', 'bob.williams@gmail.com', '0774545787', 'userPass02', 'propic1.jpg', 'Active', 'Customer');

INSERT IGNORE INTO `Products` (`product_id`, `product_name`, `product_description`, `price`, `stock_quantity`, `image_url`, `expire_date`) VALUES
(1, 'Paracetamol', 'Effective pain relief for headaches and fever. 500mg tablets.', 150.00, 100, 'Pharmacy-Isometric-Icons-2.png', NULL),
(2, 'Amoxicillin', 'Antibiotic used to treat bacterial infections. 250mg capsules.', 600.00, 50, 'Pharmacy-Isometric-Icons-3.png', NULL),
(3, 'Vitamin C Tablets', 'Boost your immune system with Vitamin C. 1000mg tablets.', 200.00, 100, 'Pharmacy-Isometric-Icons-9.png', NULL),
(4, 'Blood Pressure Monitor', 'Accurate and easy-to-use blood pressure monitor.', 2500.00, 30, 'Pharmacy-Isometric-Icons-5.png', NULL),
(5, 'Insulin Syringe', 'Disposable insulin syringes with fine needles.', 50.00, 500, 'Pharmacy-Isometric-Icons-4.png', NULL),
(26, 'Vitamin E Capsules', 'Best For Hair Growth and Skin. Low Price', 30.00, 70, 'vitamin E.webp', '2025-03-04');

INSERT IGNORE INTO `Orders` (`order_id`, `user_name`, `order_status`, `order_type`, `qty`, `receiver_name`, `street`, `city`, `postal_code`, `prescription_url`, `product_id`, `Order_total`, `order_date`) VALUES
(1, 'user01', 'Pending', 'Prescription', 2, 'Kulanya Lisaldi', '123 Galle Road', 'Colombo', '00100', 'Prescription3.png', 2, 800.00, '2024-09-17 12:42:40'),
(2, 'user01', 'Pending', 'General', 1, 'Kulanya Lisaldi', '456 Marine Drive', 'Galle', '80000', NULL, 4, 4500.00, '2024-09-17 12:42:40'),
(3, 'user01', 'Shipped', 'Prescription', 3, 'Kulanya Lisaldi', '789 Kandy Street', 'Kandy', '20000', 'Prescription2.jpeg', 5, 150.00, '2024-09-17 12:42:40'),
(4, 'user02', 'Shipped', 'General', 4, 'Deshan GGD', '25 Temple Road', 'Negombo', '11500', NULL, 1, 600.00, '2024-09-17 12:42:40'),
(5, 'user02', 'Shipped', 'Prescription', 2, 'Deshan GGD', '18 Beach Road', 'Matara', '81000', 'Prescription1.png', 3, 400.00, '2024-09-17 12:42:40'),
(15, 'user01', 'Pending', 'General', 1, 'Moditha Marasingha', 'Somi Kelum', 'Kegalle', '71220', NULL, 4, 4500.00, '2024-10-01 18:29:29');

INSERT IGNORE INTO `Payment` (`payment_id`, `order_id`, `amount`, `bank`, `remark`, `payment_date`, `receipt_url`) VALUES
(2, 2, 4500.00, NULL, NULL, '2024-09-14 03:45:00', 'receipt2.pdf'),
(3, 3, 150.00, NULL, NULL, '2024-09-13 09:15:00', 'receipt3.pdf'),
(4, 4, 600.00, NULL, NULL, '2024-09-15 05:50:00', 'receipt4.pdf'),
(5, 5, 400.00, NULL, NULL, '2024-09-14 03:00:00', 'receipt5.pdf'),
(6, 15, 4500.00, 'BOC', 'test 1234', '2024-10-01 18:29:46', 'IC-Payment-Receipt-11290_PDF.pdf');

INSERT IGNORE INTO `Messages` (`message_id`, `user_name`, `name`, `message_text`, `contact_no`, `email`, `Uploads_url`, `response_text`, `message_date`) VALUES
(1, 'user01', 'kulanya', 'I want to know the availability of Paracetamol.', '0771234567', 'kulanya.lisaldi@gmail.com', NULL, NULL, '2024-09-17 06:01:22'),
(2, 'user01', 'kulanya', 'Here is my prescription for the required medicines.', '0777654321', 'deshan.ggd@gmail.com', 'Prescription2.jpeg', NULL, '2024-09-17 06:01:22'),
(3, 'user02', 'deshan', 'Can I get a discount on my next purchase?', '0712345678', 'group3@gmail.com', NULL, 'Yes, we are currently offering a 10% discount on all items.', '2024-09-17 06:01:22'),
(4, 'user01', 'kulanya', 'I have attached my prescription for review. Please let me know the price.', '0771122334', 'johnson@gmail.com', 'prescription2.pdf', 'The total price is LKR 3,500.', '2024-09-17 06:01:22'),
(6, 'user02', 'deshan', 'Can I change my delivery address after placing an order?', '0769876543', 'sliit@gmail.com', NULL, 'Yes, you can change your address within 24 hours of placing the order.', '2024-09-17 06:01:22'),
(7, 'user02', 'deshan', 'Here is my lab report for the requested medicines.', '0753344556', 'dilshan@gmail.com', 'Prescription3.png', NULL, '2024-09-17 06:01:22'),
(8, 'user02', 'deshan', 'Do you have insulin in stock?', '0742233445', 'nipun.munasingha@gmail.com', NULL, NULL, '2024-09-17 06:01:22'),
(9, 'user02', 'deshan', 'How long does delivery take to Colombo?', '0719988776', 'reshan.perera@gmail.com', NULL, 'Deliveries to Colombo usually take 1-2 business days.', '2024-09-17 06:01:22'),
(10, 'user01', 'kulanya', 'I have attached my prescription. Pls let me know if items  available.', '0774455667', 'samarasinghe@gmail.com', 'Prescription3.png', NULL, '2024-09-17 06:01:22');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

