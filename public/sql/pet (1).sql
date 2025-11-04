-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 04, 2025 at 06:26 PM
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
-- Database: `pet`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `activity` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `report_type` enum('lost','found') NOT NULL,
  `report_id` int(11) NOT NULL,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `comments`
--

INSERT INTO `comments` (`id`, `user_id`, `report_type`, `report_id`, `comment`, `created_at`) VALUES
(1, 5, 'lost', 3, 'ambot', '2025-10-23 20:03:58'),
(2, 6, 'found', 3, 'a', '2025-10-23 20:52:06'),
(3, 6, 'found', 3, 'a', '2025-10-23 20:52:52'),
(4, 6, 'found', 3, 'aa', '2025-10-23 20:52:55'),
(5, 6, 'found', 3, 'aaa', '2025-10-23 20:53:01'),
(6, 6, 'found', 3, 'aa', '2025-10-23 20:53:03'),
(7, 6, 'lost', 3, 'a', '2025-10-23 20:57:21'),
(8, 6, 'lost', 3, 'a', '2025-10-23 20:57:34'),
(9, 6, 'lost', 3, 'aa', '2025-10-23 20:57:37'),
(10, 6, 'lost', 3, 'aa', '2025-10-23 20:59:08'),
(11, 6, 'lost', 3, 'a', '2025-10-23 20:59:16'),
(12, 6, 'lost', 3, 'a', '2025-10-23 21:01:20'),
(13, 6, 'lost', 3, 'aasd', '2025-10-23 21:01:24'),
(14, 6, 'lost', 3, 'aasd', '2025-10-23 21:01:29'),
(15, 6, 'lost', 3, 'abc', '2025-10-23 21:03:31');

-- --------------------------------------------------------

--
-- Table structure for table `found_reports`
--

CREATE TABLE `found_reports` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `pet_description` text DEFAULT NULL,
  `location_id` int(11) DEFAULT NULL,
  `date_found` date DEFAULT NULL,
  `status` enum('Unclaimed','Returned','Closed') DEFAULT 'Unclaimed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `found_reports`
--

INSERT INTO `found_reports` (`id`, `user_id`, `pet_description`, `location_id`, `date_found`, `status`, `created_at`) VALUES
(1, 6, 'nawala', 4, '2024-11-11', 'Unclaimed', '2025-10-23 20:51:01'),
(2, 6, 'nawala', 5, '2024-11-11', 'Unclaimed', '2025-10-23 20:51:34'),
(3, 6, 'nawala', 6, '2024-11-11', 'Unclaimed', '2025-10-23 20:52:01'),
(4, 6, 'nawaa lage', 7, NULL, 'Unclaimed', '2025-10-23 21:07:38');

-- --------------------------------------------------------

--
-- Table structure for table `images`
--

CREATE TABLE `images` (
  `id` int(11) NOT NULL,
  `report_type` enum('lost','found') NOT NULL,
  `report_id` int(11) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `images`
--

INSERT INTO `images` (`id`, `report_type`, `report_id`, `image_path`, `uploaded_at`) VALUES
(2, 'lost', 2, '1761245415_1ac3418de247.png', '2025-10-23 18:50:15'),
(3, 'lost', 3, '1761245993_8d9c58c28505.png', '2025-10-23 18:59:53'),
(4, 'found', 1, '1761252661_7ef1495e.jpg', '2025-10-23 20:51:01'),
(5, 'found', 2, '1761252694_84e5c1e5.jpg', '2025-10-23 20:51:34'),
(6, 'found', 3, '1761252721_87d7af35.jpg', '2025-10-23 20:52:01'),
(7, 'found', 4, '1761253658_2686f98a.jpg', '2025-10-23 21:07:38'),
(8, 'lost', 4, '1761253721_e7ec43678e49.jpg', '2025-10-23 21:08:41'),
(9, 'lost', 5, '1761253951_1335e0f90aed.png', '2025-10-23 21:12:31'),
(10, 'lost', 6, '1762232207_c681c3be1a0e.jpg', '2025-11-04 04:56:47');

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `id` int(11) NOT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `region` varchar(100) DEFAULT NULL,
  `latitude` decimal(10,6) DEFAULT NULL,
  `longitude` decimal(10,6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`id`, `barangay`, `city`, `region`, `latitude`, `longitude`) VALUES
(2, 'iponan', 'cagayan de oro', 'mis or', NULL, NULL),
(3, 'iponan', 'cagayan de oro', 'mis or', NULL, NULL),
(4, '', 'cagayan de oro', 'mis or', NULL, NULL),
(5, '', 'cagayan de oro', 'mis or', NULL, NULL),
(6, 'iponan', 'cagayan de oro', 'mis or', NULL, NULL),
(7, 'iponan', 'cagayan de oro', 'mis or', NULL, NULL),
(8, 'iponan', 'cagayan de oro', 'mis or', NULL, NULL),
(9, 'iponan', 'cagayan de oro', 'mis or', NULL, NULL),
(10, 'iponan', 'cagayann de oro city', 'mis or', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `lost_reports`
--

CREATE TABLE `lost_reports` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `pet_id` int(11) NOT NULL,
  `location_id` int(11) DEFAULT NULL,
  `last_seen_date` date DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('Active','Found','Closed') DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lost_reports`
--

INSERT INTO `lost_reports` (`id`, `user_id`, `pet_id`, `location_id`, `last_seen_date`, `description`, `status`, `created_at`) VALUES
(2, 5, 2, 2, '2023-11-11', 'nawala', 'Active', '2025-10-23 18:50:15'),
(3, 5, 3, 3, '2024-11-11', 'nawala', 'Active', '2025-10-23 18:59:53'),
(4, 6, 5, 8, '2024-11-11', '123', 'Active', '2025-10-23 21:08:41'),
(5, 6, 6, 9, '2024-11-11', 'asd', 'Active', '2025-10-23 21:12:31'),
(6, 5, 7, 10, '2025-11-01', 'nawala sa kisanlu', 'Active', '2025-11-04 04:56:47');

-- --------------------------------------------------------

--
-- Table structure for table `matches`
--

CREATE TABLE `matches` (
  `id` int(11) NOT NULL,
  `lost_report_id` int(11) NOT NULL,
  `found_report_id` int(11) NOT NULL,
  `similarity_score` decimal(5,2) DEFAULT NULL,
  `match_status` enum('Pending','Confirmed','Rejected') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `from_user` int(11) NOT NULL,
  `to_user` int(11) NOT NULL,
  `report_type` enum('lost','found') NOT NULL,
  `report_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `from_user`, `to_user`, `report_type`, `report_id`, `message`, `created_at`) VALUES
(1, 5, 5, 'lost', 1, 'nakita nako inyung iro', '2025-10-23 18:45:12'),
(2, 6, 5, 'lost', 3, 'a', '2025-10-23 20:53:48'),
(3, 6, 5, 'lost', 3, 'a', '2025-10-23 20:55:17'),
(4, 6, 5, 'lost', 3, 'a', '2025-10-23 20:55:21'),
(5, 6, 5, 'lost', 3, 'a', '2025-10-23 20:57:03'),
(6, 6, 5, 'lost', 3, 'a', '2025-10-23 20:57:05');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `actor_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `actor_id`, `message`, `is_read`, `created_at`) VALUES
(1, 5, 6, 'user1 commented: abc', 0, '2025-10-23 21:03:31');

-- --------------------------------------------------------

--
-- Table structure for table `pets`
--

CREATE TABLE `pets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `species` varchar(50) DEFAULT NULL,
  `breed` varchar(100) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `gender` enum('Male','Female','Unknown') DEFAULT 'Unknown',
  `age` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pets`
--

INSERT INTO `pets` (`id`, `user_id`, `name`, `species`, `breed`, `color`, `gender`, `age`, `created_at`) VALUES
(2, 5, 'iro', 'dog', NULL, 'black', 'Unknown', NULL, '2025-10-23 18:50:15'),
(3, 5, 'iring', 'cat', NULL, 'orange', 'Unknown', NULL, '2025-10-23 18:59:53'),
(5, 6, 'halas', 'snake', NULL, 'yellow', 'Unknown', NULL, '2025-10-23 21:08:41'),
(6, 6, 'manok', 'chicken', NULL, 'multi color', 'Unknown', NULL, '2025-10-23 21:12:31'),
(7, 5, 'rotpe', 'monkey', NULL, 'fenk', 'Unknown', NULL, '2025-11-04 04:56:47');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `contact_number` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `contact_number`, `created_at`) VALUES
(1, 'Test User', 'test@example.com', '$2y$10$i5P0q0hfXzoK2Y4/ZZyQjuPMqIgKknG7ZuPNJxg0VzFDvYyVJsUeK', 'user', NULL, '2025-10-23 16:21:45'),
(3, 'Test User Auth', 'testauth@example.com', '$2y$10$bd5nEGPPbZL4B91qOEbk2.Axv3fA4VoTenzN8arirDgf/.EBp7sxO', 'user', NULL, '2025-10-23 16:23:39'),
(5, 'user', 'user@gmail.com', '$2y$10$4YAei/z4HXQKVe0iUBnr7OuRQRl8u5WzomWjzeQH.xA7jdbgAysp2', 'user', NULL, '2025-10-23 18:23:44'),
(6, 'user1', 'user1@gmail.com', '$2y$10$HkECXGGFXtagt05cKfUYKOe5nkNG5UnTt7Bw0kl1ftUbHJjdpIzbq', 'user', NULL, '2025-10-23 19:30:28'),
(7, 'admin', 'admin@gmail.com', '$2y$10$ohfyXABj.wdVbZ6L023.TeekPkEWFOEsEkX0Jt/FhR.H8rbLyEP4.', 'admin', NULL, '2025-10-23 20:22:29'),
(8, 'perot', 'perot@gmail.com', '$2y$10$S/TttH8Ac2Rvfjpq56hBBebbw0d5ZR.TWb69ojXxnvZlG0EHl0OFu', 'user', NULL, '2025-11-04 04:54:37');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `found_reports`
--
ALTER TABLE `found_reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `location_id` (`location_id`);

--
-- Indexes for table `images`
--
ALTER TABLE `images`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lost_reports`
--
ALTER TABLE `lost_reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `pet_id` (`pet_id`),
  ADD KEY `location_id` (`location_id`);

--
-- Indexes for table `matches`
--
ALTER TABLE `matches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lost_report_id` (`lost_report_id`),
  ADD KEY `found_report_id` (`found_report_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `from_user` (`from_user`),
  ADD KEY `to_user` (`to_user`),
  ADD KEY `report_id` (`report_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `actor_id` (`actor_id`);

--
-- Indexes for table `pets`
--
ALTER TABLE `pets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `found_reports`
--
ALTER TABLE `found_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `images`
--
ALTER TABLE `images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `lost_reports`
--
ALTER TABLE `lost_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `matches`
--
ALTER TABLE `matches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pets`
--
ALTER TABLE `pets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `found_reports`
--
ALTER TABLE `found_reports`
  ADD CONSTRAINT `found_reports_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `found_reports_ibfk_2` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`);

--
-- Constraints for table `lost_reports`
--
ALTER TABLE `lost_reports`
  ADD CONSTRAINT `lost_reports_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `lost_reports_ibfk_2` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`id`),
  ADD CONSTRAINT `lost_reports_ibfk_3` FOREIGN KEY (`location_id`) REFERENCES `locations` (`id`);

--
-- Constraints for table `matches`
--
ALTER TABLE `matches`
  ADD CONSTRAINT `matches_ibfk_1` FOREIGN KEY (`lost_report_id`) REFERENCES `lost_reports` (`id`),
  ADD CONSTRAINT `matches_ibfk_2` FOREIGN KEY (`found_report_id`) REFERENCES `found_reports` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `pets`
--
ALTER TABLE `pets`
  ADD CONSTRAINT `pets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
