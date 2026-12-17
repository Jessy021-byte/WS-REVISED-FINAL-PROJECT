SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

CREATE TABLE `categories` (
  `id` varchar(20) NOT NULL,
  `name` varchar(80) NOT NULL,
  `slug` varchar(80) NOT NULL,
  `icon` varchar(60) NOT NULL DEFAULT 'grid-outline',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `categories` (`id`, `name`, `slug`, `icon`, `created_at`) VALUES
('CAT-0001', 'Electronics', 'electronics', 'laptop-outline', '2026-11-23 13:15:18'),
('CAT-0002', 'Books', 'books', 'book-outline', '2026-11-23 13:15:18'),
('CAT-0003', 'Sports', 'sports', 'basketball-outline', '2026-11-23 13:15:18'),
('CAT-0004', 'Others', 'others', 'grid-outline', '2026-11-23 13:15:18'),
('CAT-0005', 'Equipment', 'equipment', 'grid-outline', '2026-11-23 18:18:57'),
('CAT-0006', 'Supply', 'supply', 'grid-outline', '2026-11-23 18:20:58');

CREATE TABLE `conversations` (
  `id` varchar(20) NOT NULL,
  `item_id` varchar(20) NOT NULL,
  `owner_id` varchar(20) NOT NULL,
  `renter_id` varchar(20) NOT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `conversations` (`id`, `item_id`, `owner_id`, `renter_id`, `updated_at`) VALUES
('CONV-000001', 'ITEM-00001', 'USER-00001', 'USER-00002', '2026-12-12 02:33:25'),
('CONV-000002', 'ITEM-00002', 'USER-00001', 'USER-00002', '2026-12-12 02:33:25'),
('CONV-000003', 'ITEM-00006', 'USER-00001', 'USER-00004', '2026-12-12 02:33:25'),
('CONV-000004', 'ITEM-00005', 'USER-00001', 'USER-00004', '2026-12-12 02:33:25'),
('CONV-000005', 'ITEM-00004', 'USER-00001', 'USER-00004', '2026-12-12 02:33:25'),
('CONV-000006', 'ITEM-00007', 'USER-00001', 'USER-00003', '2026-12-12 02:33:25'),
('CONV-000007', 'ITEM-00007', 'USER-00001', 'USER-00002', '2026-12-12 02:33:25'),
('CONV-000008', 'ITEM-00004', 'USER-00001', 'USER-00002', '2026-12-12 02:33:25'),
('CONV-000009', 'ITEM-00008', 'USER-00001', 'USER-00005', '2026-12-12 02:33:25'),
('CONV-000010', 'ITEM-00008', 'USER-00001', 'USER-00006', '2026-12-12 03:19:48'),
('CONV-000011', 'ITEM-00007', 'USER-00001', 'USER-00006', '2026-12-12 14:11:29'),
('CONV-000012', 'ITEM-00005', 'USER-00001', 'USER-00006', '2026-12-12 14:05:14');

CREATE TABLE `items` (
  `id` varchar(20) NOT NULL,
  `owner_id` varchar(20) NOT NULL,
  `category_id` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `rental_period` enum('Hour','Day','Week','Month') NOT NULL DEFAULT 'Day',
  `location` varchar(255) NOT NULL DEFAULT 'HCDC Campus',
  `status` enum('Available','Rented','Unavailable') NOT NULL DEFAULT 'Available',
  `image_path` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `items` (`id`, `owner_id`, `category_id`, `name`, `description`, `price`, `quantity`, `rental_period`, `location`, `status`, `image_path`, `created_at`) VALUES
('ITEM-00001', 'USER-00001', 'CAT-0001', 'Scientific Calculator', 'Casio Scientific Calculator FX95ES Plus, Black', 50.00, 10, 'Day', 'Holy Cross', 'Available', 'uploads/item_bfb408294e11.webp', '2026-11-23 16:33:20'),
('ITEM-00002', 'USER-00001', 'CAT-0001', 'Laptop', 'Apple 14‑inch MacBook Pro', 250.00, 3, 'Day', 'Holy Cross', 'Available', 'uploads/item_79be0aab9a41.jpg', '2026-11-23 16:51:46'),
('ITEM-00003', 'USER-00001', 'CAT-0006', 'Pencil', 'Pencil Mongol 2 (Medium)', 5.00, 10, 'Day', 'Holy Cross', 'Available', 'uploads/item_1882f6230e40.png', '2026-11-23 17:57:22'),
('ITEM-00004', 'USER-00001', 'CAT-0002', 'Book', 'Borrow any book you wanted', 20.00, 20, 'Day', 'Holy Cross', 'Available', 'uploads/item_a0319fef8304.jpg', '2026-11-23 18:01:25'),
('ITEM-00005', 'USER-00001', 'CAT-0001', 'Dslr Camera', 'Sony A7 Mark III FE 28-70mm F/3.5-5.6 OSS II Lens', 500.00, 5, 'Day', 'Holy Cross', 'Available', 'uploads/item_ede3835bf9ab.jpg', '2026-11-23 18:07:20'),
('ITEM-00006', 'USER-00001', 'CAT-0001', 'Extension Cord', 'Omni 10 Gang Universal Outlet Extension Cord', 50.00, 10, 'Day', 'Holy Cross', 'Available', 'uploads/item_42cb0f358352.webp', '2026-11-23 18:10:08'),
('ITEM-00007', 'USER-00001', 'CAT-0003', 'Volleyball Ball', 'Mikasa Volleyball Ball', 50.00, 9, 'Day', 'Holy Cross', 'Available', 'uploads/item_489b3be174fd.jpg', '2026-11-23 18:32:13'),
('ITEM-00008', 'USER-00001', 'CAT-0001', 'Mini Fan', 'JisuLife Handheld Fan Pro1 Mini', 50.00, 8, 'Day', 'Holy Cross', 'Available', 'uploads/item_cd7fcbae2fc0.jpg', '2026-12-11 15:18:11');

CREATE TABLE `messages` (
  `id` varchar(20) NOT NULL,
  `conversation_id` varchar(20) NOT NULL,
  `sender_id` varchar(20) NOT NULL,
  `body` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `messages` (`id`, `conversation_id`, `sender_id`, `body`, `is_read`, `created_at`) VALUES
('MSG-000001', 'CONV-000001', 'USER-00002', 'i wanted to rent this item', 0, '2026-11-23 16:40:00'),
('MSG-000002', 'CONV-000001', 'USER-00001', 'ok boss', 0, '2026-11-23 16:41:02'),
('MSG-000003', 'CONV-000002', 'USER-00002', '📢 NEW RENTAL REQUEST\n\nItem: Laptop\nRenter: dtr@hcdc.edu.ph\nDate/Time: 11/23/2026, 10:43:08 AM\n\nCheck status in Transactions.', 0, '2026-11-23 17:43:08'),
('MSG-000004', 'CONV-000002', 'USER-00001', '📢 RENTAL APPROVED\n\nItem: Laptop\nRenter: dtr@hcdc.edu.ph\nDate/Time: 11/23/2026, 10:46:20 AM\n\nCheck status in Transactions.', 0, '2026-11-23 17:46:20'),
('MSG-000005', 'CONV-000003', 'USER-00004', '📢 NEW RENTAL REQUEST\n\nItem: Extension Cord\nRenter: diether.capadgan@hcdc.edu.ph\nDate/Time: 11/23/2026, 12:05:25 PM\n\nCheck status in Transactions.', 0, '2026-11-23 19:05:25'),
('MSG-000006', 'CONV-000004', 'USER-00004', '📢 NEW RENTAL REQUEST\n\nItem: Dslr Camera\nRenter: diether.capadgan@hcdc.edu.ph\nDate/Time: 11/23/2026, 12:05:33 PM\n\nCheck status in Transactions.', 0, '2026-11-23 19:05:33'),
('MSG-000007', 'CONV-000005', 'USER-00004', '📢 NEW RENTAL REQUEST\n\nItem: Book\nRenter: diether.capadgan@hcdc.edu.ph\nDate/Time: 11/23/2026, 12:16:09 PM\n\nCheck status in Transactions.', 0, '2026-11-23 19:16:09'),
('MSG-000008', 'CONV-000003', 'USER-00001', '📢 RENTAL APPROVED\n\nItem: Extension Cord\nRenter: diether.capadgan@hcdc.edu.ph\nDate/Time: 11/23/2026, 12:40:26 PM\n\nCheck status in Transactions.', 0, '2026-11-23 19:40:26'),
('MSG-000009', 'CONV-000004', 'USER-00001', '📢 RENTAL APPROVED\n\nItem: Dslr Camera\nRenter: diether.capadgan@hcdc.edu.ph\nDate/Time: 11/23/2026, 12:40:27 PM\n\nCheck status in Transactions.', 0, '2026-11-23 19:40:27'),
('MSG-000010', 'CONV-000002', 'USER-00002', 'matsalam bro', 0, '2026-11-23 20:05:35'),
('MSG-000011', 'CONV-000002', 'USER-00001', 'hey', 0, '2026-11-29 13:32:49'),
('MSG-000012', 'CONV-000007', 'USER-00002', '📢 NEW RENTAL REQUEST\n\nItem: Volleyball Ball\nRenter: dtr@hcdc.edu.ph\nDate/Time: 12/5/2026, 3:58:00 AM\n\nCheck status in Transactions.', 0, '2026-12-05 10:58:00'),
('MSG-000013', 'CONV-000002', 'USER-00001', '📢 RENTAL COMPLETED\n\nItem: Laptop\nRenter: dtr@hcdc.edu.ph\nDate/Time: 12/11/2026, 4:00:49 AM\n\nCheck status in Transactions.', 0, '2026-12-11 11:00:49'),
('MSG-000014', 'CONV-000002', 'USER-00002', '📢 NEW RENTAL REQUEST\n\nItem: Laptop\nRenter: dtr@hcdc.edu.ph\nDate/Time: 12/11/2026, 4:03:41 AM\n\nCheck status in Transactions.', 0, '2026-12-11 11:03:41'),
('MSG-000015', 'CONV-000002', 'USER-00001', '📢 RENTAL APPROVED\n\nItem: Laptop\nRenter: dtr@hcdc.edu.ph\nDate/Time: 12/11/2026, 4:04:55 AM\n\nCheck status in Transactions.', 0, '2026-12-11 11:04:55'),
('MSG-000016', 'CONV-000008', 'USER-00002', '📢 NEW RENTAL REQUEST\n\nItem: Book\nRenter: dtr@hcdc.edu.ph\nDate/Time: 12/11/2026, 4:08:45 AM\n\nCheck status in Transactions.', 0, '2026-12-11 11:08:45'),
('MSG-000017', 'CONV-000002', 'USER-00001', '📢 RENTAL COMPLETED\n\nItem: Laptop\nRenter: dtr@hcdc.edu.ph\nDate/Time: 12/11/2026, 4:09:15 AM\n\nCheck status in Transactions.', 0, '2026-12-11 11:09:15'),
('MSG-000018', 'CONV-000002', 'USER-00002', '📢 NEW RENTAL REQUEST\n\nItem: Laptop\nRenter: dtr@hcdc.edu.ph\nDate/Time: 12/11/2026, 6:57:45 AM\n\nCheck status in Transactions.', 0, '2026-12-11 13:57:45'),
('MSG-000019', 'CONV-000002', 'USER-00001', '📢 RENTAL APPROVED\n\nItem: Laptop\nRenter: dtr@hcdc.edu.ph\nDate/Time: 12/11/2026, 6:58:16 AM\n\nCheck status in Transactions.', 0, '2026-12-11 13:58:16'),
('MSG-000020', 'CONV-000010', 'USER-00006', '📢 NEW RENTAL REQUEST\n\nItem: Mini Fan\nRenter: butch@hcdc.edu.ph\nDate/Time: 12/11/2026, 5:09:32 PM\n\nCheck status in Transactions.', 0, '2026-12-12 00:09:32'),
('MSG-000021', 'CONV-000010', 'USER-00006', 'l', 0, '2026-12-12 00:09:40'),
('MSG-000022', 'CONV-000010', 'USER-00006', '1', 0, '2026-12-12 00:09:46'),
('MSG-000023', 'CONV-000010', 'USER-00006', '2', 0, '2026-12-12 00:09:49'),
('MSG-000024', 'CONV-000010', 'USER-00006', '3', 0, '2026-12-12 00:09:50'),
('MSG-000025', 'CONV-000010', 'USER-00006', '4', 0, '2026-12-12 00:09:53'),
('MSG-000026', 'CONV-000010', 'USER-00006', '5', 0, '2026-12-12 00:09:55'),
('MSG-000027', 'CONV-000010', 'USER-00006', '6', 0, '2026-12-12 00:10:07'),
('MSG-000028', 'CONV-000010', 'USER-00001', '📢 RENTAL APPROVED\n\nItem: Mini Fan\nRenter: butch@hcdc.edu.ph\nDate/Time: 12/11/2026, 5:17:15 PM\n\nCheck status in Transactions.', 0, '2026-12-12 00:17:15'),
('MSG-000029', 'CONV-000010', 'USER-00006', '📢 NEW RENTAL REQUEST\n\nItem: Mini Fan\nRenter: butch@hcdc.edu.ph\nDate/Time: 12/11/2026, 6:06:53 PM\n\nCheck status in Transactions.', 0, '2026-12-12 01:06:53'),
('MSG-000030', 'CONV-000010', 'USER-00001', '📢 RENTAL APPROVED\n\nItem: Mini Fan\nRenter: butch@hcdc.edu.ph\nDate/Time: 12/11/2026, 6:07:28 PM\n\nCheck status in Transactions.', 0, '2026-12-12 01:07:28'),
('MSG-000031', 'CONV-000010', 'USER-00006', '123', 0, '2026-12-12 03:19:48'),
('MSG-000032', 'CONV-000011', 'USER-00006', '📢 NEW RENTAL REQUEST\n\nItem: Volleyball Ball\nRenter: butch@hcdc.edu.ph\nDate/Time: 12/11/2026, 8:21:52 PM\n\nCheck status in Transactions.', 0, '2026-12-12 03:21:52'),
('MSG-000033', 'CONV-000011', 'USER-00001', '📢 RENTAL APPROVED\n\nItem: Volleyball Ball\nRenter: butch@hcdc.edu.ph\nDate/Time: 12/11/2026, 8:24:32 PM\n\nCheck status in Transactions.', 0, '2026-12-12 03:24:32'),
('MSG-000034', 'CONV-000012', 'USER-00006', '📢 NEW RENTAL REQUEST\n\nItem: Dslr Camera\nRenter: butch@hcdc.edu.ph\nDate/Time: 12/12/2026, 7:05:14 AM\n\nCheck status in Transactions.', 0, '2026-12-12 14:05:14'),
('MSG-000035', 'CONV-000011', 'USER-00006', '1', 0, '2026-12-12 14:11:21'),
('MSG-000036', 'CONV-000011', 'USER-00006', '2', 0, '2026-12-12 14:11:24'),
('MSG-000037', 'CONV-000011', 'USER-00006', '3', 0, '2026-12-12 14:11:25'),
('MSG-000038', 'CONV-000011', 'USER-00006', '4', 0, '2026-12-12 14:11:27'),
('MSG-000039', 'CONV-000011', 'USER-00006', '5', 0, '2026-12-12 14:11:29');

CREATE TABLE `notifications` (
  `id` varchar(20) NOT NULL,
  `user_id` varchar(20) NOT NULL,
  `title` varchar(120) NOT NULL,
  `body` varchar(500) NOT NULL,
  `link` varchar(255) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `notifications` (`id`, `user_id`, `title`, `body`, `link`, `is_read`, `created_at`) VALUES
('NTF-000001', 'USER-00001', 'New rental request', 'Diether requested to rent Laptop.', 'pages/admin/transactions.php?tab=lending', 1, '2026-12-11 13:57:45'),
('NTF-000002', 'USER-00002', 'Rental request approved', 'Your request to rent Laptop was approved.', 'pages/transactions.php?tab=borrowing', 1, '2026-12-11 13:58:16'),
('NTF-000003', 'USER-00001', 'New rental request', 'Butch requested to rent Mini Fan.', 'pages/admin/transactions.php?tab=lending', 1, '2026-12-12 00:09:32'),
('NTF-000004', 'USER-00001', 'New message', 'Butch: l', 'pages/conversation.php?id=17', 1, '2026-12-12 00:09:40'),
('NTF-000005', 'USER-00001', 'New message', 'Butch: 1', 'pages/conversation.php?id=17', 1, '2026-12-12 00:09:46'),
('NTF-000006', 'USER-00001', 'New message', 'Butch: 2', 'pages/conversation.php?id=17', 1, '2026-12-12 00:09:49'),
('NTF-000007', 'USER-00001', 'New message', 'Butch: 3', 'pages/conversation.php?id=17', 1, '2026-12-12 00:09:50'),
('NTF-000008', 'USER-00001', 'New message', 'Butch: 4', 'pages/conversation.php?id=17', 1, '2026-12-12 00:09:53'),
('NTF-000009', 'USER-00001', 'New message', 'Butch: 5', 'pages/conversation.php?id=17', 1, '2026-12-12 00:09:55'),
('NTF-000010', 'USER-00001', 'New message', 'Butch: 6', 'pages/conversation.php?id=17', 1, '2026-12-12 00:10:07'),
('NTF-000011', 'USER-00006', 'Rental request approved', 'Your request to rent Mini Fan was approved.', 'pages/transactions.php?tab=borrowing', 1, '2026-12-12 00:17:15'),
('NTF-000012', 'USER-00001', 'New rental request', 'Butch requested to rent Mini Fan.', 'pages/admin/transactions.php?tab=lending', 1, '2026-12-12 01:06:53'),
('NTF-000013', 'USER-00006', 'Rental request approved', 'Your request to rent Mini Fan was approved.', 'pages/transactions.php?tab=borrowing', 1, '2026-12-12 01:07:28'),
('NTF-000014', 'USER-00001', 'New message', 'Butch: 123', 'pages/conversation.php?id=CONV-000010', 1, '2026-12-12 03:19:48'),
('NTF-000015', 'USER-00001', 'New rental request', 'Butch requested to rent Volleyball Ball.', 'pages/admin/transactions.php?tab=lending', 1, '2026-12-12 03:21:52'),
('NTF-000016', 'USER-00006', 'Rental request approved', 'Your request to rent Volleyball Ball was approved.', 'pages/transactions.php?tab=borrowing', 1, '2026-12-12 03:24:32'),
('NTF-000017', 'USER-00006', 'Rental deadline approaching', 'Volleyball Ball is due at Dec 13, 2026 3:00 AM.', 'pages/transactions.php?tab=borrowing', 0, '2026-12-12 13:50:11'),
('NTF-000018', 'USER-00001', 'Rental deadline approaching', 'Volleyball Ball is due at Dec 13, 2026 3:00 AM.', 'pages/admin/transactions.php?tab=lending', 0, '2026-12-12 13:50:11'),
('NTF-000019', 'USER-00001', 'New rental request', 'Butch requested to rent Dslr Camera.', 'pages/admin/transactions.php?tab=lending', 0, '2026-12-12 14:05:14'),
('NTF-000020', 'USER-00001', 'New message', 'Butch: 1 · 5 new messages', 'pages/conversation.php?id=CONV-000011', 0, '2026-12-12 14:11:29');

CREATE TABLE `transactions` (
  `id` varchar(20) NOT NULL,
  `item_id` varchar(20) NOT NULL,
  `owner_id` varchar(20) NOT NULL,
  `renter_id` varchar(20) NOT NULL,
  `status` enum('requested','rented','completed','cancelled') NOT NULL DEFAULT 'requested',
  `rent_period` varchar(60) DEFAULT NULL,
  `rent_price` decimal(10,2) DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `claim_location` varchar(255) DEFAULT NULL,
  `receipt_number` varchar(40) DEFAULT NULL,
  `show_to_owner` tinyint(1) NOT NULL DEFAULT 1,
  `show_to_renter` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `status_changed_at` datetime DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rented_at` datetime DEFAULT NULL,
  `deadline_at` datetime DEFAULT NULL,
  `penalty_per_hour` decimal(10,2) NOT NULL DEFAULT 10.00,
  `penalty_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `penalty_paid` tinyint(1) NOT NULL DEFAULT 0,
  `completed_at` datetime DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancellation_reason` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `transactions` (`id`, `item_id`, `owner_id`, `renter_id`, `status`, `rent_period`, `rent_price`, `quantity`, `claim_location`, `receipt_number`, `show_to_owner`, `show_to_renter`, `created_at`, `status_changed_at`, `approved_at`, `rented_at`, `deadline_at`, `penalty_per_hour`, `penalty_amount`, `penalty_paid`, `completed_at`, `returned_at`, `cancelled_at`, `cancellation_reason`) VALUES
('TXN-000001', 'ITEM-00001', 'USER-00001', 'USER-00002', 'requested', 'Day', 50.00, 1, 'Holy Cross', 'CR-20261123-00000002', 1, 1, '2026-11-23 16:39:41', NULL, NULL, NULL, NULL, 10.00, 0.00, 0, NULL, NULL, NULL, NULL),
('TXN-000002', 'ITEM-00001', 'USER-00001', 'USER-00002', 'rented', 'Day', 50.00, 1, 'Holy Cross', 'CR-20261123-00000003', 1, 1, '2026-11-23 16:39:45', NULL, NULL, NULL, NULL, 10.00, 0.00, 0, NULL, NULL, NULL, NULL),
('TXN-000003', 'ITEM-00002', 'USER-00001', 'USER-00002', 'completed', 'Day', 250.00, 1, 'Holy Cross', 'CR-20261123-00000004', 1, 1, '2026-11-23 17:43:07', '2026-12-11 11:00:49', NULL, NULL, NULL, 10.00, 0.00, 0, '2026-12-11 11:00:49', '2026-12-11 11:00:49', NULL, NULL),
('TXN-000004', 'ITEM-00006', 'USER-00001', 'USER-00004', 'rented', 'Day', 50.00, 1, 'Holy Cross', 'CR-20261123-00000005', 1, 1, '2026-11-23 19:05:25', NULL, NULL, NULL, NULL, 10.00, 0.00, 0, NULL, NULL, NULL, NULL),
('TXN-000005', 'ITEM-00005', 'USER-00001', 'USER-00004', 'rented', 'Day', 500.00, 1, 'Holy Cross', 'CR-20261123-00000006', 1, 1, '2026-11-23 19:05:33', NULL, NULL, NULL, NULL, 10.00, 0.00, 0, NULL, NULL, NULL, NULL),
('TXN-000006', 'ITEM-00004', 'USER-00001', 'USER-00004', 'cancelled', 'Day', 20.00, 1, 'Holy Cross', 'CR-20261123-00000007', 1, 1, '2026-11-23 19:16:09', NULL, NULL, NULL, NULL, 10.00, 0.00, 0, NULL, NULL, NULL, NULL),
('TXN-000007', 'ITEM-00007', 'USER-00001', 'USER-00002', 'cancelled', 'Day', 50.00, 1, 'Holy Cross', 'CR-20261205-00000008', 1, 1, '2026-12-05 10:58:00', '2026-12-11 11:10:06', NULL, NULL, NULL, 10.00, 0.00, 0, NULL, NULL, '2026-12-11 11:10:06', NULL),
('TXN-000008', 'ITEM-00002', 'USER-00001', 'USER-00002', 'completed', 'Day', 250.00, 1, 'Holy Cross', 'CR-20261211-609E9168', 1, 1, '2026-12-11 11:03:41', '2026-12-11 11:09:15', '2026-12-11 11:04:55', '2026-12-11 11:04:55', NULL, 10.00, 0.00, 0, '2026-12-11 11:09:15', '2026-12-11 11:09:15', NULL, NULL),
('TXN-000009', 'ITEM-00004', 'USER-00001', 'USER-00002', 'cancelled', 'Day', 20.00, 1, 'Holy Cross', 'CR-20261211-33EF7A1C', 1, 1, '2026-12-11 11:08:45', '2026-12-11 11:08:58', NULL, NULL, NULL, 10.00, 0.00, 0, NULL, NULL, '2026-12-11 11:08:58', NULL),
('TXN-000010', 'ITEM-00002', 'USER-00001', 'USER-00002', 'rented', 'Day', 250.00, 1, 'Holy Cross', 'CR-20261211-C93DC4E8', 1, 1, '2026-12-11 13:57:45', '2026-12-11 13:58:16', '2026-12-11 13:58:16', '2026-12-11 13:58:16', NULL, 10.00, 0.00, 0, NULL, NULL, NULL, NULL),
('TXN-000011', 'ITEM-00008', 'USER-00001', 'USER-00006', 'rented', '3 day(s)', 150.00, 1, 'Holy Cross', 'CR-20261211-59156168', 1, 1, '2026-12-12 00:09:32', '2026-12-12 00:17:15', '2026-12-12 00:17:15', '2026-12-11 17:17:15', '2026-12-14 23:59:59', 10.00, 0.00, 0, NULL, NULL, NULL, NULL),
('TXN-000012', 'ITEM-00008', 'USER-00001', 'USER-00006', 'rented', '6 day(s)', 300.00, 1, 'Holy Cross', 'CR-20261211-08E30030', 1, 1, '2026-12-12 01:06:53', '2026-12-12 01:07:28', '2026-12-12 01:07:28', '2026-12-11 18:07:28', '2026-12-16 01:00:00', 10.00, 0.00, 0, NULL, NULL, NULL, NULL),
('TXN-000013', 'ITEM-00007', 'USER-00001', 'USER-00006', 'rented', '3 day(s)', 150.00, 1, 'Holy Cross', 'CR-20261211-685FDDA5', 1, 1, '2026-12-12 03:21:52', '2026-12-12 03:24:32', '2026-12-12 03:24:32', '2026-12-11 20:24:32', '2026-12-13 03:00:00', 10.00, 0.00, 0, NULL, NULL, NULL, NULL),
('TXN-000014', 'ITEM-00005', 'USER-00001', 'USER-00006', 'requested', '13 day(s)', 6500.00, 1, 'Holy Cross', 'CR-20261212-3630B8D8', 1, 1, '2026-12-12 14:05:14', NULL, NULL, NULL, '2026-12-24 14:00:00', 10.00, 0.00, 0, NULL, NULL, NULL, NULL);

CREATE TABLE `users` (
  `id` varchar(20) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `profile_pic` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `id_number` varchar(20) DEFAULT NULL,
  `program` varchar(150) DEFAULT NULL,
  `course` varchar(150) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` (`id`, `email`, `password_hash`, `full_name`, `role`, `profile_pic`, `created_at`, `id_number`, `program`, `course`) VALUES
('USER-00001', 'admin@hcdc.edu.ph', '$2y$10$dvaYYhYXdz7MEPkQgWMwSOLEjlwyeHzaihRCgYf2T7jv0nFNp52Ie', 'Cross Rent', 'admin', NULL, '2026-11-23 14:47:08', NULL, NULL, NULL),
('USER-00002', 'dtr@hcdc.edu.ph', '$2y$10$F8fOvnyQK8MVRm/IsXNtt.HyN9rvfqTDyqQCYwGHzMJePuClZvy96', 'Diether', 'user', NULL, '2026-11-23 16:02:41', '59842682', 'College of Engineering and Technology', 'Information Technology'),
('USER-00003', 'cpdgn@hcdc.edu.ph', '$2y$10$ZrXwjZVZW3kYo6BvGuDGQ.c7EKPjBq8kU7s4A1bY6jlP9ZhBgnSGu', 'Capadugan Diether', 'user', NULL, '2026-11-23 18:34:13', NULL, NULL, NULL),
('USER-00004', 'diether.capadgan@hcdc.edu.ph', '$2y$10$62uqZx5doAN06IG9LHxKzewMUWl2KjhDw9S.3LXoTX1OVhUUjLlDK', 'Diether O. Capadugan', 'user', 'uploads/avatar_006e971a93d2.jpg', '2026-11-23 18:44:24', '59842682', 'College of Engineering and Technology', 'BSIT'),
('USER-00005', 'dtrcpdgn@hcdc.edu.ph', '$2y$10$p6yLCRcu3HCUQijv8BashOT41bmeY.iilMD62q2Lg7sXYbV2k4Hgq', 'dtr', 'user', NULL, '2026-12-11 23:14:05', '122yytt', 'College of Engineering and Technology', 'Bachelor of Science in Information Technology'),
('USER-00006', 'butch@hcdc.edu.ph', '$2y$10$ERLqeyq0LJ5EWPLd6qaXUuvq.uTbon4xS3Ei4xEjmEjbbRSgzjAA2', 'Butch', 'user', 'uploads/avatar_2151842828f4.jpg', '2026-12-12 00:08:03', '59842682', 'College of Engineering and Technology', 'Bachelor of Science in Information Technology');

ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `slug` (`slug`);

ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_conversation` (`item_id`,`owner_id`,`renter_id`),
  ADD KEY `fk_conv_owner` (`owner_id`),
  ADD KEY `fk_conv_renter` (`renter_id`);

ALTER TABLE `items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_items_owner` (`owner_id`),
  ADD KEY `fk_items_category` (`category_id`);

ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_msg_conv` (`conversation_id`),
  ADD KEY `fk_msg_sender` (`sender_id`);

ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user_read_created` (`user_id`,`is_read`,`created_at`);

ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_tx_item` (`item_id`),
  ADD KEY `fk_tx_owner` (`owner_id`),
  ADD KEY `fk_tx_renter` (`renter_id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

ALTER TABLE `conversations`
  ADD CONSTRAINT `fk_conv_item_v2` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_conv_owner_v2` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_conv_renter_v2` FOREIGN KEY (`renter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `items`
  ADD CONSTRAINT `fk_items_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`),
  ADD CONSTRAINT `fk_items_owner_v2` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `messages`
  ADD CONSTRAINT `fk_msg_conversation_v2` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_msg_sender_v2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_user_v2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_tx_item_v2` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tx_owner_v2` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_tx_renter_v2` FOREIGN KEY (`renter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;