-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 29, 2026 at 06:23 AM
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
-- Database: `digital_business_hub`
--

-- --------------------------------------------------------

--
-- Table structure for table `applications`
--

CREATE TABLE `applications` (
  `application_id` int(11) NOT NULL,
  `job_id` int(11) DEFAULT NULL,
  `student_id` int(11) DEFAULT NULL,
  `cover_letter` text DEFAULT NULL,
  `status` enum('pending','shortlisted','accepted','rejected') DEFAULT 'pending',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `company_profiles`
--

CREATE TABLE `company_profiles` (
  `company_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `company_name` varchar(150) DEFAULT NULL,
  `industry` varchar(100) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `website` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `verified` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `company_profiles`
--

INSERT INTO `company_profiles` (`company_id`, `user_id`, `company_name`, `industry`, `location`, `website`, `description`, `logo`, `verified`) VALUES
(5, 5, 'MAS', 'Healthcare', 'Addis Ababa', 'https://MAS.com', '', NULL, 1),
(10, 10, 'BDU', 'Education', 'Addis Ababa', 'https://BDU.com', '', NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `contacts`
--

CREATE TABLE `contacts` (
  `contact_id` int(11) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `subject` varchar(150) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `job_id` int(11) NOT NULL,
  `company_id` int(11) DEFAULT NULL,
  `job_title` varchar(150) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `salary` varchar(100) DEFAULT NULL,
  `type` enum('Full-Time','Part-Time','Internship','Remote') DEFAULT NULL,
  `description` text DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `status` enum('pending','approved','closed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jobs`
--

INSERT INTO `jobs` (`job_id`, `company_id`, `job_title`, `category`, `location`, `salary`, `type`, `description`, `deadline`, `status`, `created_at`) VALUES
(1, 10, 'Software..', '', 'Addis Ababa', '5000', 'Internship', 'sdhhdsH SDGN\'FKNBK;JN CXVNHKJDFBGNB dhbdflabvljhbcvdsglkjfdhj;h dfjdfnldfng;kjngb;', '2026-05-08', 'approved', '2026-05-06 16:55:05');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `message_id` int(11) NOT NULL,
  `sender_id` int(11) DEFAULT NULL,
  `receiver_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `token_hash` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `email`, `token`, `expires_at`, `token_hash`, `created_at`) VALUES
(33, 'ermikasa125@gmail.com', '', '2026-05-06 18:41:04', '53e56502fbec28b13c217afbd2403979f72045c952331626b8d2fb6806bee976', '2026-05-06 16:39:04'),
(50, 'yordanosajebe@gmail.com', '', '2026-05-22 07:23:27', 'c2dcb43e60896be0074bcc2f4d9e67e6c7dcb7eb7d2ac3037da2f2c31730f5f4', '2026-05-22 05:13:27');

-- --------------------------------------------------------

--
-- Table structure for table `student_profiles`
--

CREATE TABLE `student_profiles` (
  `student_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `university` varchar(150) DEFAULT NULL,
  `department` varchar(150) DEFAULT NULL,
  `graduation_year` year(4) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `cv_file` varchar(255) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_profiles`
--

INSERT INTO `student_profiles` (`student_id`, `user_id`, `university`, `department`, `graduation_year`, `skills`, `bio`, `cv_file`, `profile_photo`) VALUES
(1, 6, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2, 8, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(3, 1, '', '', '0000', '', '', NULL, 'photo_1_1778058325.jpg'),
(4, 9, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `system_logs`
--

CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL,
  `type` varchar(50) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_logs`
--

INSERT INTO `system_logs` (`id`, `type`, `message`, `created_at`) VALUES
(1, 'password_reset_request', 'Password reset requested for: yordanosajebe@gmail.com', '2026-05-05 07:44:21'),
(2, 'password_reset_request', 'Password reset requested for: yordanosajebe@gmail.com', '2026-05-05 07:44:51'),
(3, 'password_reset_request', 'Password reset requested for: yordanosajebe@gmail.com', '2026-05-05 07:56:16'),
(4, 'password_reset_request', 'Password reset requested for: yordanosajebe@gmail.com', '2026-05-05 08:03:09'),
(5, 'password_reset_request', 'Password reset requested for: yordanosajebe@gmail.com', '2026-05-05 08:06:56'),
(6, 'password_reset_request', 'Password reset requested for: yordanosajebe@gmail.com', '2026-05-05 08:06:57'),
(7, 'password_reset_request', 'Password reset requested for: yordanosajebe@gmail.com', '2026-05-05 08:06:59'),
(8, 'password_reset_request', 'Password reset requested for: yordanosajebe@gmail.com', '2026-05-05 08:07:00'),
(9, 'password_reset_request', 'Password reset requested for: yordanosajebe@gmail.com', '2026-05-05 08:07:00'),
(10, 'password_reset_request', 'Password reset requested for: yordanosajebe@gmail.com', '2026-05-05 08:07:01'),
(11, 'password_reset_request', 'Password reset requested for: yordanosajebe@gmail.com', '2026-05-05 08:07:02'),
(12, 'password_reset_request', 'Password reset requested for: yordanosajebe@gmail.com', '2026-05-05 08:51:54'),
(13, 'password_reset_request', 'Password reset requested for: yordanosajebe@gmail.com', '2026-05-05 17:08:48'),
(14, 'password_reset_request', 'Password reset requested for: yordanosajebe@gmail.com', '2026-05-05 17:48:50');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `middle_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('student','company','admin') NOT NULL,
  `status` enum('active','blocked','pending') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `first_name`, `middle_name`, `last_name`, `username`, `email`, `password`, `role`, `status`, `created_at`) VALUES
(1, 'Yordanos', 'Ajebe', 'Sinshaw', 'yorda', 'yordanosajebe@gmail.com', '$2y$10$X8LCG2jEvM5imJL9ssohWe5SxSB92GJWhS.GRV8kwdsPIQw7RJGdu', 'student', 'active', '2026-04-29 05:11:56'),
(2, 'Nibret', 'Migbaru', 'Asefa', 'beeiron', 'nibretmigbaru@gmail.com', '$2y$10$lami7shlCdTPp6UpEzIssO2F3IPsWeRtCEShXTqOWVTOS4AUR998u', 'student', 'active', '2026-05-01 18:25:25'),
(3, 'Teddy', 'Ayalew', 'Molla', 'ted2123', 'teddy@gmail.com', '$2y$10$BEy98Udf9BnArlQnvkc3ju995dGzuHJUGandAUC56x.qs/fLekw/W', 'student', 'active', '2026-05-05 09:26:12'),
(4, 'Tewodros', 'Ayalew', 'Mola', 'teddy', 'tedyson2123@gmail.com', '$2y$10$LToKasxOfFPN05nSLUr3kOL64KdhC7imFQuEm5ok0aiaImADNawwW', 'student', 'active', '2026-05-05 18:11:25'),
(5, 'Mequanent', '', 'Abera', 'mekuab', 'mekuab@MAS.com', '$2y$10$pfzD08ZTsGd5y.RSHyPb2OXkRRC2wzKihphyJDR94E0uOlMgVLgDS', 'company', 'active', '2026-05-05 19:18:47'),
(6, 'ermi', 'kasa', 'wubete', 'ermi', 'ermikasa125@gmail.com', '$2y$10$rmNNZcgiMBBeqPXMkJDJqujaJht7SKepmYyl/skq2Ez4bhFrCrQqG', 'student', 'active', '2026-05-05 19:32:54'),
(7, 'Yordanos', NULL, 'Ajebe Sinshaw', 'yordajebe', 'yordanosajebe@digitalbusinesshub.com', '$2y$10$uqxe4.VlFh6GJPXH35WOX.A58r2ao3gu.x/W/pGEVcVcULJ7b1upa', 'admin', 'active', '2026-05-05 21:40:30'),
(8, 'Girma', 'Fentahun', 'Nigatie', 'girma12', 'girmafentahun970@gmail.com', '$2y$10$o/8CT0n.45lsPU4ThvMRoO3CxoIhkdEx0GwcvY6kFxHwT8uhd7rBu', 'student', 'active', '2026-05-06 08:58:42'),
(9, 'Jemal', 'Ahmed', 'Isa', 'jemal', 'jemal@gmail.com', '$2y$10$MxshsFD7CPZxiMSMYEuLCe6lFEEC.4OhwiQ6h9x4b1eP8hydspmZW', 'student', 'active', '2026-05-06 16:44:48'),
(10, 'Abebe', '', 'Alemu', 'abee', 'abee@BDU.com', '$2y$10$LipKdQZs9Dpf.aJRoV7yUOrgR4eBKcOqVLorZxxEHNpg1wyKCG5wa', 'company', 'active', '2026-05-06 16:49:45');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`application_id`),
  ADD KEY `job_id` (`job_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `company_profiles`
--
ALTER TABLE `company_profiles`
  ADD PRIMARY KEY (`company_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`contact_id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`job_id`),
  ADD KEY `company_id` (`company_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`message_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `student_profiles`
--
ALTER TABLE `student_profiles`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `system_logs`
--
ALTER TABLE `system_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `applications`
--
ALTER TABLE `applications`
  MODIFY `application_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `company_profiles`
--
ALTER TABLE `company_profiles`
  MODIFY `company_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `contact_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `job_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `message_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT for table `student_profiles`
--
ALTER TABLE `student_profiles`
  MODIFY `student_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`job_id`),
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `student_profiles` (`student_id`);

--
-- Constraints for table `company_profiles`
--
ALTER TABLE `company_profiles`
  ADD CONSTRAINT `company_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `jobs`
--
ALTER TABLE `jobs`
  ADD CONSTRAINT `jobs_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `company_profiles` (`company_id`);

--
-- Constraints for table `student_profiles`
--
ALTER TABLE `student_profiles`
  ADD CONSTRAINT `student_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
