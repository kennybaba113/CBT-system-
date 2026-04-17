-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 05, 2026 at 11:02 PM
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
-- Database: `uniosun-cbt`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `username`, `email`, `password`, `created_at`) VALUES
(2, 'admin', 'admin@example.com', '$2y$10$tx3lFGG8fRhp4SMGQx4Coek2EKfYuPu4cNLuTdI1FxY45X1IDtSyC', '2025-11-13 22:29:51');

-- --------------------------------------------------------

--
-- Table structure for table `approved_tests`
--

CREATE TABLE `approved_tests` (
  `id` int(11) NOT NULL,
  `test_id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `course_title` varchar(100) NOT NULL,
  `level` enum('100','200','300','400','500','600') NOT NULL,
  `semester` enum('First','Second') NOT NULL,
  `duration` int(11) DEFAULT NULL,
  `allow_results` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `departments` varchar(255) DEFAULT NULL,
  `lecturers` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `approved_tests`
--

INSERT INTO `approved_tests` (`id`, `test_id`, `course_code`, `course_title`, `level`, `semester`, `duration`, `allow_results`, `is_active`, `created_at`, `departments`, `lecturers`) VALUES
(1, 36, 'ANA 205', 'EMBROYLOGY', '200', 'First', NULL, 0, 0, '2026-02-13 00:17:44', 'Anatomy', 'kehinde victor'),
(2, 37, 'ANA 205', 'EMBROYLOGY', '200', 'First', 5, 0, 0, '2026-02-13 00:18:06', 'Anatomy, Physiology', 'kehinde victor'),
(3, 43, 'ANA 206', 'upper limbs', '200', 'First', 5, 1, 1, '2026-03-23 09:37:36', 'Anatomy, Physiology', 'kehinde victor');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `department` varchar(100) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `course_title` varchar(150) NOT NULL,
  `level` enum('100','200','300','400','500','600') NOT NULL,
  `semester` enum('First','Second') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `department`, `course_code`, `course_title`, `level`, `semester`) VALUES
(1, 'Accounting', 'ACC101', 'Introduction to Accounting I', '100', 'First'),
(2, 'Accounting', 'ACC102', 'Introduction to Accounting II', '100', 'Second'),
(3, 'Accounting', 'ACC201', 'Financial Accounting I', '200', 'First'),
(4, 'Accounting', 'ACC202', 'Financial Accounting II', '200', 'Second'),
(5, 'Accounting', 'ACC203', 'Cost Accounting I', '200', 'First'),
(6, 'Accounting', 'ACC204', 'Cost Accounting II', '200', 'Second'),
(7, 'Accounting', 'ACC301', 'Advanced Financial Accounting I', '300', 'First'),
(8, 'Accounting', 'ACC302', 'Advanced Financial Accounting II', '300', 'Second'),
(10, 'Anatomy', 'ANA 205', 'upper limbs', '100', 'First'),
(11, 'Anatomy', 'ANA 205', 'upper limbs', '100', 'First'),
(12, 'Anatomy', 'ANA 205', 'upper limbs', '100', 'First'),
(13, 'Anatomy', 'ANA 206', 'upper limbs', '100', 'First'),
(14, 'Anatomy', 'ANA 205', 'EMBROYLOGY', '200', 'First');

-- --------------------------------------------------------

--
-- Table structure for table `course_lecturers`
--

CREATE TABLE `course_lecturers` (
  `id` int(11) NOT NULL,
  `course_code` varchar(50) DEFAULT NULL,
  `lecturer_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `department`
--

CREATE TABLE `department` (
  `id` int(11) NOT NULL,
  `department_name` varchar(150) NOT NULL,
  `max_level` int(11) NOT NULL DEFAULT 100
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `department`
--

INSERT INTO `department` (`id`, `department_name`, `max_level`) VALUES
(1, 'Anatomy', 200),
(2, 'Physiology', 400);

-- --------------------------------------------------------

--
-- Table structure for table `department_change_requests`
--

CREATE TABLE `department_change_requests` (
  `id` int(11) NOT NULL,
  `matric_number` varchar(50) NOT NULL,
  `old_department` varchar(150) NOT NULL,
  `new_department` varchar(150) NOT NULL,
  `document_path` varchar(255) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `date_requested` timestamp NOT NULL DEFAULT current_timestamp(),
  `date_reviewed` timestamp NULL DEFAULT NULL,
  `admin_comment` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `department_change_requests`
--

INSERT INTO `department_change_requests` (`id`, `matric_number`, `old_department`, `new_department`, `document_path`, `status`, `date_requested`, `date_reviewed`, `admin_comment`) VALUES
(4, '2023/49154', 'anatomy', 'Physiology', 'docs/2025/2023_49154_1764841950.png', 'approved', '2025-12-04 09:52:30', '2025-12-11 12:42:27', '');

-- --------------------------------------------------------

--
-- Table structure for table `lecturers`
--

CREATE TABLE `lecturers` (
  `id` int(11) NOT NULL,
  `staff_id` varchar(50) DEFAULT NULL,
  `full_name` varchar(255) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `faculty` varchar(100) DEFAULT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `rank` varchar(50) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT 'default.png',
  `gender` enum('Male','Female') DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lecturers`
--

INSERT INTO `lecturers` (`id`, `staff_id`, `full_name`, `email`, `department`, `faculty`, `phone_number`, `rank`, `profile_picture`, `gender`, `dob`, `password`, `status`, `created_at`) VALUES
(7, '123456', 'kehinde victor', 'krhindevictor@gmail.com', 'Anatomy', 'Health science', '07040432828', 'Doctor', 'uploads/profile_123456.jpg', 'Male', NULL, '$2y$10$YSeJ75np62Uu.nJAUhRGgu9orEVu6/dnwdavH5J9MABMMdKNe.gmC', 1, '2025-10-30 10:58:18'),
(14, '222222', 'kehinde victor', 'kehindevictor70@gmail.com', 'Anatomy', NULL, NULL, NULL, 'default.png', 'Male', NULL, '$2y$10$kmT.cRfj1tyRBETwLSFhX.1Ps8kHK4dFBXc3Z5EioEmO2yHXbN2HO', 1, '2025-11-15 14:51:15'),
(15, '1234567', 'kehinde victor', 'kehindevictor22@gmail.com', 'anatomy', 'clinical sience', '080662025033', NULL, 'default.png', 'Male', '2000-01-01', '$2y$10$QmYTBpEmjHEHsWFV5qfVBeJvrXMmr018jVgbEKt68h086IXQ5xNV2', 1, '2025-12-05 10:47:39');

-- --------------------------------------------------------

--
-- Table structure for table `levels`
--

CREATE TABLE `levels` (
  `id` int(11) NOT NULL,
  `level_name` varchar(10) NOT NULL,
  `level_value` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `levels`
--

INSERT INTO `levels` (`id`, `level_name`, `level_value`) VALUES
(1, '100', 100),
(2, '200', 200),
(3, '300', 300),
(4, '400', 400),
(5, '500', 500),
(6, '600', 600);

-- --------------------------------------------------------

--
-- Table structure for table `payment_transactions`
--

CREATE TABLE `payment_transactions` (
  `id` int(11) NOT NULL,
  `applicant_id` int(11) NOT NULL,
  `rrr` varchar(30) NOT NULL,
  `order_id` varchar(50) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_channel` varchar(30) DEFAULT NULL,
  `remita_status` varchar(10) DEFAULT NULL,
  `remita_message` varchar(255) DEFAULT NULL,
  `transaction_time` datetime DEFAULT NULL,
  `raw_response` text DEFAULT NULL,
  `verified` enum('yes','no') DEFAULT 'no',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `proctoring_sessions`
--

CREATE TABLE `proctoring_sessions` (
  `id` int(11) NOT NULL,
  `session_id` varchar(50) NOT NULL,
  `matric_number` varchar(20) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `start_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `end_time` timestamp NULL DEFAULT NULL,
  `status` enum('ONGOING','COMPLETED','TERMINATED') DEFAULT 'ONGOING',
  `total_violations` int(11) DEFAULT 0,
  `max_risk_score` float DEFAULT 0,
  `avg_risk_score` float DEFAULT 0,
  `violation_log` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`violation_log`)),
  `terminated_reason` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `questions`
--

CREATE TABLE `questions` (
  `id` int(11) NOT NULL,
  `test_id` int(11) NOT NULL,
  `question_type` enum('Objective','Theory') NOT NULL,
  `question_text` text NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `option_a` text DEFAULT NULL,
  `option_b` text DEFAULT NULL,
  `option_c` text DEFAULT NULL,
  `option_d` text DEFAULT NULL,
  `correct_answers` varchar(50) DEFAULT NULL,
  `marks` int(11) DEFAULT 1,
  `question_number` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `questions`
--

INSERT INTO `questions` (`id`, `test_id`, `question_type`, `question_text`, `image_path`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_answers`, `marks`, `question_number`, `is_active`, `created_at`, `created_by`) VALUES
(320, 36, 'Objective', 'What is the capital of France?', '[]', 'Berlin', 'Madrid', 'Paris', 'Rome', 'C', 1, 1, 1, '2026-02-05 14:13:02', NULL),
(321, 36, 'Objective', 'Which gas do plants absorb for photosynthesis?', '[]', 'Oxygen', 'Carbon Dioxide', 'Nitrogen', 'Hydrogen', 'B', 1, 2, 1, '2026-02-05 14:13:02', NULL),
(322, 36, 'Objective', 'Who wrote Hamlet?', '[]', 'Charles Dickens', 'William Shakespeare', 'Leo Tolstoy', 'Jane Austen', 'B', 1, 3, 1, '2026-02-05 14:13:02', NULL),
(323, 36, 'Objective', 'Which planet is known as the Red Planet?', '[]', 'Earth', 'Mars', 'Venus', 'Jupiter', 'B', 1, 4, 1, '2026-02-05 14:13:02', NULL),
(324, 36, 'Objective', 'Which element has the symbol ?O??', '[]', 'Oxygen', 'Gold', 'Silver', 'Iron', 'A', 1, 5, 1, '2026-02-05 14:13:02', NULL),
(325, 36, 'Objective', 'What is 12 ? 8?', '[]', '88', '96', '108', '100', 'B', 1, 6, 1, '2026-02-05 14:13:02', NULL),
(326, 36, 'Objective', 'Which is the largest ocean on Earth?', '[]', 'Atlantic', 'Indian', 'Pacific', 'Arctic', 'C', 1, 7, 1, '2026-02-05 14:13:02', NULL),
(327, 36, 'Objective', 'Which organ pumps blood in the human body?', '[]', 'Lung', 'Heart', 'Kidney', 'Liver', 'B', 1, 8, 1, '2026-02-05 14:13:02', NULL),
(328, 36, '', 'Label the parts of the human heart', '[]', 'Atrium', 'Ventricle', 'Aorta', 'Valve', 'A,B,C,D', 1, 9, 1, '2026-02-05 14:13:02', NULL),
(329, 36, '', 'Identify the layers of the Earth', '[]', 'Crust', 'Mantle', 'Outer Core', 'Inner Core', 'A,B,C,D', 1, 10, 1, '2026-02-05 14:13:02', NULL),
(330, 36, '', 'Label the stages of mitosis', '[]', 'Prophase', 'Metaphase', 'Anaphase', 'Telophase', 'A,B,C,D', 1, 11, 1, '2026-02-05 14:13:02', NULL),
(331, 36, '', 'Identify the parts of a flower', '[]', 'Petal', 'Sepal', 'Stigma', 'Anther', 'A,B,C,D', 1, 12, 1, '2026-02-05 14:13:02', NULL),
(332, 36, '', 'Label the human skeletal system parts', '[]', 'Skull', 'Femur', 'Spine', 'Ribcage', 'A,B,C,D', 1, 13, 1, '2026-02-05 14:13:03', NULL),
(333, 36, '', 'Identify the digestive system organs', '[]', 'Stomach', 'Liver', 'Small intestine', 'Large intestine', 'A,B,C,D', 1, 14, 1, '2026-02-05 14:13:03', NULL),
(334, 36, '', 'Define Newton?s First Law of Motion', '[]', NULL, NULL, NULL, NULL, 'An object at rest stays at rest, and an object in ', 1, 15, 1, '2026-02-05 14:13:03', NULL),
(335, 36, '', 'Explain the water cycle', '[]', NULL, NULL, NULL, NULL, 'Process of evaporation, condensation, precipitatio', 1, 16, 1, '2026-02-05 14:13:04', NULL),
(336, 36, '', 'Write the formula for calculating speed', '[]', NULL, NULL, NULL, NULL, 'Speed = Distance ? Time', 1, 17, 1, '2026-02-05 14:13:04', NULL),
(337, 36, '', 'Name the three states of matter', '[]', NULL, NULL, NULL, NULL, 'Solid, Liquid, Gas', 1, 18, 1, '2026-02-05 14:13:04', NULL),
(338, 36, '', 'What is the main function of red blood cells?', '[]', NULL, NULL, NULL, NULL, 'Transport oxygen', 1, 19, 1, '2026-02-05 14:13:04', NULL),
(339, 36, '', 'Explain why the sky appears blue', '[]', NULL, NULL, NULL, NULL, 'Due to scattering of sunlight by air molecules (Ra', 1, 20, 1, '2026-02-05 14:13:04', NULL),
(426, 43, 'Objective', 'What is the capital of France?', '[]', 'Berlin', 'Madrid', 'Paris', 'Rome', 'C', 1, 1, 1, '2026-02-19 15:02:19', NULL),
(427, 43, 'Objective', 'Which gas do plants absorb for photosynthesis?', '[]', 'Oxygen', 'Carbon Dioxide', 'Nitrogen', 'Hydrogen', 'B', 1, 2, 1, '2026-02-19 15:02:19', NULL),
(428, 43, 'Objective', 'Who wrote Hamlet?', '[]', 'Charles Dickens', 'William Shakespeare', 'Leo Tolstoy', 'Jane Austen', 'B', 1, 3, 1, '2026-02-19 15:02:19', NULL),
(429, 43, 'Objective', 'Which planet is known as the Red Planet?', '[]', 'Earth', 'Mars', 'Venus', 'Jupiter', 'B', 1, 4, 1, '2026-02-19 15:02:19', NULL),
(430, 43, 'Objective', 'Which element has the symbol ?O??', '[]', 'Oxygen', 'Gold', 'Silver', 'Iron', 'A', 1, 5, 1, '2026-02-19 15:02:19', NULL),
(431, 43, 'Objective', 'What is 12 ? 8?', '[]', '88', '96', '108', '100', 'B', 1, 6, 1, '2026-02-19 15:02:19', NULL),
(432, 43, 'Objective', 'Which is the largest ocean on Earth?', '[]', 'Atlantic', 'Indian', 'Pacific', 'Arctic', 'C', 1, 7, 1, '2026-02-19 15:02:19', NULL),
(433, 43, 'Objective', 'Which organ pumps blood in the human body?', '[]', 'Lung', 'Heart', 'Kidney', 'Liver', 'B', 1, 8, 1, '2026-02-19 15:02:19', NULL),
(434, 43, '', 'Label the parts of the human heart', '[\"1771513339_kidney.jpg\"]', 'Atrium', 'Ventricle', 'Aorta', 'Valve', 'A,B,C,D', 1, 9, 1, '2026-02-19 15:02:19', NULL),
(435, 43, '', 'Identify the layers of the Earth', '[\"1771513339_kidney.jpg\"]', 'Crust', 'Mantle', 'Outer Core', 'Inner Core', 'A,B,C,D', 1, 10, 1, '2026-02-19 15:02:19', NULL),
(436, 43, '', 'Label the stages of mitosis', '[\"1771513339_kidney.jpg\"]', 'Prophase', 'Metaphase', 'Anaphase', 'Telophase', 'A,B,C,D', 1, 11, 1, '2026-02-19 15:02:19', NULL),
(437, 43, '', 'Identify the parts of a flower', '[\"1771513339_kidney.jpg\"]', 'Petal', 'Sepal', 'Stigma', 'Anther', 'A,B,C,D', 1, 12, 1, '2026-02-19 15:02:19', NULL),
(438, 43, '', 'Label the human skeletal system parts', '[\"1771513339_femur.jpg\"]', 'Skull', 'Femur', 'Spine', 'Ribcage', 'A,B,C,D', 1, 13, 1, '2026-02-19 15:02:19', NULL),
(439, 43, '', 'Identify the digestive system organs', '[\"1771513339_kidney.jpg\"]', 'Stomach', 'Liver', 'Small intestine', 'Large intestine', 'A,B,C,D', 1, 14, 1, '2026-02-19 15:02:19', NULL),
(440, 43, '', 'Define Newton?s First Law of Motion', '[]', NULL, NULL, NULL, NULL, 'An object at rest stays at rest, and an object in ', 1, 15, 1, '2026-02-19 15:02:19', NULL),
(441, 43, '', 'Explain the water cycle', '[]', NULL, NULL, NULL, NULL, 'Process of evaporation, condensation, precipitatio', 1, 16, 1, '2026-02-19 15:02:19', NULL),
(442, 43, '', 'Write the formula for calculating speed', '[]', NULL, NULL, NULL, NULL, 'Speed = Distance ? Time', 1, 17, 1, '2026-02-19 15:02:19', NULL),
(443, 43, '', 'Name the three states of matter', '[]', NULL, NULL, NULL, NULL, 'Solid, Liquid, Gas', 1, 18, 1, '2026-02-19 15:02:19', NULL),
(444, 43, '', 'What is the main function of red blood cells?', '[]', NULL, NULL, NULL, NULL, 'Transport oxygen', 1, 19, 1, '2026-02-19 15:02:19', NULL),
(445, 43, '', 'Explain why the sky appears blue', '[]', NULL, NULL, NULL, NULL, 'Due to scattering of sunlight by air molecules (Ra', 1, 20, 1, '2026-02-19 15:02:19', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `question_departments`
--

CREATE TABLE `question_departments` (
  `id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `results`
--

CREATE TABLE `results` (
  `id` int(11) NOT NULL,
  `matric_number` varchar(50) NOT NULL,
  `test_id` int(11) NOT NULL,
  `score` int(11) DEFAULT 0,
  `total_questions` int(11) DEFAULT 0,
  `correct_answers` int(11) DEFAULT 0,
  `date_taken` datetime DEFAULT current_timestamp(),
  `duration_used` int(11) DEFAULT 0,
  `status` enum('completed','in_progress') DEFAULT 'completed',
  `submitted_via` varchar(50) DEFAULT 'manual'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `semester`
--

CREATE TABLE `semester` (
  `id` int(11) NOT NULL,
  `semester_name` enum('First','Second') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `semester`
--

INSERT INTO `semester` (`id`, `semester_name`) VALUES
(1, 'First'),
(8, 'Second');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `matric_number` varchar(50) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `gender` enum('male','female') NOT NULL,
  `date_of_birth` date NOT NULL,
  `level` varchar(10) NOT NULL,
  `department` varchar(50) NOT NULL,
  `semester` enum('First','Second') NOT NULL DEFAULT 'First',
  `courses` varchar(100) DEFAULT NULL,
  `password` varchar(100) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `reset_token` varchar(255) DEFAULT NULL,
  `token_expiry` datetime DEFAULT NULL,
  `face_embedding` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `matric_number`, `full_name`, `email`, `profile_picture`, `gender`, `date_of_birth`, `level`, `department`, `semester`, `courses`, `password`, `status`, `created_at`, `reset_token`, `token_expiry`, `face_embedding`) VALUES
(13, '2023/49154', 'kehinde victor', 'kehinde victor', NULL, 'male', '2006-01-01', '200', 'Physiology', 'Second', NULL, '$2y$10$4du88ldB8f6ZZ5FEBK2GYetEIamCKnuZfHJ8qkn/AIsaB8LnPXo3e', 'active', '2025-12-04 09:42:19', NULL, NULL, NULL),
(14, '2023/49155', 'kehinde victor', 'kehindevictor11@gmail.com', NULL, 'male', '2016-12-01', '200', 'Anatomy', 'First', NULL, '$2y$10$1VepVZmpizogcK1fjE87K.hufhW/4QyfmGb39lgINyURwAwP4AWX.', 'active', '2025-12-11 13:54:40', NULL, NULL, '[1.590246319770813, 0.030196789652109146, -2.160392999649048, -0.655489981174469, -0.1825173944234848, -0.9198881983757019, -0.7492077946662903, 0.07365158200263977, -1.5533748865127563, -0.07388931512832642, -2.2049098014831543, -0.6101981401443481, -1.864925503730774, -1.7965593338012695, 0.605157732963562, 0.9778832793235779, 1.888396143913269, -0.07304027676582336, -0.2658047676086426, -0.008421413600444794, 0.7121523022651672, -1.1905839443206787, 0.31640174984931946, 1.1296879053115845, 0.732389509677887, 1.9937670230865479, 1.6680779457092285, 0.18077176809310913, 1.6230583190917969, 0.7173745036125183, -2.5272271633148193, -0.22609111666679382, -1.7096534967422485, 0.18247118592262268, -1.0268359184265137, 0.11396465450525284, -1.3106999397277832, -0.7598613500595093, -0.75184166431427, 0.9728800058364868, -0.7977500557899475, -0.21401643753051758, -1.475325584411621, -0.6470651626586914, 0.2609837055206299, -0.08373330533504486, -0.8582890033721924, -0.04298310726881027, -1.3252192735671997, 2.7152249813079834, -0.09167388081550598, -0.8554784655570984, 0.2991257607936859, 0.20797495543956757, -2.093065023422241, 0.16698919236660004, -0.21826279163360596, 0.6327344179153442, 1.8681305646896362, 0.31927669048309326, 0.3856411576271057, 0.9718595147132874, -0.9523277282714844, 1.0201088190078735, 0.27432289719581604, 0.528426468372345, 0.3839150071144104, 0.09124810993671417, -1.3837511539459229, -0.19418320059776306, -1.255021572113037, 0.006479320116341114, 0.4541611969470978, 1.4965975284576416, -1.5256398916244507, 0.32089969515800476, -1.7612262964248657, -0.08068292587995529, 0.5159229636192322, 0.2855583727359772, 1.1524291038513184, -0.8443771004676819, 0.2968638837337494, 0.5212377309799194, 0.7927102446556091, -1.4568904638290405, -1.9640190601348877, 1.5477391481399536, -0.6579973697662354, -0.01593875139951706, 1.3566750288009644, -0.7705695629119873, 1.04674232006073, -1.5795780420303345, 1.0378708839416504, 0.0687846764922142, 0.013252557255327702, 0.10145484656095505, -0.5929113030433655, -0.27423039078712463, -0.07927921414375305, -1.1528053283691406, -1.6277662515640259, 1.9925751686096191, -0.43499237298965454, -0.5905212163925171, 0.7795031666755676, -0.3600243926048279, -0.5501818656921387, -1.4474551677703857, 0.058157701045274734, -1.8816426992416382, 0.8400958180427551, -0.5015910267829895, 0.06562339514493942, -2.121739387512207, -1.454902172088623, -1.3698550462722778, -0.09335611760616302, 0.6274449825286865, 1.3354743719100952, 0.6806421875953674, -0.8715139627456665, -1.4080637693405151, 0.5251405835151672, -1.9339900016784668, 0.7618370056152344, 0.024408917874097824, -1.1001640558242798, -0.1383829116821289, -2.672227382659912, -0.3329615592956543, -0.5045521259307861, -1.3409539461135864, -2.245953321456909, -0.8035718202590942, 1.4863413572311401, -0.3915185332298279, -0.041097868233919144, 1.9087153673171997, 1.4151438474655151, -0.9632316827774048, -1.301079511642456, 0.18639962375164032, -0.2374698966741562, -1.7577552795410156, 0.09991095960140228, -1.238025188446045, -0.49485087394714355, 0.00673433393239975, -0.7846432328224182, 2.018045663833618, -0.29837867617607117, 0.21902063488960266, 1.8829458951950073, -0.37957754731178284, -1.07010018825531, 0.6204655766487122, 0.5882391333580017, 0.5776790380477905, 2.2704689502716064, -0.6470779776573181, 0.572144091129303, 1.0317246913909912, 0.15817511081695557, 1.0914556980133057, 0.9577535390853882, -0.5755459666252136, -0.6446976661682129, -0.7792491912841797, -1.1523411273956299, 0.04275215417146683, -0.014741506427526474, -1.0269602537155151, 1.545598030090332, 1.3514721393585205, -0.09478842467069626, -0.2662771940231323, -0.6954972743988037, -0.9427524209022522, -0.5538107752799988, -1.2186543941497803, -2.0096018314361572, 0.610859751701355, -0.45756250619888306, -0.33975058794021606, -2.07373046875, 0.059087302535772324, 0.24594344198703766, 1.9990712404251099, -0.006287288386374712, -0.37148144841194153, 1.5190556049346924, -1.5371049642562866, 0.42796263098716736, 0.4101334810256958, -0.7493507266044617, 1.1295149326324463, -1.676242709159851, -0.661313533782959, 0.010632937774062157, 0.2570737600326538, -0.9015206098556519, 0.22638952732086182, 0.9354360103607178, -0.076837457716465, 1.0726659297943115, -0.50077223777771, -0.6154366135597229, 1.0434539318084717, 1.4403284788131714, 0.7381300330162048, -0.26121723651885986, 0.294569194316864, 0.48134639859199524, -0.6073434948921204, -1.5831284523010254, 1.1813981533050537, -1.8998063802719116, 1.5917772054672241, -0.7630271315574646, -0.6243714094161987, -1.4817733764648438, -0.47009581327438354, -0.2719931900501251, -0.4198887050151825, -0.30442917346954346, 0.600966215133667, -1.9813344478607178, 0.4982989728450775, -0.11407115310430527, -0.12527216970920563, -0.7781862616539001, -3.0515899658203125, 0.19652140140533447, -0.8554444909095764, 1.1453806161880493, -0.4081028997898102, -0.8388203978538513, -1.359346866607666, 0.8140503168106079, -0.2007182538509369, -1.3675252199172974, 0.36070749163627625, 0.7708921432495117, 2.094045877456665, 0.08730659633874893, 0.6928322911262512, 0.357025682926178, 0.03527768328785896, -1.2698358297348022, 2.155734062194824, 0.677977979183197, -1.3094109296798706, -0.8287599086761475, -0.44671154022216797, -0.3359508514404297, 1.150710105895996, -0.8991302847862244, 1.786139965057373, 0.7191192507743835, -0.24035222828388214, -1.1503225564956665, -0.27960890531539917, 0.6559171080589294, -0.8123615980148315, -0.5830939412117004, -0.7720531821250916, -1.7737723588943481, -1.318733811378479, -0.18682533502578735, -0.034977883100509644, 1.305482268333435, -0.39439454674720764, -0.2847335636615753, 0.9130520224571228, 0.08133723586797714, 0.2435861974954605, 0.07589218020439148, -0.46142634749412537, -0.6152220964431763, 0.18652717769145966, -0.16924051940441132, 0.19633090496063232, -0.5470098257064819, -0.28696104884147644, 0.9421393871307373, 0.9377297163009644, -0.05616146698594093, -0.83458012342453, -1.5937752723693848, -1.121830940246582, 0.7047207355499268, -0.4507875144481659, 0.2999933958053589, -2.4160525798797607, 0.7450853586196899, 1.530704140663147, 0.3698713481426239, 0.1661461740732193, 1.0356274843215942, -2.747631788253784, -0.5469827055931091, -0.4714033007621765, -0.4108515977859497, 1.3689613342285156, 0.8258427381515503, -1.3632925748825073, 1.6152307987213135, 0.38940098881721497, -1.19084632396698, -0.19548985362052917, -1.365665316581726, -0.6732630729675293, -0.33306658267974854, 0.3549977242946625, -2.123581886291504, 0.5547330379486084, 0.6719650030136108, -0.4621138274669647, 1.1746481657028198, -0.18844155967235565, -1.4742733240127563, 0.03686780855059624, -1.3767675161361694, -0.3597642183303833, -1.3366328477859497, 0.7359437346458435, -2.7190256118774414, 0.35440587997436523, 0.5996774435043335, 0.5038487315177917, -0.709480881690979, 0.8164209723472595, 0.35385259985923767, -0.2848224937915802, -1.696201205253601, -1.2430620193481445, -0.0604080930352211, 0.2272205948829651, -1.124228596687317, 1.4826593399047852, 1.3916679620742798, -0.4085787832736969, 0.11236521601676941, 0.08894504606723785, 1.2203516960144043, 0.6121940612792969, 1.1246044635772705, 0.9106081128120422, -1.1206600666046143, 0.5592054724693298, -0.5500165224075317, -1.7068703174591064, -2.896022319793701, 0.26393067836761475, 1.0259594917297363, -0.5526928901672363, 0.49157625436782837, -0.2375766783952713, -0.12274989485740662, -0.6804513931274414, -0.1856391280889511, -0.2408546358346939, 0.12158778309822083, 0.44234174489974976, 2.619133472442627, -1.1078360080718994, 0.846859872341156, -1.875952959060669, -0.82729172706604, 0.8936406373977661, 0.3107299506664276, 0.9982802271842957, 0.8263372182846069, 1.449083924293518, -0.4523419141769409, 0.7393788695335388, -2.2832441329956055, -1.1101869344711304, -0.017717743292450905, -0.843102216720581, -0.6421930193901062, 1.1772184371948242, 1.5393295288085938, -1.1587400436401367, 0.15985608100891113, 1.1856638193130493, -0.47364503145217896, 0.0817069411277771, 0.547153651714325, 1.7732303142547607, -0.0956714078783989, 0.11398488283157349, -1.4478408098220825, -0.5082510113716125, 0.11652708798646927, 0.6756372451782227, -0.5208370685577393, -1.0589500665664673, -0.11839491873979568, 0.8239756226539612, -1.1590089797973633, 0.4942580461502075, -1.018371343612671, -0.22737209498882294, -0.6653679609298706, -1.5392019748687744, 0.10705481469631195, 0.5882548093795776, 0.6314501762390137, 0.2642384469509125, -0.899917721748352, -0.1774853616952896, 0.7475364804267883, -0.4543744921684265, 1.8888689279556274, 0.4639418125152588, -1.2868740558624268, -1.348435878753662, -0.2309541404247284, 1.1482778787612915, 0.9778488278388977, 0.015302713960409164, -0.444828599691391, 0.031524658203125, 2.236445903778076, -0.9501763582229614, 0.912449061870575, 0.09578009694814682, -0.8559765815734863, -0.32556670904159546, -0.0714140310883522, -2.2604424953460693, 0.6646940112113953, 0.4259948432445526, 0.17684489488601685, -0.10234139859676361, 2.01881742477417, 0.273989200592041, -0.6325001120567322, 1.5287644863128662, -1.3429020643234253, 1.5406042337417603, -1.6263893842697144, 1.3829143047332764, 0.9003080129623413, 1.9355069398880005, -0.4874958395957947, -1.254872441291809, 0.336250364780426, -0.304447740316391, 0.46795785427093506, -1.2701748609542847, 1.2042104005813599, 1.2262048721313477, 1.3834707736968994, 0.9943740963935852, 1.1176611185073853, 0.015206228010356426, 1.1554421186447144, 1.0131553411483765, -0.6075016856193542, 0.380329966545105, 2.7097153663635254, 0.5516514778137207, -0.05701819807291031, -0.8221426010131836, 1.715672492980957, 0.5571550130844116, 0.8443483710289001, 0.17765066027641296, 1.134974718093872, 0.5308987498283386, -0.20884135365486145, 1.0119394063949585, 2.062624931335449, 0.25786444544792175, -0.2964276671409607, -0.5024579763412476, 1.4811313152313232, -0.5035849809646606, 1.1401015520095825, 1.215861201286316, 0.7861893177032471, 0.3581411838531494, -1.846821665763855, 0.802125096321106, 0.8984239101409912, 0.14747296273708344, 1.182023525238037, -0.42738568782806396, 0.2687112092971802, -1.2229704856872559, 1.0955368280410767, -0.4164915680885315, -0.35379117727279663, -1.023643136024475, 1.0258381366729736, -1.3497520685195923, -1.218839406967163, 0.6590428948402405, -0.8230306506156921, 0.06750809401273727, 0.4994754493236542, 1.587058424949646, -0.39916691184043884, 1.2536780834197998, -2.2784440517425537, -0.8543949127197266, 1.82021963596344, -0.8002328872680664]');

-- --------------------------------------------------------

--
-- Table structure for table `tests`
--

CREATE TABLE `tests` (
  `id` int(11) NOT NULL,
  `lecturer_id` int(11) NOT NULL,
  `course_code` varchar(20) DEFAULT NULL,
  `course_title` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `level` enum('100','200','300','400','500','600') DEFAULT NULL,
  `semester` enum('First','Second') DEFAULT NULL,
  `duration` int(11) DEFAULT NULL,
  `max_students` int(11) NOT NULL,
  `allow_results` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('draft','submitted','approved','rejected','active','closed') DEFAULT 'draft',
  `submitted_at` datetime DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejected_by` int(11) DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tests`
--

INSERT INTO `tests` (`id`, `lecturer_id`, `course_code`, `course_title`, `department`, `level`, `semester`, `duration`, `max_students`, `allow_results`, `is_active`, `created_at`, `status`, `submitted_at`, `approved_by`, `approved_at`, `rejected_by`, `rejected_at`, `rejection_reason`) VALUES
(36, 7, 'ANA 205', 'EMBROYLOGY', NULL, '200', 'First', 5, 2, 1, 0, '2026-02-05 13:55:41', 'approved', NULL, 2, '2026-02-12 16:17:44', NULL, NULL, NULL),
(37, 7, 'ANA 205', 'EMBROYLOGY', NULL, '200', 'First', 5, 2, 0, 0, '2026-02-05 13:56:03', 'approved', NULL, 2, '2026-02-12 16:18:06', NULL, NULL, NULL),
(43, 7, 'ANA 206', 'upper limbs', NULL, '200', 'First', NULL, 0, 0, 0, '2026-02-19 15:01:36', 'approved', NULL, 2, '2026-03-23 10:37:36', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `test_answers`
--

CREATE TABLE `test_answers` (
  `id` int(11) NOT NULL,
  `submission_id` int(11) NOT NULL,
  `test_id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `matric_number` varchar(50) NOT NULL,
  `student_answer` text DEFAULT NULL,
  `marks` float DEFAULT 0,
  `score` float DEFAULT 0,
  `status` enum('correct','wrong','pending') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `test_departments`
--

CREATE TABLE `test_departments` (
  `id` int(11) NOT NULL,
  `test_id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `test_departments`
--

INSERT INTO `test_departments` (`id`, `test_id`, `department_id`) VALUES
(81, 36, 1),
(83, 37, 1),
(84, 37, 2),
(92, 43, 1),
(93, 43, 2);

-- --------------------------------------------------------

--
-- Table structure for table `test_lecturers`
--

CREATE TABLE `test_lecturers` (
  `id` int(11) NOT NULL,
  `test_id` int(11) NOT NULL,
  `lecturer_id` int(11) NOT NULL,
  `status` enum('draft','submitted','approved') DEFAULT 'draft',
  `submitted_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `test_submissions`
--

CREATE TABLE `test_submissions` (
  `id` int(11) NOT NULL,
  `test_id` int(11) NOT NULL,
  `matric_number` varchar(50) NOT NULL,
  `date_taken` datetime DEFAULT current_timestamp(),
  `duration_used` int(11) DEFAULT 0,
  `total_score` float DEFAULT 0,
  `total_marks` float DEFAULT 0,
  `status` enum('in progress','completed') DEFAULT 'in progress',
  `submitted_via` varchar(20) DEFAULT 'online',
  `submission_reason` varchar(50) DEFAULT 'MANUAL'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `test_submissions`
--

INSERT INTO `test_submissions` (`id`, `test_id`, `matric_number`, `date_taken`, `duration_used`, `total_score`, `total_marks`, `status`, `submitted_via`, `submission_reason`) VALUES
(48, 6, '2023/55555', '2025-11-08 07:11:00', 0, 0, 0, '', 'web', 'MANUAL'),
(51, 3, '2023/49152', '2025-11-07 14:23:52', 0, 0, 0, '', 'web', 'MANUAL'),
(76, 24, '2023/49155', '2025-12-18 05:37:22', 0, 0, 0, '', 'web', 'MANUAL'),
(85, 3, '2023/49155', '2026-03-27 14:58:25', 0, 0, 0, '', 'web', 'MANUAL'),
(86, 43, '2023/49155', '2026-03-28 15:52:39', 0, 0, 0, '', 'web', 'MANUAL');

-- --------------------------------------------------------

--
-- Table structure for table `violation_events`
--

CREATE TABLE `violation_events` (
  `id` int(11) NOT NULL,
  `session_id` varchar(50) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `violation_type` varchar(50) DEFAULT NULL,
  `severity` varchar(20) DEFAULT NULL,
  `risk_score_at_time` float DEFAULT NULL,
  `screenshot_path` varchar(255) DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `approved_tests`
--
ALTER TABLE `approved_tests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `course_lecturers`
--
ALTER TABLE `course_lecturers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `course_code` (`course_code`,`lecturer_id`);

--
-- Indexes for table `department`
--
ALTER TABLE `department`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `department_change_requests`
--
ALTER TABLE `department_change_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lecturers`
--
ALTER TABLE `lecturers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `levels`
--
ALTER TABLE `levels`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `level_value` (`level_value`);

--
-- Indexes for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `rrr_unique` (`rrr`);

--
-- Indexes for table `proctoring_sessions`
--
ALTER TABLE `proctoring_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `session_id` (`session_id`);

--
-- Indexes for table `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `test_id` (`test_id`);

--
-- Indexes for table `question_departments`
--
ALTER TABLE `question_departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `question_id` (`question_id`,`department_id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `semester`
--
ALTER TABLE `semester`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `matric_number` (`matric_number`),
  ADD UNIQUE KEY `matric_number_2` (`matric_number`);

--
-- Indexes for table `tests`
--
ALTER TABLE `tests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `test_answers`
--
ALTER TABLE `test_answers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `test_departments`
--
ALTER TABLE `test_departments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `test_id` (`test_id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `test_lecturers`
--
ALTER TABLE `test_lecturers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `test_id` (`test_id`),
  ADD KEY `lecturer_id` (`lecturer_id`);

--
-- Indexes for table `test_submissions`
--
ALTER TABLE `test_submissions`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `violation_events`
--
ALTER TABLE `violation_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_session` (`session_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `approved_tests`
--
ALTER TABLE `approved_tests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `course_lecturers`
--
ALTER TABLE `course_lecturers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `department`
--
ALTER TABLE `department`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `department_change_requests`
--
ALTER TABLE `department_change_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `lecturers`
--
ALTER TABLE `lecturers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `levels`
--
ALTER TABLE `levels`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `proctoring_sessions`
--
ALTER TABLE `proctoring_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=446;

--
-- AUTO_INCREMENT for table `question_departments`
--
ALTER TABLE `question_departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=265;

--
-- AUTO_INCREMENT for table `results`
--
ALTER TABLE `results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `semester`
--
ALTER TABLE `semester`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `tests`
--
ALTER TABLE `tests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `test_answers`
--
ALTER TABLE `test_answers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=459;

--
-- AUTO_INCREMENT for table `test_departments`
--
ALTER TABLE `test_departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=94;

--
-- AUTO_INCREMENT for table `test_lecturers`
--
ALTER TABLE `test_lecturers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `test_submissions`
--
ALTER TABLE `test_submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=87;

--
-- AUTO_INCREMENT for table `violation_events`
--
ALTER TABLE `violation_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `questions_ibfk_1` FOREIGN KEY (`test_id`) REFERENCES `tests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `question_departments`
--
ALTER TABLE `question_departments`
  ADD CONSTRAINT `question_departments_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `question_departments_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `department` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `test_departments`
--
ALTER TABLE `test_departments`
  ADD CONSTRAINT `test_departments_ibfk_1` FOREIGN KEY (`test_id`) REFERENCES `tests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `test_departments_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `department` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `test_lecturers`
--
ALTER TABLE `test_lecturers`
  ADD CONSTRAINT `test_lecturers_ibfk_1` FOREIGN KEY (`test_id`) REFERENCES `tests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `test_lecturers_ibfk_2` FOREIGN KEY (`lecturer_id`) REFERENCES `lecturers` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
