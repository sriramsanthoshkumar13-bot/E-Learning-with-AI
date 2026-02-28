-- Tamil Nadu Education Portal - Database Schema
-- Created on: 2026-02-23

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+05:30";

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `google_id` varchar(255) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `role` enum('admin','teacher','user') DEFAULT 'user',
  `status` enum('active','inactive','pending','banned') DEFAULT 'pending',
  `email_verified` tinyint(1) DEFAULT 0,
  `otp_code` varchar(10) DEFAULT NULL,
  `otp_expiry` datetime DEFAULT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expiry` datetime DEFAULT NULL,
  `remember_token` varchar(255) DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `google_id` (`google_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`full_name`, `email`, `password`, `role`, `status`, `email_verified`) VALUES
('Admin User', 'admin@tneducation.gov.in', '$2y$10$2MSCAy4WqrtbG9gFgFo3nOP3eU3tDzXyaKc5XtVKnIT59juN9U6tW', 'admin', 'active', 1);
-- Password for admin: admin123

-- --------------------------------------------------------

--
-- Table structure for table `education_content`
--

CREATE TABLE IF NOT EXISTS `education_content` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `color_class` varchar(50) DEFAULT NULL,
  `standard_range` varchar(50) DEFAULT NULL,
  `subjects` json DEFAULT NULL,
  `features` json DEFAULT NULL,
  `display_order` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `education_content`
--

INSERT INTO `education_content` (`title`, `description`, `icon`, `color_class`, `standard_range`, `subjects`, `features`, `display_order`) VALUES
('Primary Education', 'Foundational learning for young minds from Class 1 to 5.', 'fa-child', 'card-primary', '1-5', '[\"Tamil\", \"English\", \"Mathematics\", \"Environmental Science\"]', '[\"Interactive Lessons\", \"Visual Learning\", \"Easy Language\"]', 1),
('Middle School', 'Conceptual bridge for growing students spanning Class 6 to 8.', 'fa-user-graduate', 'card-success', '6-8', '[\"Tamil\", \"English\", \"Math\", \"Science\", \"Social Science\"]', '[\"Foundation Building\", \"Practical Activities\", \"Exam Prep\"]', 2),
('High School', 'Critical academic phase for students in Class 9 and 10.', 'fa-school', 'card-warning', '9-10', '[\"Tamil\", \"English\", \"Math\", \"Science\", \"Social Science\"]', '[\"Board Exam Focus\", \"Mock Tests\", \"Digital Library\"]', 3),
('Higher Secondary', 'Advanced specialization for students in Class 11 and 12.', 'fa-university', 'card-danger', '11-12', '[\"Physics\", \"Chemistry\", \"Biology\", \"Maths\", \"CS\", \"Commerce\"]', '[\"Career Guidance\", \"NEET/JEE Coaching\", \"Specialization\"]', 4);

-- --------------------------------------------------------

--
-- Table structure for table `exams`
--

CREATE TABLE IF NOT EXISTS `exams` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `exam_name` varchar(255) NOT NULL,
  `exam_type` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `eligibility` text DEFAULT NULL,
  `syllabus` text DEFAULT NULL,
  `important_dates` text DEFAULT NULL,
  `application_link` varchar(255) DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `exams`
--

INSERT INTO `exams` (`exam_name`, `exam_type`, `description`, `eligibility`, `syllabus`, `important_dates`, `application_link`, `video_url`) VALUES
('TNPSC Group 4', 'government', 'Combined Civil Services Examination-IV (Group-IV Services) for various posts in Tamil Nadu.', 'Minimum 10th Std pass. Age limits apply based on category.', 'General Tamil/English, General Studies, Aptitude.', 'Notification: June 2026, Exam: Sept 2026', 'https://www.tnpsc.gov.in/', ''),
('TET (Tamil Nadu Teacher Eligibility Test)', 'teacher', 'Qualifying examination for appointment as teachers in schools.', 'Graduate with B.Ed for Paper-II, Higher Secondary with D.T.Ed for Paper-I.', 'Child Development, Language, Relevant Subject.', 'Expected Notification: August 2026', 'https://trb.tn.gov.in/', ''),
('TNPSC Group 2', 'government', 'Combined Civil Services Examination-II for Non-Interview posts.', 'Any Degree from recognized university.', 'General Studies, Aptitude, Language.', 'To be announced', 'https://www.tnpsc.gov.in/', '');

-- --------------------------------------------------------

--
-- Table structure for table `textbooks`
--

CREATE TABLE IF NOT EXISTS `textbooks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `standard` varchar(20) NOT NULL,
  `language` varchar(50) DEFAULT NULL,
  `subject` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `medium` enum('Tamil','English') NOT NULL,
  `term` varchar(20) DEFAULT 'Full',
  `cover_image` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `download_count` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE IF NOT EXISTS `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','danger') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `sender_id` (`sender_id`),
  KEY `receiver_id` (`receiver_id`),
  CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `chat_messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE IF NOT EXISTS `user_sessions` (
  `user_id` int(11) NOT NULL,
  `session_token` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `last_activity` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `is_online` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `user_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `study_videos`
--

CREATE TABLE IF NOT EXISTS `study_videos` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `youtube_url` varchar(500) NOT NULL,
  `category` varchar(100) DEFAULT 'General',
  `subject` varchar(100) DEFAULT '',
  `standard` varchar(20) DEFAULT '',
  `description` text DEFAULT NULL,
  `thumbnail` varchar(500) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `views_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `content_posts`
--

CREATE TABLE IF NOT EXISTS `content_posts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `category` varchar(100) DEFAULT 'General',
  `content` text DEFAULT NULL,
  `excerpt` text DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `author_id` int(11) DEFAULT NULL,
  `status` enum('draft','published','archived') DEFAULT 'draft',
  `featured` tinyint(1) DEFAULT 0,
  `views_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_category` (`category`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;
