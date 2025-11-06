-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 03, 2025 at 07:57 AM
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
-- Database: `warehouse_system3`
--

-- --------------------------------------------------------

--
-- Table structure for table `deliveries`
--

CREATE TABLE `deliveries` (
  `id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `message_id` int(11) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `status` varchar(50) NOT NULL,
  `eta` date NOT NULL,
  `received_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `warehouse_hidden` tinyint(1) DEFAULT 0,
  `supplier_status` varchar(50) DEFAULT 'Ordered Preparing',
  `supplier_status_updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deliveries`
--

INSERT INTO `deliveries` (`id`, `supplier_id`, `item_id`, `message_id`, `quantity`, `status`, `eta`, `received_date`, `created_at`, `updated_at`, `warehouse_hidden`, `supplier_status`, `supplier_status_updated_at`) VALUES
(99, 2, 4, NULL, 5, 'received', '2025-10-17', '2025-10-19 19:39:55', '2025-10-14 15:05:04', '2025-10-19 11:39:55', 0, 'Ordered Preparing', NULL),
(100, 2, 4, NULL, 20, 'received', '2025-10-22', '2025-10-19 21:11:44', '2025-10-19 13:06:15', '2025-10-19 13:11:44', 0, 'Ordered Preparing', NULL),
(101, 2, 7, NULL, 6, 'received', '2025-10-22', '2025-10-19 21:14:04', '2025-10-19 13:09:36', '2025-10-19 13:14:04', 0, 'Ordered Preparing', NULL),
(102, 2, 4, NULL, 10, 'received', '2025-10-22', '2025-10-19 21:38:26', '2025-10-19 13:36:36', '2025-10-19 13:38:26', 0, 'Ordered Preparing', NULL),
(103, 2, 4, NULL, 5, 'received', '2025-10-23', '2025-10-21 18:36:37', '2025-10-20 00:47:29', '2025-10-21 10:36:37', 0, 'Ordered Preparing', NULL),
(104, 2, 6, NULL, 30, 'received', '2025-10-25', '2025-10-22 13:42:35', '2025-10-22 05:40:53', '2025-10-22 05:42:35', 0, 'Ordered Preparing', NULL),
(105, 2, 6, NULL, 30, 'received', '2025-10-31', '2025-10-29 01:54:21', '2025-10-27 18:05:31', '2025-10-28 17:54:21', 0, 'Ordered Preparing', NULL),
(106, 2, 6, NULL, 30, 'preparing', '2025-10-31', NULL, '2025-10-27 18:05:38', '2025-10-29 04:42:02', 0, 'Ordered Preparing', NULL),
(107, 2, 6, NULL, 10, 'preparing', '2025-11-01', NULL, '2025-10-29 05:03:55', '2025-10-29 05:04:28', 0, 'Ordered Preparing', NULL);

--
-- Triggers `deliveries`
--
DELIMITER $$
CREATE TRIGGER `after_delivery_insert` AFTER INSERT ON `deliveries` FOR EACH ROW BEGIN
    INSERT INTO order_reports (delivery_id, supplier_id, item_id, quantity, status)
    VALUES (NEW.id, NEW.supplier_id, NEW.item_id, NEW.quantity, 'ordered');
    
    -- Update monthly summary
    INSERT INTO monthly_order_summary (item_id, supplier_id, month, year, total_quantity, order_count)
    VALUES (
        NEW.item_id, 
        NEW.supplier_id, 
        MONTH(NEW.created_at), 
        YEAR(NEW.created_at), 
        NEW.quantity, 
        1
    )
    ON DUPLICATE KEY UPDATE 
        total_quantity = total_quantity + VALUES(total_quantity),
        order_count = order_count + 1;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `after_delivery_update` AFTER UPDATE ON `deliveries` FOR EACH ROW BEGIN
    IF NEW.status = 'received' AND OLD.status = 'ongoing' THEN
        UPDATE order_reports 
        SET status = 'received', received_date = NEW.received_date
        WHERE delivery_id = NEW.id;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `brand` varchar(100) NOT NULL,
  `category` varchar(50) NOT NULL,
  `sku` varchar(50) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `price` decimal(10,2) DEFAULT 0.00,
  `location` varchar(100) NOT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory`
--

INSERT INTO `inventory` (`id`, `name`, `brand`, `category`, `sku`, `quantity`, `price`, `location`, `photo`, `created_at`, `updated_at`) VALUES
(1, 'Brake Pads', 'FGGF', 'Brakes', 'BP-001', 54, 340.00, 'Aisle 3, Shelf 12', NULL, '2025-04-26 12:38:59', '2025-10-14 15:00:17'),
(2, 'Chain Kit', '', 'Transmission', 'CK-002', 39, 0.00, 'Aisle 5, Shelf 8', NULL, '2025-04-26 12:38:59', '2025-09-12 19:04:55'),
(3, 'Oil Filter', '', 'Engine', 'OF-003', 20, 800.00, 'Aisle 1, Shelf 4', NULL, '2025-04-26 12:38:59', '2025-10-22 05:43:16'),
(4, 'Piston Ring', 'Kamikazee', 'Engine', 'PR-004', 75, 300.00, 'Aisle 2, Shelf 5', NULL, '2025-04-26 12:38:59', '2025-10-21 10:36:37'),
(5, 'Front Fork', '', 'Suspension', 'FF-005', 30, 0.00, 'Aisle 6, Shelf 3', NULL, '2025-04-26 12:38:59', '2025-09-12 00:56:19'),
(6, 'Battery', 'Heavy', 'Electrical', 'BT-006', 30, 600.00, 'Aisle 4, Shelf 10', 'uploads/item_68bd88c7761f9.png', '2025-04-26 12:38:59', '2025-10-28 17:54:21'),
(7, 'Brake Disc', 'Honda', 'Brakes', 'BD-007', 0, 550.00, 'Aisle 3, Shelf 14', 'uploads/item_68b0037e2f451.jpg', '2025-04-26 12:38:59', '2025-10-28 18:06:15'),
(8, 'Sprocket', '', 'Transmission', 'SP-008', 60, 0.00, 'Aisle 5, Shelf 9', NULL, '2025-04-26 12:38:59', '2025-04-26 12:38:59'),
(10, 'Rear Shock', '', 'Suspension', 'RS-010', 0, 0.00, 'Aisle 6, Shelf 4', NULL, '2025-04-26 12:38:59', '2025-10-28 18:05:52'),
(12, 'Mask Head', '', 'Helmet', 'BT-121', 22, 0.00, 'Aisle 4, Shelf 11', NULL, '2025-04-27 08:18:57', '2025-05-05 06:06:02'),
(13, 'Full Mask', '', 'Helmet', 'CT-0011', 28, 0.00, 'Aisle 4, Shelf 11', NULL, '2025-04-30 06:51:41', '2025-09-13 19:09:12'),
(15, 'Evo', '', 'Helmet', 'BTT-05', 8, 0.00, 'Aisle 5, Shelf 8', NULL, '2025-05-20 01:39:22', '2025-10-28 18:03:53');

--
-- Triggers `inventory`
--
DELIMITER $$
CREATE TRIGGER `after_inventory_update` AFTER UPDATE ON `inventory` FOR EACH ROW BEGIN
    -- Check for low stock
    IF NEW.quantity <= 10 AND NEW.quantity > 0 AND (OLD.quantity > 10 OR OLD.quantity = 0) THEN
        INSERT INTO stock_alerts (item_id, alert_type, is_resolved)
        VALUES (NEW.id, 'low_stock', 0);
        
        -- Add notification for all managers
        INSERT INTO notification_logs (user_id, notification_type, message, is_read)
        SELECT id, 'stock', CONCAT('Low stock alert: ', NEW.name, ' (', NEW.quantity, ' remaining)'), 0
        FROM users WHERE role = 'manager';
    END IF;
    
    -- Check for out of stock
    IF NEW.quantity = 0 AND OLD.quantity > 0 THEN
        INSERT INTO stock_alerts (item_id, alert_type, is_resolved)
        VALUES (NEW.id, 'out_of_stock', 0);
        
        -- Add notification for all managers
        INSERT INTO notification_logs (user_id, notification_type, message, is_read)
        SELECT id, 'stock', CONCAT('Out of stock alert: ', NEW.name), 0
        FROM users WHERE role = 'manager';
    END IF;
    
    -- Resolve alerts if stock is replenished
    IF NEW.quantity > 10 AND OLD.quantity <= 10 THEN
        UPDATE stock_alerts 
        SET is_resolved = 1, resolved_at = NOW()
        WHERE item_id = NEW.id AND is_resolved = 0;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `after_inventory_update_report` AFTER UPDATE ON `inventory` FOR EACH ROW BEGIN
    DECLARE change_qty INT;
    DECLARE change_type VARCHAR(10);
    
    -- Calculate the change in quantity
    SET change_qty = ABS(NEW.quantity - OLD.quantity);
    
    -- Determine if it's a reduction or addition
    IF NEW.quantity < OLD.quantity THEN
        SET change_type = 'reduction';
    ELSE
        SET change_type = 'addition';
    END IF;
    
    -- Only record if there was a change in quantity
    IF OLD.quantity != NEW.quantity THEN
        -- Get the user ID from the most recent system access log
        INSERT INTO inventory_reports (item_id, previous_quantity, new_quantity, change_quantity, change_type, user_id)
        SELECT 
            NEW.id, 
            OLD.quantity, 
            NEW.quantity, 
            change_qty, 
            change_type,
            (SELECT user_id FROM system_access_logs ORDER BY access_time DESC LIMIT 1)
        ;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `inventory_categories`
--

CREATE TABLE `inventory_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory_categories`
--

INSERT INTO `inventory_categories` (`id`, `name`, `created_at`, `updated_at`) VALUES
(1, 'Engine', '2025-04-26 12:38:59', '2025-04-26 12:38:59'),
(2, 'Brakes', '2025-04-26 12:38:59', '2025-04-26 12:38:59'),
(3, 'Transmission', '2025-04-26 12:38:59', '2025-04-26 12:38:59'),
(4, 'Suspension', '2025-04-26 12:38:59', '2025-04-26 12:38:59'),
(5, 'Electrical', '2025-04-26 12:38:59', '2025-04-26 12:38:59'),
(7, 'Helmet', '2025-04-26 13:40:12', '2025-04-26 13:40:12');

-- --------------------------------------------------------

--
-- Stand-in structure for view `inventory_reduction_report`
-- (See below for the actual view)
--
CREATE TABLE `inventory_reduction_report` (
`id` int(11)
,`item_name` varchar(200)
,`sku` varchar(50)
,`category` varchar(50)
,`previous_quantity` int(11)
,`new_quantity` int(11)
,`change_quantity` int(11)
,`user` varchar(50)
,`action_type` enum('reduction','addition')
,`reason` varchar(19)
,`created_at` timestamp
);

-- --------------------------------------------------------

--
-- Table structure for table `inventory_reports`
--

CREATE TABLE `inventory_reports` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `previous_quantity` int(11) NOT NULL,
  `new_quantity` int(11) NOT NULL,
  `change_quantity` int(11) NOT NULL,
  `change_type` enum('reduction','addition') NOT NULL,
  `user_id` int(11) NOT NULL,
  `report_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory_reports`
--

INSERT INTO `inventory_reports` (`id`, `item_id`, `previous_quantity`, `new_quantity`, `change_quantity`, `change_type`, `user_id`, `report_date`) VALUES
(1, 6, 35, 28, 7, 'reduction', 4, '2025-05-05 12:01:36'),
(34, 6, 97, 127, 30, 'addition', 8, '2025-09-04 10:15:19'),
(35, 15, 0, 30, 30, 'addition', 8, '2025-09-04 10:22:03'),
(36, 6, 127, 50, 77, 'reduction', 8, '2025-09-07 13:13:36'),
(37, 6, 50, 20, 30, 'reduction', 8, '2025-09-07 13:30:25'),
(40, 5, 0, 30, 30, 'addition', 8, '2025-09-12 00:56:19'),
(41, 4, 80, 10, 70, 'reduction', 8, '2025-09-12 17:56:40'),
(42, 3, 35, 20, 15, 'reduction', 8, '2025-09-12 17:57:19'),
(43, 2, 50, 10, 40, 'reduction', 8, '2025-09-12 17:58:15'),
(44, 1, 40, 9, 31, 'reduction', 8, '2025-09-12 17:58:54'),
(45, 2, 10, 40, 30, 'addition', 8, '2025-09-12 18:01:21'),
(46, 7, 10, 8, 2, 'reduction', 8, '2025-09-12 18:43:00'),
(47, 6, 20, 15, 5, 'reduction', 8, '2025-09-12 18:43:53'),
(48, 7, 8, 0, 8, 'reduction', 8, '2025-09-12 18:54:53'),
(49, 2, 40, 39, 1, 'reduction', 8, '2025-09-12 19:04:55'),
(50, 7, 0, 30, 30, 'addition', 8, '2025-09-12 19:25:28'),
(51, 6, 15, 9, 6, 'reduction', 8, '2025-09-13 17:40:10'),
(52, 6, 9, 8, 1, 'reduction', 8, '2025-09-13 18:00:37'),
(53, 1, 9, 29, 20, 'addition', 8, '2025-09-13 18:57:13'),
(54, 1, 29, 9, 20, 'reduction', 8, '2025-09-13 18:58:47'),
(55, 13, 29, 28, 1, 'reduction', 8, '2025-09-13 19:09:12'),
(56, 7, 30, 25, 5, 'reduction', 8, '2025-09-19 12:33:51'),
(57, 7, 25, 30, 5, 'addition', 8, '2025-09-19 17:14:37'),
(58, 1, 9, 44, 35, 'addition', 8, '2025-09-19 17:21:24'),
(59, 4, 10, 35, 25, 'addition', 8, '2025-09-19 17:30:28'),
(60, 6, 8, 43, 35, 'addition', 8, '2025-09-20 12:51:09'),
(61, 7, 30, 35, 5, 'addition', 8, '2025-09-20 12:56:08'),
(62, 7, 35, 40, 5, 'addition', 8, '2025-09-20 13:00:45'),
(63, 7, 40, 45, 5, 'addition', 8, '2025-09-20 13:01:58'),
(64, 7, 45, 50, 5, 'addition', 8, '2025-09-20 13:02:00'),
(65, 7, 50, 55, 5, 'addition', 8, '2025-09-20 13:02:16'),
(66, 7, 55, 60, 5, 'addition', 8, '2025-09-20 13:02:58'),
(67, 4, 35, 41, 6, 'addition', 8, '2025-09-20 13:06:32'),
(68, 4, 41, 47, 6, 'addition', 8, '2025-09-20 13:08:59'),
(69, 4, 47, 53, 6, 'addition', 8, '2025-09-20 13:09:00'),
(70, 4, 53, 59, 6, 'addition', 8, '2025-09-20 13:09:04'),
(71, 4, 59, 65, 6, 'addition', 8, '2025-09-20 13:09:04'),
(72, 4, 65, 71, 6, 'addition', 8, '2025-09-20 13:09:28'),
(73, 4, 71, 77, 6, 'addition', 8, '2025-09-20 13:09:39'),
(74, 4, 77, 82, 5, 'addition', 8, '2025-10-09 06:45:04'),
(75, 7, 60, 65, 5, 'addition', 8, '2025-10-13 14:09:37'),
(76, 6, 43, 48, 5, 'addition', 8, '2025-10-13 14:22:19'),
(77, 6, 48, 53, 5, 'addition', 4, '2025-10-13 14:34:56'),
(78, 4, 82, 87, 5, 'addition', 8, '2025-10-13 14:35:59'),
(79, 4, 87, 92, 5, 'addition', 4, '2025-10-14 13:16:42'),
(80, 4, 92, 97, 5, 'addition', 4, '2025-10-14 13:38:58'),
(81, 7, 65, 70, 5, 'addition', 4, '2025-10-14 13:45:17'),
(82, 4, 97, 102, 5, 'addition', 4, '2025-10-14 13:56:30'),
(83, 4, 102, 107, 5, 'addition', 4, '2025-10-14 14:03:07'),
(84, 4, 107, 112, 5, 'addition', 4, '2025-10-14 14:03:42'),
(85, 4, 112, 117, 5, 'addition', 4, '2025-10-14 14:03:47'),
(86, 4, 117, 122, 5, 'addition', 8, '2025-10-14 14:03:48'),
(87, 4, 122, 127, 5, 'addition', 8, '2025-10-14 14:03:48'),
(88, 4, 127, 132, 5, 'addition', 4, '2025-10-14 14:05:20'),
(89, 4, 132, 137, 5, 'addition', 4, '2025-10-14 14:08:21'),
(90, 4, 137, 142, 5, 'addition', 8, '2025-10-14 14:08:30'),
(91, 4, 142, 147, 5, 'addition', 8, '2025-10-14 14:08:30'),
(92, 4, 147, 152, 5, 'addition', 8, '2025-10-14 14:08:36'),
(93, 4, 152, 157, 5, 'addition', 8, '2025-10-14 14:08:39'),
(94, 7, 70, 75, 5, 'addition', 4, '2025-10-14 14:13:01'),
(95, 7, 75, 80, 5, 'addition', 8, '2025-10-14 14:17:58'),
(96, 7, 80, 85, 5, 'addition', 8, '2025-10-14 14:20:36'),
(97, 7, 85, 90, 5, 'addition', 8, '2025-10-14 14:20:37'),
(98, 7, 90, 95, 5, 'addition', 4, '2025-10-14 14:22:20'),
(99, 7, 95, 100, 5, 'addition', 4, '2025-10-14 14:24:42'),
(100, 7, 100, 105, 5, 'addition', 4, '2025-10-14 14:25:08'),
(101, 7, 105, 110, 5, 'addition', 4, '2025-10-14 14:39:22'),
(102, 7, 110, 115, 5, 'addition', 8, '2025-10-14 14:39:23'),
(103, 7, 115, 119, 4, 'addition', 4, '2025-10-14 14:40:05'),
(104, 1, 44, 49, 5, 'addition', 4, '2025-10-14 14:46:59'),
(105, 4, 157, 162, 5, 'addition', 4, '2025-10-14 14:47:41'),
(106, 7, 119, 124, 5, 'addition', 8, '2025-10-14 14:47:42'),
(107, 1, 49, 54, 5, 'addition', 4, '2025-10-14 15:00:17'),
(108, 4, 162, 166, 4, 'addition', 4, '2025-10-14 15:03:18'),
(109, 7, 124, 84, 40, 'reduction', 8, '2025-10-14 15:09:21'),
(110, 4, 166, 171, 5, 'addition', 4, '2025-10-19 11:39:55'),
(111, 4, 171, 5, 166, 'reduction', 8, '2025-10-19 11:51:36'),
(112, 10, 0, 1, 1, 'addition', 8, '2025-10-19 11:51:52'),
(113, 4, 5, 10, 5, 'addition', 8, '2025-10-19 11:52:26'),
(114, 4, 10, 0, 10, 'reduction', 8, '2025-10-19 11:52:44'),
(115, 4, 0, 20, 20, 'addition', 4, '2025-10-19 13:11:38'),
(116, 4, 20, 40, 20, 'addition', 8, '2025-10-19 13:11:43'),
(117, 4, 40, 60, 20, 'addition', 8, '2025-10-19 13:11:44'),
(118, 7, 84, 90, 6, 'addition', 4, '2025-10-19 13:14:04'),
(119, 4, 60, 70, 10, 'addition', 4, '2025-10-19 13:38:26'),
(120, 3, 20, 0, 20, 'reduction', 8, '2025-10-21 06:07:02'),
(121, 6, 53, 3, 50, 'reduction', 4, '2025-10-21 10:14:08'),
(122, 4, 70, 75, 5, 'addition', 4, '2025-10-21 10:36:37'),
(123, 6, 3, 33, 30, 'addition', 4, '2025-10-22 05:42:35'),
(124, 3, 0, 20, 20, 'addition', 8, '2025-10-22 05:43:16'),
(125, 6, 33, 0, 33, 'reduction', 8, '2025-10-22 05:43:24'),
(126, 15, 30, 10, 20, 'reduction', 8, '2025-10-22 05:53:23'),
(127, 7, 90, 91, 1, 'addition', 8, '2025-10-28 03:55:39'),
(128, 7, 91, 90, 1, 'reduction', 8, '2025-10-28 03:58:39'),
(129, 6, 0, 30, 30, 'addition', 4, '2025-10-28 17:54:21'),
(130, 15, 10, 8, 2, 'reduction', 8, '2025-10-28 18:03:53'),
(131, 10, 1, 0, 1, 'reduction', 8, '2025-10-28 18:05:52'),
(132, 7, 90, 0, 90, 'reduction', 8, '2025-10-28 18:06:15');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `sender_deleted` tinyint(1) DEFAULT 0,
  `receiver_deleted` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `message`, `is_read`, `created_at`, `sender_deleted`, `receiver_deleted`) VALUES
(425, 8, 4, 'Delivery #89 accepted. Expected delivery in 3 days.', 1, '2025-10-14 14:12:20', 0, 0),
(426, 4, 8, 'Items: Brake Disc\nBrand: Honda\nSKU: BD-007\nQuantity: 5\nUnit Price: ₱350.00\nTotal Price: ₱1,750.00\nDelivery Date: 2025-10-18\nShipped: Oct 14, 2025\nETA: Oct 17, 2025', 1, '2025-10-14 14:12:30', 0, 0),
(427, 8, 4, 'Delivery #90 accepted. Expected delivery in 3 days.', 1, '2025-10-14 14:12:36', 0, 0),
(428, 8, 4, 'Delivery received. 5 Brake Disc (SKU: BD-007) added to inventory.', 1, '2025-10-14 14:13:01', 0, 0),
(429, 8, 4, 'Delivery received. 5 Brake Disc (SKU: BD-007) added to inventory.', 1, '2025-10-14 14:17:58', 0, 0),
(430, 8, 4, 'Delivery received. 5 Brake Disc (SKU: BD-007) added to inventory.', 1, '2025-10-14 14:20:36', 0, 0),
(431, 8, 4, 'Delivery received. 5 Brake Disc (SKU: BD-007) added to inventory.', 1, '2025-10-14 14:20:37', 0, 0),
(432, 8, 4, 'Delivery received. 5 Brake Disc (SKU: BD-007) added to inventory.', 1, '2025-10-14 14:22:20', 0, 0),
(433, 8, 4, 'Delivery received. 5 Brake Disc (SKU: BD-007) added to inventory.', 1, '2025-10-14 14:24:42', 0, 0),
(434, 8, 4, 'Delivery received. 5 Brake Disc (SKU: BD-007) added to inventory.', 1, '2025-10-14 14:25:08', 0, 0),
(435, 4, 8, 'Items: Brake Disc\nBrand: Honda\nSKU: BD-007\nQuantity: 5\nUnit Price: ₱350.00\nTotal Price: ₱1,750.00\nDelivery Date: 2025-10-18\nShipped: Oct 14, 2025\nETA: Oct 17, 2025', 1, '2025-10-14 14:26:03', 0, 0),
(436, 8, 4, 'Delivery #91 accepted. Expected delivery in 3 days.', 1, '2025-10-14 14:26:27', 0, 0),
(437, 4, 8, 'Items: Piston Ring\nBrand: Kamikazee\nSKU: PR-004\nQuantity: 5\nUnit Price: ₱275.00\nTotal Price: ₱1,375.00\nDelivery Date: 2025-10-18\nShipped: Oct 14, 2025\nETA: Oct 17, 2025', 1, '2025-10-14 14:29:14', 0, 0),
(438, 8, 4, 'Delivery #92 accepted. Expected delivery in 3 days.', 1, '2025-10-14 14:29:18', 0, 0),
(439, 4, 8, 'Items: Brake Pads\nBrand: FGGF\nSKU: BP-001\nQuantity: 5\nUnit Price: ₱290.00\nTotal Price: ₱1,450.00\nDelivery Date: 2025-10-17\nShipped: Oct 14, 2025\nETA: Oct 17, 2025', 1, '2025-10-14 14:36:17', 0, 0),
(440, 8, 4, 'Delivery #93 accepted. Expected delivery in 3 days.', 1, '2025-10-14 14:36:23', 0, 0),
(441, 4, 8, 'Items: Brake Disc\nBrand: Honda\nSKU: BD-007\nQuantity: 4\nUnit Price: ₱350.00\nTotal Price: ₱1,400.00\nDelivery Date: 2025-10-18\nShipped: Oct 14, 2025\nETA: Oct 17, 2025', 1, '2025-10-14 14:38:43', 0, 0),
(442, 8, 4, 'Delivery #94 accepted. Expected delivery in 3 days.', 1, '2025-10-14 14:38:48', 0, 0),
(443, 8, 4, 'Delivery received. 5 Brake Disc (SKU: BD-007) added to inventory.', 1, '2025-10-14 14:39:22', 0, 0),
(444, 8, 4, 'Delivery received. 5 Brake Disc (SKU: BD-007) added to inventory.', 1, '2025-10-14 14:39:23', 0, 0),
(445, 8, 4, 'Delivery received. 4 Brake Disc (SKU: BD-007) added to inventory.', 1, '2025-10-14 14:40:05', 0, 0),
(446, 8, 4, 'Delivery received. 5 Brake Pads (SKU: BP-001) added to inventory.', 1, '2025-10-14 14:46:59', 0, 0),
(447, 8, 4, 'Delivery received. 5 Piston Ring (SKU: PR-004) added to inventory.', 1, '2025-10-14 14:47:41', 0, 0),
(448, 8, 4, 'Delivery received. 5 Brake Disc (SKU: BD-007) added to inventory.', 1, '2025-10-14 14:47:42', 0, 0),
(449, 4, 8, 'Items: Brake Pads\nBrand: FGGF\nSKU: BP-001\nQuantity: 5\nUnit Price: ₱290.00\nTotal Price: ₱1,450.00\nDelivery Date: 2025-10-17\nShipped: Oct 14, 2025\nETA: Oct 17, 2025', 1, '2025-10-14 14:49:31', 0, 0),
(450, 8, 4, 'Delivery #95 accepted. Expected delivery in 3 days.', 1, '2025-10-14 14:49:38', 0, 0),
(451, 4, 8, 'Items: Piston Ring\nBrand: Kamikazee\nSKU: PR-004\nQuantity: 4\nUnit Price: ₱275.00\nTotal Price: ₱1,100.00\nDelivery Date: 2025-10-18\nShipped: Oct 14, 2025\nETA: Oct 17, 2025', 1, '2025-10-14 14:51:15', 0, 0),
(452, 8, 4, 'Delivery #96 accepted. Expected delivery in 3 days.', 1, '2025-10-14 14:51:23', 0, 0),
(453, 4, 8, 'Items: Brake Pads\nBrand: FGGF\nSKU: BP-001\nQuantity: 5\nUnit Price: ₱290.00\nTotal Price: ₱1,450.00\nDelivery Date: 2025-10-17\nShipped: Oct 14, 2025\nETA: Oct 17, 2025', 1, '2025-10-14 14:55:19', 0, 0),
(454, 8, 4, 'Delivery #97 accepted. Expected delivery in 3 days.', 1, '2025-10-14 14:55:24', 0, 0),
(455, 8, 4, 'Delivery received. 5 Brake Pads (SKU: BP-001) added to inventory.', 1, '2025-10-14 15:00:17', 0, 0),
(456, 4, 8, 'Items: Brake Pads\nBrand: FGGF\nSKU: BP-001\nQuantity: 5\nUnit Price: ₱290.00\nTotal Price: ₱1,450.00\nDelivery Date: 2025-10-17\nShipped: Oct 14, 2025\nETA: Oct 17, 2025', 1, '2025-10-14 15:00:39', 0, 0),
(457, 8, 4, 'Delivery #98 accepted. Expected delivery in 3 days.', 1, '2025-10-14 15:00:50', 0, 0),
(458, 8, 4, 'Delivery received. 4 Piston Ring (SKU: PR-004) added to inventory.', 1, '2025-10-14 15:03:18', 0, 0),
(459, 4, 8, 'Items: Piston Ring\nBrand: Kamikazee\nSKU: PR-004\nQuantity: 5\nUnit Price: ₱275.00\nTotal Price: ₱1,375.00\nDelivery Date: 2025-10-18\nShipped: Oct 14, 2025\nETA: Oct 17, 2025', 1, '2025-10-14 15:05:00', 0, 0),
(460, 8, 4, 'Delivery #99 accepted. Expected delivery in 3 days.', 1, '2025-10-14 15:05:04', 0, 0),
(461, 8, 4, 'Delivery received. 5 Piston Ring (SKU: PR-004) added to inventory.', 1, '2025-10-19 11:39:55', 0, 0),
(462, 4, 8, 'Items: Piston Ring\nBrand: Kamikazee\nSKU: PR-004\nQuantity: 20\nUnit Price: ₱275.00\nTotal Price: ₱5,500.00\nDelivery Date: 2025-10-23\nShipped: Oct 19, 2025\nETA: Oct 22, 2025', 1, '2025-10-19 13:05:53', 0, 0),
(463, 8, 4, 'Delivery #100 accepted. Expected delivery in 3 days.', 1, '2025-10-19 13:06:15', 0, 0),
(464, 4, 8, 'Items: Brake Disc\nBrand: Honda\nSKU: BD-007\nQuantity: 6\nUnit Price: ₱350.00\nTotal Price: ₱2,100.00\nDelivery Date: 2025-10-23\nShipped: Oct 19, 2025\nETA: Oct 22, 2025', 1, '2025-10-19 13:09:32', 0, 0),
(465, 8, 4, 'Delivery Accepted.', 1, '2025-10-19 13:09:36', 0, 0),
(466, 8, 4, 'Delivery received. 20 Piston Ring (SKU: PR-004) added to inventory.', 1, '2025-10-19 13:11:38', 0, 0),
(467, 8, 4, 'Delivery received. 20 Piston Ring (SKU: PR-004) added to inventory.', 1, '2025-10-19 13:11:43', 0, 0),
(468, 8, 4, 'Delivery received. 20 Piston Ring (SKU: PR-004) added to inventory.', 1, '2025-10-19 13:11:44', 0, 0),
(469, 8, 4, 'Delivery received. 6 Brake Disc (SKU: BD-007) added to inventory.', 1, '2025-10-19 13:14:04', 0, 0),
(470, 8, 4, 'HI', 1, '2025-10-19 13:14:45', 0, 0),
(471, 4, 8, 'hELLO', 1, '2025-10-19 13:15:00', 0, 0),
(472, 4, 8, 'Items: Piston Ring\nBrand: Kamikazee\nSKU: PR-004\nQuantity: 10\nUnit Price: ₱275.00\nTotal Price: ₱2,750.00\nDelivery Date: 2025-10-23\nShipped: Oct 19, 2025\nETA: Oct 22, 2025', 1, '2025-10-19 13:36:21', 0, 0),
(473, 8, 4, 'Delivery Accepted.', 1, '2025-10-19 13:36:36', 0, 0),
(474, 8, 4, 'Delivery received. 10 Piston Ring (SKU: PR-004) added to inventory.', 1, '2025-10-19 13:38:26', 0, 0),
(475, 4, 8, 'Items: Piston Ring\nBrand: Kamikazee\nSKU: PR-004\nQuantity: 5\nUnit Price: ₱275.00\nTotal Price: ₱1,375.00\nDelivery Date: 2025-10-24\nShipped: Oct 20, 2025\nETA: Oct 23, 2025', 1, '2025-10-20 00:47:22', 0, 0),
(476, 8, 4, 'Delivery Accepted.', 1, '2025-10-20 00:47:29', 0, 0),
(477, 8, 4, 'Hello Merq,\r\n\r\nI would like to request the following items:\r\n\r\nItem: Battery\r\nBrand: Heavy\r\nSKU: BT-006\r\nQuantity: 100\r\n\r\nPlease let me know if you can fulfill this request.\r\n\r\nThank you.', 1, '2025-10-21 10:23:52', 0, 0),
(478, 4, 8, 'I have only 50 pieces the other 50 on follow', 1, '2025-10-21 10:26:10', 0, 0),
(479, 8, 4, 'okay tol', 1, '2025-10-21 10:27:51', 0, 0),
(480, 8, 4, 'okay tol', 1, '2025-10-21 10:27:55', 0, 0),
(481, 8, 4, 'Delivery received. 5 Piston Ring (SKU: PR-004) added to inventory.', 1, '2025-10-21 10:36:37', 0, 0),
(482, 8, 4, 'Hello Merq,\r\n\r\nI would like to request the following items:\r\n\r\nItem: Battery\r\nBrand: Heavy\r\nSKU: BT-006\r\nQuantity: 30\r\n\r\nPlease let me know if you can fulfill this request.\r\n\r\nThank you.', 1, '2025-10-22 05:39:52', 0, 0),
(483, 4, 8, 'Items: Battery\nBrand: Heavy\nSKU: BT-006\nQuantity: 30\nUnit Price: ₱580.00\nTotal Price: ₱17,400.00\nDelivery Date: 2025-10-27\nShipped: Oct 22, 2025\nETA: Oct 25, 2025', 1, '2025-10-22 05:40:45', 0, 0),
(484, 8, 4, 'Hello Merq,\r\n\r\nI would like to request the following items:\r\n\r\nItem: Battery\r\nBrand: Heavy\r\nSKU: BT-006\r\nQuantity: 30\r\n\r\nPlease let me know if you can fulfill this request.\r\n\r\nThank you.', 1, '2025-10-22 05:40:48', 0, 0),
(485, 8, 4, 'Delivery Accepted.', 1, '2025-10-22 05:40:53', 0, 0),
(486, 4, 8, 'hi', 1, '2025-10-22 05:41:33', 0, 0),
(487, 8, 4, 'Delivery received. 30 Battery (SKU: BT-006) added to inventory.', 1, '2025-10-22 05:42:35', 0, 0),
(488, 4, 8, 'hi', 1, '2025-10-27 16:40:41', 0, 0),
(489, 4, 8, 'Items: Battery\nBrand: Heavy\nSKU: BT-006\nQuantity: 30\nUnit Price: ₱580.00\nTotal Price: ₱17,400.00\nDelivery Date: 2025-10-31\nShipped: Oct 27, 2025\nETA: Oct 30, 2025', 1, '2025-10-27 18:04:37', 0, 0),
(490, 4, 8, 'Items: Battery\nBrand: Heavy\nSKU: BT-006\nQuantity: 30\nUnit Price: ₱580.00\nTotal Price: ₱17,400.00\nDelivery Date: 2025-10-31\nShipped: Oct 27, 2025\nETA: Oct 30, 2025', 1, '2025-10-27 18:04:54', 0, 0),
(491, 8, 4, 'Delivery Accepted.', 1, '2025-10-27 18:05:31', 0, 0),
(492, 8, 4, 'Delivery Accepted.', 1, '2025-10-27 18:05:38', 0, 0),
(493, 4, 8, 'hi', 1, '2025-10-28 04:38:03', 0, 0),
(494, 8, 4, 'Delivery received. 30 Battery (SKU: BT-006) added to inventory.', 1, '2025-10-28 17:54:21', 0, 0),
(495, 8, 4, 'GWAPO', 1, '2025-10-28 18:08:36', 0, 0),
(496, 4, 8, 'AKO?', 1, '2025-10-28 18:08:51', 0, 0),
(497, 10, 8, 't?', 1, '2025-10-28 18:10:06', 0, 0),
(498, 8, 4, 'sdsdsd', 1, '2025-10-28 18:51:49', 0, 0),
(499, 4, 8, 'gwapo', 1, '2025-10-29 02:58:09', 0, 0),
(500, 8, 4, 'Thank you', 1, '2025-10-29 02:58:32', 0, 0),
(501, 4, 8, 'gwapo ka', 1, '2025-10-29 04:24:10', 0, 0),
(502, 8, 4, 'qpal', 1, '2025-10-29 04:30:04', 0, 0),
(503, 4, 8, 'hi', 1, '2025-10-29 04:30:28', 0, 0),
(504, 4, 8, 'Items: Battery\nBrand: Heavy\nSKU: BT-006\nQuantity: 10\nUnit Price: ₱580.00\nTotal Price: ₱5,800.00\nDelivery Date: 2025-10-31\nShipped: Oct 29, 2025\nETA: Nov 01, 2025', 1, '2025-10-29 05:03:34', 0, 0),
(505, 8, 4, 'Delivery Accepted.', 1, '2025-10-29 05:03:55', 0, 0),
(506, 8, 4, 'hi', 1, '2025-10-29 05:09:11', 0, 0),
(507, 4, 8, 'Items: Battery\nBrand: Heavy\nSKU: BT-006\nQuantity: 50\nUnit Price: ₱580.00\nTotal Price: ₱29,000.00\nDelivery Date: 2025-11-01\nShipped: Oct 29, 2025\nETA: Nov 01, 2025', 1, '2025-10-29 06:57:54', 0, 0),
(508, 8, 4, 'Delivery rejected. Reason: Sorry misunderstanding', 1, '2025-10-29 06:58:28', 0, 0),
(509, 8, 4, 'Delivery rejected. Reason: Sorry misunderstanding', 1, '2025-10-29 06:59:35', 0, 0),
(510, 8, 4, 'HI', 1, '2025-10-29 08:15:18', 0, 0),
(511, 8, 4, 'hi', 1, '2025-11-03 06:32:13', 0, 0),
(512, 4, 8, 'gwapo ko', 1, '2025-11-03 06:32:44', 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `monthly_order_summary`
--

CREATE TABLE `monthly_order_summary` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `month` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `total_quantity` int(11) NOT NULL DEFAULT 0,
  `order_count` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `monthly_order_summary`
--

INSERT INTO `monthly_order_summary` (`id`, `item_id`, `supplier_id`, `month`, `year`, `total_quantity`, `order_count`) VALUES
(1, 1, 2, 4, 2025, 63, 6),
(2, 2, 2, 4, 2025, 30, 1),
(3, 3, 2, 4, 2025, 170, 15),
(4, 5, 2, 4, 2025, 75, 4),
(5, 6, 2, 4, 2025, 25, 1),
(6, 7, 2, 4, 2025, 60, 3),
(7, 12, 2, 5, 2025, 15, 1),
(8, 13, 2, 4, 2025, 20, 1),
(20, 2, 2, 5, 2025, 250, 4),
(23, 13, 2, 5, 2025, 30, 1),
(24, 6, 2, 5, 2025, 60, 2),
(27, 15, 2, 9, 2025, 30, 1),
(28, 5, 2, 9, 2025, 30, 1),
(29, 2, 2, 9, 2025, 30, 1),
(30, 7, 2, 9, 2025, 40, 3),
(31, 1, 2, 9, 2025, 55, 2),
(34, 4, 2, 9, 2025, 31, 2),
(35, 6, 2, 9, 2025, 35, 1),
(38, 4, 2, 10, 2025, 109, 17),
(45, 7, 2, 10, 2025, 45, 9),
(47, 6, 2, 10, 2025, 110, 6),
(59, 1, 2, 10, 2025, 20, 4);

-- --------------------------------------------------------

--
-- Table structure for table `notification_logs`
--

CREATE TABLE `notification_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `notification_type` enum('message','delivery','stock','system') NOT NULL,
  `message` varchar(255) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notification_logs`
--

INSERT INTO `notification_logs` (`id`, `user_id`, `notification_type`, `message`, `is_read`, `created_at`) VALUES
(205, 4, 'message', 'New message from admin', 1, '2025-05-05 06:03:02'),
(207, 4, 'delivery', 'Delivery #47 accepted', 1, '2025-05-05 06:05:40'),
(208, 4, 'delivery', 'Delivery #47 has been received', 1, '2025-05-05 06:06:02'),
(231, 4, 'message', 'New message from admin', 1, '2025-05-07 06:24:03'),
(233, 4, 'message', 'New message from admin', 1, '2025-05-07 06:25:16'),
(234, 4, 'delivery', 'Delivery #54 accepted', 1, '2025-05-07 06:25:43'),
(236, 4, 'delivery', 'Delivery #54 has been received', 1, '2025-05-07 06:26:27'),
(237, 4, 'delivery', 'Delivery #55 accepted', 1, '2025-05-07 06:27:05'),
(238, 4, 'delivery', 'Delivery #55 has been received', 1, '2025-05-07 06:31:56'),
(257, 4, 'message', 'New message from admin', 1, '2025-05-09 10:15:09'),
(259, 4, 'message', 'New message from admin', 1, '2025-05-09 10:17:34'),
(260, 4, 'delivery', 'Delivery #56 accepted', 1, '2025-05-09 10:17:45'),
(261, 4, 'delivery', 'Delivery #56 has been received', 1, '2025-05-09 10:19:07'),
(263, 4, 'message', 'New message from admin', 1, '2025-05-14 17:17:30'),
(265, 4, 'message', 'New message from admin', 1, '2025-05-14 17:18:05'),
(267, 4, 'message', 'New message from admin', 1, '2025-05-14 17:18:52'),
(268, 4, 'delivery', 'Delivery #57 accepted', 1, '2025-05-14 17:18:57'),
(269, 4, 'delivery', 'Delivery #57 has been received', 1, '2025-05-14 17:19:06'),
(276, 4, 'message', 'New message from admin', 1, '2025-05-19 17:53:46'),
(278, 4, 'message', 'New message from admin', 1, '2025-05-19 17:54:49'),
(279, 4, 'message', 'New message from admin', 1, '2025-05-19 17:55:49'),
(280, 4, 'message', 'New message from admin', 1, '2025-05-19 17:56:26'),
(281, 4, 'delivery', 'Delivery #58 accepted', 1, '2025-05-19 17:56:40'),
(283, 4, 'delivery', 'Delivery #59 accepted', 1, '2025-05-19 17:58:25'),
(284, 4, 'delivery', 'Delivery rejected: Wrong Quantity', 1, '2025-05-19 18:01:08'),
(285, 4, 'delivery', 'Delivery #58 has been received', 1, '2025-05-19 18:01:51'),
(286, 4, 'message', 'New message from admin', 1, '2025-05-20 01:40:57'),
(288, 4, 'message', 'New message from admin', 1, '2025-05-20 02:51:35'),
(290, 4, 'message', 'New message from admin', 1, '2025-05-20 02:53:34'),
(291, 4, 'delivery', 'Delivery #60 accepted', 1, '2025-05-20 02:54:21'),
(292, 4, 'delivery', 'Delivery #60 has been received', 1, '2025-05-20 02:54:40'),
(300, 4, 'delivery', 'Delivery #59 has been received', 1, '2025-09-04 10:15:19'),
(301, 4, 'message', 'New message from supplier', 1, '2025-09-04 10:18:25'),
(302, 4, 'message', 'New message from supplier', 1, '2025-09-04 10:18:39'),
(304, 4, 'delivery', 'Delivery #61 accepted', 1, '2025-09-04 10:21:40'),
(305, 4, 'delivery', 'Delivery #61 has been received', 1, '2025-09-04 10:22:03'),
(306, 4, 'message', 'New message from Nazreen', 1, '2025-09-07 15:18:10'),
(308, 4, 'message', 'New message from Nazreen', 1, '2025-09-07 15:19:53'),
(310, 4, 'message', 'New message from Nazreen', 1, '2025-09-07 15:56:22'),
(311, 4, 'message', 'New message from Nazreen', 1, '2025-09-07 15:56:52'),
(312, 4, 'message', 'New message from Nazreen', 1, '2025-09-07 16:00:32'),
(313, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 00:54:01'),
(315, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 00:55:22'),
(316, 4, 'delivery', 'Delivery #62 accepted', 1, '2025-09-12 00:55:46'),
(317, 4, 'delivery', 'Delivery #62 has been received', 1, '2025-09-12 00:56:19'),
(324, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:33:32'),
(326, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:34:03'),
(327, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:34:34'),
(328, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:38:31'),
(329, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:38:43'),
(330, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:38:45'),
(331, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:40:44'),
(332, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:40:59'),
(334, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:41:56'),
(335, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:42:09'),
(337, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:42:30'),
(340, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:47:21'),
(341, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:47:53'),
(343, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:48:39'),
(345, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 17:49:02'),
(355, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 18:00:05'),
(357, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 18:01:04'),
(358, 4, 'delivery', 'Delivery #63 accepted', 1, '2025-09-12 18:01:15'),
(359, 4, 'delivery', 'Delivery #63 has been received', 1, '2025-09-12 18:01:21'),
(363, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 19:24:15'),
(365, 4, 'message', 'New message from Nazreen', 1, '2025-09-12 19:25:14'),
(366, 4, 'delivery', 'Delivery #64 accepted', 1, '2025-09-12 19:25:26'),
(367, 4, 'delivery', 'Delivery #64 has been received', 1, '2025-09-12 19:25:28'),
(368, 4, 'message', 'New message from Nazreen', 1, '2025-09-13 10:32:33'),
(370, 4, 'message', 'New message from Nazreen', 1, '2025-09-13 15:53:48'),
(372, 4, 'delivery', 'Delivery #65 accepted', 1, '2025-09-13 15:55:03'),
(376, 4, 'delivery', 'Delivery #65 has been received', 1, '2025-09-13 18:57:13'),
(381, 4, 'message', 'New message from Nazreen', 1, '2025-09-19 16:48:33'),
(384, 4, 'delivery', 'Delivery #66 accepted', 1, '2025-09-19 17:14:29'),
(385, 4, 'delivery', 'Delivery #66 has been received', 1, '2025-09-19 17:14:37'),
(387, 4, 'delivery', 'Delivery #67 accepted', 1, '2025-09-19 17:21:07'),
(388, 4, 'delivery', 'Delivery #67 has been received', 1, '2025-09-19 17:21:24'),
(390, 4, 'delivery', 'Delivery #68 accepted', 1, '2025-09-19 17:29:28'),
(391, 4, 'delivery', 'Delivery #68 has been received', 1, '2025-09-19 17:30:28'),
(393, 4, 'delivery', 'Delivery rejected: all done', 1, '2025-09-19 17:31:22'),
(395, 4, 'delivery', 'Delivery rejected: all done', 1, '2025-09-19 17:31:45'),
(396, 4, 'delivery', 'Delivery rejected: not accepted', 1, '2025-09-19 17:31:53'),
(397, 4, 'delivery', 'Delivery rejected: not accepted', 1, '2025-09-19 17:32:10'),
(398, 4, 'message', 'New message from Nazreen', 1, '2025-09-20 12:46:35'),
(400, 4, 'message', 'New message from Nazreen', 1, '2025-09-20 12:47:50'),
(401, 4, 'delivery', 'Delivery #69 accepted', 1, '2025-09-20 12:48:15'),
(402, 4, 'delivery', 'Delivery #69 has been received', 1, '2025-09-20 12:51:09'),
(404, 4, 'delivery', 'Delivery #70 accepted', 1, '2025-09-20 12:55:59'),
(405, 4, 'delivery', 'Delivery #70 has been received', 1, '2025-09-20 12:56:08'),
(406, 4, 'delivery', 'Delivery #70 has been received', 1, '2025-09-20 13:00:45'),
(407, 4, 'delivery', 'Delivery #70 has been received', 1, '2025-09-20 13:01:58'),
(408, 4, 'delivery', 'Delivery #70 has been received', 1, '2025-09-20 13:02:00'),
(409, 4, 'delivery', 'Delivery #70 has been received', 1, '2025-09-20 13:02:16'),
(410, 4, 'delivery', 'Delivery #70 has been received', 1, '2025-09-20 13:02:58'),
(412, 4, 'delivery', 'Delivery #71 accepted', 1, '2025-09-20 13:06:28'),
(413, 4, 'delivery', 'Delivery #71 has been received', 1, '2025-09-20 13:06:32'),
(414, 4, 'delivery', 'Delivery #71 has been received', 1, '2025-09-20 13:08:59'),
(415, 4, 'delivery', 'Delivery #71 has been received', 1, '2025-09-20 13:09:00'),
(416, 4, 'delivery', 'Delivery #71 has been received', 1, '2025-09-20 13:09:04'),
(417, 4, 'delivery', 'Delivery #71 has been received', 1, '2025-09-20 13:09:04'),
(418, 4, 'delivery', 'Delivery #71 has been received', 1, '2025-09-20 13:09:28'),
(419, 4, 'delivery', 'Delivery #71 has been received', 1, '2025-09-20 13:09:39'),
(421, 4, 'delivery', 'Delivery #72 accepted', 1, '2025-10-09 06:44:20'),
(422, 4, 'delivery', 'Delivery #72 has been received', 1, '2025-10-09 06:45:04'),
(424, 4, 'delivery', 'Delivery #73 accepted', 1, '2025-10-13 05:44:18'),
(426, 4, 'delivery', 'Delivery #74 accepted', 1, '2025-10-13 06:46:07'),
(428, 4, 'delivery', 'Delivery #75 accepted', 1, '2025-10-13 07:21:26'),
(430, 4, 'delivery', 'Delivery #76 accepted', 1, '2025-10-13 07:45:30'),
(432, 4, 'delivery', 'Delivery #77 accepted', 1, '2025-10-13 12:45:42'),
(435, 4, 'delivery', 'Delivery #78 accepted', 1, '2025-10-13 13:16:50'),
(436, 4, 'delivery', 'Delivery #79 accepted', 1, '2025-10-13 13:16:53'),
(438, 4, 'delivery', 'Delivery #80 accepted', 1, '2025-10-13 14:05:29'),
(439, 4, 'delivery', 'Delivery #80 has been received', 1, '2025-10-13 14:09:37'),
(441, 4, 'delivery', 'Delivery #81 accepted', 1, '2025-10-13 14:19:39'),
(443, 4, 'delivery', 'Delivery #82 accepted', 1, '2025-10-13 14:22:15'),
(444, 4, 'delivery', 'Delivery #82 has been received', 1, '2025-10-13 14:22:19'),
(445, 4, 'delivery', 'Delivery #82 has been received', 1, '2025-10-13 14:34:56'),
(446, 4, 'delivery', 'Delivery #78 has been received', 1, '2025-10-13 14:35:59'),
(448, 4, 'delivery', 'Delivery #83 accepted', 1, '2025-10-13 14:36:46'),
(450, 4, 'delivery', 'Delivery #84 accepted', 1, '2025-10-14 12:45:04'),
(452, 4, 'delivery', 'Delivery #85 accepted', 1, '2025-10-14 13:05:05'),
(453, 4, 'delivery', 'Delivery #85 has been received', 1, '2025-10-14 13:16:42'),
(454, 4, 'delivery', 'Delivery #84 has been received', 1, '2025-10-14 13:38:58'),
(455, 4, 'delivery', 'Delivery #83 has been received', 1, '2025-10-14 13:45:17'),
(457, 4, 'delivery', 'Delivery #86 accepted', 1, '2025-10-14 13:47:27'),
(461, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 13:56:30'),
(465, 4, 'delivery', 'Delivery #87 accepted', 1, '2025-10-14 14:02:08'),
(469, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:03:07'),
(472, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:03:42'),
(474, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:03:47'),
(475, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:03:48'),
(476, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:03:48'),
(478, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:05:20'),
(482, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:08:21'),
(483, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:08:30'),
(484, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:08:30'),
(485, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:08:36'),
(486, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:08:39'),
(489, 4, 'delivery', 'Delivery #88 accepted', 1, '2025-10-14 14:12:04'),
(490, 4, 'delivery', 'Delivery #89 accepted', 1, '2025-10-14 14:12:20'),
(492, 4, 'delivery', 'Delivery #90 accepted', 1, '2025-10-14 14:12:36'),
(494, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:13:01'),
(495, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:17:58'),
(496, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:20:36'),
(497, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:20:37'),
(499, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:22:20'),
(501, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:24:42'),
(503, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:25:08'),
(505, 4, 'delivery', 'Delivery #91 accepted', 1, '2025-10-14 14:26:27'),
(507, 4, 'delivery', 'Delivery #92 accepted', 1, '2025-10-14 14:29:18'),
(511, 4, 'delivery', 'Delivery #93 accepted', 1, '2025-10-14 14:36:23'),
(513, 4, 'delivery', 'Delivery #94 accepted', 1, '2025-10-14 14:38:48'),
(516, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:39:22'),
(517, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:39:23'),
(521, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:40:05'),
(523, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:46:59'),
(526, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:47:41'),
(527, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 14:47:42'),
(529, 4, 'delivery', 'Delivery #95 accepted', 1, '2025-10-14 14:49:38'),
(531, 4, 'delivery', 'Delivery #96 accepted', 1, '2025-10-14 14:51:23'),
(533, 4, 'delivery', 'Delivery #97 accepted', 1, '2025-10-14 14:55:24'),
(537, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 15:00:17'),
(539, 4, 'delivery', 'Delivery #98 accepted', 1, '2025-10-14 15:00:50'),
(541, 4, 'delivery', 'A delivery has been received', 1, '2025-10-14 15:03:18'),
(543, 4, 'delivery', 'Delivery #99 accepted', 1, '2025-10-14 15:05:04'),
(560, 4, 'delivery', 'A delivery has been received', 1, '2025-10-19 11:39:55'),
(565, 4, 'delivery', 'Delivery #100 accepted', 1, '2025-10-19 13:06:15'),
(567, 4, 'delivery', 'Delivery Accepted.', 1, '2025-10-19 13:09:36'),
(570, 4, 'delivery', 'A delivery has been received', 1, '2025-10-19 13:11:38'),
(571, 4, 'delivery', 'A delivery has been received', 1, '2025-10-19 13:11:43'),
(572, 4, 'delivery', 'A delivery has been received', 1, '2025-10-19 13:11:44'),
(575, 4, 'delivery', 'A delivery has been received', 1, '2025-10-19 13:14:04'),
(576, 4, 'message', 'New message from Nazreen', 1, '2025-10-19 13:14:45'),
(579, 4, 'delivery', 'Delivery Accepted.', 1, '2025-10-19 13:36:36'),
(582, 4, 'delivery', 'A delivery has been received', 1, '2025-10-19 13:38:26'),
(584, 4, 'delivery', 'Delivery Accepted.', 1, '2025-10-20 00:47:29'),
(602, 4, 'message', 'New message from Nazreen', 1, '2025-10-21 10:23:52'),
(604, 4, 'message', 'New message from Nazreen', 1, '2025-10-21 10:27:51'),
(605, 4, 'message', 'New message from Nazreen', 1, '2025-10-21 10:27:55'),
(612, 4, 'delivery', 'A delivery has been received', 1, '2025-10-21 10:36:37'),
(613, 4, 'message', 'New message from Nazreen', 1, '2025-10-22 05:39:52'),
(615, 4, 'message', 'New message from Nazreen', 1, '2025-10-22 05:40:48'),
(616, 4, 'delivery', 'Delivery Accepted.', 1, '2025-10-22 05:40:53'),
(620, 4, 'delivery', 'A delivery has been received', 1, '2025-10-22 05:42:35'),
(629, 4, 'delivery', 'Delivery Accepted.', 0, '2025-10-27 18:05:31'),
(630, 4, 'delivery', 'Delivery Accepted.', 0, '2025-10-27 18:05:38'),
(641, 8, 'delivery', 'Merq updated a delivery status to Order Placed', 1, '2025-10-28 17:48:52'),
(642, 8, 'delivery', 'Merq updated a delivery status to Out for Delivery', 1, '2025-10-28 17:48:58'),
(643, 8, 'delivery', 'Merq updated a delivery status to Preparing', 1, '2025-10-28 17:49:15'),
(644, 8, 'delivery', 'Merq updated a delivery status to Delivered', 1, '2025-10-28 17:54:09'),
(645, 4, 'delivery', 'A delivery has been received', 0, '2025-10-28 17:54:21'),
(646, 8, 'stock', 'Out of stock alert: Rear Shock', 1, '2025-10-28 18:05:52'),
(647, 8, 'stock', 'Out of stock alert: Brake Disc', 1, '2025-10-28 18:06:15'),
(648, 4, 'message', 'New message from Nazreen', 0, '2025-10-28 18:08:36'),
(649, 8, 'message', 'New message from supplier', 1, '2025-10-28 18:08:51'),
(650, 8, 'message', 'New message from Alde', 1, '2025-10-28 18:10:06'),
(651, 4, 'message', 'New message from Nazreen', 0, '2025-10-28 18:51:49'),
(652, 8, 'delivery', 'Merq updated a delivery status to Out for Delivery', 1, '2025-10-28 19:23:39'),
(653, 8, 'delivery', 'Merq updated a delivery status to Delivered', 1, '2025-10-28 19:24:09'),
(654, 8, 'delivery', 'Merq updated a delivery status to Order Placed', 1, '2025-10-28 19:24:24'),
(655, 8, 'delivery', 'Merq updated a delivery status to Order Placed', 1, '2025-10-28 19:24:48'),
(656, 8, 'message', 'New message from supplier', 1, '2025-10-29 02:58:09'),
(657, 4, 'message', 'New message from Nazreen', 0, '2025-10-29 02:58:32'),
(658, 8, 'message', 'New message from supplier', 1, '2025-10-29 04:24:10'),
(659, 4, 'message', 'New message from Nazreen', 0, '2025-10-29 04:30:04'),
(660, 8, 'message', 'New message from supplier', 1, '2025-10-29 04:30:28'),
(661, 8, 'delivery', 'Merq updated a delivery status to Preparing', 1, '2025-10-29 04:42:02'),
(662, 8, 'delivery', 'Merq updated a delivery status to Preparing', 1, '2025-10-29 04:42:26'),
(663, 8, 'delivery', 'Merq updated a delivery status to Preparing', 1, '2025-10-29 04:42:50'),
(664, 8, 'delivery', 'Merq updated a delivery status to Preparing', 1, '2025-10-29 04:45:03'),
(665, 8, 'delivery', 'Merq updated a delivery status to Preparing', 1, '2025-10-29 04:47:26'),
(666, 8, 'delivery', 'New delivery notification: 10 Battery - ₱5,800.00', 1, '2025-10-29 05:03:34'),
(667, 4, 'delivery', 'Delivery Accepted.', 0, '2025-10-29 05:03:55'),
(668, 8, 'delivery', 'Merq updated a delivery status to Preparing', 1, '2025-10-29 05:04:28'),
(669, 4, 'message', 'New message from Nazreen', 0, '2025-10-29 05:09:11'),
(670, 8, 'delivery', 'New delivery notification: 50 Battery - ₱29,000.00', 1, '2025-10-29 06:57:54'),
(671, 4, 'delivery', 'Delivery rejected: Sorry misunderstanding', 0, '2025-10-29 06:58:28'),
(672, 4, 'delivery', 'Delivery rejected: Sorry misunderstanding', 0, '2025-10-29 06:59:35'),
(673, 4, 'message', 'New message from Nazreen', 0, '2025-10-29 08:15:18'),
(674, 4, 'message', 'New message from Nazreen', 0, '2025-11-03 06:32:13'),
(675, 8, 'message', 'New message from supplier', 1, '2025-11-03 06:32:44');

-- --------------------------------------------------------

--
-- Table structure for table `order_reports`
--

CREATE TABLE `order_reports` (
  `id` int(11) NOT NULL,
  `delivery_id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `received_date` datetime DEFAULT NULL,
  `status` enum('ordered','received') NOT NULL DEFAULT 'ordered'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_reports`
--

INSERT INTO `order_reports` (`id`, `delivery_id`, `supplier_id`, `item_id`, `quantity`, `order_date`, `received_date`, `status`) VALUES
(113, 99, 2, 4, 5, '2025-10-14 15:05:04', '2025-10-19 19:39:55', 'received'),
(114, 100, 2, 4, 20, '2025-10-19 13:06:15', '2025-10-19 21:11:38', 'received'),
(115, 101, 2, 7, 6, '2025-10-19 13:09:36', '2025-10-19 21:14:04', 'received'),
(116, 102, 2, 4, 10, '2025-10-19 13:36:36', '2025-10-19 21:38:26', 'received'),
(117, 103, 2, 4, 5, '2025-10-20 00:47:29', '2025-10-21 18:36:37', 'received'),
(118, 104, 2, 6, 30, '2025-10-22 05:40:53', '2025-10-22 13:42:35', 'received'),
(119, 105, 2, 6, 30, '2025-10-27 18:05:31', NULL, 'ordered'),
(120, 106, 2, 6, 30, '2025-10-27 18:05:38', '2025-10-29 01:54:21', 'received'),
(121, 107, 2, 6, 10, '2025-10-29 05:03:55', NULL, 'ordered');

-- --------------------------------------------------------

--
-- Table structure for table `stock_alerts`
--

CREATE TABLE `stock_alerts` (
  `id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `alert_type` enum('low_stock','out_of_stock') NOT NULL,
  `is_resolved` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_alerts`
--

INSERT INTO `stock_alerts` (`id`, `item_id`, `alert_type`, `is_resolved`, `created_at`, `resolved_at`) VALUES
(1, 6, 'low_stock', 1, '2025-04-26 13:33:52', '2025-04-30 16:03:15'),
(2, 7, 'low_stock', 1, '2025-04-26 13:47:34', '2025-04-30 16:45:41'),
(3, 1, 'low_stock', 1, '2025-04-26 13:47:41', '2025-04-30 18:10:37'),
(4, 2, 'out_of_stock', 1, '2025-04-26 13:47:54', '2025-04-26 21:50:40'),
(5, 3, 'low_stock', 1, '2025-04-29 06:19:21', '2025-04-29 14:40:37'),
(6, 2, 'low_stock', 1, '2025-05-05 12:45:16', '2025-05-05 20:54:58'),
(7, 2, 'out_of_stock', 1, '2025-05-05 12:45:56', '2025-05-05 20:54:58'),
(8, 2, 'low_stock', 1, '2025-05-05 13:04:09', '2025-05-07 14:26:27'),
(9, 6, 'low_stock', 1, '2025-05-09 08:59:42', '2025-05-09 16:59:58'),
(10, 6, 'low_stock', 1, '2025-05-09 09:00:13', '2025-05-20 02:01:51'),
(11, 5, 'out_of_stock', 1, '2025-05-09 09:00:24', '2025-09-12 08:56:19'),
(12, 2, 'low_stock', 1, '2025-05-09 09:00:34', '2025-05-09 18:19:06'),
(13, 13, 'low_stock', 1, '2025-05-09 09:01:10', '2025-05-15 01:19:06'),
(14, 7, 'low_stock', 1, '2025-05-09 09:01:17', '2025-09-13 03:25:28'),
(15, 2, 'out_of_stock', 1, '2025-05-19 17:48:31', '2025-05-20 10:54:40'),
(16, 10, 'out_of_stock', 0, '2025-05-19 17:51:45', NULL),
(17, 4, 'low_stock', 1, '2025-09-12 17:56:40', '2025-09-20 01:30:28'),
(18, 2, 'low_stock', 1, '2025-09-12 17:58:15', '2025-09-13 02:01:21'),
(19, 1, 'low_stock', 1, '2025-09-12 17:58:54', '2025-09-14 02:57:13'),
(20, 7, 'out_of_stock', 1, '2025-09-12 18:54:53', '2025-09-13 03:25:28'),
(21, 6, 'low_stock', 1, '2025-09-13 17:40:10', '2025-09-20 20:51:09'),
(22, 1, 'low_stock', 1, '2025-09-13 18:58:47', '2025-09-20 01:21:24'),
(23, 4, 'low_stock', 1, '2025-10-19 11:51:36', '2025-10-19 21:11:38'),
(24, 10, 'low_stock', 0, '2025-10-19 11:51:52', NULL),
(25, 4, 'out_of_stock', 1, '2025-10-19 11:52:44', '2025-10-19 21:11:38'),
(26, 3, 'out_of_stock', 1, '2025-10-21 06:07:02', '2025-10-22 13:43:16'),
(27, 6, 'low_stock', 1, '2025-10-21 10:14:08', '2025-10-22 13:42:35'),
(28, 6, 'out_of_stock', 1, '2025-10-22 05:43:24', '2025-10-29 01:54:21'),
(29, 15, 'low_stock', 0, '2025-10-22 05:53:23', NULL),
(30, 10, 'out_of_stock', 0, '2025-10-28 18:05:52', NULL),
(31, 7, 'out_of_stock', 0, '2025-10-28 18:06:15', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `contact_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `logo` varchar(255) DEFAULT 'image/img.jpg',
  `portal_text` varchar(100) DEFAULT 'Supplier Portal'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`id`, `user_id`, `company_name`, `contact_name`, `email`, `phone`, `created_at`, `updated_at`, `logo`, `portal_text`) VALUES
(2, 4, 'Merq', 'Alde', 'autoparts@gmail.com', '0999999998', '2025-04-26 12:42:04', '2025-10-29 07:00:10', 'uploads/logos/6901bb7a37d34_1_L2F18aPXoi4omUVL1oMtRQ.jpg', 'Supplier Portal'),
(4, 10, 'Motolite', 'Charlse Alde', 'alde@gmail.com', '0999999999', '2025-10-22 03:59:08', '2025-10-22 03:59:08', 'image/img.jpg', 'Supplier Portal'),
(10, 14, 'Motorkoto', 'Efraim', 'efraimantolo.chmsu@gmail.com', '0999999999', '2025-10-28 16:23:37', '2025-10-28 16:23:37', 'image/img.jpg', 'Supplier Portal');

-- --------------------------------------------------------

--
-- Table structure for table `supplier_inventory`
--

CREATE TABLE `supplier_inventory` (
  `id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `brand` varchar(100) NOT NULL,
  `category` varchar(100) NOT NULL,
  `sku` varchar(100) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `supplier_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supplier_inventory`
--

INSERT INTO `supplier_inventory` (`id`, `item_name`, `brand`, `category`, `sku`, `quantity`, `price`, `supplier_id`, `created_at`, `updated_at`) VALUES
(9, 'Battery', 'Heavy', 'Electrical', 'BT-006', 5, 580.00, 2, '2025-09-19 16:10:18', '2025-10-29 06:57:54'),
(10, 'Brake Disc', 'Honda', 'Brakes', 'BD-007', 150, 350.00, 2, '2025-09-19 16:13:32', '2025-10-19 13:09:32'),
(11, 'Brake Pads', 'FGGF', 'Brakes', 'BP-001', 95, 290.00, 2, '2025-09-19 17:20:39', '2025-10-14 15:00:39'),
(12, 'Piston Ring', 'Kamikazee', 'Engine', 'PR-004', 60, 275.00, 2, '2025-09-19 17:28:31', '2025-10-20 00:47:22');

-- --------------------------------------------------------

--
-- Table structure for table `system_access_logs`
--

CREATE TABLE `system_access_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `activity` varchar(255) NOT NULL,
  `access_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_access_logs`
--

INSERT INTO `system_access_logs` (`id`, `user_id`, `activity`, `access_time`) VALUES
(29, 4, 'User logged out', '2025-04-27 07:02:42'),
(31, 4, 'User logged out', '2025-04-27 07:07:09'),
(33, 4, 'User logged out', '2025-04-27 07:11:26'),
(36, 4, 'Sent message to supplier ID: 2', '2025-04-27 07:13:21'),
(37, 4, 'User logged out', '2025-04-27 07:17:03'),
(39, 4, 'User logged out', '2025-04-27 07:22:29'),
(41, 4, 'User logged out', '2025-04-27 07:23:35'),
(121, 4, 'User logged out', '2025-04-30 08:12:20'),
(180, 4, 'User logged out', '2025-05-05 06:08:34'),
(222, 4, 'User logged out', '2025-05-14 06:46:54'),
(223, 4, 'User logged out', '2025-05-14 06:47:17'),
(231, 4, 'User logged out', '2025-05-14 17:24:13'),
(233, 4, 'User logged out', '2025-05-19 03:08:14'),
(234, 4, 'User logged out', '2025-05-19 03:11:54'),
(254, 4, 'User logged out', '2025-05-20 02:42:42'),
(264, 8, 'User logged out', '2025-08-28 05:38:36'),
(265, 8, 'Updated item: Battery (SKU: BT-006)', '2025-08-28 07:08:31'),
(266, 8, 'Updated item: Battery (SKU: BT-006)', '2025-08-28 07:12:18'),
(267, 8, 'Updated item: Battery (SKU: BT-006)', '2025-08-28 07:12:21'),
(268, 8, 'Updated item: Battery (SKU: BT-006)', '2025-08-28 07:12:46'),
(269, 8, 'Updated item: Battery (SKU: BT-006)', '2025-08-28 07:14:13'),
(270, 8, 'Updated item: Battery (SKU: BT-006)', '2025-08-28 07:20:47'),
(271, 8, 'Updated item: Battery (SKU: BT-006)', '2025-08-28 07:21:17'),
(272, 8, 'Updated item: Battery (SKU: BT-006)', '2025-08-28 07:21:19'),
(273, 8, 'Updated item: Brake Disc (SKU: BD-007)', '2025-08-28 07:21:34'),
(274, 8, 'Marked delivery #59 as received. 30 Battery added to inventory.', '2025-09-04 10:15:19'),
(275, 8, 'User logged out', '2025-09-04 10:16:19'),
(276, 4, 'Sent message to supplier ID: 2', '2025-09-04 10:18:25'),
(277, 4, 'Sent message to supplier ID: 2', '2025-09-04 10:18:39'),
(278, 4, 'User logged out', '2025-09-04 10:21:19'),
(279, 8, 'Accepted delivery #61 from supplier ID: 2', '2025-09-04 10:21:40'),
(280, 8, 'Marked delivery #61 as received. 30 Evo added to inventory.', '2025-09-04 10:22:03'),
(281, 8, 'User logged out', '2025-09-07 04:44:29'),
(282, 8, 'Updated item: Battery (SKU: BT-006)', '2025-09-07 13:13:36'),
(283, 8, 'Updated item: Battery (SKU: BT-006)', '2025-09-07 13:17:43'),
(284, 8, 'Updated item: Battery (SKU: BT-006)', '2025-09-07 13:22:13'),
(285, 8, 'Updated item: Battery (SKU: BT-006)', '2025-09-07 13:29:40'),
(286, 8, 'Updated item: Battery (SKU: BT-006)', '2025-09-07 13:29:43'),
(287, 8, 'Updated quantity for item ID 6 to 20', '2025-09-07 13:30:25'),
(288, 8, 'Updated quantity for item ID 6 to 9223372036854775807', '2025-09-07 13:39:24'),
(289, 8, 'Updated quantity for item ID 6 to 20', '2025-09-07 13:39:32'),
(290, 8, 'Sent message to supplier ID: 2', '2025-09-07 15:18:10'),
(291, 8, 'Sent message to supplier ID: 2', '2025-09-07 15:19:53'),
(292, 8, 'Sent message to supplier ID: 2', '2025-09-07 15:56:22'),
(293, 8, 'Sent message to supplier ID: 2', '2025-09-07 15:56:52'),
(294, 8, 'Sent message to supplier ID: 2', '2025-09-07 16:00:32'),
(295, 8, 'Sent message to supplier ID: 2', '2025-09-12 00:54:01'),
(296, 8, 'Sent message to supplier ID: 2', '2025-09-12 00:55:22'),
(297, 8, 'Accepted delivery #62 from supplier ID: 2', '2025-09-12 00:55:46'),
(298, 8, 'Marked delivery #62 as received. 30 Front Fork added to inventory.', '2025-09-12 00:56:19'),
(299, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:33:32'),
(300, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:34:03'),
(301, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:34:34'),
(302, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:38:31'),
(303, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:38:43'),
(304, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:38:45'),
(305, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:40:44'),
(306, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:40:59'),
(307, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:41:56'),
(308, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:42:09'),
(309, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:42:30'),
(310, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:47:21'),
(311, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:47:53'),
(312, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:48:39'),
(313, 8, 'Sent message to supplier ID: 2', '2025-09-12 17:49:02'),
(314, 8, 'Updated quantity for item ID 4 to 10', '2025-09-12 17:56:40'),
(315, 8, 'Updated quantity for item ID 3 to 20', '2025-09-12 17:57:19'),
(316, 8, 'Updated quantity for item ID 2 to 10', '2025-09-12 17:58:15'),
(317, 8, 'Updated quantity for item ID 1 to 9', '2025-09-12 17:58:54'),
(318, 8, 'Sent message to supplier ID: 2', '2025-09-12 18:00:05'),
(319, 8, 'Sent message to supplier ID: 2', '2025-09-12 18:01:04'),
(320, 8, 'Accepted delivery #63 from supplier ID: 2', '2025-09-12 18:01:15'),
(321, 8, 'Marked delivery #63 as received. 30 Chain Kit added to inventory.', '2025-09-12 18:01:21'),
(322, 8, 'Reduced quantity for Brake Disc by 2 (new quantity: 8)', '2025-09-12 18:43:00'),
(323, 8, 'Reduced quantity for Battery by 5 (new quantity: 15)', '2025-09-12 18:43:53'),
(324, 8, 'Marked item as sold: Brake Disc', '2025-09-12 18:54:53'),
(325, 8, 'Reduced quantity for Chain Kit by 1 (new quantity: 39)', '2025-09-12 19:04:55'),
(326, 8, 'Sent message to supplier ID: 2', '2025-09-12 19:24:15'),
(327, 8, 'Sent message to supplier ID: 2', '2025-09-12 19:25:14'),
(328, 8, 'Accepted delivery #64 from supplier ID: 2', '2025-09-12 19:25:26'),
(329, 8, 'Marked delivery #64 as received. 30 Brake Disc added to inventory.', '2025-09-12 19:25:28'),
(330, 8, 'Sent message to supplier ID: 2', '2025-09-13 10:32:33'),
(331, 8, 'Sent message to supplier ID: 2', '2025-09-13 15:53:48'),
(332, 8, 'User logged out', '2025-09-13 15:53:56'),
(333, 4, 'User logged out', '2025-09-13 15:54:54'),
(334, 8, 'Accepted delivery #65 from supplier ID: 2', '2025-09-13 15:55:03'),
(335, 8, 'Updated item: Battery (SKU: BT-006)', '2025-09-13 16:09:41'),
(336, 8, 'User logged out', '2025-09-13 16:31:06'),
(337, 8, 'Updated quantity for item ID 6 to 9', '2025-09-13 17:40:10'),
(338, 8, 'User logged out', '2025-09-13 17:46:13'),
(339, 8, 'User logged out', '2025-09-13 17:52:01'),
(340, 8, 'Updated item: Battery (SKU: BT-006)', '2025-09-13 18:00:37'),
(341, 8, 'User logged out', '2025-09-13 18:23:36'),
(342, 8, 'Marked delivery #65 as received. 20 Brake Pads added to inventory.', '2025-09-13 18:57:13'),
(343, 8, 'Updated quantity for item ID 1 to 9', '2025-09-13 18:58:47'),
(344, 8, 'Reduced quantity for Full Mask by 1 (new quantity: 28)', '2025-09-13 19:09:12'),
(345, 8, 'User logged out', '2025-09-13 19:13:20'),
(346, 8, 'User logged out', '2025-09-13 19:14:11'),
(347, 8, 'User logged out', '2025-09-15 02:57:18'),
(348, 8, 'Updated quantity for item ID 7 to 25', '2025-09-19 12:33:51'),
(349, 8, 'Updated item: Battery (SKU: BT-006)', '2025-09-19 13:40:57'),
(350, 8, 'Updated item: Brake Pads (SKU: BP-001)', '2025-09-19 14:13:48'),
(351, 4, 'Added new item to supplier inventory: Battery (SKU: BT-006)', '2025-09-19 16:10:18'),
(352, 4, 'Added new item to supplier inventory: Brake Disc (SKU: BD-007)', '2025-09-19 16:13:32'),
(353, 8, 'Sent message to supplier ID: 2', '2025-09-19 16:48:33'),
(354, 8, 'Updated item: Brake Disc (SKU: BD-007)', '2025-09-19 17:13:15'),
(355, 8, 'Accepted delivery #66 from supplier ID: 2', '2025-09-19 17:14:29'),
(356, 8, 'Marked delivery #66 as received. 5 Brake Disc added to inventory.', '2025-09-19 17:14:37'),
(357, 8, 'Updated item: Brake Pads (SKU: BP-001)', '2025-09-19 17:17:59'),
(358, 4, 'Added new item to supplier inventory: Brake Pads (SKU: BP-001)', '2025-09-19 17:20:39'),
(359, 4, 'Sent delivery notification from inventory: 35 Brake Pads (FGGF) - Inventory reduced by 35 units', '2025-09-19 17:20:58'),
(360, 8, 'Accepted delivery #67 from supplier ID: 2', '2025-09-19 17:21:07'),
(361, 8, 'Marked delivery #67 as received. 35 Brake Pads added to inventory.', '2025-09-19 17:21:24'),
(362, 8, 'Updated item: Piston Ring (SKU: PR-004)', '2025-09-19 17:28:24'),
(363, 4, 'Added new item to supplier inventory: Piston Ring (SKU: PR-004)', '2025-09-19 17:28:31'),
(364, 4, 'Sent delivery notification from inventory: 25 Piston Ring (Kamikazee) - Inventory reduced by 25 units', '2025-09-19 17:29:19'),
(365, 8, 'Updated item: Piston Ring (SKU: PR-004)', '2025-09-19 17:29:22'),
(366, 8, 'Accepted delivery #68 from supplier ID: 2', '2025-09-19 17:29:28'),
(367, 8, 'Updated item: Piston Ring (SKU: PR-004)', '2025-09-19 17:29:54'),
(368, 8, 'Marked delivery #68 as received. 25 Piston Ring added to inventory.', '2025-09-19 17:30:28'),
(369, 4, 'Sent delivery notification from inventory: 25 Piston Ring (Kamikazee) - Inventory reduced by 25 units', '2025-09-19 17:31:05'),
(370, 8, 'Rejected delivery from supplier ID: 2. Reason: all done', '2025-09-19 17:31:22'),
(371, 4, 'Sent delivery notification from inventory: 25 Piston Ring (Kamikazee) - Inventory reduced by 25 units', '2025-09-19 17:31:25'),
(372, 8, 'Rejected delivery from supplier ID: 2. Reason: all done', '2025-09-19 17:31:45'),
(373, 8, 'Rejected delivery from supplier ID: 2. Reason: not accepted', '2025-09-19 17:31:53'),
(374, 8, 'Rejected delivery from supplier ID: 2. Reason: not accepted', '2025-09-19 17:32:10'),
(375, 8, 'User logged out', '2025-09-19 17:34:30'),
(376, 4, 'User logged out', '2025-09-19 17:35:45'),
(377, 8, 'User logged out', '2025-09-20 10:09:04'),
(378, 4, 'User logged out', '2025-09-20 10:11:12'),
(379, 8, 'Deleted all received deliveries (51 items)', '2025-09-20 12:22:27'),
(380, 8, 'Sent message to supplier ID: 2', '2025-09-20 12:46:35'),
(381, 4, 'Sent delivery notification: 35 Battery (Heavy) - Inventory reduced by 35 units', '2025-09-20 12:47:25'),
(382, 8, 'Sent message to supplier ID: 2', '2025-09-20 12:47:50'),
(383, 8, 'Accepted delivery #69 from supplier ID: 2', '2025-09-20 12:48:15'),
(384, 8, 'Marked delivery #69 as received. 35 Battery added to inventory.', '2025-09-20 12:51:09'),
(385, 8, 'Deleted all received deliveries (1 items)', '2025-09-20 12:55:08'),
(386, 4, 'Sent delivery notification: 5 Brake Disc (Honda) - Inventory reduced by 5 units', '2025-09-20 12:55:47'),
(387, 8, 'Accepted delivery #70 from supplier ID: 2', '2025-09-20 12:55:59'),
(388, 8, 'Marked delivery #70 as received. 5 Brake Disc added to inventory.', '2025-09-20 12:56:08'),
(389, 8, 'Marked delivery #70 as received. 5 Brake Disc added to inventory.', '2025-09-20 13:00:45'),
(390, 8, 'Marked delivery #70 as received. 5 Brake Disc added to inventory.', '2025-09-20 13:01:58'),
(391, 8, 'Marked delivery #70 as received. 5 Brake Disc added to inventory.', '2025-09-20 13:02:00'),
(392, 8, 'Marked delivery #70 as received. 5 Brake Disc added to inventory.', '2025-09-20 13:02:16'),
(393, 8, 'Marked delivery #70 as received. 5 Brake Disc added to inventory.', '2025-09-20 13:02:58'),
(394, 8, 'Hidden all received deliveries from warehouse system (1 items) - supplier records preserved', '2025-09-20 13:03:21'),
(395, 8, 'Hidden all received deliveries from warehouse system (1 items) - supplier records preserved', '2025-09-20 13:05:43'),
(396, 4, 'Sent delivery notification: 6 Piston Ring (Kamikazee) - Inventory reduced by 6 units', '2025-09-20 13:06:17'),
(397, 8, 'Hidden all received deliveries from warehouse system (1 items) - supplier records preserved', '2025-09-20 13:06:22'),
(398, 8, 'Accepted delivery #71 from supplier ID: 2', '2025-09-20 13:06:28'),
(399, 8, 'Marked delivery #71 as received. 6 Piston Ring added to inventory.', '2025-09-20 13:06:32'),
(400, 8, 'Marked delivery #71 as received. 6 Piston Ring added to inventory.', '2025-09-20 13:08:59'),
(401, 8, 'Marked delivery #71 as received. 6 Piston Ring added to inventory.', '2025-09-20 13:09:00'),
(402, 8, 'Marked delivery #71 as received. 6 Piston Ring added to inventory.', '2025-09-20 13:09:04'),
(403, 8, 'Marked delivery #71 as received. 6 Piston Ring added to inventory.', '2025-09-20 13:09:04'),
(404, 8, 'Marked delivery #71 as received. 6 Piston Ring added to inventory.', '2025-09-20 13:09:28'),
(405, 8, 'Marked delivery #71 as received. 6 Piston Ring added to inventory.', '2025-09-20 13:09:39'),
(406, 8, 'Hidden all received deliveries from warehouse system (2 items) - supplier records preserved', '2025-09-20 13:09:43'),
(407, 8, 'Hidden all received deliveries from warehouse system (2 items) - supplier records preserved', '2025-09-20 13:10:40'),
(408, 8, 'User logged out', '2025-09-20 13:36:18'),
(409, 8, 'User logged out', '2025-09-20 13:38:45'),
(410, 4, 'User logged out', '2025-09-20 13:39:32'),
(411, 8, 'User logged out', '2025-10-09 06:43:12'),
(412, 4, 'Sent delivery notification: 5 Piston Ring (Kamikazee) - Inventory reduced by 5 units', '2025-10-09 06:44:00'),
(413, 4, 'User logged out', '2025-10-09 06:44:02'),
(414, 8, 'Accepted delivery #72 from supplier ID: 2', '2025-10-09 06:44:20'),
(415, 8, 'Marked delivery #72 as received. 5 Piston Ring added to inventory.', '2025-10-09 06:45:04'),
(416, 8, 'User logged out', '2025-10-13 05:43:31'),
(417, 4, 'Sent delivery notification: 10 Piston Ring (Kamikazee) - Inventory reduced by 10 units', '2025-10-13 05:44:05'),
(418, 8, 'Accepted delivery #73 from supplier ID: 2', '2025-10-13 05:44:18'),
(419, 8, 'User logged out', '2025-10-13 05:51:44'),
(420, 8, 'User logged out', '2025-10-13 05:52:04'),
(421, 4, 'Sent delivery notification: 5 Piston Ring (Kamikazee) - Inventory reduced by 5 units', '2025-10-13 06:45:56'),
(422, 8, 'Accepted delivery #74 from supplier ID: 2', '2025-10-13 06:46:07'),
(423, 4, 'Sent delivery notification from inventory: 5 Piston Ring (Kamikazee) - Inventory reduced by 5 units', '2025-10-13 07:21:14'),
(424, 8, 'Accepted delivery #75 from supplier ID: 2', '2025-10-13 07:21:26'),
(425, 4, 'Sent delivery notification: 5 Piston Ring (Kamikazee) - Inventory reduced by 5 units', '2025-10-13 07:45:20'),
(426, 8, 'Accepted delivery #76 from supplier ID: 2', '2025-10-13 07:45:30'),
(427, 4, 'Sent delivery notification from inventory: 5 Piston Ring (Kamikazee) - Inventory reduced by 5 units', '2025-10-13 12:45:04'),
(428, 8, 'Accepted delivery #77 from supplier ID: 2', '2025-10-13 12:45:42'),
(429, 4, 'Sent delivery notification: 5 Piston Ring (Kamikazee) - Inventory reduced by 5 units', '2025-10-13 13:13:30'),
(430, 4, 'Sent delivery notification: 5 Brake Disc (Honda) - Inventory reduced by 5 units', '2025-10-13 13:15:29'),
(431, 8, 'Accepted delivery #78 from supplier ID: 2', '2025-10-13 13:16:50'),
(432, 8, 'Accepted delivery #79 from supplier ID: 2', '2025-10-13 13:16:53'),
(433, 8, 'User logged out', '2025-10-13 13:59:00'),
(434, 4, 'Sent delivery notification: 5 Brake Disc (Honda) - Inventory reduced by 5 units', '2025-10-13 14:05:23'),
(435, 8, 'Accepted delivery #80 from supplier ID: 2', '2025-10-13 14:05:29'),
(436, 8, 'Marked delivery #80 as received. 5 Brake Disc added to inventory.', '2025-10-13 14:09:37'),
(437, 4, 'Sent delivery notification: 5 Battery (Heavy) - Inventory reduced by 5 units', '2025-10-13 14:19:32'),
(438, 8, 'Accepted delivery #81 from supplier ID: 2', '2025-10-13 14:19:39'),
(439, 4, 'Sent delivery notification: 5 Battery (Heavy) - Inventory reduced by 5 units', '2025-10-13 14:22:04'),
(440, 8, 'Accepted delivery #82 from supplier ID: 2', '2025-10-13 14:22:15'),
(441, 8, 'Marked delivery #82 as received. 5 Battery added to inventory.', '2025-10-13 14:22:19'),
(442, 4, 'User logged out', '2025-10-13 14:30:30'),
(443, 8, 'Marked delivery #82 as received. 5 Battery added to inventory.', '2025-10-13 14:34:56'),
(444, 8, 'Marked delivery #78 as received. 5 Piston Ring added to inventory.', '2025-10-13 14:35:59'),
(445, 4, 'Sent delivery notification: 5 Brake Disc (Honda) - Inventory reduced by 5 units', '2025-10-13 14:36:40'),
(446, 8, 'Accepted delivery #83 from supplier ID: 2', '2025-10-13 14:36:46'),
(447, 4, 'Sent delivery notification: 5 Piston Ring (Kamikazee) - Inventory reduced by 5 units', '2025-10-14 12:44:39'),
(448, 8, 'Accepted delivery #84 from supplier ID: 2', '2025-10-14 12:45:04'),
(449, 4, 'Supplier updated delivery #84 status to Preparing', '2025-10-14 12:53:18'),
(450, 4, 'Supplier updated delivery #84 status to Preparing', '2025-10-14 12:55:43'),
(451, 4, 'Supplier updated delivery #84 status to Received', '2025-10-14 12:55:55'),
(452, 4, 'Supplier updated delivery #83 status to Out for Delivery', '2025-10-14 12:59:18'),
(453, 4, 'Supplier updated delivery #83 status to Out for Delivery', '2025-10-14 13:00:48'),
(454, 4, 'Supplier updated delivery #83 status to Delivered', '2025-10-14 13:00:52'),
(455, 4, 'Supplier updated delivery #83 status to Preparing', '2025-10-14 13:01:13'),
(456, 4, 'Supplier updated delivery #83 status to Preparing', '2025-10-14 13:01:30'),
(457, 4, 'Supplier updated delivery #83 status to Preparing', '2025-10-14 13:04:45'),
(458, 4, 'Sent delivery notification: 5 Piston Ring (Kamikazee) - Inventory reduced by 5 units', '2025-10-14 13:05:00'),
(459, 8, 'Accepted delivery #85 from supplier ID: 2', '2025-10-14 13:05:05'),
(460, 8, 'User logged out', '2025-10-14 13:08:20'),
(461, 4, 'Supplier updated delivery #85 status to Delivered', '2025-10-14 13:09:19'),
(462, 4, 'Supplier updated delivery #85 status to Order Placed', '2025-10-14 13:09:49'),
(463, 4, 'Supplier updated delivery #85 status to Preparing', '2025-10-14 13:11:45'),
(464, 4, 'Supplier updated delivery #85 status to Delivered', '2025-10-14 13:12:01'),
(465, 8, 'Marked delivery #85 as received. 5 Piston Ring added to inventory.', '2025-10-14 13:16:42'),
(466, 4, 'Supplier updated delivery #84 status to Order Placed', '2025-10-14 13:21:58'),
(467, 4, 'Supplier updated delivery #71 status to Delivered', '2025-10-14 13:22:11'),
(468, 4, 'Supplier updated delivery #84 status to Order Placed', '2025-10-14 13:24:20'),
(469, 4, 'Supplier updated delivery #84 status to Delivered', '2025-10-14 13:24:23'),
(470, 8, 'User logged out', '2025-10-14 13:26:06'),
(471, 4, 'Supplier updated delivery #83 status to Preparing', '2025-10-14 13:27:07'),
(472, 4, 'Supplier updated delivery #83 status to Out for Delivery', '2025-10-14 13:27:11'),
(473, 4, 'Supplier updated delivery #82 status to Order Placed', '2025-10-14 13:37:08'),
(474, 4, 'Supplier updated delivery #80 status to Order Placed', '2025-10-14 13:37:12'),
(475, 4, 'Supplier updated delivery #79 status to Order Placed', '2025-10-14 13:37:14'),
(476, 4, 'Supplier updated delivery #78 status to Order Placed', '2025-10-14 13:37:15'),
(477, 8, 'Marked delivery #84 as received. 5 Piston Ring added to inventory.', '2025-10-14 13:38:58'),
(478, 4, 'Supplier updated delivery #83 status to Delivered', '2025-10-14 13:45:08'),
(479, 8, 'Marked delivery #83 as received. 5 Brake Disc added to inventory.', '2025-10-14 13:45:17'),
(480, 4, 'Sent delivery notification: 5 Piston Ring (Kamikazee) - Inventory reduced by 5 units', '2025-10-14 13:47:08'),
(481, 8, 'Accepted delivery #86 from supplier ID: 2', '2025-10-14 13:47:27'),
(482, 4, 'Supplier updated delivery #86 status to Preparing', '2025-10-14 13:47:54'),
(483, 4, 'Supplier updated delivery #86 status to Out for Delivery', '2025-10-14 13:48:04'),
(484, 4, 'Supplier updated delivery #86 status to Delivered', '2025-10-14 13:48:16'),
(485, 4, 'Supplier updated delivery #86 status to Preparing', '2025-10-14 13:48:28'),
(486, 4, 'Supplier updated delivery #86 status to Delivered', '2025-10-14 13:48:31'),
(487, 4, 'Supplier updated delivery #86 status to Order Placed', '2025-10-14 13:48:34'),
(488, 4, 'Supplier updated delivery #86 status to Preparing', '2025-10-14 13:51:10'),
(489, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-14 13:53:51'),
(490, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 13:54:12'),
(491, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-14 13:56:30'),
(492, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:01:05'),
(493, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:01:30'),
(494, 4, 'Sent delivery notification: 5 Piston Ring (Kamikazee) - Inventory reduced by 5 units', '2025-10-14 14:01:48'),
(495, 8, 'Accepted delivery #87 from supplier ID: 2', '2025-10-14 14:02:08'),
(496, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:02:46'),
(497, 4, 'Supplier updated a delivery status to Preparing', '2025-10-14 14:03:00'),
(498, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:03:02'),
(499, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-14 14:03:07'),
(500, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:03:11'),
(501, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:03:37'),
(502, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-14 14:03:42'),
(503, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:03:45'),
(504, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-14 14:03:47'),
(505, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-14 14:03:48'),
(506, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-14 14:03:48'),
(507, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:04:03'),
(508, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-14 14:05:20'),
(509, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:05:26'),
(510, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:06:07'),
(511, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:08:15'),
(512, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-14 14:08:21'),
(513, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-14 14:08:30'),
(514, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-14 14:08:30'),
(515, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-14 14:08:36'),
(516, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-14 14:08:39'),
(517, 4, 'Sent delivery notification: 5 Brake Disc (Honda) - Inventory reduced by 5 units', '2025-10-14 14:11:28'),
(518, 4, 'Sent delivery notification: 5 Brake Disc (Honda) - Inventory reduced by 5 units', '2025-10-14 14:11:44'),
(519, 8, 'Accepted delivery #88 from supplier ID: 2', '2025-10-14 14:12:04'),
(520, 8, 'Accepted delivery #89 from supplier ID: 2', '2025-10-14 14:12:20'),
(521, 4, 'Sent delivery notification: 5 Brake Disc (Honda) - Inventory reduced by 5 units', '2025-10-14 14:12:30'),
(522, 8, 'Accepted delivery #90 from supplier ID: 2', '2025-10-14 14:12:36'),
(523, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:12:57'),
(524, 8, 'Marked a delivery as received. 5 Brake Disc added to inventory.', '2025-10-14 14:13:01'),
(525, 8, 'Marked a delivery as received. 5 Brake Disc added to inventory.', '2025-10-14 14:17:58'),
(526, 8, 'Marked a delivery as received. 5 Brake Disc added to inventory.', '2025-10-14 14:20:36'),
(527, 8, 'Marked a delivery as received. 5 Brake Disc added to inventory.', '2025-10-14 14:20:37'),
(528, 4, 'Supplier updated a delivery status to Preparing', '2025-10-14 14:22:17'),
(529, 8, 'Marked a delivery as received. 5 Brake Disc added to inventory.', '2025-10-14 14:22:20'),
(530, 4, 'Supplier updated a delivery status to Preparing', '2025-10-14 14:24:11'),
(531, 8, 'Marked a delivery as received. 5 Brake Disc added to inventory.', '2025-10-14 14:24:42'),
(532, 4, 'Supplier updated a delivery status to Preparing', '2025-10-14 14:25:07'),
(533, 8, 'Marked a delivery as received. 5 Brake Disc added to inventory.', '2025-10-14 14:25:08'),
(534, 4, 'Sent delivery notification: 5 Brake Disc (Honda) - Inventory reduced by 5 units', '2025-10-14 14:26:03'),
(535, 8, 'Accepted delivery #91 from supplier ID: 2', '2025-10-14 14:26:27'),
(536, 4, 'Sent delivery notification: 5 Piston Ring (Kamikazee) - Inventory reduced by 5 units', '2025-10-14 14:29:14'),
(537, 8, 'Accepted delivery #92 from supplier ID: 2', '2025-10-14 14:29:18'),
(538, 4, 'Supplier updated a delivery status to Order Placed', '2025-10-14 14:29:33'),
(539, 4, 'Supplier updated a delivery status to Order Placed', '2025-10-14 14:29:36'),
(540, 4, 'Sent delivery notification: 5 Brake Pads (FGGF) - Inventory reduced by 5 units', '2025-10-14 14:36:17'),
(541, 8, 'Accepted delivery #93 from supplier ID: 2', '2025-10-14 14:36:23'),
(542, 4, 'Sent delivery notification: 4 Brake Disc (Honda) - Inventory reduced by 4 units', '2025-10-14 14:38:43'),
(543, 8, 'Accepted delivery #94 from supplier ID: 2', '2025-10-14 14:38:48'),
(544, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:39:06'),
(545, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:39:09'),
(546, 8, 'Marked a delivery as received. 5 Brake Disc added to inventory.', '2025-10-14 14:39:22'),
(547, 8, 'Marked a delivery as received. 5 Brake Disc added to inventory.', '2025-10-14 14:39:23'),
(548, 4, 'Supplier updated a delivery status to Preparing', '2025-10-14 14:39:39'),
(549, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-14 14:39:50'),
(550, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:40:01'),
(551, 8, 'Marked a delivery as received. 4 Brake Disc added to inventory.', '2025-10-14 14:40:05'),
(552, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:46:54'),
(553, 8, 'Marked a delivery as received. 5 Brake Pads added to inventory.', '2025-10-14 14:46:59'),
(554, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:47:24'),
(555, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 14:47:26'),
(556, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-14 14:47:41'),
(557, 8, 'Marked a delivery as received. 5 Brake Disc added to inventory.', '2025-10-14 14:47:42'),
(558, 4, 'Sent delivery notification: 5 Brake Pads (FGGF) - Inventory reduced by 5 units', '2025-10-14 14:49:31'),
(559, 8, 'Accepted delivery #95 from supplier ID: 2', '2025-10-14 14:49:38'),
(560, 4, 'Sent delivery notification: 4 Piston Ring (Kamikazee) - Inventory reduced by 4 units', '2025-10-14 14:51:15'),
(561, 8, 'Accepted delivery #96 from supplier ID: 2', '2025-10-14 14:51:23'),
(562, 4, 'Sent delivery notification: 5 Brake Pads (FGGF) - Inventory reduced by 5 units', '2025-10-14 14:55:19'),
(563, 8, 'Accepted delivery #97 from supplier ID: 2', '2025-10-14 14:55:24'),
(564, 4, 'Supplier updated a delivery status to Order Placed', '2025-10-14 14:56:09'),
(565, 4, 'Supplier updated a delivery status to Preparing', '2025-10-14 14:56:25'),
(566, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 15:00:13'),
(567, 8, 'Marked a delivery as received. 5 Brake Pads added to inventory.', '2025-10-14 15:00:17'),
(568, 4, 'Sent delivery notification: 5 Brake Pads (FGGF) - Inventory reduced by 5 units', '2025-10-14 15:00:39'),
(569, 8, 'Accepted delivery #98 from supplier ID: 2', '2025-10-14 15:00:50'),
(570, 4, 'Supplier updated a delivery status to Delivered', '2025-10-14 15:03:11'),
(571, 8, 'Marked a delivery as received. 4 Piston Ring added to inventory.', '2025-10-14 15:03:18'),
(572, 4, 'Sent delivery notification: 5 Piston Ring (Kamikazee) - Inventory reduced by 5 units', '2025-10-14 15:05:00'),
(573, 8, 'Accepted delivery #99 from supplier ID: 2', '2025-10-14 15:05:04'),
(574, 8, 'User logged out', '2025-10-14 15:07:22'),
(575, 8, 'Reduced quantity for Brake Disc by 40 (new quantity: 84)', '2025-10-14 15:09:21'),
(576, 4, 'Supplier updated a delivery status to Preparing', '2025-10-19 09:32:46'),
(577, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-19 09:34:13'),
(578, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-19 09:41:53'),
(579, 4, 'Supplier updated a delivery status to Order Placed', '2025-10-19 09:41:59'),
(580, 4, 'Supplier updated a delivery status to Order Placed', '2025-10-19 09:45:15'),
(581, 4, 'Supplier updated a delivery status to Preparing', '2025-10-19 09:45:29'),
(582, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-19 09:54:41'),
(583, 4, 'Supplier updated a delivery status to Order Placed', '2025-10-19 09:56:15'),
(584, 4, 'Supplier updated a delivery status to Order Placed', '2025-10-19 09:59:27'),
(585, 4, 'Supplier updated a delivery status to Preparing', '2025-10-19 09:59:58'),
(586, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-19 10:03:14'),
(587, 4, 'Supplier updated a delivery status to Delivered', '2025-10-19 10:04:20'),
(588, 4, 'Supplier updated a delivery status to Order Placed', '2025-10-19 10:04:44'),
(589, 4, 'Supplier updated a delivery status to Preparing', '2025-10-19 11:35:50'),
(590, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-19 11:39:11'),
(591, 4, 'Supplier updated a delivery status to Delivered', '2025-10-19 11:39:42'),
(592, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-19 11:39:55'),
(593, 8, 'Updated item: Piston Ring (SKU: PR-004)', '2025-10-19 11:51:36'),
(594, 8, 'Updated quantity for item ID 10 to 1', '2025-10-19 11:51:52'),
(595, 8, 'Updated quantity for item ID 4 to 10', '2025-10-19 11:52:26'),
(596, 8, 'Updated quantity for item ID 4 to 10', '2025-10-19 11:52:35'),
(597, 8, 'Updated quantity for item ID 4 to 0', '2025-10-19 11:52:44'),
(598, 8, 'Updated quantity for item ID 6 to 53', '2025-10-19 11:53:12'),
(599, 4, 'Sent delivery notification: 20 Piston Ring (Kamikazee) - Inventory reduced by 20 units', '2025-10-19 13:05:53'),
(600, 8, 'Accepted delivery #100 from supplier ID: 2', '2025-10-19 13:06:15'),
(601, 4, 'Sent delivery notification: 6 Brake Disc (Honda) - Inventory reduced by 6 units', '2025-10-19 13:09:32'),
(602, 8, 'Accepted delivery #101 from supplier ID: 2', '2025-10-19 13:09:36'),
(603, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-19 13:11:07'),
(604, 4, 'Supplier updated a delivery status to Delivered', '2025-10-19 13:11:33'),
(605, 8, 'Marked a delivery as received. 20 Piston Ring added to inventory.', '2025-10-19 13:11:38'),
(606, 8, 'Marked a delivery as received. 20 Piston Ring added to inventory.', '2025-10-19 13:11:43'),
(607, 8, 'Marked a delivery as received. 20 Piston Ring added to inventory.', '2025-10-19 13:11:44'),
(608, 4, 'Supplier updated a delivery status to Delivered', '2025-10-19 13:13:36'),
(609, 4, 'Supplier updated a delivery status to Delivered', '2025-10-19 13:13:39'),
(610, 8, 'Marked a delivery as received. 6 Brake Disc added to inventory.', '2025-10-19 13:14:04'),
(611, 8, 'Sent message to supplier ID: 2', '2025-10-19 13:14:45'),
(612, 4, 'User logged out', '2025-10-19 13:32:21'),
(613, 8, 'User logged out', '2025-10-19 13:32:41'),
(614, 4, 'Sent delivery notification: 10 Piston Ring (Kamikazee) - Inventory reduced by 10 units', '2025-10-19 13:36:21'),
(615, 8, 'Accepted delivery #102 from supplier ID: 2', '2025-10-19 13:36:36'),
(616, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-19 13:37:10'),
(617, 4, 'Supplier updated a delivery status to Delivered', '2025-10-19 13:38:09'),
(618, 8, 'Marked a delivery as received. 10 Piston Ring added to inventory.', '2025-10-19 13:38:26'),
(619, 4, 'User logged out', '2025-10-19 13:40:58'),
(620, 4, 'Sent delivery notification: 5 Piston Ring (Kamikazee) - Inventory reduced by 5 units', '2025-10-20 00:47:22'),
(621, 8, 'Accepted delivery #103 from supplier ID: 2', '2025-10-20 00:47:29'),
(622, 4, 'Supplier updated a delivery status to Preparing', '2025-10-20 00:47:51'),
(623, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-20 00:48:52'),
(624, 8, 'User logged out', '2025-10-20 00:50:48'),
(625, 4, 'User logged out', '2025-10-20 00:51:00'),
(626, 4, 'User logged out', '2025-10-20 02:31:22'),
(627, 8, 'User logged out', '2025-10-20 03:08:06'),
(628, 8, 'User logged out', '2025-10-20 04:46:40'),
(629, 8, 'User logged out', '2025-10-20 06:29:31'),
(631, 4, 'User logged out', '2025-10-20 07:02:10'),
(632, 8, 'User logged out', '2025-10-20 07:03:09'),
(633, 4, 'User logged out', '2025-10-20 11:59:44'),
(634, 8, 'User logged out', '2025-10-20 13:58:25'),
(635, 8, 'User logged out', '2025-10-20 14:44:52'),
(636, 8, 'User logged out', '2025-10-20 14:58:01'),
(637, 8, 'User logged out', '2025-10-21 00:49:23'),
(638, 8, 'User logged out', '2025-10-21 01:06:19'),
(639, 4, 'Supplier updated a delivery status to Preparing', '2025-10-21 01:08:08'),
(640, 4, 'User logged out', '2025-10-21 01:08:13'),
(641, 8, 'User logged out', '2025-10-21 05:48:12'),
(642, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-21 05:49:48'),
(643, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-21 05:55:53'),
(644, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-21 05:56:07'),
(645, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-21 05:59:03'),
(646, 8, 'Updated item: Oil Filter (SKU: OF-003)', '2025-10-21 06:06:25'),
(647, 8, 'Updated item: Oil Filter (SKU: OF-003)', '2025-10-21 06:06:37'),
(648, 8, 'Reduced quantity for Oil Filter by 20 (new quantity: 0)', '2025-10-21 06:07:02'),
(649, 4, 'User logged out', '2025-10-21 08:06:04'),
(650, 4, 'User logged out', '2025-10-21 09:54:07'),
(651, 8, 'Reduced quantity for Battery by 50 (new quantity: 3)', '2025-10-21 10:14:08'),
(652, 8, 'Sent message to supplier ID: 2', '2025-10-21 10:23:52'),
(653, 8, 'Sent message to supplier ID: 2', '2025-10-21 10:27:51'),
(654, 8, 'Sent message to supplier ID: 2', '2025-10-21 10:27:55'),
(655, 4, 'Supplier updated a delivery status to Order Placed', '2025-10-21 10:31:17'),
(656, 4, 'Supplier updated a delivery status to Preparing', '2025-10-21 10:31:46'),
(657, 4, 'Supplier updated a delivery status to Delivered', '2025-10-21 10:35:53'),
(658, 8, 'Marked a delivery as received. 5 Piston Ring added to inventory.', '2025-10-21 10:36:37'),
(659, 10, 'User logged out', '2025-10-22 05:39:12'),
(660, 8, 'Sent message to supplier ID: 2', '2025-10-22 05:39:52'),
(661, 4, 'Sent delivery notification from inventory: 30 Battery (Heavy) - Inventory reduced by 30 units', '2025-10-22 05:40:45'),
(662, 8, 'Sent message to supplier ID: 2', '2025-10-22 05:40:48'),
(663, 8, 'Accepted delivery #104 from supplier ID: 2', '2025-10-22 05:40:53'),
(664, 4, 'Supplier updated a delivery status to Delivered', '2025-10-22 05:42:25'),
(665, 8, 'Marked a delivery as received. 30 Battery added to inventory.', '2025-10-22 05:42:35'),
(666, 8, 'Updated quantity for item ID 3 to 20', '2025-10-22 05:43:16'),
(667, 8, 'Updated quantity for item ID 6 to 0', '2025-10-22 05:43:24'),
(668, 8, 'Updated quantity for item ID 15 to 10', '2025-10-22 05:53:23'),
(669, 8, 'User logged out', '2025-10-22 06:24:54'),
(670, 4, 'User logged out', '2025-10-22 06:27:25'),
(671, 4, 'User logged out', '2025-10-22 06:33:07'),
(672, 8, 'User logged out', '2025-10-27 16:16:41'),
(673, 4, 'User logged out', '2025-10-27 16:23:50'),
(674, 8, 'Manager logged out', '2025-10-27 16:43:40'),
(675, 4, 'Supplier logged out', '2025-10-27 16:44:26'),
(676, 4, 'Supplier logged out', '2025-10-27 16:45:24'),
(677, 8, 'Manager logged out', '2025-10-27 16:45:31'),
(678, 8, 'Manager logged out', '2025-10-27 17:00:39'),
(679, 8, 'Manager logged out', '2025-10-27 17:01:12'),
(680, 8, 'Manager logged out', '2025-10-27 17:03:41'),
(681, 4, 'Supplier logged out', '2025-10-27 17:03:51'),
(682, 8, 'Manager logged out', '2025-10-27 17:28:46'),
(683, 8, 'Manager logged out', '2025-10-27 17:30:39'),
(684, 8, 'Manager logged out', '2025-10-27 17:38:00'),
(685, 10, 'Supplier logged out', '2025-10-27 17:38:20'),
(686, 8, 'Manager logged out', '2025-10-27 17:39:01'),
(687, 8, 'Manager logged out', '2025-10-27 17:39:34'),
(688, 10, 'Supplier logged out', '2025-10-27 17:42:01'),
(689, 4, 'Supplier logged out', '2025-10-27 17:47:30'),
(690, 10, 'Supplier logged out', '2025-10-27 17:49:44'),
(691, 10, 'Supplier logged out', '2025-10-27 17:54:01'),
(692, 10, 'Supplier logged out', '2025-10-27 17:54:26'),
(693, 8, 'Manager logged out', '2025-10-27 17:58:00'),
(695, 4, 'Supplier logged out', '2025-10-27 18:02:33'),
(696, 4, 'Sent delivery notification from inventory: 30 Battery (Heavy) - Inventory reduced by 30 units', '2025-10-27 18:04:37'),
(697, 4, 'Sent delivery notification from inventory: 30 Battery (Heavy) - Inventory reduced by 30 units', '2025-10-27 18:04:54'),
(698, 4, 'Supplier logged out', '2025-10-27 18:05:17'),
(699, 8, 'Accepted delivery #105 from supplier ID: 2', '2025-10-27 18:05:31'),
(700, 8, 'Accepted delivery #106 from supplier ID: 2', '2025-10-27 18:05:38'),
(701, 4, 'Supplier updated a delivery status to Preparing', '2025-10-27 18:06:06'),
(702, 4, 'Supplier updated a delivery status to Preparing', '2025-10-27 18:06:37'),
(703, 4, 'Supplier logged out', '2025-10-27 18:10:30'),
(704, 4, 'Supplier logged out', '2025-10-27 18:34:35'),
(705, 4, 'Supplier logged out', '2025-10-27 18:55:11'),
(706, 8, 'Manager logged out', '2025-10-28 00:56:27'),
(707, 8, 'Manager logged out', '2025-10-28 02:33:29'),
(708, 8, 'Manager logged out', '2025-10-28 03:30:12'),
(709, 8, 'Manager logged out', '2025-10-28 03:44:33'),
(710, 8, 'Manager logged in', '2025-10-28 03:44:42'),
(711, 4, 'Supplier logged in', '2025-10-28 03:45:04'),
(712, 4, 'Manager logged out', '2025-10-28 03:45:24'),
(713, 8, 'Manager logged in', '2025-10-28 03:45:55'),
(714, 8, 'Updated quantity for item ID 7 to 91', '2025-10-28 03:55:39'),
(715, 8, 'Reduced quantity for Brake Disc by 1 (new quantity: 90)', '2025-10-28 03:58:39'),
(716, 4, 'Supplier logged in', '2025-10-28 04:14:09'),
(717, 8, 'Manager logged in', '2025-10-28 04:14:58'),
(718, 8, 'Manager logged out', '2025-10-28 04:15:09'),
(719, 8, 'Manager logged in', '2025-10-28 04:15:22'),
(720, 8, 'Manager logged out', '2025-10-28 04:29:33'),
(721, 4, 'Supplier logged in', '2025-10-28 04:29:41'),
(722, 4, 'Supplier logged out', '2025-10-28 04:29:44'),
(723, 8, 'Manager logged in', '2025-10-28 04:30:01'),
(724, 8, 'Manager logged out', '2025-10-28 04:33:59'),
(725, 4, 'Supplier logged in', '2025-10-28 04:37:25'),
(726, 8, 'Manager logged in', '2025-10-28 04:37:36'),
(727, 4, 'Supplier logged out', '2025-10-28 04:39:30'),
(728, 10, 'Supplier logged in', '2025-10-28 04:43:54'),
(729, 10, 'Supplier logged out', '2025-10-28 04:44:43'),
(730, 10, 'Supplier logged in', '2025-10-28 04:52:18'),
(731, 10, 'Supplier logged out', '2025-10-28 04:52:20'),
(732, 8, 'Manager logged in', '2025-10-28 16:12:56'),
(733, 8, 'Manager logged out', '2025-10-28 16:14:03'),
(734, 8, 'Manager logged in', '2025-10-28 16:21:13'),
(735, 8, 'Manager logged out', '2025-10-28 16:21:36'),
(736, 8, 'Manager logged in', '2025-10-28 16:22:59'),
(737, 4, 'Supplier logged in', '2025-10-28 17:42:33'),
(738, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-28 17:43:32'),
(739, 4, 'Supplier updated a delivery status to Delivered', '2025-10-28 17:43:55'),
(740, 4, 'Supplier updated a delivery status to Order Placed', '2025-10-28 17:44:35'),
(741, 4, 'Supplier updated a delivery status to Preparing', '2025-10-28 17:44:47'),
(742, 4, 'Supplier updated a delivery status to Preparing', '2025-10-28 17:46:09'),
(743, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-28 17:46:30'),
(744, 4, 'Supplier updated a delivery status to Preparing', '2025-10-28 17:48:25'),
(745, 4, 'Supplier updated a delivery status to Order Placed', '2025-10-28 17:48:52'),
(746, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-28 17:48:58'),
(747, 4, 'Supplier updated a delivery status to Preparing', '2025-10-28 17:49:15'),
(748, 4, 'Supplier logged out', '2025-10-28 17:53:33'),
(749, 4, 'Supplier logged in', '2025-10-28 17:54:01'),
(750, 4, 'Supplier updated a delivery status to Delivered', '2025-10-28 17:54:09'),
(751, 8, 'Marked a delivery as received. 30 Battery added to inventory.', '2025-10-28 17:54:21'),
(752, 8, 'Updated quantity for item ID 15 to 8', '2025-10-28 18:03:53'),
(753, 8, 'Updated quantity for item ID 15 to 8', '2025-10-28 18:05:45'),
(754, 8, 'Updated quantity for item ID 10 to 0', '2025-10-28 18:05:52'),
(755, 8, 'Updated quantity for item ID 7 to 0', '2025-10-28 18:06:15'),
(756, 8, 'Sent message to supplier ID: 2', '2025-10-28 18:08:36'),
(757, 4, 'Supplier logged out', '2025-10-28 18:09:31'),
(758, 10, 'Supplier logged in', '2025-10-28 18:09:58'),
(759, 8, 'Sent message to supplier ID: 2', '2025-10-28 18:51:49'),
(760, 10, 'Supplier logged out', '2025-10-28 18:52:51'),
(761, 4, 'Supplier logged in', '2025-10-28 18:53:01'),
(762, 4, 'Supplier updated a delivery status to Out for Delivery', '2025-10-28 19:23:39'),
(763, 4, 'Supplier updated a delivery status to Delivered', '2025-10-28 19:24:09'),
(764, 4, 'Supplier updated a delivery status to Order Placed', '2025-10-28 19:24:24'),
(765, 4, 'Supplier updated a delivery status to Order Placed', '2025-10-28 19:24:48'),
(766, 8, 'Manager logged in', '2025-10-29 00:54:54'),
(767, 4, 'Supplier logged in', '2025-10-29 00:55:57'),
(768, 4, 'Supplier logged out', '2025-10-29 00:59:13'),
(769, 4, 'Supplier logged in', '2025-10-29 01:16:41'),
(770, 8, 'Sent message to supplier ID: 2', '2025-10-29 02:58:32'),
(771, 8, 'Sent message to supplier ID: 2', '2025-10-29 04:30:04'),
(772, 4, 'Supplier updated a delivery status to Preparing', '2025-10-29 04:42:02'),
(773, 4, 'Supplier updated a delivery status to Preparing', '2025-10-29 04:42:26'),
(774, 4, 'Supplier updated a delivery status to Preparing', '2025-10-29 04:42:50'),
(775, 4, 'Supplier updated a delivery status to Preparing', '2025-10-29 04:45:03'),
(776, 4, 'Supplier updated a delivery status to Preparing', '2025-10-29 04:47:26'),
(777, 4, 'Sent delivery notification: 10 Battery (Heavy) - Inventory reduced by 10 units', '2025-10-29 05:03:34'),
(778, 8, 'Accepted delivery #107 from supplier ID: 2', '2025-10-29 05:03:55'),
(779, 4, 'Supplier updated a delivery status to Preparing', '2025-10-29 05:04:28'),
(780, 8, 'Sent message to supplier ID: 2', '2025-10-29 05:09:11'),
(781, 8, 'Manager logged in', '2025-10-29 06:08:11'),
(782, 4, 'Supplier logged out', '2025-10-29 06:32:57'),
(783, 10, 'Supplier logged in', '2025-10-29 06:33:42'),
(784, 10, 'Supplier logged out', '2025-10-29 06:33:52'),
(785, 4, 'Supplier logged in', '2025-10-29 06:34:11'),
(786, 4, 'Sent delivery notification: 50 Battery (Heavy) - Inventory reduced by 50 units', '2025-10-29 06:57:54'),
(787, 8, 'Rejected delivery from supplier ID: 2. Reason: Sorry misunderstanding', '2025-10-29 06:58:28'),
(788, 8, 'Rejected delivery from supplier ID: 2. Reason: Sorry misunderstanding', '2025-10-29 06:59:35'),
(789, 8, 'Sent message to supplier ID: 2', '2025-10-29 08:15:18'),
(790, 4, 'Supplier logged out', '2025-10-29 08:16:06'),
(791, 8, 'Manager logged in', '2025-11-03 05:42:29'),
(792, 8, 'Manager logged in', '2025-11-03 06:32:06'),
(793, 8, 'Sent message to supplier ID: 2', '2025-11-03 06:32:13'),
(794, 4, 'Supplier logged in', '2025-11-03 06:32:31');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('manager','supplier') NOT NULL,
  `company_name` varchar(100) DEFAULT NULL,
  `contact_name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_activity` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `role`, `company_name`, `contact_name`, `phone`, `created_at`, `updated_at`, `last_activity`) VALUES
(4, 'supplier', 'autoparts@gmail.com', '$2y$10$OHzZLBVld3tkMPKxjwi7leynvPF6LoY6HEgVejUoWlUxeBk2k.e2q', 'supplier', 'Merq', 'Alde', '0999999998', '2025-04-26 12:42:04', '2025-11-03 06:32:31', '2025-11-03 06:32:31'),
(8, 'Nazreen', 'nazreen@gmail.com', '$2y$10$7g8JOoH.BY0.wMm2.Y6hMe3dTgKSsaTMQHVWsMGY1mGe5qekdiyKa', 'manager', 'SportsZ', 'Dalmacio', '0999999997', '2025-08-28 04:33:09', '2025-11-03 06:32:58', '2025-11-03 06:32:58'),
(10, 'Alde', 'alde@gmail.com', '$2y$10$jSBk5T6LyEQM5TB/4j/cJ.0G3gURpLMungUWJXFE70hyPP7FmQW0G', 'supplier', 'Motolite', 'Charlse Alde', '0999999999', '2025-10-22 03:59:08', '2025-10-29 06:38:03', '1999-12-31 16:00:00'),
(14, 'Efraim', 'efraimantolo.chmsu@gmail.com', '$2y$10$BIII34TaBz2rTMwFbSh0Su3.P5H0VRAQ/J6y1Ihd60fkFL1fPPW9e', 'supplier', 'Motorkoto', 'Efraim', '0999999999', '2025-10-28 16:23:37', '2025-10-28 17:29:00', NULL);

-- --------------------------------------------------------

--
-- Structure for view `inventory_reduction_report`
--
DROP TABLE IF EXISTS `inventory_reduction_report`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `inventory_reduction_report`  AS SELECT `ir`.`id` AS `id`, `i`.`name` AS `item_name`, `i`.`sku` AS `sku`, `i`.`category` AS `category`, `ir`.`previous_quantity` AS `previous_quantity`, `ir`.`new_quantity` AS `new_quantity`, `ir`.`change_quantity` AS `change_quantity`, `u`.`username` AS `user`, `ir`.`change_type` AS `action_type`, CASE WHEN `ir`.`change_type` = 'reduction' THEN 'Inventory reduction' ELSE 'Inventory addition' END AS `reason`, `ir`.`report_date` AS `created_at` FROM ((`inventory_reports` `ir` join `inventory` `i` on(`ir`.`item_id` = `i`.`id`)) join `users` `u` on(`ir`.`user_id` = `u`.`id`)) WHERE `ir`.`change_type` = 'reduction' ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `deliveries`
--
ALTER TABLE `deliveries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `item_id` (`item_id`);

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`);

--
-- Indexes for table `inventory_categories`
--
ALTER TABLE `inventory_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `inventory_reports`
--
ALTER TABLE `inventory_reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `monthly_order_summary`
--
ALTER TABLE `monthly_order_summary`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `month_item_supplier` (`month`,`year`,`item_id`,`supplier_id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `supplier_id` (`supplier_id`);

--
-- Indexes for table `notification_logs`
--
ALTER TABLE `notification_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_reports`
--
ALTER TABLE `order_reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `delivery_id` (`delivery_id`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `item_id` (`item_id`);

--
-- Indexes for table `stock_alerts`
--
ALTER TABLE `stock_alerts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `item_id` (`item_id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `supplier_inventory`
--
ALTER TABLE `supplier_inventory`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `idx_supplier_id` (`supplier_id`),
  ADD KEY `idx_sku` (`sku`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_brand` (`brand`);

--
-- Indexes for table `system_access_logs`
--
ALTER TABLE `system_access_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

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
-- AUTO_INCREMENT for table `deliveries`
--
ALTER TABLE `deliveries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=108;

--
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `inventory_categories`
--
ALTER TABLE `inventory_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `inventory_reports`
--
ALTER TABLE `inventory_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=133;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=513;

--
-- AUTO_INCREMENT for table `monthly_order_summary`
--
ALTER TABLE `monthly_order_summary`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=74;

--
-- AUTO_INCREMENT for table `notification_logs`
--
ALTER TABLE `notification_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=676;

--
-- AUTO_INCREMENT for table `order_reports`
--
ALTER TABLE `order_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=122;

--
-- AUTO_INCREMENT for table `stock_alerts`
--
ALTER TABLE `stock_alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `supplier_inventory`
--
ALTER TABLE `supplier_inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `system_access_logs`
--
ALTER TABLE `system_access_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=795;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `deliveries`
--
ALTER TABLE `deliveries`
  ADD CONSTRAINT `deliveries_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `deliveries_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `inventory` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `inventory_reports`
--
ALTER TABLE `inventory_reports`
  ADD CONSTRAINT `inventory_reports_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `inventory` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `inventory_reports_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `monthly_order_summary`
--
ALTER TABLE `monthly_order_summary`
  ADD CONSTRAINT `monthly_order_summary_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `inventory` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `monthly_order_summary_ibfk_2` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notification_logs`
--
ALTER TABLE `notification_logs`
  ADD CONSTRAINT `notification_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_reports`
--
ALTER TABLE `order_reports`
  ADD CONSTRAINT `order_reports_ibfk_1` FOREIGN KEY (`delivery_id`) REFERENCES `deliveries` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_reports_ibfk_2` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_reports_ibfk_3` FOREIGN KEY (`item_id`) REFERENCES `inventory` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `stock_alerts`
--
ALTER TABLE `stock_alerts`
  ADD CONSTRAINT `stock_alerts_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `inventory` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD CONSTRAINT `suppliers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `system_access_logs`
--
ALTER TABLE `system_access_logs`
  ADD CONSTRAINT `system_access_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
