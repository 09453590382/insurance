-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 13, 2025 at 02:51 AM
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
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` int(11) NOT NULL,
  `firstname` varchar(100) DEFAULT NULL,
  `lastname` varchar(100) DEFAULT NULL,
  
  `email` varchar(100) DEFAULT NULL,
  `password` text DEFAULT NULL,
  `birthdate` date DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `role` varchar(50) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id`, `firstname`, `lastname`, `email`, `password`, `birthdate`, `age`, `gender`, `role`, `created_at`) VALUES
(0, 'staff1', 'staff1', 'staff1@gmail.com', '$2y$10$ytlEzqh06y7Bvo8PDpTDcecjRkY4fVICrGBI9rv/jcS5lOM/j.xEG', '2004-06-09', 20, 'Male', 'staff', '2025-04-13 00:26:07'),
(0, 'client1', 'client1', 'client1@gmail..com', '$2y$10$hw4ujqWDfulN0qq2Sa2tLupXNUemWDGqf4qJ52wIjeDUiq6G90xiu', '2002-02-06', 23, 'Male', 'client', '2025-04-13 00:41:49'),
(0, 'client2', 'client2', 'client2@gmail.com', '$2y$10$X1YtlQfl0lXiUEMD3FpZBO.YqNI21o4ZHgnPjdqb24SNfYIg4iG/O', '2004-11-18', 20, 'Male', 'client', '2025-04-13 00:44:58'),
(0, 'staff2', 'staff2', 'staff2@gmail.com', '$2y$10$s3XuIySryV9Pnp6SS1vHq.7qPVA6DlvHeH/8SIdgSbdWoCdcyW/56', '2004-02-11', 21, 'Male', 'staff', '2025-04-13 00:49:11');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
