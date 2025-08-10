-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 10, 2025 at 12:33 PM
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
-- Database: `food_delivery`
--

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'Món chính', 'Các món ăn chính', '2025-08-02 17:18:10'),
(2, 'Món khai vị', 'Các món khai vị', '2025-08-02 17:18:10'),
(3, 'Tráng miệng', 'Các món tráng miệng', '2025-08-02 17:18:10'),
(4, 'Đồ uống', 'Các loại đồ uống', '2025-08-02 17:18:10');

-- --------------------------------------------------------

--
-- Table structure for table `deliveries`
--

CREATE TABLE `deliveries` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `delivery_person_id` int(11) DEFAULT NULL,
  `pickup_time` datetime DEFAULT NULL,
  `delivery_time` datetime DEFAULT NULL,
  `current_latitude` decimal(10,8) DEFAULT NULL,
  `current_longitude` decimal(11,8) DEFAULT NULL,
  `status` enum('assigned','picked_up','in_transit','delivered') DEFAULT 'assigned',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `driver_id` int(11) DEFAULT NULL,
  `latitude` double DEFAULT NULL,
  `longitude` double DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deliveries`
--

INSERT INTO `deliveries` (`id`, `order_id`, `delivery_person_id`, `pickup_time`, `delivery_time`, `current_latitude`, `current_longitude`, `status`, `created_at`, `updated_at`, `driver_id`, `latitude`, `longitude`) VALUES
(5, 7, 4, NULL, NULL, NULL, NULL, 'assigned', '2025-08-06 08:42:12', '2025-08-06 10:29:23', NULL, NULL, NULL),
(6, 8, 4, NULL, NULL, NULL, NULL, 'assigned', '2025-08-06 10:23:08', '2025-08-06 10:23:35', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `id` int(11) NOT NULL,
  `restaurant_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `is_available` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `stock` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu_items`
--

INSERT INTO `menu_items` (`id`, `restaurant_id`, `category_id`, `name`, `description`, `price`, `image_url`, `is_available`, `created_at`, `updated_at`, `stock`) VALUES
(1, 1, 1, 'Phở bò', 'Phở bò truyền thốngg', 50000.00, 'assets/images/products/product_1754194823_4201.jpg', 1, '2025-08-02 17:18:10', '2025-08-06 10:23:08', 499),
(2, 1, 1, 'Cơm tấm', 'Cơm tấm sườn nướng', 35000.00, 'assets/images/products/product_1754195729_1276.jpg', 1, '2025-08-02 17:18:10', '2025-08-03 08:58:23', 500),
(3, 1, 2, 'Gỏi cuốn', 'Gỏi cuốn tôm thịt', 25000.00, 'assets/images/products/product_1754196031_6839.jpg', 1, '2025-08-02 17:18:10', '2025-08-06 08:42:12', 499),
(4, 2, 1, 'Pizza Margherita', 'Pizza phô mai mozzarella', 120000.00, 'assets/images/products/product_1754196253_2435.jpg', 1, '2025-08-02 17:18:10', '2025-08-06 05:29:59', 498),
(5, 2, 1, 'Pizza Pepperoni', 'Pizza xúc xích pepperoni', 140000.00, 'assets/images/products/product_1754196499_9241.jpg', 1, '2025-08-02 17:18:10', '2025-08-03 08:58:33', 500),
(6, 2, 3, 'Tiramisu', 'Bánh tiramisu Ý', 45000.00, 'assets/images/products/product_1754196594_7130.jpg', 1, '2025-08-02 17:18:10', '2025-08-03 08:58:36', 500),
(7, 2, 2, 'Spaghetti Carbonara', 'Mì Ý sốt kem trứng và thịt xông khói', 90000.00, 'assets/images/products/product_1754476136_5855.jpg', 1, '2025-08-03 10:32:34', '2025-08-10 10:13:03', 500),
(8, 2, 2, 'Salad Caesar', 'Salad Caesar tươi ngon với sốt đặc biệt', 50000.00, 'assets/images/products/salad_caesar.jpg', 1, '2025-08-03 10:32:34', '2025-08-03 10:32:34', 200),
(9, 1, 3, 'Chè ba màu', 'Chè ba màu mát lạnh', 25000.00, 'assets/images/products/product_1754475975_7004.jpg', 1, '2025-08-03 10:32:34', '2025-08-06 10:26:15', 349);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `restaurant_id` int(11) NOT NULL,
  `delivery_person_id` int(11) DEFAULT NULL,
  `order_number` varchar(20) NOT NULL,
  `status` enum('pending','confirmed','preparing','ready','picked_up','delivered','cancelled') DEFAULT 'pending',
  `total_amount` decimal(10,2) NOT NULL,
  `delivery_fee` decimal(10,2) DEFAULT 0.00,
  `delivery_address` text NOT NULL,
  `delivery_phone` varchar(20) DEFAULT NULL,
  `delivery_notes` text DEFAULT NULL,
  `payment_status` enum('pending','paid','failed') DEFAULT 'pending',
  `payment_method` enum('cash','card','momo','zalopay') DEFAULT 'cash',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `restaurant_id`, `delivery_person_id`, `order_number`, `status`, `total_amount`, `delivery_fee`, `delivery_address`, `delivery_phone`, `delivery_notes`, `payment_status`, `payment_method`, `created_at`, `updated_at`) VALUES
(7, 16, 1, 4, 'FD202508066599', 'ready', 65000.00, 15000.00, 'Hnoi', '08712313123', '', 'pending', 'cash', '2025-08-06 08:42:12', '2025-08-06 10:29:23'),
(8, 16, 1, 4, 'FD202508064339', 'preparing', 65000.00, 15000.00, 'Hnoi', '08712313123', '', 'pending', 'cash', '2025-08-06 10:23:08', '2025-08-06 10:23:35');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `menu_item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `menu_item_id`, `quantity`, `price`, `notes`) VALUES
(11, 7, 3, 1, 25000.00, ''),
(12, 7, 9, 1, 25000.00, ''),
(13, 8, 1, 1, 50000.00, '');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` enum('cash','card','momo','zalopay') NOT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `amount`, `payment_method`, `transaction_id`, `status`, `created_at`, `updated_at`) VALUES
(5, 7, 65000.00, 'cash', NULL, 'pending', '2025-08-06 08:42:12', '2025-08-06 08:42:12'),
(6, 8, 65000.00, 'cash', NULL, 'pending', '2025-08-06 10:23:08', '2025-08-06 10:23:08');

-- --------------------------------------------------------

--
-- Table structure for table `restaurants`
--

CREATE TABLE `restaurants` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `address` text NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `owner_id` int(11) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `rating` decimal(3,2) DEFAULT 0.00,
  `delivery_fee` decimal(10,2) DEFAULT 0.00,
  `min_order` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `restaurants`
--

INSERT INTO `restaurants` (`id`, `name`, `description`, `address`, `phone`, `email`, `owner_id`, `image_url`, `is_active`, `rating`, `delivery_fee`, `min_order`, `created_at`, `updated_at`) VALUES
(1, 'Nhà hàng Việt Nam', 'Chuyên các món ăn truyền thống Việt Nam', '123 Đường ABC, Quận 1, TP.HCM', '0123456789', 'vietnam@restaurant.com', 3, 'assets/images/restaurant_1754199257.jpg', 1, 0.00, 15000.00, 50000.00, '2025-08-02 17:18:10', '2025-08-03 05:34:17'),
(2, 'Pizza House', 'Pizza Ý chính gốc', '456 Đường XYZ, Quận 3, TP.HCM', '0987654321', 'pizza@restaurant.com', 3, 'assets/images/restaurant_1754199343.jpg', 1, 0.00, 20000.00, 80000.00, '2025-08-02 17:18:10', '2025-08-03 05:35:43');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('admin','user','restaurant_owner','delivery_person') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `dob` date DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `phone`, `address`, `role`, `created_at`, `updated_at`, `dob`, `avatar`) VALUES
(2, 'user1', 'user1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nguyễn Văn A', '0987654321', NULL, 'user', '2025-08-02 17:18:10', '2025-08-02 17:18:10', NULL, NULL),
(3, 'restaurant1', 'restaurant1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Chủ nhà hàng 1', '0123456788', NULL, 'restaurant_owner', '2025-08-02 17:18:10', '2025-08-02 17:18:10', NULL, NULL),
(4, 'delivery1', 'delivery1@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Người giao hàng 1', '0123456787', NULL, 'delivery_person', '2025-08-02 17:18:10', '2025-08-02 17:18:10', NULL, NULL),
(11, 'admin', 'admin@fooddelivery.com', '$2y$10$0Dtb8Qt9eHn8LSO0HnSF4OlYf3pVYL7lJ76GDnNZz4vvfBbloFRni', 'Administrator', '0123456789', NULL, 'admin', '2025-08-02 18:33:44', '2025-08-02 18:33:44', NULL, NULL),
(16, 'Hoang Khai', 'hoangkhanh05122005@gmail.com', '$2y$10$vueUjNTIhibDAVfgS86xa.QQHi1rNSy5tdlfHG5QVslcHJkL5Gee2', 'Hoang Khanh', '08712313123', 'Hnoi', 'user', '2025-08-06 08:41:33', '2025-08-06 08:41:33', NULL, NULL),
(17, 'Hoangkhaicute', 'hoanghue123@gmail.com', '$2y$10$h8EjJwjk6E4wrbPwNF6YUuR86bSuFUZvglL4diLI7YPjem0qX4/dq', 'Hoang Hue', '0878922005', 'Đội 1 - Thôn Ba Nhà - Xã Quốc Oai', 'delivery_person', '2025-08-10 10:20:16', '2025-08-10 10:20:16', NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `deliveries`
--
ALTER TABLE `deliveries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `delivery_person_id` (`delivery_person_id`);

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `restaurant_id` (`restaurant_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `restaurant_id` (`restaurant_id`),
  ADD KEY `delivery_person_id` (`delivery_person_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `menu_item_id` (`menu_item_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `restaurants`
--
ALTER TABLE `restaurants`
  ADD PRIMARY KEY (`id`),
  ADD KEY `owner_id` (`owner_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `deliveries`
--
ALTER TABLE `deliveries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `restaurants`
--
ALTER TABLE `restaurants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `deliveries`
--
ALTER TABLE `deliveries`
  ADD CONSTRAINT `deliveries_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `deliveries_ibfk_2` FOREIGN KEY (`delivery_person_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD CONSTRAINT `menu_items_ibfk_1` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `menu_items_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`restaurant_id`) REFERENCES `restaurants` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`delivery_person_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `restaurants`
--
ALTER TABLE `restaurants`
  ADD CONSTRAINT `restaurants_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
