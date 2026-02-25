-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 25, 2025 at 12:13 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `donation_management_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `cases`
--

CREATE TABLE `cases` (
  `id` int(10) UNSIGNED NOT NULL,
  `receiver_id` int(10) UNSIGNED NOT NULL,
  `cause_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `needed_amount` decimal(10,2) NOT NULL,
  `raised_amount` decimal(10,2) DEFAULT 0.00,
  `urgency` enum('low','medium','high') DEFAULT 'medium',
  `status` enum('pending','active','fulfilled','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `required_amount` decimal(10,2) NOT NULL,
  `received_amount` decimal(10,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cases`
--

INSERT INTO `cases` (`id`, `receiver_id`, `cause_id`, `title`, `description`, `needed_amount`, `raised_amount`, `urgency`, `status`, `created_at`, `updated_at`, `required_amount`, `received_amount`) VALUES
(1, 5, 1, 'fees', 'i need this....', 500.00, 311.00, 'high', 'active', '2025-11-18 17:59:35', '2025-11-23 11:19:07', 0.00, 111.00),
(2, 5, 5, 'vaccination', 'We vaccinate the street dogs.', 1000.00, 0.00, 'medium', 'active', '2025-11-21 15:05:03', '2025-11-21 15:07:00', 0.00, 0.00),
(3, 5, 4, 'shelter', '...', 1000.00, 500.00, 'high', 'active', '2025-11-23 06:44:30', '2025-11-23 06:48:58', 0.00, 0.00),
(4, 5, 2, 'cancer', 'for treatment', 20000.00, 1000.00, 'high', 'active', '2025-11-25 05:40:27', '2025-11-25 05:44:11', 0.00, 0.00);

--
-- Triggers `cases`
--
DELIMITER $$
CREATE TRIGGER `after_case_update` AFTER UPDATE ON `cases` FOR EACH ROW BEGIN
    -- Auto-update status when raised amount meets or exceeds needed amount
    IF NEW.raised_amount >= NEW.needed_amount AND NEW.status != 'fulfilled' THEN
        UPDATE cases 
        SET status = 'fulfilled'
        WHERE id = NEW.id;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `causes`
--

CREATE TABLE `causes` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `target_amount` decimal(10,2) DEFAULT 0.00,
  `current_amount` decimal(10,2) DEFAULT 0.00,
  `image_url` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `causes`
--

INSERT INTO `causes` (`id`, `name`, `description`, `target_amount`, `current_amount`, `image_url`, `status`, `created_at`) VALUES
(1, 'Education', 'Support children education and school supplies', 50000.00, 311.00, 'education.jpg', 'active', '2025-11-18 16:52:53'),
(2, 'Healthcare', 'Medical treatments and healthcare services', 75000.00, 1200.00, 'healthcare.jpg', 'active', '2025-11-18 16:52:53'),
(3, 'Food Support', 'Provide food for families in need', 30000.00, 500.00, 'food.jpg', 'active', '2025-11-18 16:52:53'),
(4, 'Shelter', 'Housing and accommodation support', 100000.00, 500.00, 'shelter.jpg', 'active', '2025-11-18 16:52:53'),
(5, 'Animal Welfare', 'Support animal shelters, rescue operations, and wildlife conservation', 40000.00, 1200.00, NULL, 'active', '2025-11-18 17:19:28'),
(6, 'Natural Disaster', 'Emergency relief for victims of earthquakes, floods, and other natural disasters', 100000.00, 0.00, NULL, 'active', '2025-11-18 17:19:28');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `email`, `subject`, `message`, `created_at`) VALUES
(1, 'Zakia Rahimi', 'zakia.rahimi@auw.edu.bd', '123', 'helloi', '2025-11-18 15:49:09'),
(2, 'Zakia Rahimi', 'zakia.rahimi@auw.edu.bd', '111', '222', '2025-11-20 05:24:38');

-- --------------------------------------------------------

--
-- Table structure for table `donations`
--

CREATE TABLE `donations` (
  `id` int(10) UNSIGNED NOT NULL,
  `donor_id` int(10) UNSIGNED NOT NULL,
  `cause_id` int(10) UNSIGNED NOT NULL,
  `case_id` int(10) UNSIGNED DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','approved','assigned','completed','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `donations`
--

INSERT INTO `donations` (`id`, `donor_id`, `cause_id`, `case_id`, `amount`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 1, NULL, 111.00, 'pending', '2025-11-18 17:04:44', '2025-11-18 17:04:44'),
(2, 2, 1, 1, 111.00, 'assigned', '2025-11-18 17:13:10', '2025-11-18 18:00:49'),
(3, 2, 3, NULL, 500.00, 'approved', '2025-11-20 05:26:36', '2025-11-20 05:27:24'),
(4, 2, 5, NULL, 1000.00, 'approved', '2025-11-21 14:13:30', '2025-11-21 14:14:22'),
(5, 2, 5, NULL, 200.00, 'pending', '2025-11-21 15:06:00', '2025-11-21 15:06:00'),
(6, 2, 2, NULL, 200.00, 'approved', '2025-11-22 17:07:35', '2025-11-22 17:09:24'),
(7, 2, 4, 3, 500.00, 'assigned', '2025-11-23 06:45:34', '2025-11-23 06:48:58'),
(8, 7, 1, 1, 200.00, 'assigned', '2025-11-23 11:17:19', '2025-11-23 11:19:07'),
(9, 2, 2, 4, 1000.00, 'assigned', '2025-11-25 05:41:27', '2025-11-25 05:44:11');

--
-- Triggers `donations`
--
DELIMITER $$
CREATE TRIGGER `after_donation_delete` AFTER DELETE ON `donations` FOR EACH ROW BEGIN
    -- Remove from cause if countable
    IF OLD.status IN ('approved', 'assigned', 'completed') THEN
        UPDATE causes 
        SET current_amount = current_amount - OLD.amount
        WHERE id = OLD.cause_id;
    END IF;
    
    -- Remove from case if countable
    IF OLD.case_id IS NOT NULL AND OLD.status IN ('assigned', 'completed') THEN
        UPDATE cases 
        SET raised_amount = raised_amount - OLD.amount
        WHERE id = OLD.case_id;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `after_donation_insert` AFTER INSERT ON `donations` FOR EACH ROW BEGIN
    -- Only update cause amount when donation is approved/assigned/completed
    IF NEW.status IN ('approved', 'assigned', 'completed') THEN
        UPDATE causes 
        SET current_amount = current_amount + NEW.amount
        WHERE id = NEW.cause_id;
    END IF;
    
    -- Update case amount when donation is assigned/completed to a case
    IF NEW.case_id IS NOT NULL AND NEW.status IN ('assigned', 'completed') THEN
        UPDATE cases 
        SET raised_amount = raised_amount + NEW.amount
        WHERE id = NEW.case_id;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `after_donation_update` AFTER UPDATE ON `donations` FOR EACH ROW BEGIN
    -- Handle cause amount changes
    IF OLD.status != NEW.status THEN
        -- Moving from pending to approved/assigned/completed
        IF OLD.status = 'pending' AND NEW.status IN ('approved', 'assigned', 'completed') THEN
            UPDATE causes 
            SET current_amount = current_amount + NEW.amount
            WHERE id = NEW.cause_id;
        END IF;
        
        -- Moving from approved/assigned/completed to pending/rejected
        IF OLD.status IN ('approved', 'assigned', 'completed') AND NEW.status IN ('pending', 'rejected') THEN
            UPDATE causes 
            SET current_amount = current_amount - OLD.amount
            WHERE id = NEW.cause_id;
        END IF;
        
        -- Moving between countable statuses with amount change
        IF OLD.status IN ('approved', 'assigned', 'completed') AND NEW.status IN ('approved', 'assigned', 'completed') AND NEW.amount != OLD.amount THEN
            UPDATE causes 
            SET current_amount = current_amount + (NEW.amount - OLD.amount)
            WHERE id = NEW.cause_id;
        END IF;
    END IF;
    
    -- Handle case assignment changes
    IF OLD.case_id != NEW.case_id OR OLD.status != NEW.status THEN
        -- Remove from old case if needed
        IF OLD.case_id IS NOT NULL AND OLD.status IN ('assigned', 'completed') THEN
            UPDATE cases 
            SET raised_amount = raised_amount - OLD.amount
            WHERE id = OLD.case_id;
        END IF;
        
        -- Add to new case if needed
        IF NEW.case_id IS NOT NULL AND NEW.status IN ('assigned', 'completed') THEN
            UPDATE cases 
            SET raised_amount = raised_amount + NEW.amount
            WHERE id = NEW.case_id;
        END IF;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('donor','receiver','admin') NOT NULL DEFAULT 'donor',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `password`, `role`, `status`, `created_at`) VALUES
(1, 'Admin Name', 'admin@example.com', '[hashed_password]', 'admin', 'active', '2025-11-18 16:24:17'),
(2, 'Zakia Rahimi', 'zakia.rahimi@auw.edu.bd', '$2y$10$Z2g31Y63iJNOBeUApAL51OF450VTzKLCo5/aKuYhE07Zvj3sndERC', 'donor', 'active', '2025-11-18 16:41:30'),
(4, 'Zakia', 'admin@hopelink.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', '2025-11-18 17:32:04'),
(5, 'z', 'zak@gmail.com', '$2y$10$17p9PPUSfO/YaEI3KB4SWOeIDPrC8mLgqvqBACOaaw43I6lbyFjs2', 'receiver', 'active', '2025-11-18 17:58:26'),
(7, 'Fatima Ibrahimi', 'fatima.ibrahimi@auw.edu.bd', '$2y$10$yeOok6yFzmw2kzX7m6OIA.fSGn5de8ZcSYkvUttJ8PKSWwtkr.1F2', 'donor', 'active', '2025-11-23 11:16:47'),
(8, 'Basgul Nikzad', 'admin2@hopelink.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'active', '2025-11-24 16:38:04');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cases`
--
ALTER TABLE `cases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `receiver_id` (`receiver_id`),
  ADD KEY `cause_id` (`cause_id`),
  ADD KEY `idx_cases_cause_id` (`cause_id`),
  ADD KEY `idx_cases_receiver_id` (`receiver_id`),
  ADD KEY `idx_cases_status` (`status`);

--
-- Indexes for table `causes`
--
ALTER TABLE `causes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `idx_causes_status` (`status`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `donations`
--
ALTER TABLE `donations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `donor_id` (`donor_id`),
  ADD KEY `cause_id` (`cause_id`),
  ADD KEY `case_id` (`case_id`),
  ADD KEY `idx_donations_cause_id` (`cause_id`),
  ADD KEY `idx_donations_status` (`status`),
  ADD KEY `idx_donations_donor_id` (`donor_id`),
  ADD KEY `idx_donations_case_id` (`case_id`);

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
-- AUTO_INCREMENT for table `cases`
--
ALTER TABLE `cases`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `causes`
--
ALTER TABLE `causes`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `donations`
--
ALTER TABLE `donations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cases`
--
ALTER TABLE `cases`
  ADD CONSTRAINT `cases_ibfk_1` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cases_ibfk_2` FOREIGN KEY (`cause_id`) REFERENCES `causes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cases_cause_id` FOREIGN KEY (`cause_id`) REFERENCES `causes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cases_receiver_id` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `donations`
--
ALTER TABLE `donations`
  ADD CONSTRAINT `donations_ibfk_1` FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `donations_ibfk_2` FOREIGN KEY (`cause_id`) REFERENCES `causes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `donations_ibfk_3` FOREIGN KEY (`case_id`) REFERENCES `cases` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_donations_case_id` FOREIGN KEY (`case_id`) REFERENCES `cases` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_donations_cause_id` FOREIGN KEY (`cause_id`) REFERENCES `causes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_donations_donor_id` FOREIGN KEY (`donor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
