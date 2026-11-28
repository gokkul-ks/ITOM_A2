-- =====================================================================
-- Campus Feedback System - MySQL Database Schema
-- Compatible with MySQL 8.0+ / MariaDB 10.4+
-- =====================================================================

-- 1. Create database if not exists
CREATE DATABASE IF NOT EXISTS `campus_feedback`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `campus_feedback`;

-- 2. Create feedback table
CREATE TABLE IF NOT EXISTS `feedback` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `student_name` VARCHAR(100) NOT NULL,
    `category` VARCHAR(50) NOT NULL,
    `rating` TINYINT NOT NULL,
    `comments` TEXT NOT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `chk_rating_range` CHECK (`rating` >= 1 AND `rating` <= 5),
    INDEX `idx_category` (`category`),
    INDEX `idx_created_at` (`created_at` DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Seed initial sample feedback entries (inspired by campus courses, facilities, and events)
INSERT INTO `feedback` (`student_name`, `category`, `rating`, `comments`, `created_at`) VALUES
('Alice Johnson', 'Course', 5, 'Cloud Computing (CS401) lectures and lab exercises provided excellent real-world cloud architecture practice.', '2026-10-15 10:30:00'),
('Bob Smith', 'Facility', 4, 'The Central Library is well-stocked with quiet study pods and high-speed Wi-Fi, though more charging ports would be welcome.', '2026-10-18 14:15:00'),
('Charlie Davis', 'Event', 5, 'Tech Fest 2026 was organized seamlessly! The hackathon challenges and guest keynotes were truly inspiring.', '2026-10-22 18:45:00'),
('Diana Prince', 'Course', 4, 'Data Structures & Algorithms (CS201) problem sets are comprehensive and help build solid problem-solving skills.', '2026-11-02 09:20:00'),
('Ethan Hunt', 'Facility', 3, 'Hostel Mess & Dining menu variety has improved, but weekend breakfast service could be faster during peak hours.', '2026-11-12 13:00:00');
