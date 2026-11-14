-- Adminer 5.5.1 MariaDB 11.4.10-MariaDB dump

SET NAMES utf8;
SET time_zone = '+00:00';
SET foreign_key_checks = 0;
SET sql_mode = 'NO_AUTO_VALUE_ON_ZERO';

SET NAMES utf8mb4;

DROP TABLE IF EXISTS `alumni`;
CREATE TABLE `alumni` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `graduation_year` year(4) NOT NULL,
  `programme_completed` varchar(160) DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `career_interests` text DEFAULT NULL,
  `achievements` text DEFAULT NULL,
  `current_status` varchar(190) DEFAULT NULL,
  `is_public` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_id` (`student_id`),
  CONSTRAINT `alumni_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `ambassador_reports`;
CREATE TABLE `ambassador_reports` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ambassador_id` int(10) unsigned NOT NULL,
  `report_month` char(7) NOT NULL,
  `activities` text DEFAULT NULL,
  `students_reached` int(10) unsigned NOT NULL DEFAULT 0,
  `needs_identified` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_amb_month` (`ambassador_id`,`report_month`),
  CONSTRAINT `ambassador_reports_ibfk_1` FOREIGN KEY (`ambassador_id`) REFERENCES `school_ambassadors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `announcements`;
CREATE TABLE `announcements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL,
  `body` text NOT NULL,
  `audience` varchar(50) NOT NULL DEFAULT 'all',
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `announcements` (`id`, `title`, `body`, `audience`, `created_by`, `created_at`) VALUES
(1,	'Welcome to the YCBN Academy!',	'We are excited to have you on board. Start with your baseline assessment, then explore Level 1 — DISCOVER lessons.',	'all',	1,	'2026-10-03 07:29:32'),
(2,	'Welcome to the YCBN Academy!',	'We are excited to have you on board. Start with your baseline assessment, then explore Level 1 — DISCOVER lessons.',	'all',	1,	'2026-10-05 07:57:42');

DROP TABLE IF EXISTS `assessment_answers`;
CREATE TABLE `assessment_answers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `result_id` int(10) unsigned NOT NULL,
  `question_id` int(10) unsigned NOT NULL,
  `option_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `question_id` (`question_id`),
  KEY `option_id` (`option_id`),
  KEY `idx_aa_result` (`result_id`),
  CONSTRAINT `assessment_answers_ibfk_1` FOREIGN KEY (`result_id`) REFERENCES `assessment_results` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assessment_answers_ibfk_2` FOREIGN KEY (`question_id`) REFERENCES `assessment_questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assessment_answers_ibfk_3` FOREIGN KEY (`option_id`) REFERENCES `assessment_options` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `assessment_options`;
CREATE TABLE `assessment_options` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `question_id` int(10) unsigned NOT NULL,
  `label` varchar(255) NOT NULL,
  `weights` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`weights`)),
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_ao_question` (`question_id`),
  CONSTRAINT `assessment_options_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `assessment_questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `assessment_options` (`id`, `question_id`, `label`, `weights`, `sort_order`) VALUES
(1,	1,	'Building or fixing things with tools',	'{\"Engineering\":3,\"Skilled Trades\":2}',	1),
(2,	1,	'Using a computer to create something',	'{\"ICT\":3,\"Design & Creative Industries\":1}',	2),
(3,	1,	'Helping people who are sick or in need',	'{\"Medicine & Health\":3,\"Education\":1}',	3),
(4,	1,	'Selling, negotiating or organising money',	'{\"Business & Finance\":3,\"Entrepreneurship\":2}',	4),
(5,	2,	'Mathematics or Physics',	'{\"Engineering\":2,\"ICT\":2,\"Business & Finance\":1}',	1),
(6,	2,	'Biology or Chemistry',	'{\"Medicine & Health\":3,\"Agriculture\":1,\"Environmental Careers\":1}',	2),
(7,	2,	'Literature, History or Languages',	'{\"Law\":2,\"Media & Communication\":2,\"Education\":1}',	3),
(8,	2,	'Agriculture or Entrepreneurship',	'{\"Agriculture\":2,\"Entrepreneurship\":2}',	4),
(9,	3,	'Solving logical problems',	'{\"ICT\":2,\"Engineering\":2}',	1),
(10,	3,	'Speaking and persuading people',	'{\"Law\":2,\"Media & Communication\":2,\"Business & Finance\":1}',	2),
(11,	3,	'Caring for and organising people',	'{\"Medicine & Health\":2,\"Education\":2}',	3),
(12,	3,	'Making things with my hands',	'{\"Skilled Trades\":2,\"Design & Creative Industries\":2}',	4),
(13,	4,	'Watching videos and demonstrations',	'{\"ICT\":1,\"Media & Communication\":1}',	1),
(14,	4,	'Reading and writing notes',	'{\"Law\":1,\"Education\":1}',	2),
(15,	4,	'Learning by doing practical tasks',	'{\"Skilled Trades\":2,\"Agriculture\":1}',	3),
(16,	4,	'Discussing in groups',	'{\"Business & Finance\":1,\"Education\":1}',	4),
(17,	5,	'Yes, many times — I enjoy leading',	'{\"Entrepreneurship\":2,\"Education\":1}',	1),
(18,	5,	'Once or twice',	'{\"Business & Finance\":1}',	2),
(19,	5,	'Not yet, but I would like to',	'{\"Education\":1}',	3),
(20,	5,	'I prefer supporting from behind the scenes',	'{\"ICT\":1,\"Skilled Trades\":1}',	4),
(21,	6,	'Definitely yes',	'{\"Entrepreneurship\":3,\"Business & Finance\":1}',	1),
(22,	6,	'Maybe, if I find a good idea',	'{\"Entrepreneurship\":2}',	2),
(23,	6,	'I would rather work for an organisation',	'{\"Business & Finance\":1,\"Medicine & Health\":1}',	3),
(24,	6,	'I have not decided yet',	'{\"Education\":1}',	4),
(25,	7,	'Very comfortable — I learn new apps fast',	'{\"ICT\":3,\"Design & Creative Industries\":1}',	1),
(26,	7,	'Fairly comfortable',	'{\"ICT\":2}',	2),
(27,	7,	'Basic use only',	'{\"Skilled Trades\":1}',	3),
(28,	7,	'I rarely use digital tools',	'{\"Agriculture\":1,\"Skilled Trades\":1}',	4),
(29,	8,	'Invent or build something new',	'{\"Engineering\":2,\"ICT\":2,\"Entrepreneurship\":1}',	1),
(30,	8,	'Serve and improve my community',	'{\"Medicine & Health\":2,\"Education\":2,\"Environmental Careers\":1}',	2),
(31,	8,	'Run a successful company',	'{\"Entrepreneurship\":3,\"Business & Finance\":2}',	3),
(32,	8,	'Be a respected professional',	'{\"Law\":2,\"Medicine & Health\":1,\"Business & Finance\":1}',	4);

DROP TABLE IF EXISTS `assessment_questions`;
CREATE TABLE `assessment_questions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `assessment_id` int(10) unsigned NOT NULL,
  `question` text NOT NULL,
  `section` varchar(80) DEFAULT 'Interests',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_aq_assessment` (`assessment_id`),
  CONSTRAINT `assessment_questions_ibfk_1` FOREIGN KEY (`assessment_id`) REFERENCES `career_assessments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `assessment_questions` (`id`, `assessment_id`, `question`, `section`, `sort_order`) VALUES
(1,	1,	'Which activity sounds most enjoyable to you?',	'Interests',	1),
(2,	1,	'Which school subject do you enjoy most?',	'Interests',	2),
(3,	1,	'What are you naturally good at?',	'Skills & Strengths',	3),
(4,	1,	'How do you prefer to learn?',	'Learning Preferences',	4),
(5,	1,	'Have you ever led a team, club or class activity?',	'Leadership Interests',	5),
(6,	1,	'Would you like to start your own business one day?',	'Entrepreneurship',	6),
(7,	1,	'How comfortable are you with digital tools (computers, apps, internet)?',	'Digital Interests',	7),
(8,	1,	'Which statement best describes your dream future?',	'Career Aspirations',	8);

DROP TABLE IF EXISTS `assessment_results`;
CREATE TABLE `assessment_results` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `assessment_id` int(10) unsigned NOT NULL,
  `scores` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`scores`)),
  `recommendations` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`recommendations`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `assessment_id` (`assessment_id`),
  KEY `idx_ar_student` (`student_id`),
  CONSTRAINT `assessment_results_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assessment_results_ibfk_2` FOREIGN KEY (`assessment_id`) REFERENCES `career_assessments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `assignments`;
CREATE TABLE `assignments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL,
  `description` text DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `deadline` datetime DEFAULT NULL,
  `max_score` int(10) unsigned NOT NULL DEFAULT 100,
  `course_id` int(10) unsigned DEFAULT NULL,
  `module_id` int(10) unsigned DEFAULT NULL,
  `level` enum('discover','develop','lead','all') NOT NULL DEFAULT 'all',
  `status` enum('draft','published','closed') NOT NULL DEFAULT 'published',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `course_id` (`course_id`),
  KEY `module_id` (`module_id`),
  CONSTRAINT `assignments_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assignments_ibfk_2` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `assignments` (`id`, `title`, `description`, `instructions`, `deadline`, `max_score`, `course_id`, `module_id`, `level`, `status`, `created_at`) VALUES
(1,	'My Career Vision Statement',	'Write a one-page career vision statement.',	'Describe the career you are exploring, why it fits you, and three steps you will take this year. Submit as text below.',	'2026-10-13 10:29:32',	100,	2,	NULL,	'discover',	'published',	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `assignment_submissions`;
CREATE TABLE `assignment_submissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `assignment_id` int(10) unsigned NOT NULL,
  `student_id` int(10) unsigned NOT NULL,
  `body` longtext DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `score` int(11) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `graded_by` int(10) unsigned DEFAULT NULL,
  `graded_at` datetime DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_assignment_student` (`assignment_id`,`student_id`),
  KEY `student_id` (`student_id`),
  KEY `graded_by` (`graded_by`),
  CONSTRAINT `assignment_submissions_ibfk_1` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assignment_submissions_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assignment_submissions_ibfk_3` FOREIGN KEY (`graded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(120) NOT NULL,
  `entity` varchar(60) DEFAULT NULL,
  `entity_id` varchar(60) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_user` (`user_id`),
  KEY `idx_audit_time` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `entity`, `entity_id`, `ip_address`, `created_at`) VALUES
(1,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 10:01:35'),
(2,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 10:08:55'),
(3,	6,	'payment_initiated',	'membership_payments',	'YCBN-PAY-F3737CFF',	'127.0.0.1',	'2026-10-03 10:09:47'),
(4,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 10:13:35'),
(5,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 10:20:56'),
(6,	7,	'login',	'users',	'7',	'127.0.0.1',	'2026-10-03 10:21:35'),
(7,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 10:22:25'),
(8,	5,	'login',	'users',	'5',	'127.0.0.1',	'2026-10-03 10:23:09'),
(9,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 10:23:45'),
(10,	4,	'login',	'users',	'4',	'127.0.0.1',	'2026-10-03 10:24:24'),
(11,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 10:25:12'),
(12,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 10:26:49'),
(13,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 10:46:40'),
(14,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 10:46:41'),
(15,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 10:50:14'),
(16,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 10:58:01'),
(17,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 10:58:02'),
(18,	4,	'login',	'users',	'4',	'127.0.0.1',	'2026-10-03 10:58:03'),
(19,	5,	'login',	'users',	'5',	'127.0.0.1',	'2026-10-03 10:58:03'),
(20,	7,	'login',	'users',	'7',	'127.0.0.1',	'2026-10-03 10:58:04'),
(21,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 11:01:17'),
(22,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 11:09:04'),
(23,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 11:09:05'),
(24,	4,	'login',	'users',	'4',	'127.0.0.1',	'2026-10-03 11:09:05'),
(25,	5,	'login',	'users',	'5',	'127.0.0.1',	'2026-10-03 11:09:05'),
(26,	7,	'login',	'users',	'7',	'127.0.0.1',	'2026-10-03 11:09:06'),
(27,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 11:10:31'),
(28,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 11:10:31'),
(29,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 11:13:02'),
(30,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 12:13:12'),
(31,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 12:21:36'),
(32,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 12:21:36'),
(33,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 12:24:54'),
(34,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 12:24:55'),
(35,	4,	'login',	'users',	'4',	'127.0.0.1',	'2026-10-03 12:24:55'),
(36,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 12:54:27'),
(37,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 12:54:29'),
(38,	4,	'login',	'users',	'4',	'127.0.0.1',	'2026-10-03 12:54:30'),
(39,	5,	'login',	'users',	'5',	'127.0.0.1',	'2026-10-03 12:54:30'),
(40,	7,	'login',	'users',	'7',	'127.0.0.1',	'2026-10-03 12:54:31'),
(41,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 13:53:51'),
(42,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 13:53:51'),
(43,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 14:04:12'),
(44,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 14:06:24'),
(45,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 14:06:26'),
(46,	4,	'login',	'users',	'4',	'127.0.0.1',	'2026-10-03 14:06:27'),
(47,	5,	'login',	'users',	'5',	'127.0.0.1',	'2026-10-03 14:06:28'),
(48,	7,	'login',	'users',	'7',	'127.0.0.1',	'2026-10-03 14:06:28'),
(49,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 14:27:34'),
(50,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 14:34:53'),
(51,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 14:35:28'),
(52,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-03 14:38:50'),
(53,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-03 14:38:51'),
(54,	4,	'login',	'users',	'4',	'127.0.0.1',	'2026-10-03 14:38:52'),
(55,	5,	'login',	'users',	'5',	'127.0.0.1',	'2026-10-03 14:38:52'),
(56,	7,	'login',	'users',	'7',	'127.0.0.1',	'2026-10-03 14:38:53'),
(57,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-05 06:43:05'),
(58,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-05 07:20:47'),
(59,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-05 07:55:42'),
(60,	1,	'announcement_sent',	'announcements',	'7',	'127.0.0.1',	'2026-10-05 07:57:42'),
(61,	6,	'login',	'users',	'6',	'127.0.0.1',	'2026-10-05 07:58:16'),
(62,	1,	'login',	'users',	'1',	'127.0.0.1',	'2026-10-05 09:58:22'),
(63,	1,	'settings_updated',	'system_settings',	'37 keys',	'127.0.0.1',	'2026-10-05 10:04:38');

DROP TABLE IF EXISTS `badges`;
CREATE TABLE `badges` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(60) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `icon` varchar(60) DEFAULT NULL,
  `points_required` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `badges` (`id`, `name`, `slug`, `description`, `icon`, `points_required`) VALUES
(1,	'Career Explorer',	'career_explorer',	'Completed the baseline career assessment.',	'🧭',	0),
(2,	'Skill Builder',	'skill_builder',	'Completed 5 lessons.',	'🛠️',	0),
(3,	'Young Speaker',	'young_speaker',	'Completed a communication module.',	'🎤',	0),
(4,	'Team Player',	'team_player',	'Participated in a group challenge.',	'🤝',	0),
(5,	'Challenge Champion',	'challenge_champion',	'Won or was recognised in a leadership challenge.',	'🏆',	0),
(6,	'Opportunity Seeker',	'opportunity_seeker',	'Applied for an opportunity.',	'🔭',	0),
(7,	'Young Leader',	'young_leader',	'Reached Level 3 — LEAD.',	'⭐',	0),
(8,	'Community Builder',	'community_builder',	'Completed a community project.',	'🏘️',	0);

DROP TABLE IF EXISTS `career_assessments`;
CREATE TABLE `career_assessments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL,
  `description` text DEFAULT NULL,
  `retake_days` int(10) unsigned NOT NULL DEFAULT 90,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `career_assessments` (`id`, `title`, `description`, `retake_days`, `is_active`, `created_at`) VALUES
(1,	'Career & Leadership Baseline Assessment',	'Discover your interests, strengths and preferred activities. Results are guidance — not a fixed verdict on your future.',	90,	1,	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `career_categories`;
CREATE TABLE `career_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(60) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `career_categories` (`id`, `name`, `description`, `icon`, `created_at`) VALUES
(1,	'ICT',	'Software, data, networks and digital careers',	'💻',	'2026-10-03 07:29:32'),
(2,	'Engineering',	'Civil, electrical, mechanical and more',	'⚙️',	'2026-10-03 07:29:32'),
(3,	'Medicine & Health',	'Medicine, nursing, public health',	'🩺',	'2026-10-03 07:29:32'),
(4,	'Business & Finance',	'Accounting, banking, management',	'💼',	'2026-10-03 07:29:32'),
(5,	'Agriculture',	'Agribusiness and modern farming',	'🌱',	'2026-10-03 07:29:32'),
(6,	'Education',	'Teaching and education leadership',	'📚',	'2026-10-03 07:29:32'),
(7,	'Law',	'Legal practice and paralegal careers',	'⚖️',	'2026-10-03 07:29:32'),
(8,	'Media & Communication',	'Journalism, PR, digital media',	'🎙️',	'2026-10-03 07:29:32'),
(9,	'Design & Creative Industries',	'Graphics, fashion, arts',	'🎨',	'2026-10-03 07:29:32'),
(10,	'Entrepreneurship',	'Starting and growing ventures',	'🚀',	'2026-10-03 07:29:32'),
(11,	'Skilled Trades',	'Electrical, plumbing, carpentry, mechanics',	'🔧',	'2026-10-03 07:29:32'),
(12,	'Environmental Careers',	'Conservation and green jobs',	'🌍',	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `career_profiles`;
CREATE TABLE `career_profiles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(10) unsigned NOT NULL,
  `title` varchar(190) NOT NULL,
  `summary` text DEFAULT NULL,
  `content_type` enum('article','video','profile','quiz','resource') NOT NULL DEFAULT 'article',
  `body` longtext DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `resource_url` varchar(255) DEFAULT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'published',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cp_category` (`category_id`),
  FULLTEXT KEY `ft_cp` (`title`,`summary`),
  CONSTRAINT `career_profiles_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `career_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `career_profiles` (`id`, `category_id`, `title`, `summary`, `content_type`, `body`, `video_url`, `resource_url`, `status`, `created_at`) VALUES
(1,	1,	'Software Engineer',	'Builds applications and systems that power the digital economy.',	'profile',	'Software engineers design, build and maintain software. Pathways: university CS, TVET software programmes, or self-taught with portfolios. Key skills: problem-solving, programming, teamwork.',	NULL,	NULL,	'published',	'2026-10-03 07:29:32'),
(2,	3,	'Nurse',	'Provides front-line patient care in hospitals and communities.',	'profile',	'Nursing requires compassion, science subjects (Biology, Chemistry) and accredited training. High demand across Uganda and the region.',	NULL,	NULL,	'published',	'2026-10-03 07:29:32'),
(3,	5,	'Agribusiness Entrepreneur',	'Turns farming into a profitable modern business.',	'profile',	'Agribusiness combines agriculture with business skills: value addition, marketing, record keeping and access to finance.',	NULL,	NULL,	'published',	'2026-10-03 07:29:32'),
(4,	10,	'Social Entrepreneur',	'Builds ventures that solve community problems.',	'profile',	'Social entrepreneurs blend business thinking with community impact. Start small, validate ideas, and grow sustainably.',	NULL,	NULL,	'published',	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `certificates`;
CREATE TABLE `certificates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `certificate_number` varchar(40) NOT NULL,
  `student_id` int(10) unsigned NOT NULL,
  `cert_type` enum('foundation','leadership','career_readiness','young_leader') NOT NULL,
  `title` varchar(190) NOT NULL,
  `programme_level` varchar(40) DEFAULT NULL,
  `signatory` varchar(120) DEFAULT NULL,
  `issued_by` int(10) unsigned DEFAULT NULL,
  `issued_at` datetime NOT NULL,
  `status` enum('valid','revoked') NOT NULL DEFAULT 'valid',
  PRIMARY KEY (`id`),
  UNIQUE KEY `certificate_number` (`certificate_number`),
  KEY `issued_by` (`issued_by`),
  KEY `idx_cert_student` (`student_id`),
  CONSTRAINT `certificates_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `certificates_ibfk_2` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `certificates` (`id`, `certificate_number`, `student_id`, `cert_type`, `title`, `programme_level`, `signatory`, `issued_by`, `issued_at`, `status`) VALUES
(1,	'YCBN-2026-000001',	1,	'foundation',	'YCBN Career & Leadership Foundation Certificate',	'Level 1 — DISCOVER',	'Executive Director, YCBN',	1,	'2026-10-03 10:29:32',	'valid');

DROP TABLE IF EXISTS `certificate_verifications`;
CREATE TABLE `certificate_verifications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `certificate_number` varchar(40) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `verified_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cv_code` (`certificate_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `certificate_verifications` (`id`, `certificate_number`, `ip_address`, `verified_at`) VALUES
(1,	'YCBN-2026-000001',	'127.0.0.1',	'2026-10-03 14:04:54');

DROP TABLE IF EXISTS `challenge_submissions`;
CREATE TABLE `challenge_submissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `challenge_id` int(10) unsigned NOT NULL,
  `student_id` int(10) unsigned NOT NULL,
  `body` longtext DEFAULT NULL,
  `evidence` varchar(255) DEFAULT NULL,
  `link` varchar(255) DEFAULT NULL,
  `status` enum('submitted','reviewed','approved','rejected') NOT NULL DEFAULT 'submitted',
  `points_awarded` int(10) unsigned NOT NULL DEFAULT 0,
  `feedback` text DEFAULT NULL,
  `is_winner` tinyint(1) NOT NULL DEFAULT 0,
  `reviewed_by` int(10) unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_challenge_student` (`challenge_id`,`student_id`),
  KEY `student_id` (`student_id`),
  KEY `reviewed_by` (`reviewed_by`),
  CONSTRAINT `challenge_submissions_ibfk_1` FOREIGN KEY (`challenge_id`) REFERENCES `leadership_challenges` (`id`) ON DELETE CASCADE,
  CONSTRAINT `challenge_submissions_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `challenge_submissions_ibfk_3` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `courses`;
CREATE TABLE `courses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `category` enum('career','leadership','skills','bootcamp') NOT NULL DEFAULT 'leadership',
  `level` enum('discover','develop','lead','all') NOT NULL DEFAULT 'all',
  `thumbnail` varchar(255) DEFAULT NULL,
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `courses` (`id`, `title`, `slug`, `description`, `category`, `level`, `thumbnail`, `status`, `created_at`) VALUES
(1,	'Leadership Academy',	'leadership-academy',	'Twelve modules that grow you from self-leadership to community leadership.',	'leadership',	'all',	NULL,	'published',	'2026-10-03 07:29:32'),
(2,	'Career Discovery',	'career-discovery',	'Explore careers, pathways and planning for your future.',	'career',	'discover',	NULL,	'published',	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `events`;
CREATE TABLE `events` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `mode` enum('virtual','physical','hybrid') NOT NULL DEFAULT 'virtual',
  `venue` varchar(190) DEFAULT NULL,
  `meeting_url` varchar(255) DEFAULT NULL,
  `speaker` varchar(160) DEFAULT NULL,
  `category` varchar(80) DEFAULT NULL,
  `min_plan_slug` varchar(60) NOT NULL DEFAULT 'explorer',
  `max_participants` int(10) unsigned DEFAULT NULL,
  `registration_deadline` datetime DEFAULT NULL,
  `status` enum('draft','published','cancelled','completed') NOT NULL DEFAULT 'published',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_events_date` (`event_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `events` (`id`, `title`, `description`, `event_date`, `start_time`, `end_time`, `mode`, `venue`, `meeting_url`, `speaker`, `category`, `min_plan_slug`, `max_participants`, `registration_deadline`, `status`, `created_at`) VALUES
(1,	'Academy Live: Careers in Technology',	'A live masterclass with software engineers sharing their journeys.',	'2026-10-10',	'10:00:00',	'11:30:00',	'virtual',	NULL,	'https://meet.example.com/ycbn-tech',	'Eng. Sarah Nakato',	'Academy Live',	'explorer',	200,	'2026-10-09 00:00:00',	'published',	'2026-10-03 07:29:32'),
(2,	'CV Writing Workshop',	'Hands-on workshop to build your first professional CV.',	'2026-10-15',	'14:00:00',	'16:00:00',	'hybrid',	NULL,	'https://meet.example.com/ycbn-cv',	'YCBN Programme Team',	'Skills',	'academy_member',	60,	'2026-10-13 00:00:00',	'published',	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `event_attendance`;
CREATE TABLE `event_attendance` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `registration_id` int(10) unsigned NOT NULL,
  `attended` tinyint(1) NOT NULL DEFAULT 0,
  `attended_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `registration_id` (`registration_id`),
  CONSTRAINT `event_attendance_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `event_registrations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `event_registrations`;
CREATE TABLE `event_registrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `event_id` int(10) unsigned NOT NULL,
  `student_id` int(10) unsigned NOT NULL,
  `status` enum('registered','cancelled') NOT NULL DEFAULT 'registered',
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_event_student` (`event_id`,`student_id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `event_registrations_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  CONSTRAINT `event_registrations_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `event_registrations` (`id`, `event_id`, `student_id`, `status`, `registered_at`) VALUES
(1,	2,	1,	'registered',	'2026-10-05 07:59:23'),
(2,	1,	1,	'registered',	'2026-10-05 07:59:41');

DROP TABLE IF EXISTS `leadership_challenges`;
CREATE TABLE `leadership_challenges` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL,
  `description` text DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `level` enum('discover','develop','lead','all') NOT NULL DEFAULT 'all',
  `points` int(10) unsigned NOT NULL DEFAULT 50,
  `submission_type` enum('text','file','link','any') NOT NULL DEFAULT 'any',
  `attachment` varchar(255) DEFAULT NULL,
  `status` enum('draft','open','closed') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `leadership_challenges` (`id`, `title`, `description`, `instructions`, `start_date`, `end_date`, `level`, `points`, `submission_type`, `attachment`, `status`, `created_at`) VALUES
(1,	'Lead a 15-Minute Study Group',	'Organise and lead a short study group in your class or community.',	'1. Pick a subject. 2. Invite 3–5 classmates. 3. Lead a 15-minute session. 4. Write a short reflection on what went well and what you would improve.',	'2026-10-03',	'2026-10-17',	'discover',	50,	'text',	NULL,	'open',	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `lessons`;
CREATE TABLE `lessons` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `module_id` int(10) unsigned DEFAULT NULL,
  `course_id` int(10) unsigned DEFAULT NULL,
  `title` varchar(190) NOT NULL,
  `description` text DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `resource_url` varchar(255) DEFAULT NULL,
  `estimated_minutes` int(10) unsigned NOT NULL DEFAULT 20,
  `level` enum('discover','develop','lead','all') NOT NULL DEFAULT 'all',
  `category` varchar(80) DEFAULT NULL,
  `min_plan_slug` varchar(60) NOT NULL DEFAULT 'explorer',
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `module_id` (`module_id`),
  KEY `idx_lessons_status` (`status`),
  KEY `idx_lessons_course` (`course_id`),
  FULLTEXT KEY `ft_lessons` (`title`,`description`),
  CONSTRAINT `lessons_ibfk_1` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lessons_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `lessons` (`id`, `module_id`, `course_id`, `title`, `description`, `thumbnail`, `video_url`, `content`, `resource_url`, `estimated_minutes`, `level`, `category`, `min_plan_slug`, `status`, `created_at`, `updated_at`) VALUES
(1,	1,	1,	'Knowing Yourself: Strengths & Values',	'Start your leadership journey by understanding who you are.',	NULL,	NULL,	'<p>Self-leadership begins with self-awareness. In this lesson you will identify your top strengths, your core values and how they shape your choices.</p><h3>Activity</h3><p>Write down three strengths and one value that matters most to you.</p>',	NULL,	20,	'discover',	'Self-leadership',	'explorer',	'published',	'2026-10-03 07:29:32',	'2026-10-03 07:29:32'),
(2,	1,	1,	'Goal Setting with SMART Goals',	'Turn dreams into clear, achievable goals.',	NULL,	NULL,	'<p>A SMART goal is Specific, Measurable, Achievable, Relevant and Time-bound. This lesson walks you through setting one academic and one personal goal.</p>',	NULL,	25,	'discover',	'Self-leadership',	'academy_member',	'published',	'2026-10-03 07:29:32',	'2026-10-03 07:29:32'),
(3,	2,	1,	'Speaking with Confidence',	'Practical techniques for clear public speaking.',	NULL,	NULL,	'<p>Great speakers are made, not born. Learn the 3Ps — Prepare, Practise, Present — and how to manage nerves.</p>',	NULL,	30,	'develop',	'Communication',	'academy_member',	'published',	'2026-10-03 07:29:32',	'2026-10-03 07:29:32'),
(4,	3,	1,	'Making Good Decisions',	'A simple framework for better choices.',	NULL,	NULL,	'<p>Use the STOP method: Stop, Think, Options, Pick. Apply it to a real decision you are facing this term.</p>',	NULL,	25,	'develop',	'Decision-making',	'academy_member',	'published',	'2026-10-03 07:29:32',	'2026-10-03 07:29:32'),
(5,	4,	2,	'Career Fields of the Future',	'Emerging careers and how to prepare for them.',	NULL,	NULL,	'<p>From renewable energy to data science, explore where opportunities are growing in Uganda and beyond — and the subjects that open those doors.</p>',	NULL,	30,	'discover',	'Career exploration',	'explorer',	'published',	'2026-10-03 07:29:32',	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `lesson_progress`;
CREATE TABLE `lesson_progress` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `lesson_id` int(10) unsigned NOT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lesson_student` (`student_id`,`lesson_id`),
  KEY `lesson_id` (`lesson_id`),
  CONSTRAINT `lesson_progress_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lesson_progress_ibfk_2` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `login_attempts`;
CREATE TABLE `login_attempts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `success` tinyint(1) NOT NULL DEFAULT 0,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_login_email` (`email`),
  KEY `idx_login_time` (`attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `login_attempts` (`id`, `email`, `ip_address`, `success`, `attempted_at`) VALUES
(1,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:01:35'),
(2,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:08:55'),
(3,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:13:35'),
(4,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:20:56'),
(5,	'parent@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:21:35'),
(6,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:22:25'),
(7,	'school@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:23:09'),
(8,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:23:45'),
(9,	'mentor@ycbn.test',	'127.0.0.1',	0,	'2026-10-03 10:24:19'),
(10,	'mentor@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:24:24'),
(11,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:25:12'),
(12,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:26:49'),
(13,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:46:40'),
(14,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:46:41'),
(15,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:50:14'),
(16,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:58:01'),
(17,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:58:02'),
(18,	'mentor@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:58:03'),
(19,	'school@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:58:03'),
(20,	'parent@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 10:58:04'),
(21,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 11:01:17'),
(22,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 11:09:04'),
(23,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 11:09:05'),
(24,	'mentor@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 11:09:05'),
(25,	'school@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 11:09:05'),
(26,	'parent@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 11:09:06'),
(27,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 11:10:31'),
(28,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 11:10:31'),
(29,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 11:13:02'),
(30,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 12:13:12'),
(31,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 12:21:36'),
(32,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 12:21:36'),
(33,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 12:24:54'),
(34,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 12:24:55'),
(35,	'mentor@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 12:24:55'),
(36,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 12:54:27'),
(37,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 12:54:29'),
(38,	'mentor@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 12:54:30'),
(39,	'school@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 12:54:30'),
(40,	'parent@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 12:54:31'),
(41,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 13:53:51'),
(42,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 13:53:51'),
(43,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 14:04:12'),
(44,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 14:06:24'),
(45,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 14:06:26'),
(46,	'mentor@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 14:06:27'),
(47,	'school@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 14:06:28'),
(48,	'parent@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 14:06:28'),
(49,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 14:27:34'),
(50,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 14:34:53'),
(51,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 14:35:28'),
(52,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 14:38:50'),
(53,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 14:38:51'),
(54,	'mentor@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 14:38:52'),
(55,	'school@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 14:38:52'),
(56,	'parent@ycbn.test',	'127.0.0.1',	1,	'2026-10-03 14:38:53'),
(57,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-05 06:43:05'),
(58,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-05 07:20:47'),
(59,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-05 07:55:42'),
(60,	'student@ycbn.test',	'127.0.0.1',	1,	'2026-10-05 07:58:16'),
(61,	'admin@ycbn.test',	'127.0.0.1',	1,	'2026-10-05 09:58:22');

DROP TABLE IF EXISTS `memberships`;
CREATE TABLE `memberships` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `plan_id` int(10) unsigned NOT NULL,
  `status` enum('pending','active','expired','cancelled') NOT NULL DEFAULT 'pending',
  `starts_at` date DEFAULT NULL,
  `ends_at` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `plan_id` (`plan_id`),
  KEY `idx_memberships_status` (`status`),
  KEY `idx_memberships_student` (`student_id`),
  CONSTRAINT `memberships_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `memberships_ibfk_2` FOREIGN KEY (`plan_id`) REFERENCES `membership_plans` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `memberships` (`id`, `student_id`, `plan_id`, `status`, `starts_at`, `ends_at`, `created_at`, `updated_at`) VALUES
(1,	1,	2,	'active',	'2026-10-03',	'2026-11-02',	'2026-10-03 07:29:32',	'2026-10-03 07:29:32'),
(2,	1,	4,	'pending',	NULL,	NULL,	'2026-10-03 10:09:47',	'2026-10-03 10:09:47'),
(3,	1,	1,	'active',	'2026-10-05',	NULL,	'2026-10-05 07:59:00',	'2026-10-05 07:59:00');

DROP TABLE IF EXISTS `membership_payments`;
CREATE TABLE `membership_payments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `payment_ref` varchar(40) NOT NULL,
  `student_id` int(10) unsigned NOT NULL,
  `parent_id` int(10) unsigned DEFAULT NULL,
  `membership_id` int(10) unsigned DEFAULT NULL,
  `plan_id` int(10) unsigned DEFAULT NULL,
  `category` enum('membership','bootcamp','career_package','school_contract','sponsorship','grant') NOT NULL DEFAULT 'membership',
  `amount` decimal(12,2) NOT NULL,
  `currency` char(3) NOT NULL DEFAULT 'UGX',
  `payment_method` enum('mtn_momo','airtel_money','bank_transfer','cash','card','other') NOT NULL DEFAULT 'mtn_momo',
  `payer_reference` varchar(120) DEFAULT NULL,
  `transaction_id` varchar(120) DEFAULT NULL,
  `status` enum('pending','submitted','verified','failed','cancelled','refunded') NOT NULL DEFAULT 'pending',
  `paid_at` datetime DEFAULT NULL,
  `verified_by` int(10) unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `receipt_number` varchar(40) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_ref` (`payment_ref`),
  UNIQUE KEY `receipt_number` (`receipt_number`),
  KEY `parent_id` (`parent_id`),
  KEY `membership_id` (`membership_id`),
  KEY `plan_id` (`plan_id`),
  KEY `verified_by` (`verified_by`),
  KEY `idx_pay_status` (`status`),
  KEY `idx_pay_student` (`student_id`),
  KEY `idx_pay_created` (`created_at`),
  KEY `idx_pay_category` (`category`),
  CONSTRAINT `membership_payments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membership_payments_ibfk_2` FOREIGN KEY (`parent_id`) REFERENCES `parents_guardians` (`id`) ON DELETE SET NULL,
  CONSTRAINT `membership_payments_ibfk_3` FOREIGN KEY (`membership_id`) REFERENCES `memberships` (`id`) ON DELETE SET NULL,
  CONSTRAINT `membership_payments_ibfk_4` FOREIGN KEY (`plan_id`) REFERENCES `membership_plans` (`id`) ON DELETE SET NULL,
  CONSTRAINT `membership_payments_ibfk_5` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `membership_payments` (`id`, `payment_ref`, `student_id`, `parent_id`, `membership_id`, `plan_id`, `category`, `amount`, `currency`, `payment_method`, `payer_reference`, `transaction_id`, `status`, `paid_at`, `verified_by`, `verified_at`, `receipt_number`, `notes`, `created_at`, `updated_at`) VALUES
(1,	'YCBN-PAY-DEMO0001',	1,	NULL,	NULL,	2,	'membership',	10000.00,	'UGX',	'mtn_momo',	'YCBN-ACADEMY',	'MM12345678',	'verified',	'2026-10-03 10:29:32',	3,	'2026-10-03 10:29:32',	'YCBN-RCT-000001',	NULL,	'2026-10-03 07:29:32',	'2026-10-03 07:29:32'),
(2,	'YCBN-PAY-F3737CFF',	1,	NULL,	2,	4,	'career_package',	50000.00,	'UGX',	'mtn_momo',	'YCBN-ACADEMY',	NULL,	'pending',	NULL,	NULL,	NULL,	NULL,	NULL,	'2026-10-03 10:09:47',	'2026-10-03 10:09:47');

DROP TABLE IF EXISTS `membership_plans`;
CREATE TABLE `membership_plans` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(60) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL DEFAULT 0.00,
  `currency` char(3) NOT NULL DEFAULT 'UGX',
  `billing_cycle` enum('free','monthly','one_off') NOT NULL DEFAULT 'monthly',
  `benefits` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `membership_plans` (`id`, `name`, `slug`, `description`, `price`, `currency`, `billing_cycle`, `benefits`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1,	'Explorer',	'explorer',	'Free starter access to the Academy.',	0.00,	'UGX',	'free',	'Public lessons\nSelected events\nSelected opportunities',	1,	1,	'2026-10-03 07:29:32',	'2026-10-03 07:29:32'),
(2,	'Academy Member',	'academy_member',	'Full weekly academy experience.',	10000.00,	'UGX',	'monthly',	'Weekly lessons\nMentorship sessions\nResources\nChallenges',	1,	2,	'2026-10-03 07:29:32',	'2026-10-03 07:29:32'),
(3,	'Leadership Plus',	'leadership_plus',	'Premium leadership coaching track.',	25000.00,	'UGX',	'monthly',	'All Academy Member benefits\nSmall-group mentorship\nCareer planning\nLeadership coaching',	1,	3,	'2026-10-03 07:29:32',	'2026-10-03 07:29:32'),
(4,	'Career Direction Package',	'career_direction',	'One-off personal career guidance package.',	50000.00,	'UGX',	'one_off',	'Career assessment\nCareer planning session\nIndividual guidance',	1,	4,	'2026-10-03 07:29:32',	'2026-10-03 07:29:32'),
(5,	'Holiday Bootcamp',	'holiday_bootcamp',	'1–2 week intensive career & leadership programme.',	50000.00,	'UGX',	'one_off',	'Intensive bootcamp\nPractical projects\nCertificate of participation',	1,	5,	'2026-10-03 07:29:32',	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `mentors`;
CREATE TABLE `mentors` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `profession` varchar(120) DEFAULT NULL,
  `organisation` varchar(160) DEFAULT NULL,
  `biography` text DEFAULT NULL,
  `career_category_id` int(10) unsigned DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `availability` varchar(190) DEFAULT NULL,
  `verification_status` enum('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `career_category_id` (`career_category_id`),
  CONSTRAINT `mentors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mentors_ibfk_2` FOREIGN KEY (`career_category_id`) REFERENCES `career_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `mentors` (`id`, `user_id`, `profession`, `organisation`, `biography`, `career_category_id`, `profile_photo`, `availability`, `verification_status`, `created_at`) VALUES
(1,	4,	'Software Engineer',	'TechHub Uganda',	'Sarah is a senior software engineer with 8 years of experience building fintech products. She mentors students interested in ICT careers.',	1,	NULL,	'Thursdays 4–6pm EAT',	'verified',	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `mentorship_groups`;
CREATE TABLE `mentorship_groups` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `mentor_id` int(10) unsigned NOT NULL,
  `name` varchar(120) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `mentor_id` (`mentor_id`),
  CONSTRAINT `mentorship_groups_ibfk_1` FOREIGN KEY (`mentor_id`) REFERENCES `mentors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `mentorship_members`;
CREATE TABLE `mentorship_members` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `group_id` int(10) unsigned DEFAULT NULL,
  `mentor_id` int(10) unsigned NOT NULL,
  `student_id` int(10) unsigned NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mentor_student` (`mentor_id`,`student_id`),
  KEY `group_id` (`group_id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `mentorship_members_ibfk_1` FOREIGN KEY (`group_id`) REFERENCES `mentorship_groups` (`id`) ON DELETE SET NULL,
  CONSTRAINT `mentorship_members_ibfk_2` FOREIGN KEY (`mentor_id`) REFERENCES `mentors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mentorship_members_ibfk_3` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `mentorship_members` (`id`, `group_id`, `mentor_id`, `student_id`, `created_at`) VALUES
(1,	NULL,	1,	1,	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `mentor_expertise`;
CREATE TABLE `mentor_expertise` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `mentor_id` int(10) unsigned NOT NULL,
  `expertise` varchar(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_mentor_expertise` (`mentor_id`,`expertise`),
  CONSTRAINT `mentor_expertise_ibfk_1` FOREIGN KEY (`mentor_id`) REFERENCES `mentors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `mentor_expertise` (`id`, `mentor_id`, `expertise`) VALUES
(2,	1,	'Career planning'),
(3,	1,	'Digital skills'),
(1,	1,	'Software development');

DROP TABLE IF EXISTS `mentor_sessions`;
CREATE TABLE `mentor_sessions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `mentor_id` int(10) unsigned NOT NULL,
  `group_id` int(10) unsigned DEFAULT NULL,
  `title` varchar(190) NOT NULL,
  `scheduled_at` datetime NOT NULL,
  `duration_minutes` int(10) unsigned NOT NULL DEFAULT 60,
  `meeting_url` varchar(255) DEFAULT NULL,
  `status` enum('scheduled','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  `notes` text DEFAULT NULL,
  `follow_up` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `mentor_id` (`mentor_id`),
  KEY `group_id` (`group_id`),
  KEY `idx_sessions_date` (`scheduled_at`),
  CONSTRAINT `mentor_sessions_ibfk_1` FOREIGN KEY (`mentor_id`) REFERENCES `mentors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mentor_sessions_ibfk_2` FOREIGN KEY (`group_id`) REFERENCES `mentorship_groups` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `mentor_sessions` (`id`, `mentor_id`, `group_id`, `title`, `scheduled_at`, `duration_minutes`, `meeting_url`, `status`, `notes`, `follow_up`, `created_at`) VALUES
(1,	1,	NULL,	'Introduction & Goal Setting',	'2026-10-06 10:29:32',	60,	'https://meet.example.com/ycbn-mentor',	'scheduled',	NULL,	NULL,	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `modules`;
CREATE TABLE `modules` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `course_id` int(10) unsigned NOT NULL,
  `title` varchar(190) NOT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_modules_course` (`course_id`),
  CONSTRAINT `modules_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `modules` (`id`, `course_id`, `title`, `description`, `sort_order`) VALUES
(1,	1,	'Self-Leadership',	'Know yourself, set goals, manage your time.',	1),
(2,	1,	'Communication & Public Speaking',	'Speak with clarity and confidence.',	2),
(3,	1,	'Teamwork & Decision-Making',	'Work with others and make sound choices.',	3),
(4,	2,	'Exploring Career Paths',	'Career fields, subjects and pathways.',	1);

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `title` varchar(190) NOT NULL,
  `message` text DEFAULT NULL,
  `type` varchar(40) NOT NULL DEFAULT 'info',
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_user` (`user_id`,`is_read`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `link`, `is_read`, `created_at`) VALUES
(1,	1,	'Welcome to the YCBN Academy!',	'We are excited to have you on board. Start with your baseline assessment, then explore Level 1 — DISCOVER lessons.',	'announcement',	NULL,	0,	'2026-10-05 07:57:42'),
(2,	2,	'Welcome to the YCBN Academy!',	'We are excited to have you on board. Start with your baseline assessment, then explore Level 1 — DISCOVER lessons.',	'announcement',	NULL,	0,	'2026-10-05 07:57:42'),
(3,	3,	'Welcome to the YCBN Academy!',	'We are excited to have you on board. Start with your baseline assessment, then explore Level 1 — DISCOVER lessons.',	'announcement',	NULL,	0,	'2026-10-05 07:57:42'),
(4,	4,	'Welcome to the YCBN Academy!',	'We are excited to have you on board. Start with your baseline assessment, then explore Level 1 — DISCOVER lessons.',	'announcement',	NULL,	0,	'2026-10-05 07:57:42'),
(5,	5,	'Welcome to the YCBN Academy!',	'We are excited to have you on board. Start with your baseline assessment, then explore Level 1 — DISCOVER lessons.',	'announcement',	NULL,	0,	'2026-10-05 07:57:42'),
(6,	6,	'Welcome to the YCBN Academy!',	'We are excited to have you on board. Start with your baseline assessment, then explore Level 1 — DISCOVER lessons.',	'announcement',	NULL,	1,	'2026-10-05 07:57:42'),
(7,	7,	'Welcome to the YCBN Academy!',	'We are excited to have you on board. Start with your baseline assessment, then explore Level 1 — DISCOVER lessons.',	'announcement',	NULL,	0,	'2026-10-05 07:57:42'),
(8,	6,	'Event registration confirmed',	'You are registered for \"CV Writing Workshop\" on 15 Oct 2026.',	'event',	'/student/events.php',	0,	'2026-10-05 07:59:23'),
(9,	6,	'Event registration confirmed',	'You are registered for \"Academy Live: Careers in Technology\" on 10 Oct 2026.',	'event',	'/student/events.php',	0,	'2026-10-05 07:59:41');

DROP TABLE IF EXISTS `opportunities`;
CREATE TABLE `opportunities` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(190) NOT NULL,
  `organisation` varchar(190) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `category` enum('scholarship','competition','internship','volunteering','youth_programme','entrepreneurship','training','fellowship','event') NOT NULL,
  `eligibility` text DEFAULT NULL,
  `location` varchar(160) DEFAULT NULL,
  `application_url` varchar(255) DEFAULT NULL,
  `deadline` date DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('draft','published','closed') NOT NULL DEFAULT 'published',
  `posted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_opp_category` (`category`),
  KEY `idx_opp_deadline` (`deadline`),
  FULLTEXT KEY `ft_opp` (`title`,`organisation`,`description`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `opportunities` (`id`, `title`, `organisation`, `description`, `category`, `eligibility`, `location`, `application_url`, `deadline`, `image`, `status`, `posted_at`) VALUES
(1,	'Mastercard Foundation Scholars Program',	'Mastercard Foundation',	'Full scholarships for academically talented young Africans to study at partner universities.',	'scholarship',	'Secondary school leavers with strong academics and leadership.',	'Uganda / Partner universities',	'https://mastercardfdn.org',	'2026-12-02',	NULL,	'published',	'2026-10-03 07:29:32'),
(2,	'National ICT Innovation Challenge',	'Ministry of ICT (Demo)',	'A national competition for student tech innovators with mentorship and prizes.',	'competition',	'Students aged 14–25 with an ICT idea.',	'Kampala',	'https://example.com/ict-challenge',	'2026-11-17',	NULL,	'published',	'2026-10-03 07:29:32'),
(3,	'Junior Achievers Internship',	'YCBN Partners (Demo)',	'Two-week workplace exposure internship during school holidays.',	'internship',	'Academy Members in S.3 and above.',	'Kampala',	'https://example.com/internship',	'2026-11-02',	NULL,	'published',	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `opportunity_bookmarks`;
CREATE TABLE `opportunity_bookmarks` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `opportunity_id` int(10) unsigned NOT NULL,
  `status` enum('bookmarked','interested','applied') NOT NULL DEFAULT 'bookmarked',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_opp_student` (`student_id`,`opportunity_id`),
  KEY `opportunity_id` (`opportunity_id`),
  CONSTRAINT `opportunity_bookmarks_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `opportunity_bookmarks_ibfk_2` FOREIGN KEY (`opportunity_id`) REFERENCES `opportunities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `parents_guardians`;
CREATE TABLE `parents_guardians` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `occupation` varchar(120) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `parents_guardians_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `parents_guardians` (`id`, `user_id`, `occupation`, `created_at`) VALUES
(1,	7,	'Teacher',	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `payment_receipts`;
CREATE TABLE `payment_receipts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `receipt_number` varchar(40) NOT NULL,
  `payment_id` int(10) unsigned NOT NULL,
  `issued_by` int(10) unsigned DEFAULT NULL,
  `issued_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `receipt_number` (`receipt_number`),
  UNIQUE KEY `payment_id` (`payment_id`),
  KEY `issued_by` (`issued_by`),
  CONSTRAINT `payment_receipts_ibfk_1` FOREIGN KEY (`payment_id`) REFERENCES `membership_payments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payment_receipts_ibfk_2` FOREIGN KEY (`issued_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `payment_receipts` (`id`, `receipt_number`, `payment_id`, `issued_by`, `issued_at`) VALUES
(1,	'YCBN-RCT-000001',	1,	3,	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `permissions`;
CREATE TABLE `permissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `label` varchar(120) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `permissions` (`id`, `name`, `label`) VALUES
(1,	'manage_users',	'Manage users'),
(2,	'manage_students',	'Manage students'),
(3,	'manage_schools',	'Manage schools'),
(4,	'manage_programmes',	'Manage programmes'),
(5,	'manage_payments',	'Manage payments'),
(6,	'verify_payments',	'Verify payments'),
(7,	'manage_certificates',	'Manage certificates'),
(8,	'manage_mentors',	'Manage mentors'),
(9,	'manage_opportunities',	'Manage opportunities'),
(10,	'manage_content',	'Manage content'),
(11,	'view_reports',	'View reports'),
(12,	'view_revenue',	'View revenue reports'),
(13,	'manage_settings',	'Manage settings'),
(14,	'manage_safeguarding',	'Manage safeguarding');

DROP TABLE IF EXISTS `points`;
CREATE TABLE `points` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `points` int(11) NOT NULL,
  `reason` varchar(190) NOT NULL,
  `reference_type` varchar(40) DEFAULT NULL,
  `reference_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_points_student` (`student_id`),
  CONSTRAINT `points_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `points` (`id`, `student_id`, `points`, `reason`, `reference_type`, `reference_id`, `created_at`) VALUES
(1,	1,	50,	'Completed baseline assessment',	'assessment',	NULL,	'2026-10-03 07:29:32'),
(2,	1,	20,	'Completed lesson: Knowing Yourself',	'lesson',	NULL,	'2026-10-03 07:29:32'),
(3,	1,	50,	'Challenge participation',	'challenge',	NULL,	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `quizzes`;
CREATE TABLE `quizzes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `lesson_id` int(10) unsigned DEFAULT NULL,
  `title` varchar(190) NOT NULL,
  `pass_mark` int(10) unsigned NOT NULL DEFAULT 70,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `lesson_id` (`lesson_id`),
  CONSTRAINT `quizzes_ibfk_1` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `quizzes` (`id`, `lesson_id`, `title`, `pass_mark`, `created_at`) VALUES
(1,	1,	'Self-Leadership Check',	70,	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `quiz_attempts`;
CREATE TABLE `quiz_attempts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `quiz_id` int(10) unsigned NOT NULL,
  `score` int(10) unsigned NOT NULL DEFAULT 0,
  `passed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `quiz_id` (`quiz_id`),
  KEY `idx_qa_student` (`student_id`),
  CONSTRAINT `quiz_attempts_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `quiz_attempts_ibfk_2` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `quiz_options`;
CREATE TABLE `quiz_options` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `question_id` int(10) unsigned NOT NULL,
  `label` varchar(255) NOT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `question_id` (`question_id`),
  CONSTRAINT `quiz_options_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `quiz_options` (`id`, `question_id`, `label`, `is_correct`) VALUES
(1,	1,	'Waiting for others to direct you',	0),
(2,	1,	'Self-awareness',	1),
(3,	1,	'Avoiding feedback',	0),
(4,	2,	'I will read more books',	0),
(5,	2,	'I will read one career article every week this term',	1),
(6,	2,	'I will be the best someday',	0);

DROP TABLE IF EXISTS `quiz_questions`;
CREATE TABLE `quiz_questions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `quiz_id` int(10) unsigned NOT NULL,
  `question` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `quiz_id` (`quiz_id`),
  CONSTRAINT `quiz_questions_ibfk_1` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `quiz_questions` (`id`, `quiz_id`, `question`, `sort_order`) VALUES
(1,	1,	'Self-leadership begins with:',	1),
(2,	1,	'Which of these is a SMART goal?',	2);

DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `label` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `roles` (`id`, `name`, `label`, `created_at`) VALUES
(1,	'super_admin',	'Super Admin',	'2026-10-03 07:29:32'),
(2,	'programme_admin',	'Programme Admin',	'2026-10-03 07:29:32'),
(3,	'finance_officer',	'Finance Officer',	'2026-10-03 07:29:32'),
(4,	'mentor',	'Mentor',	'2026-10-03 07:29:32'),
(5,	'school_admin',	'School Admin',	'2026-10-03 07:29:32'),
(6,	'school_ambassador',	'School Ambassador',	'2026-10-03 07:29:32'),
(7,	'student',	'Student',	'2026-10-03 07:29:32'),
(8,	'parent',	'Parent/Guardian',	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `role_permissions`;
CREATE TABLE `role_permissions` (
  `role_id` int(10) unsigned NOT NULL,
  `permission_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `role_permissions` (`role_id`, `permission_id`) VALUES
(1,	1),
(1,	2),
(2,	2),
(1,	3),
(2,	3),
(1,	4),
(2,	4),
(1,	5),
(3,	5),
(1,	6),
(3,	6),
(1,	7),
(2,	7),
(1,	8),
(2,	8),
(1,	9),
(2,	9),
(1,	10),
(2,	10),
(1,	11),
(2,	11),
(3,	11),
(1,	12),
(3,	12),
(1,	13),
(1,	14);

DROP TABLE IF EXISTS `safeguarding_reports`;
CREATE TABLE `safeguarding_reports` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reporter_id` int(10) unsigned DEFAULT NULL,
  `subject` varchar(190) NOT NULL,
  `details` text NOT NULL,
  `status` enum('open','in_review','resolved') NOT NULL DEFAULT 'open',
  `handled_by` int(10) unsigned DEFAULT NULL,
  `resolution` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `reporter_id` (`reporter_id`),
  KEY `handled_by` (`handled_by`),
  CONSTRAINT `safeguarding_reports_ibfk_1` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `safeguarding_reports_ibfk_2` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `schools`;
CREATE TABLE `schools` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(190) NOT NULL,
  `location` varchar(190) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `contact_person` varchar(120) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(190) DEFAULT NULL,
  `partnership_status` enum('prospect','active','inactive') NOT NULL DEFAULT 'prospect',
  `partnership_date` date DEFAULT NULL,
  `admin_user_id` int(10) unsigned DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `admin_user_id` (`admin_user_id`),
  KEY `idx_schools_district` (`district`),
  CONSTRAINT `schools_ibfk_1` FOREIGN KEY (`admin_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `schools` (`id`, `name`, `location`, `district`, `contact_person`, `phone`, `email`, `partnership_status`, `partnership_date`, `admin_user_id`, `created_at`) VALUES
(1,	'Kampala High School (Demo)',	'Kampala',	'Kampala',	'Mr. Musoke David',	'0711000000',	'info@kampalahigh.example',	'active',	'2026-01-15',	5,	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `school_ambassadors`;
CREATE TABLE `school_ambassadors` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `school_id` int(10) unsigned NOT NULL,
  `student_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `appointed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_school_ambassador` (`school_id`,`student_id`),
  KEY `student_id` (`student_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `school_ambassadors_ibfk_1` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE,
  CONSTRAINT `school_ambassadors_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `school_ambassadors_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `session_attendance`;
CREATE TABLE `session_attendance` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `session_id` int(10) unsigned NOT NULL,
  `student_id` int(10) unsigned NOT NULL,
  `status` enum('invited','attended','absent') NOT NULL DEFAULT 'invited',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_session_student` (`session_id`,`student_id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `session_attendance_ibfk_1` FOREIGN KEY (`session_id`) REFERENCES `mentor_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `session_attendance_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `students`;
CREATE TABLE `students` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `middle_name` varchar(80) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `country` varchar(80) DEFAULT 'Uganda',
  `district` varchar(100) DEFAULT NULL,
  `sub_county` varchar(100) DEFAULT NULL,
  `school_id` int(10) unsigned DEFAULT NULL,
  `class_level` varchar(60) DEFAULT NULL,
  `education_level` enum('primary','o_level','a_level','tertiary','university','other') DEFAULT NULL,
  `career_interests` text DEFAULT NULL,
  `subjects_of_interest` text DEFAULT NULL,
  `skills` text DEFAULT NULL,
  `hobbies` text DEFAULT NULL,
  `leadership_experience` text DEFAULT NULL,
  `entrepreneurship_interest` enum('yes','no','maybe') DEFAULT 'maybe',
  `digital_skills_level` enum('beginner','intermediate','advanced') DEFAULT 'beginner',
  `emergency_contact_name` varchar(120) DEFAULT NULL,
  `emergency_contact_phone` varchar(30) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `academy_level` enum('discover','develop','lead') NOT NULL DEFAULT 'discover',
  `journey_stage` enum('registered','assessed','discover','develop','lead','project','certified','alumni') NOT NULL DEFAULT 'registered',
  `onboarding_step` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `baseline_completed_at` datetime DEFAULT NULL,
  `points_total` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','inactive','graduated') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `idx_students_school` (`school_id`),
  KEY `idx_students_level` (`academy_level`),
  KEY `idx_students_status` (`status`),
  CONSTRAINT `students_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `students_ibfk_2` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `students` (`id`, `user_id`, `middle_name`, `date_of_birth`, `gender`, `country`, `district`, `sub_county`, `school_id`, `class_level`, `education_level`, `career_interests`, `subjects_of_interest`, `skills`, `hobbies`, `leadership_experience`, `entrepreneurship_interest`, `digital_skills_level`, `emergency_contact_name`, `emergency_contact_phone`, `profile_photo`, `academy_level`, `journey_stage`, `onboarding_step`, `baseline_completed_at`, `points_total`, `status`, `created_at`, `updated_at`) VALUES
(1,	6,	'Musa',	'2009-05-14',	'male',	'Uganda',	'Kampala',	'Makindye',	1,	'S.3',	'o_level',	'ICT, Engineering',	'Mathematics, Physics',	'Public speaking, coding basics',	'Debating, football',	'Class prefect',	'yes',	'intermediate',	'Grace Namono',	'0700000007',	NULL,	'discover',	'assessed',	5,	NULL,	120,	'active',	'2026-10-03 07:29:32',	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `student_badges`;
CREATE TABLE `student_badges` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `badge_id` int(10) unsigned NOT NULL,
  `awarded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_badge` (`student_id`,`badge_id`),
  KEY `badge_id` (`badge_id`),
  CONSTRAINT `student_badges_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_badges_ibfk_2` FOREIGN KEY (`badge_id`) REFERENCES `badges` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `student_guardians`;
CREATE TABLE `student_guardians` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `guardian_id` int(10) unsigned DEFAULT NULL,
  `guardian_name` varchar(120) NOT NULL,
  `guardian_phone` varchar(30) NOT NULL,
  `guardian_email` varchar(190) DEFAULT NULL,
  `relationship` varchar(60) NOT NULL,
  `consent_status` enum('pending','approved','declined') NOT NULL DEFAULT 'pending',
  `consent_date` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_student_guardian` (`student_id`,`guardian_phone`),
  KEY `guardian_id` (`guardian_id`),
  KEY `idx_sg_consent` (`consent_status`),
  CONSTRAINT `student_guardians_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_guardians_ibfk_2` FOREIGN KEY (`guardian_id`) REFERENCES `parents_guardians` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `student_guardians` (`id`, `student_id`, `guardian_id`, `guardian_name`, `guardian_phone`, `guardian_email`, `relationship`, `consent_status`, `consent_date`, `created_at`) VALUES
(1,	1,	1,	'Grace Namono',	'0700000007',	'parent@ycbn.test',	'Mother',	'approved',	'2026-10-03 10:29:32',	'2026-10-03 07:29:32');

DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`) VALUES
(1,	'org_name',	'Youth Capacity Building Network (YCBN)'),
(2,	'programme_name',	'YCBN Student Career & Leadership Academy'),
(3,	'slogan',	'Discover Your Path. Build Your Skills. Lead Your Future.'),
(4,	'contact_email',	'info@ycbn.org'),
(5,	'contact_phone',	'+256 760 315 494'),
(6,	'address',	'P.O Box 117751, Wakiso, Uganda'),
(7,	'currency',	'UGX'),
(8,	'certificate_prefix',	'YCBN'),
(9,	'payment_instructions',	'Pay only to the official YCBN merchant number published on ycbn.org. Use your Payment Reference as the reason for payment. If the number shown here does not match the one published on ycbn.org, confirm with info@ycbn.org before paying. Never pay into personal accounts.'),
(10,	'merchant_reference',	'YCBN-ACADEMY'),
(11,	'safeguarding_contact',	'info@ycbn.org / +256 760 315 494'),
(12,	'assessment_retake_days',	'90'),
(13,	'points_lesson',	'10'),
(14,	'points_quiz',	'15'),
(15,	'points_event',	'10'),
(16,	'points_assignment',	'5'),
(17,	'points_mentorship',	'10'),
(18,	'level2_threshold',	'300'),
(19,	'level3_threshold',	'800'),
(20,	'session_timeout_minutes',	'30'),
(21,	'social_facebook',	'https://www.facebook.com/profile.php?id=61579627535321'),
(22,	'social_twitter',	'https://x.com/YCBNetwork'),
(23,	'social_instagram',	'https://www.instagram.com/youthcapacitybuildingnetwork'),
(24,	'social_linkedin',	'https://www.linkedin.com/company/tiny-bit-wiser/'),
(25,	'terms',	'By joining the YCBN Academy you agree to participate respectfully and follow the programme code of conduct.'),
(26,	'privacy_policy',	'YCBN collects only the information needed to run the Academy. Student personal details, contacts and assessment data are never shared publicly.'),
(27,	'org_short_name',	'YCBN'),
(28,	'website',	'https://ycbn.org'),
(29,	'founding_year',	'2025'),
(30,	'org_description',	'Youth Capacity Building Network (YCBN) is a youth-led organisation working with young people, communities and schools on WASH, digital skills, innovation, entrepreneurship, environmental sustainability and community development in Uganda.'),
(31,	'mission',	'To improve quality of life by delivering sustainable WASH infrastructure, strengthening educational environments, advancing hygiene and menstrual health systems, and equipping youth with innovative skills for community transformation.'),
(32,	'vision',	'A nation where every community has access to safe water, dignified sanitation, resilient infrastructure, and youth-driven innovations that accelerate sustainable development.'),
(34,	'whatsapp_number',	'+256 760 315 494'),
(40,	'social_youtube',	'https://youtube.com/@youthcapacitybuildingnetwork'),
(41,	'social_tiktok',	'https://www.tiktok.com/@youth.capacity.bu'),
(46,	'strapline',	'Sustainable WASH for All'),
(94,	'scenario_avg_spend',	'');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` int(10) unsigned NOT NULL,
  `first_name` varchar(80) NOT NULL,
  `last_name` varchar(80) NOT NULL,
  `email` varchar(190) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_role` (`role_id`),
  KEY `idx_users_status` (`status`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `role_id`, `first_name`, `last_name`, `email`, `phone`, `password_hash`, `status`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1,	1,	'System',	'Admin',	'admin@ycbn.test',	'0700000001',	'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',	'active',	'2026-10-05 12:58:22',	'2026-10-03 07:29:32',	'2026-10-05 09:58:22'),
(2,	2,	'Programe',	'Admin',	'programme@ycbn.test',	'0700000002',	'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',	'active',	NULL,	'2026-10-03 07:29:32',	'2026-10-03 07:29:32'),
(3,	3,	'Finance',	'Officer',	'finance@ycbn.test',	'0700000003',	'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',	'active',	NULL,	'2026-10-03 07:29:32',	'2026-10-03 07:29:32'),
(4,	4,	'Sarah',	'Nakato',	'mentor@ycbn.test',	'0700000004',	'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',	'active',	'2026-10-03 17:38:52',	'2026-10-03 07:29:32',	'2026-10-03 14:38:52'),
(5,	5,	'School',	'Admin',	'school@ycbn.test',	'0700000005',	'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',	'active',	'2026-10-03 17:38:52',	'2026-10-03 07:29:32',	'2026-10-03 14:38:52'),
(6,	7,	'Brian',	'Okello',	'student@ycbn.test',	'0700000006',	'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',	'active',	'2026-10-05 10:58:16',	'2026-10-03 07:29:32',	'2026-10-05 07:58:16'),
(7,	8,	'Grace',	'Namono',	'parent@ycbn.test',	'0700000007',	'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',	'active',	'2026-10-03 17:38:53',	'2026-10-03 07:29:32',	'2026-10-03 14:38:53');

DROP TABLE IF EXISTS `weekly_activities`;
CREATE TABLE `weekly_activities` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `day_of_week` tinyint(3) unsigned NOT NULL,
  `theme` varchar(80) NOT NULL,
  `title` varchar(190) NOT NULL,
  `description` text DEFAULT NULL,
  `activity_date` date DEFAULT NULL,
  `lesson_id` int(10) unsigned DEFAULT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'published',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `lesson_id` (`lesson_id`),
  KEY `idx_weekly_day` (`day_of_week`),
  CONSTRAINT `weekly_activities_ibfk_1` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `weekly_activities` (`id`, `day_of_week`, `theme`, `title`, `description`, `activity_date`, `lesson_id`, `status`, `created_at`) VALUES
(1,	1,	'Career Monday',	'Short career lesson',	'Kick off the week with a bite-size career insight.',	NULL,	NULL,	'published',	'2026-10-03 07:29:32'),
(2,	2,	'Skills Tuesday',	'Communication & digital skills',	'CVs, digital skills, entrepreneurship and related skills.',	NULL,	NULL,	'published',	'2026-10-03 07:29:32'),
(3,	3,	'Leadership Challenge',	'Weekly practical challenge',	'Put leadership into practice with a real-world task.',	NULL,	NULL,	'published',	'2026-10-03 07:29:32'),
(4,	4,	'Mentor Thursday',	'Professional mentorship session',	'45–60 minute session with a verified professional.',	NULL,	NULL,	'published',	'2026-10-03 07:29:32'),
(5,	5,	'Opportunity Friday',	'Scholarships & competitions',	'Curated scholarships, internships and youth opportunities.',	NULL,	NULL,	'published',	'2026-10-03 07:29:32'),
(6,	6,	'Academy Live',	'Virtual masterclass',	'60–90 minute live masterclass with guest speakers.',	NULL,	NULL,	'published',	'2026-10-03 07:29:32'),
(7,	7,	'Reflection Sunday',	'Assignment & recognition',	'Reflect, submit assignments, celebrate top participants.',	NULL,	NULL,	'published',	'2026-10-03 07:29:32');

-- 2026-10-05 10:05:30 UTC