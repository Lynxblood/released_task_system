-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 08, 2026 at 06:58 AM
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
-- Database: `task_manager`
--

-- --------------------------------------------------------

--
-- Table structure for table `calendar_events`
--

CREATE TABLE `calendar_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `event_type` enum('holiday','academic') NOT NULL,
  `is_global` tinyint(1) DEFAULT 1,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `calendar_events`
--

INSERT INTO `calendar_events` (`id`, `title`, `description`, `event_date`, `event_type`, `is_global`, `created_by`, `is_active`, `created_at`, `updated_at`) VALUES
(10, 'New Year\'s Day', 'Regular Holiday', '2026-01-01', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(11, 'Maundy Thursday', 'Regular Holiday', '2026-04-02', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(12, 'Good Friday', 'Regular Holiday', '2026-04-03', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(13, 'Araw ng Kagitingan', 'Regular Holiday', '2026-04-09', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(14, 'Labor Day', 'Regular Holiday', '2026-05-01', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(15, 'Independence Day', 'Regular Holiday', '2026-06-12', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(16, 'National Heroes Day', 'Regular Holiday', '2026-08-31', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(17, 'Bonifacio Day', 'Regular Holiday', '2026-11-30', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(18, 'Christmas Day', 'Regular Holiday', '2026-12-25', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(19, 'Rizal Day', 'Regular Holiday', '2026-12-30', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(20, 'Chinese New Year', 'Special Non-Working Holiday', '2026-02-17', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(21, 'Black Saturday', 'Special Non-Working Holiday', '2026-04-04', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(22, 'Ninoy Aquino Day', 'Special Non-Working Holiday', '2026-08-21', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(23, 'All Saints\' Day', 'Special Non-Working Holiday', '2026-11-01', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(24, 'All Souls\' Day', 'Special Non-Working Holiday', '2026-11-02', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(25, 'Feast of the Immaculate Conception of Mary', 'Special Non-Working Holiday', '2026-12-08', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(26, 'Christmas Eve', 'Special Non-Working Holiday', '2026-12-24', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(27, 'Last Day of the Year', 'Special Non-Working Holiday', '2026-12-31', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(28, 'EDSA People Power Revolution Anniversary', 'Special Working Holiday', '2026-02-25', 'holiday', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(29, 'Enrollment Period', 'January 5–9', '2026-01-05', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(30, 'Start of Classes', NULL, '2026-01-12', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(31, 'Adding / Changing of Subjects', 'January 12–16', '2026-01-12', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(32, 'Start of Classes (Graduate Studies)', NULL, '2026-01-17', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(33, 'Preliminary Examination', 'February 18–20', '2026-02-18', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(34, 'Preliminary Examination (Graduate Studies)', NULL, '2026-02-21', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(35, 'End of Dropping of Subjects', NULL, '2026-03-30', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(36, 'Midterm Examination', 'April 1–3', '2026-04-01', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(37, 'Midterm Examination (Graduate Studies)', NULL, '2026-04-04', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(38, 'Deadline: Application for Graduation', NULL, '2026-05-04', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(39, 'Deadline: Completion of INC Grades (2nd Sem)', NULL, '2026-05-08', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(40, 'Deadline: Removal of 4.0 (1st Sem)', NULL, '2026-05-08', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(41, 'Final Examination', 'May 13–15', '2026-05-13', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(42, 'Final Examination (Graduate Studies)', NULL, '2026-05-16', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(43, 'Integration / Passing of Clearance', 'May 18–22', '2026-05-18', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(44, 'Deadline: Submission of Grades (Graduating Students)', NULL, '2026-05-22', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(45, 'Deadline: Submission of Grades (Lower Years)', NULL, '2026-05-25', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(46, 'Charter Day', NULL, '2026-05-29', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(47, 'Semestral Break', 'May 18–31', '2026-05-18', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(48, 'Deadline: Correction of Grades (2nd Sem AY 2024–2025)', NULL, '2026-06-04', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(49, 'Institute Council Meeting', 'June 10–11', '2026-06-10', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(50, 'Academic Council Meeting', NULL, '2026-06-19', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(51, 'Recognition Day', NULL, '2026-07-07', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55'),
(52, 'Graduation Day', 'July 8–10', '2026-07-08', 'academic', 1, 1, 1, '2026-01-08 05:33:55', '2026-01-08 05:33:55');

-- --------------------------------------------------------

--
-- Table structure for table `task_accomplished`
--

CREATE TABLE `task_accomplished` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `task_description` text DEFAULT NULL,
  `task_date` date NOT NULL,
  `is_deleted` tinyint(1) DEFAULT 0,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `task_accomplished`
--

INSERT INTO `task_accomplished` (`id`, `user_id`, `task_description`, `task_date`, `is_deleted`, `deleted_at`, `created_at`, `updated_at`) VALUES
(16, 1, 'ads', '2026-01-07', 1, '2026-01-08 01:52:15', '2026-01-07 06:07:47', '2026-01-08 01:52:15'),
(17, 1, 'asdasd', '2026-01-08', 0, NULL, '2026-01-08 02:40:36', '2026-01-08 02:40:36'),
(18, 1, 'asdasd', '2026-01-07', 0, NULL, '2026-01-08 03:00:53', '2026-01-08 03:00:53');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `user_role` varchar(50) NOT NULL DEFAULT 'user',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `user_role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Ivan', 'ivanjustinblas@gmail.com', '$2y$10$.Jmt/CbuvhIZ1Ccb.s/8R.U6WPv.Qat5xXjKVBN.koSYgFJJJsl16', 'user', 1, '2026-01-06 13:12:19', '2026-01-08 05:55:21');

-- --------------------------------------------------------

--
-- Table structure for table `user_preferences`
--

CREATE TABLE `user_preferences` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `dep_head` varchar(150) DEFAULT NULL,
  `designation` varchar(150) DEFAULT NULL,
  `doc_owner_name` varchar(150) DEFAULT NULL,
  `owner_desig` varchar(150) DEFAULT NULL,
  `department` varchar(150) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_preferences`
--

INSERT INTO `user_preferences` (`id`, `user_id`, `dep_head`, `designation`, `doc_owner_name`, `owner_desig`, `department`, `created_at`, `updated_at`) VALUES
(1, 1, 'Ma. Melanie A. Cruz, DIT', 'Mis Director', 'Ivan Justin L. Blas', 'Support Staff', 'MIS', '2026-01-06 14:13:38', '2026-01-06 14:13:38');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `calendar_events`
--
ALTER TABLE `calendar_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_event_admin` (`created_by`);

--
-- Indexes for table `task_accomplished`
--
ALTER TABLE `task_accomplished`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_task_user` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_user_preferences_user` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `calendar_events`
--
ALTER TABLE `calendar_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT for table `task_accomplished`
--
ALTER TABLE `task_accomplished`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `user_preferences`
--
ALTER TABLE `user_preferences`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `calendar_events`
--
ALTER TABLE `calendar_events`
  ADD CONSTRAINT `fk_event_admin` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `task_accomplished`
--
ALTER TABLE `task_accomplished`
  ADD CONSTRAINT `fk_task_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD CONSTRAINT `fk_user_preferences_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
