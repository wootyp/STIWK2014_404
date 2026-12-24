-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 24, 2026 at 08:48 PM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `scbs_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `slot_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `topic` varchar(255) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Pending',
  `waitlist_position` int(11) DEFAULT NULL,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `slot_id`, `student_id`, `topic`, `status`, `waitlist_position`, `requested_at`) VALUES
(1, 1, 6, 'Discussion about Final Year Project', 'Completed', NULL, '2026-12-22 08:57:05'),
(2, 3, 7, 'Discussion about Software Engineering', 'Cancelled', NULL, '2026-12-22 08:57:05'),
(3, 2, 6, 'About project STIWK2014', 'Cancelled', NULL, '2026-12-23 11:34:46'),
(4, 2, 7, 'Regarding Assignment 2 STIDK2014', 'Cancelled', NULL, '2026-12-23 12:15:02'),
(5, 5, 7, 'test', 'Rejected', NULL, '2026-12-23 14:48:33'),
(6, 5, 6, 'discussion', 'Approved', NULL, '2026-12-23 17:10:58'),
(7, 6, 8, 'Feedback about progress fyp project', 'Rejected', NULL, '2026-12-25 00:52:13');

-- --------------------------------------------------------

--
-- Table structure for table `booking_status_history`
--

CREATE TABLE `booking_status_history` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `old_status` varchar(20) DEFAULT NULL,
  `new_status` varchar(20) NOT NULL,
  `changed_by` int(11) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `changed_at` datetime(6) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `booking_status_history`
--

INSERT INTO `booking_status_history` (`id`, `booking_id`, `old_status`, `new_status`, `changed_by`, `remarks`, `changed_at`) VALUES
(3, 1, NULL, 'Pending', 6, 'Student submitted a consultation request.', '2026-12-22 08:57:05.000000'),
(4, 1, 'Pending', 'Approved', 1, 'Lecturer approved the consultation request.', '2026-12-22 09:15:22.000000'),
(5, 1, 'Approved', 'Completed', 1, 'Consultation session completed.', '2026-12-23 11:05:18.000000'),
(6, 2, NULL, 'Pending', 7, 'Student submitted a consultation request.', '2026-12-22 08:57:05.000000'),
(7, 2, 'Pending', 'Cancelled', 7, 'Student cancelled the consultation request.', '2026-12-22 10:20:45.000000'),
(8, 3, NULL, 'Pending', 6, 'Student submitted a consultation request.', '2026-12-23 11:34:46.000000'),
(9, 3, 'Pending', 'Cancelled', 6, 'Student cancelled the consultation request.', '2026-12-23 12:00:12.000000'),
(10, 4, NULL, 'Pending', 7, 'Student submitted a consultation request.', '2026-12-23 12:15:02.000000'),
(11, 4, 'Pending', 'Cancelled', 7, 'Student cancelled the consultation request.', '2026-12-23 13:10:30.000000'),
(12, 5, NULL, 'Pending', 7, 'Student submitted a consultation request.', '2026-12-23 14:48:33.000000'),
(13, 5, 'Pending', 'Rejected', 1, 'Lecturer rejected the consultation request due to scheduling constraints.', '2026-12-23 15:05:16.000000'),
(14, 6, NULL, 'Pending', 6, 'Student submitted a consultation request.', '2026-12-23 17:10:58.000000'),
(15, 6, 'Pending', 'Approved', 1, 'Lecturer approved the consultation request.', '2026-12-23 17:35:42.000000'),
(16, 7, NULL, 'Pending', 8, 'Student submitted a consultation request.', '2026-12-25 00:52:13.000000'),
(17, 7, 'Pending', 'Rejected', 3, 'Lecturer rejected the consultation request due to scheduling constraints.', '2026-12-25 01:10:28.000000');

-- --------------------------------------------------------

--
-- Table structure for table `consultation_slots`
--

CREATE TABLE `consultation_slots` (
  `id` int(11) NOT NULL,
  `lecturer_id` int(11) NOT NULL,
  `slot_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `consult_type` enum('Face-to-face','Online') NOT NULL,
  `location` varchar(100) DEFAULT NULL,
  `meeting_link` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `consultation_slots`
--

INSERT INTO `consultation_slots` (`id`, `lecturer_id`, `slot_date`, `start_time`, `end_time`, `consult_type`, `location`, `meeting_link`) VALUES
(1, 1, '2026-12-23', '10:00:00', '11:00:00', 'Face-to-face', 'SOC, Room 2.15', NULL),
(2, 1, '2026-12-23', '14:00:00', '15:00:00', 'Online', NULL, 'https://meet.google.com/abc-defg-hij'),
(3, 2, '2026-12-24', '09:00:00', '10:00:00', 'Online', NULL, 'https://meet.google.com/klm-nopq-rst'),
(4, 2, '2026-12-24', '11:00:00', '12:00:00', 'Face-to-face', 'SOC, Room 3.02', NULL),
(5, 1, '2026-12-26', '10:15:00', '12:15:00', 'Face-to-face', 'SOC, Room 2.15', NULL),
(6, 1, '2026-12-30', '13:00:00', '13:30:00', 'Online', NULL, 'https://meet.google.com/abc-defg-hij'),
(7, 3, '2026-12-25', '16:00:00', '16:30:00', 'Face-to-face', 'Lab 2', NULL),
(8, 3, '2026-12-25', '03:40:00', '03:50:00', 'Face-to-face', 'test', NULL),
(9, 3, '2026-12-25', '02:50:00', '03:00:00', 'Face-to-face', 'Lab 2', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `user_id` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('student','lecturer') NOT NULL,
  `office` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `user_id`, `name`, `email`, `password_hash`, `role`, `office`) VALUES
(1, 'LEC001', 'Dr. Ahmad Farhan bin Abdullah', 'ahmadfarhan@gmail.com', '$2y$10$DieaHqeX.Mdy2rkGQ13zeuQWijpICsarcigmQN84gBES9Hup5GXKm', 'lecturer', 'SOC, Room 2.15'),
(2, 'LEC002', 'Dr. Nur Aisyah binti Rahman', 'nuraisyah@gmail.com', '$2y$10$DieaHqeX.Mdy2rkGQ13zeuQWijpICsarcigmQN84gBES9Hup5GXKm', 'lecturer', 'SOC, Room 3.02'),
(3, 'LEC003', 'Dr. Siti Nurul Huda binti Ismail', 'sitihuda@gmail.com', '$2y$10$DieaHqeX.Mdy2rkGQ13zeuQWijpICsarcigmQN84gBES9Hup5GXKm', 'lecturer', 'SOC, Room 3.05'),
(4, 'LEC004', 'Dr. Mohd Hafiz bin Ibrahim', 'hafiz@gmail.com', '$2y$10$DieaHqeX.Mdy2rkGQ13zeuQWijpICsarcigmQN84gBES9Hup5GXKm', 'lecturer', 'SOC, Room 2.08'),
(5, 'LEC005', 'Dr. Noraini binti Yusof', 'noraini@gmail.com', '$2y$10$DieaHqeX.Mdy2rkGQ13zeuQWijpICsarcigmQN84gBES9Hup5GXKm', 'lecturer', 'SOC, Room 3.10'),
(6, 'STU001', 'Muhammad Danish bin Azman', 'danish@gmail.com', '$2y$10$gJ0ZN76qmNw8h/K1vg8.cOnFBaWriLrN9XKuQMWmqd61R7NBafPzm', 'student', NULL),
(7, 'STU002', 'Nur Amira binti Hassan', 'amira@gmail.com', '$2y$10$gJ0ZN76qmNw8h/K1vg8.cOnFBaWriLrN9XKuQMWmqd61R7NBafPzm', 'student', NULL),
(8, 'STU003', 'Nur Athirah binti Zulkifli', 'athirah@gmail.com', '$2y$10$gJ0ZN76qmNw8h/K1vg8.cOnFBaWriLrN9XKuQMWmqd61R7NBafPzm', 'student', NULL),
(9, 'STU004', 'Muhammad Amirul bin Rosli', 'amirul@gmail.com', '$2y$10$gJ0ZN76qmNw8h/K1vg8.cOnFBaWriLrN9XKuQMWmqd61R7NBafPzm', 'student', NULL),
(10, 'STU005', 'Siti Nur Fatihah binti Omar', 'fatihah@gmail.com', '$2y$10$gJ0ZN76qmNw8h/K1vg8.cOnFBaWriLrN9XKuQMWmqd61R7NBafPzm', 'student', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `slot_id` (`slot_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `booking_status_history`
--
ALTER TABLE `booking_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id_changed_at` (`booking_id`,`changed_at`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Indexes for table `consultation_slots`
--
ALTER TABLE `consultation_slots`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lecturer_id` (`lecturer_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `booking_status_history`
--
ALTER TABLE `booking_status_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `consultation_slots`
--
ALTER TABLE `consultation_slots`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`slot_id`) REFERENCES `consultation_slots` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `booking_status_history`
--
ALTER TABLE `booking_status_history`
  ADD CONSTRAINT `booking_status_history_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `booking_status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `consultation_slots`
--
ALTER TABLE `consultation_slots`
  ADD CONSTRAINT `consultation_slots_ibfk_1` FOREIGN KEY (`lecturer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
