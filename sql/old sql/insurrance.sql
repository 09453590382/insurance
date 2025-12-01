-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 08, 2025 at 03:37 PM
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
-- Database: `insurrance`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_identifier` varchar(255) DEFAULT NULL,
  `action` varchar(255) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `role` varchar(50) DEFAULT NULL,
  `timestamp` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_identifier`, `action`, `status`, `role`, `timestamp`) VALUES
(48, 'paragesawrich211@gmail.com', 'Login', 'Success', 'Admin', '2025-10-05 14:35:29'),
(49, '43', 'Logout', 'Success', 'PolicyHolder', '2025-10-05 14:43:24'),
(50, 'whysoqtichika@gmail.com', 'Login', 'Failed', 'PolicyHolder', '2025-10-05 14:43:35'),
(51, '44', 'Logout', 'Success', 'PolicyHolder', '2025-10-05 14:44:13'),
(52, '45', 'Logout', 'Success', 'PolicyHolder', '2025-10-08 21:10:10'),
(53, 'paragesawrich211@gmail.com', 'Login', 'Success', 'Admin', '2025-10-08 21:10:21'),
(54, '1', 'Logout', 'Success', 'Admin', '2025-10-08 21:13:28'),
(55, 'paragesawrich211@gmail.com', 'Login', 'Success', 'Admin', '2025-10-08 21:13:37'),
(56, '1', 'Logout', 'Success', 'Admin', '2025-10-08 21:13:39'),
(57, '45', 'Logout', 'Success', 'Admin', '2025-10-08 21:17:09'),
(58, 'paragesawrich211@gmail.com', 'Login', 'Success', 'Admin', '2025-10-08 21:17:15'),
(59, '1', 'Logout', 'Success', 'Admin', '2025-10-08 21:19:48'),
(60, 'paragesawrich211@gmail.com', 'Login', 'Success', 'Admin', '2025-10-08 21:20:40'),
(61, '1', 'Logout', 'Success', 'Admin', '2025-10-08 21:23:43'),
(62, 'paragesawrich211@gmail.com', 'Login', 'Failed', NULL, '2025-10-08 21:23:50'),
(63, 'paragesawrich211@gmail.com', 'Login', 'Success', 'Admin', '2025-10-08 21:23:57'),
(64, '1', 'Logout', 'Success', 'Admin', '2025-10-08 21:25:33'),
(65, 'paragesawrich211@gmail.com', 'Login', 'Success', 'Admin', '2025-10-08 21:25:41'),
(66, '1', 'Logout', 'Success', 'Admin', '2025-10-08 21:26:19'),
(67, 'paragesawrich211@gmail.com', 'Login', 'Success', 'Admin', '2025-10-08 21:26:25'),
(68, '1', 'Logout', 'Success', 'Admin', '2025-10-08 21:26:29'),
(69, '41', 'Logout', 'Success', 'PolicyHolder', '2025-10-08 21:27:16'),
(70, 'paragesawrich211@gmail.com', 'Login', 'Success', 'Admin', '2025-10-08 21:29:00'),
(71, '1', 'Logout', 'Success', 'Admin', '2025-10-08 21:36:10'),
(72, 'paragesawrich211@gmail.com', 'Login', 'Failed', 'Admin', '2025-10-08 21:36:16'),
(73, 'paragesawrich211@gmail.com', 'Login', 'Success', 'Admin', '2025-10-08 21:36:25'),
(74, '1', 'Logout', 'Success', 'Admin', '2025-10-08 21:36:39'),
(75, 'paragesawrich211@gmail.com', 'Login', 'Success', 'Admin', '2025-10-08 21:37:12'),
(76, '1', 'Logout', 'Success', 'Admin', '2025-10-08 21:37:32');

-- --------------------------------------------------------

--
-- Table structure for table `category`
--

CREATE TABLE `category` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `datecreated` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `category`
--

INSERT INTO `category` (`id`, `name`, `datecreated`) VALUES
(1, 'Health Insurance', '2025-04-30 09:47:41');

-- --------------------------------------------------------

--
-- Table structure for table `claims`
--

CREATE TABLE `claims` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_full_name` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `policy_name` varchar(255) NOT NULL,
  `claim_amount` decimal(10,2) NOT NULL,
  `description` text NOT NULL,
  `document_paths` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Verifying') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `claim_verifications`
--

CREATE TABLE `claim_verifications` (
  `id` int(11) NOT NULL,
  `claim_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_full_name` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `sent_by` varchar(50) DEFAULT NULL,
  `sent_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `timestamp` datetime DEFAULT current_timestamp(),
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `expires_at` datetime DEFAULT NULL,
  `encrypted_message` text DEFAULT NULL,
  `iv_message` varchar(24) NOT NULL,
  `is_encrypted` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `message_attachments`
--

CREATE TABLE `message_attachments` (
  `id` int(11) NOT NULL,
  `message_id` int(11) NOT NULL,
  `is_encrypted` tinyint(1) DEFAULT 0,
  `file_blob` longblob NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL DEFAULT (current_timestamp() + interval 1 day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `policy`
--

CREATE TABLE `policy` (
  `id` int(11) NOT NULL,
  `policy_name` varchar(255) NOT NULL,
  `category` varchar(50) NOT NULL,
  `sum_assured` decimal(15,2) NOT NULL,
  `premium` decimal(15,2) NOT NULL,
  `tenure` int(11) NOT NULL,
  `date_created` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `policy`
--

INSERT INTO `policy` (`id`, `policy_name`, `category`, `sum_assured`, `premium`, `tenure`, `date_created`) VALUES
(7, 'TEST POLICY', 'Health Insurance', 20000.00, 2000.00, 1, '2025-10-08 21:31:51');

-- --------------------------------------------------------

--
-- Table structure for table `policy_applications`
--

CREATE TABLE `policy_applications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `policy_id` int(11) NOT NULL,
  `status` varchar(20) DEFAULT 'Pending',
  `date_applied` timestamp NOT NULL DEFAULT current_timestamp(),
  `input_amount` decimal(10,2) DEFAULT NULL,
  `difference_amount` decimal(10,2) DEFAULT NULL,
  `date_approved` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rejected_claims`
--

CREATE TABLE `rejected_claims` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_full_name` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `policy_name` varchar(255) NOT NULL,
  `claim_amount` decimal(10,2) NOT NULL,
  `description` text NOT NULL,
  `document_paths` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') DEFAULT 'Rejected',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_messages`
--

CREATE TABLE `support_messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` int(11) NOT NULL,
  `firstname` varchar(100) DEFAULT NULL,
  `lastname` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` text DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `role` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id`, `firstname`, `lastname`, `email`, `password`, `gender`, `role`, `created_at`) VALUES
(1, 'Awrich', 'Parages', 'paragesawrich211@gmail.com', 'P@rages211', 'Male', 'Admin', '2025-10-08 13:36:04');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `category`
--
ALTER TABLE `category`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `claims`
--
ALTER TABLE `claims`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `claim_verifications`
--
ALTER TABLE `claim_verifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indexes for table `message_attachments`
--
ALTER TABLE `message_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `expires_at` (`expires_at`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `policy`
--
ALTER TABLE `policy`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `policy_applications`
--
ALTER TABLE `policy_applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `policy_id` (`policy_id`);

--
-- Indexes for table `rejected_claims`
--
ALTER TABLE `rejected_claims`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `support_messages`
--
ALTER TABLE `support_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=77;

--
-- AUTO_INCREMENT for table `category`
--
ALTER TABLE `category`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `claims`
--
ALTER TABLE `claims`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `claim_verifications`
--
ALTER TABLE `claim_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `message_attachments`
--
ALTER TABLE `message_attachments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `policy`
--
ALTER TABLE `policy`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `policy_applications`
--
ALTER TABLE `policy_applications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `rejected_claims`
--
ALTER TABLE `rejected_claims`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `support_messages`
--
ALTER TABLE `support_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `user` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `user` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `support_messages`
--
ALTER TABLE `support_messages`
  ADD CONSTRAINT `support_messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
