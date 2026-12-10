-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 23, 2026 at 02:25 PM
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
-- Database: `bcnchs_portal`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_records`
--

CREATE TABLE `academic_records` (
  `record_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `school_year_id` int(10) UNSIGNED NOT NULL,
  `grading_period` varchar(50) DEFAULT NULL,
  `grade` decimal(5,2) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `recorded_by` int(10) UNSIGNED DEFAULT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `academic_records`
--

INSERT INTO `academic_records` (`record_id`, `student_id`, `subject_id`, `school_year_id`, `grading_period`, `grade`, `remarks`, `recorded_by`, `recorded_at`) VALUES
(1, 1, 5, 1, 'First Quarter', 89.00, 'Sample grade for testing', NULL, '2026-11-17 17:05:48'),
(2, 1, 1, 1, 'First Quarter', 92.00, 'Sample grade for testing', NULL, '2026-11-17 17:05:48'),
(3, 1, 6, 1, 'First Quarter', 94.00, 'Sample grade for testing', NULL, '2026-11-17 17:05:48'),
(4, 1, 4, 1, 'First Quarter', 91.00, 'Sample grade for testing', NULL, '2026-11-17 17:05:48'),
(5, 1, 7, 1, 'First Quarter', 93.00, 'Sample grade for testing', NULL, '2026-11-17 17:05:48'),
(6, 1, 2, 1, 'First Quarter', 88.00, 'Sample grade for testing', NULL, '2026-11-17 17:05:48'),
(7, 1, 3, 1, 'First Quarter', 90.00, 'Sample grade for testing', NULL, '2026-11-17 17:05:48'),
(8, 1, 8, 1, 'First Quarter', 90.00, 'Sample grade for testing', NULL, '2026-11-17 17:05:48'),
(16, 1, 5, 1, 'Second Quarter', 91.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(17, 1, 5, 1, 'Third Quarter', 91.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(18, 1, 5, 1, 'Fourth Quarter', 91.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(19, 1, 1, 1, 'Second Quarter', 93.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(20, 1, 1, 1, 'Third Quarter', 93.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(21, 1, 1, 1, 'Fourth Quarter', 93.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(22, 1, 6, 1, 'Second Quarter', 95.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(23, 1, 6, 1, 'Third Quarter', 95.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(24, 1, 6, 1, 'Fourth Quarter', 95.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(25, 1, 4, 1, 'Second Quarter', 94.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(26, 1, 4, 1, 'Third Quarter', 94.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(27, 1, 4, 1, 'Fourth Quarter', 94.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(28, 1, 7, 1, 'Second Quarter', 94.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(29, 1, 7, 1, 'Third Quarter', 94.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(30, 1, 7, 1, 'Fourth Quarter', 94.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(31, 1, 2, 1, 'Second Quarter', 90.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(32, 1, 2, 1, 'Third Quarter', 90.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(33, 1, 2, 1, 'Fourth Quarter', 90.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(34, 1, 3, 1, 'Second Quarter', 92.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(35, 1, 3, 1, 'Third Quarter', 92.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(36, 1, 3, 1, 'Fourth Quarter', 92.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(37, 1, 8, 1, 'Second Quarter', 92.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(38, 1, 8, 1, 'Third Quarter', 92.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24'),
(39, 1, 8, 1, 'Fourth Quarter', 92.00, 'Sample grade for testing', NULL, '2026-11-17 17:07:24');

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `announcement_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `announcement_type` enum('Enrollment','Scholarship','School','General') NOT NULL DEFAULT 'General',
  `publish_date` datetime NOT NULL DEFAULT current_timestamp(),
  `expiry_date` datetime DEFAULT NULL,
  `status` enum('Published','Draft','Archived') NOT NULL DEFAULT 'Draft',
  `created_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `attendance_records`
--

CREATE TABLE `attendance_records` (
  `attendance_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `attendance_status` enum('Present','Absent','Late','Excused') NOT NULL,
  `remarks` text DEFAULT NULL,
  `recorded_by` int(10) UNSIGNED DEFAULT NULL,
  `recorded_at` datetime(6) DEFAULT NULL,
  `student_seen_at` datetime(6) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance_records`
--

INSERT INTO `attendance_records` (`attendance_id`, `student_id`, `subject_id`, `attendance_date`, `attendance_status`, `remarks`, `recorded_by`) VALUES
(1, 1, 1, '2026-11-09', 'Present', 'Attended class', NULL),
(2, 1, 2, '2026-11-09', 'Present', 'Attended class', NULL),
(3, 1, 3, '2026-11-10', 'Late', 'Arrived late', NULL),
(4, 1, 4, '2026-11-10', 'Present', 'Attended class', NULL),
(5, 1, 5, '2026-11-11', 'Absent', 'No attendance', NULL),
(6, 1, 6, '2026-11-11', 'Excused', 'Excused absence', NULL),
(7, 1, 7, '2026-11-12', 'Present', 'Attended class', NULL),
(8, 1, 8, '2026-11-12', 'Present', 'Attended class', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `audit_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity_type` varchar(80) DEFAULT NULL,
  `entity_id` bigint(20) UNSIGNED DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `enrollment_applications`
--

CREATE TABLE `enrollment_applications` (
  `application_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `school_year_id` int(10) UNSIGNED NOT NULL,
  `lrn` varchar(20) DEFAULT NULL,
  `enrollment_type` enum('Incoming Grade 7','Returning','Transferee','Continuing Student') NOT NULL,
  `requested_grade_level_id` int(10) UNSIGNED NOT NULL,
  `assigned_section_id` int(10) UNSIGNED DEFAULT NULL,
  `application_status` enum('Pending Review','Incomplete Requirements','Approved','Rejected') NOT NULL DEFAULT 'Pending Review',
  `remarks` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `enrollment_applications`
--

INSERT INTO `enrollment_applications` (`application_id`, `student_id`, `school_year_id`, `lrn`, `enrollment_type`, `requested_grade_level_id`, `assigned_section_id`, `application_status`, `remarks`, `submitted_at`, `updated_at`, `reviewed_by`, `reviewed_at`) VALUES
(1, 1, 1, '1234567891012', 'Returning', 3, NULL, 'Pending Review', NULL, '2026-11-17 16:50:49', '2026-11-17 16:55:18', NULL, NULL),
(2, 3, 1, '123456789000', 'Incoming Grade 7', 2, NULL, 'Pending Review', NULL, '2026-11-21 19:50:10', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `enrollment_documents`
--

CREATE TABLE `enrollment_documents` (
  `document_id` int(10) UNSIGNED NOT NULL,
  `application_id` int(10) UNSIGNED NOT NULL,
  `document_type` enum('PSA Birth Certificate','Old School Card (before moving up)','Good Moral Certificate') NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `verification_status` enum('Not Submitted','Submitted','For Verification','Accepted','Rejected') NOT NULL DEFAULT 'Not Submitted',
  `remarks` text DEFAULT NULL,
  `uploaded_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `enrollment_documents`
--

INSERT INTO `enrollment_documents` (`document_id`, `application_id`, `document_type`, `file_path`, `verification_status`, `remarks`, `uploaded_at`) VALUES
(1, 1, 'PSA Birth Certificate', 'uploads/enrollment/c3265217ae66363f925e65cf429b6abb.jpg', 'Submitted', NULL, '2026-11-18 00:54:30'),
(2, 1, 'Old School Card (before moving up)', 'uploads/enrollment/d8d08f3aa73c9c4c9f7230e507ee0ad9.jpg', 'Submitted', NULL, '2026-11-18 00:56:55'),
(3, 1, 'Good Moral Certificate', 'uploads/enrollment/5cbf99ab7a25eb7eb594ba6bfa431c42.jpg', 'Submitted', NULL, '2026-11-18 00:56:55');

-- --------------------------------------------------------

--
-- Table structure for table `grade_levels`
--

CREATE TABLE `grade_levels` (
  `grade_level_id` int(10) UNSIGNED NOT NULL,
  `grade_level` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `grade_levels`
--

INSERT INTO `grade_levels` (`grade_level_id`, `grade_level`) VALUES
(4, '10'),
(1, '7'),
(2, '8'),
(3, '9');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `role_id` int(10) UNSIGNED NOT NULL,
  `role_name` varchar(60) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`role_id`, `role_name`) VALUES
(4, 'Enrollment Committee'),
(5, 'Scholarship Coordinator'),
(2, 'School Registrar'),
(6, 'Student'),
(1, 'System Administrator'),
(3, 'Teacher');

-- --------------------------------------------------------

--
-- Table structure for table `scholarship_applications`
--

CREATE TABLE `scholarship_applications` (
  `scholarship_application_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `program_id` int(10) UNSIGNED NOT NULL,
  `school_year_id` int(10) UNSIGNED NOT NULL,
  `application_status` enum('Pending Review','For Screening','Approved','Rejected') NOT NULL DEFAULT 'Pending Review',
  `remarks` text DEFAULT NULL,
  `application_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `screening_date` date DEFAULT NULL,
  `screening_time` time DEFAULT NULL,
  `screening_venue` varchar(180) DEFAULT NULL,
  `screening_attendance` enum('Pending','Present','Absent') NOT NULL DEFAULT 'Pending',
  `reviewed_by` int(10) UNSIGNED DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `scholarship_applications`
--

INSERT INTO `scholarship_applications` (`scholarship_application_id`, `student_id`, `program_id`, `school_year_id`, `application_status`, `remarks`, `application_date`, `screening_date`, `screening_time`, `screening_venue`, `screening_attendance`, `reviewed_by`, `reviewed_at`) VALUES
(1, 3, 4, 1, 'Pending Review', NULL, '2026-11-21 20:08:13', NULL, NULL, NULL, 'Pending', NULL, NULL),
(2, 2, 2, 1, 'Pending Review', NULL, '2026-11-22 06:13:33', NULL, NULL, NULL, 'Pending', NULL, NULL),
(3, 2, 3, 1, 'Pending Review', NULL, '2026-11-22 06:13:38', NULL, NULL, NULL, 'Pending', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `scholarship_documents`
--

CREATE TABLE `scholarship_documents` (
  `scholarship_document_id` int(10) UNSIGNED NOT NULL,
  `scholarship_application_id` int(10) UNSIGNED NOT NULL,
  `document_name` varchar(100) NOT NULL,
  `other_document` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `scholarship_monitoring`
--

CREATE TABLE `scholarship_monitoring` (
  `monitoring_id` int(10) UNSIGNED NOT NULL,
  `scholarship_application_id` int(10) UNSIGNED NOT NULL,
  `academic_performance` text DEFAULT NULL,
  `behavior_remarks` text DEFAULT NULL,
  `participation_status` enum('Qualified','Currently Enrolled','Removed') NOT NULL DEFAULT 'Qualified',
  `renewal_eligibility` enum('Eligible','Not Eligible','Pending') NOT NULL DEFAULT 'Pending',
  `monitoring_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `school_years`
--

CREATE TABLE `school_years` (
  `school_year_id` int(10) UNSIGNED NOT NULL,
  `school_year` varchar(20) NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('Active','Inactive','Completed') NOT NULL DEFAULT 'Inactive'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `school_years`
--

INSERT INTO `school_years` (`school_year_id`, `school_year`, `start_date`, `end_date`, `status`) VALUES
(1, '2026-2027', NULL, NULL, 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `sections`
--

CREATE TABLE `sections` (
  `section_id` int(10) UNSIGNED NOT NULL,
  `section_name` varchar(100) NOT NULL,
  `grade_level_id` int(10) UNSIGNED NOT NULL,
  `school_year_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sections`
--

INSERT INTO `sections` (`section_id`, `section_name`, `grade_level_id`, `school_year_id`) VALUES
(2, 'Acacia', 4, 1),
(11, 'Camia', 1, 1),
(1, 'Grade 9 - Section A', 3, 1),
(5, 'Gumamela', 3, 1),
(12, 'Ilang-Ilang', 1, 1),
(8, 'Kamagong', 2, 1),
(9, 'Mahogany', 2, 1),
(3, 'Molave', 4, 1),
(4, 'Narra', 4, 1),
(6, 'Rosal', 3, 1),
(7, 'Sampaguita', 3, 1),
(13, 'Santan', 1, 1),
(10, 'Yakal', 2, 1);

-- --------------------------------------------------------

--
-- Table structure for table `special_programs`
--

CREATE TABLE `special_programs` (
  `program_id` int(10) UNSIGNED NOT NULL,
  `program_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `available_slots` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('Active','Inactive') NOT NULL DEFAULT 'Active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `special_programs`
--

INSERT INTO `special_programs` (`program_id`, `program_name`, `description`, `available_slots`, `status`) VALUES
(1, 'Sports', 'Special program for student athletes.', NULL, 'Active'),
(2, 'Arts', 'Special program for students with artistic skills.', NULL, 'Active'),
(3, 'Journalism', 'Special program for student journalists.', NULL, 'Active'),
(4, 'Foreign Language', 'Special program for foreign language learning.', NULL, 'Active');

-- --------------------------------------------------------

--
-- Table structure for table `staff_profiles`
--

CREATE TABLE `staff_profiles` (
  `staff_profile_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `employee_id` varchar(30) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) NOT NULL,
  `birth_date` date DEFAULT NULL,
  `contact_number` varchar(30) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `position_title` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `employment_type` varchar(50) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `employment_status` enum('Active','On Leave','Resigned','Retired') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff_profiles`
--

INSERT INTO `staff_profiles` (`staff_profile_id`, `user_id`, `employee_id`, `first_name`, `middle_name`, `last_name`, `birth_date`, `contact_number`, `address`, `position_title`, `department`, `employment_type`, `hire_date`, `employment_status`, `created_at`, `updated_at`) VALUES
(1, 3, 'DEMO-TEACH-001', 'Maria', 'Santos', 'Dela Cruz', '1990-05-15', '09171234567', 'Baguio City, Benguet', 'Teacher I', 'English Department', 'Permanent', '0020-06-01', 'Active', '2026-11-18 04:29:45', '2026-11-18 04:29:45');

-- --------------------------------------------------------

--
-- Table structure for table `stipend_records`
--

CREATE TABLE `stipend_records` (
  `stipend_id` int(10) UNSIGNED NOT NULL,
  `scholarship_application_id` int(10) UNSIGNED NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `release_date` date DEFAULT NULL,
  `recipient_name` varchar(150) NOT NULL,
  `claiming_status` enum('Pending Claim','Claimed','Unclaimed') NOT NULL DEFAULT 'Pending Claim',
  `remarks` text DEFAULT NULL,
  `recorded_by` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `student_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `lrn` varchar(20) DEFAULT NULL,
  `first_name` varchar(100) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) NOT NULL,
  `birth_date` date DEFAULT NULL,
  `birthplace` varchar(150) DEFAULT NULL,
  `sex` enum('Male','Female','Prefer not to say') DEFAULT NULL,
  `civil_status` varchar(40) DEFAULT NULL,
  `nationality` varchar(80) DEFAULT NULL,
  `religion` varchar(100) DEFAULT NULL,
  `indigenous_people_status` enum('Yes','No') DEFAULT NULL,
  `indigenous_people_group` varchar(150) DEFAULT NULL,
  `is_pwd` enum('Yes','No') DEFAULT NULL,
  `disability_details` varchar(255) DEFAULT NULL,
  `contact_number` varchar(30) DEFAULT NULL,
  `current_address` text DEFAULT NULL,
  `permanent_address` text DEFAULT NULL,
  `current_grade_level_id` int(10) UNSIGNED DEFAULT NULL,
  `current_section_id` int(10) UNSIGNED DEFAULT NULL,
  `readmission_status` enum('Eligible','Not Eligible') NOT NULL DEFAULT 'Eligible',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`student_id`, `user_id`, `lrn`, `first_name`, `middle_name`, `last_name`, `birth_date`, `birthplace`, `sex`, `civil_status`, `nationality`, `religion`, `indigenous_people_status`, `indigenous_people_group`, `is_pwd`, `disability_details`, `contact_number`, `current_address`, `permanent_address`, `current_grade_level_id`, `current_section_id`, `readmission_status`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 'Juan', 'Dela', 'Cruz', '2006-02-07', 'dito lang', 'Male', 'Single', 'Filipino', 'Catholic', NULL, NULL, NULL, NULL, '09683553457', 'dito lang', 'doon lang', 3, 1, 'Eligible', '2026-11-17 15:52:01', '2026-11-18 03:47:26'),
(2, 4, NULL, 'Mia Kyla', 'Celestino', 'Sta.maria', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Eligible', '2026-11-20 12:57:37', NULL),
(3, 5, '123456789000', 'Test', 'Test', 'Test', '2002-09-08', 'Test', 'Female', 'Prefer not to say', 'British', 'No religion', 'Yes', 'Kankanaey', 'No', NULL, '+639123456789', 'Test, Test, Test, Test, Test, 2700', 'Test, Test, Test, Test, Test, 2700', NULL, NULL, 'Eligible', '2026-11-21 19:47:19', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `student_guardians`
--

CREATE TABLE `student_guardians` (
  `guardian_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `relationship` varchar(60) DEFAULT NULL,
  `contact_number` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `occupation` varchar(150) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_parent_information`
--

CREATE TABLE `student_parent_information` (
  `family_information_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `mother_name` varchar(150) DEFAULT NULL,
  `mother_occupation` varchar(150) DEFAULT NULL,
  `mother_contact_number` varchar(30) DEFAULT NULL,
  `mother_email` varchar(150) DEFAULT NULL,
  `mother_address` text DEFAULT NULL,
  `father_name` varchar(150) DEFAULT NULL,
  `father_occupation` varchar(150) DEFAULT NULL,
  `father_contact_number` varchar(30) DEFAULT NULL,
  `father_email` varchar(150) DEFAULT NULL,
  `father_address` text DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_parent_information`
--

INSERT INTO `student_parent_information` (`family_information_id`, `student_id`, `mother_name`, `mother_occupation`, `mother_contact_number`, `mother_email`, `mother_address`, `father_name`, `father_occupation`, `father_contact_number`, `father_email`, `father_address`, `updated_at`) VALUES
(1, 1, 'mother', 'nurse', '09782445364', 'wowwow@gmail.com', 'edi meow', 'pogi', 'doctor', '09854665768', 'wewwew@gmail.com', 'doon daw', NULL),
(2, 3, 'Test Test', 'Mother', '+639172872878', 'Test@gmail.com', 'Test, Test, Test, Test, Test, 2700', 'Test Father', 'Engr', '+639182884788', 'test@gmail.com', 'Test, Test, Test, Test, Test, 2700', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `student_subject_enrollments`
--

CREATE TABLE `student_subject_enrollments` (
  `subject_enrollment_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `subject_id` int(10) UNSIGNED NOT NULL,
  `school_year_id` int(10) UNSIGNED NOT NULL,
  `enrollment_status` enum('Enrolled','Dropped','Completed') NOT NULL DEFAULT 'Enrolled',
  `assigned_by` int(10) UNSIGNED DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_subject_enrollments`
--

INSERT INTO `student_subject_enrollments` (`subject_enrollment_id`, `student_id`, `subject_id`, `school_year_id`, `enrollment_status`, `assigned_by`, `assigned_at`) VALUES
(1, 1, 5, 1, 'Enrolled', NULL, '2026-11-17 17:03:52'),
(2, 1, 1, 1, 'Enrolled', NULL, '2026-11-17 17:03:52'),
(3, 1, 6, 1, 'Enrolled', NULL, '2026-11-17 17:03:52'),
(4, 1, 4, 1, 'Enrolled', NULL, '2026-11-17 17:03:52'),
(5, 1, 7, 1, 'Enrolled', NULL, '2026-11-17 17:03:52'),
(6, 1, 2, 1, 'Enrolled', NULL, '2026-11-17 17:03:52'),
(7, 1, 3, 1, 'Enrolled', NULL, '2026-11-17 17:03:52'),
(8, 1, 8, 1, 'Enrolled', NULL, '2026-11-17 17:03:52');

-- --------------------------------------------------------

--
-- Table structure for table `subjects`
--

CREATE TABLE `subjects` (
  `subject_id` int(10) UNSIGNED NOT NULL,
  `subject_code` varchar(30) NOT NULL,
  `subject_name` varchar(150) NOT NULL,
  `grade_level_id` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subjects`
--

INSERT INTO `subjects` (`subject_id`, `subject_code`, `subject_name`, `grade_level_id`) VALUES
(1, 'ENG9', 'English 9', 3),
(2, 'MATH9', 'Mathematics 9', 3),
(3, 'SCI9', 'Science 9', 3),
(4, 'FIL9', 'Filipino 9', 3),
(5, 'AP9', 'Araling Panlipunan 9', 3),
(6, 'ESP9', 'Values Education 9', 3),
(7, 'MAPEH9', 'MAPEH 9', 3),
(8, 'TLE9', 'Technology and Livelihood Education 9', 3);

-- --------------------------------------------------------

--
-- Table structure for table `teacher_section_assignments`
--

CREATE TABLE `teacher_section_assignments` (
  `assignment_id` int(10) UNSIGNED NOT NULL,
  `teacher_user_id` int(10) UNSIGNED NOT NULL,
  `section_id` int(10) UNSIGNED NOT NULL,
  `school_year_id` int(10) UNSIGNED NOT NULL,
  `assigned_by` int(10) UNSIGNED DEFAULT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teacher_section_assignments`
--

INSERT INTO `teacher_section_assignments` (`assignment_id`, `teacher_user_id`, `section_id`, `school_year_id`, `assigned_by`, `assigned_at`) VALUES
(1, 3, 1, 1, 2, '2026-11-18 03:52:35');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(10) UNSIGNED NOT NULL,
  `role_id` int(10) UNSIGNED NOT NULL,
  `username` varchar(60) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `account_status` enum('Active','Inactive','Locked') NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `role_id`, `username`, `email`, `password_hash`, `account_status`, `created_at`, `updated_at`) VALUES
(1, 6, 'juantest01', 'juan.test01@example.com', '$2y$10$UyV1ahvEPLN.o4s.oXkuneGeEiQdg3UxOTPR2RbPawTXrH3.Gqf0q', 'Active', '2026-11-17 15:52:01', NULL),
(2, 1, 'cityhighadmin', 'cityhigh@gmail.com', '$2y$10$VGA8RD77EoD.VsOL7x2c4en4ArnrMrw7MBF0mswF.36el6WpMP2tS', 'Active', '2026-11-18 03:20:00', NULL),
(3, 3, 'Manalo', 'ManaloMatalo@gmail.com', '$2y$10$A3Z4ydtbhlg5zmffswCwO.ZXXsICmhhEIrgsh6BmTOiRhInYD.0tK', 'Active', '2026-11-18 03:51:59', '2026-11-22 03:59:36'),
(4, 6, 'sta.maria_mc', '20232386@s.ubaguio.edu', '$2y$10$cFba7TaDhrz23OXgPJrpBudWcqiV3.KahfKJbwn0GpmrLZnu7Ki46', 'Active', '2026-11-20 12:57:37', NULL),
(5, 6, 'test_tt', 'test@gmail.com', '$2y$10$ntBYrCWDgmd6LCSvKq6rjeyxADVd0/y7sgUthNKI0ePbJOUgmmnvS', 'Active', '2026-11-21 19:47:19', NULL),
(6, 2, 'registrar', 'registrar@gmail.com', '$2y$10$OAu8C6LVUaQHxF.Vv9fCzO4Glm/yycYsGVjdWTb8olAfDWdMDn5O.', 'Active', '2026-11-22 08:28:09', NULL),
(7, 5, 'scholarship', 'scholarship@gmail.com', '$2y$10$9bosbgxGJTzISi8N6BMli.c7rvSHrZH9pH6S8S.2.iibU3zmfNtKO', 'Active', '2026-11-22 10:17:40', '2026-11-22 10:31:29');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_records`
--
ALTER TABLE `academic_records`
  ADD PRIMARY KEY (`record_id`),
  ADD KEY `fk_academic_student` (`student_id`),
  ADD KEY `fk_academic_subject` (`subject_id`),
  ADD KEY `fk_academic_year` (`school_year_id`),
  ADD KEY `fk_academic_recorder` (`recorded_by`);

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`announcement_id`),
  ADD KEY `fk_announcement_creator` (`created_by`);

--
-- Indexes for table `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD PRIMARY KEY (`attendance_id`),
  ADD KEY `fk_attendance_subject` (`subject_id`),
  ADD KEY `fk_attendance_recorder` (`recorded_by`),
  ADD KEY `idx_attendance_student_date` (`student_id`,`attendance_date`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`audit_id`),
  ADD KEY `fk_audit_user` (`user_id`),
  ADD KEY `idx_audit_created` (`created_at`);

--
-- Indexes for table `enrollment_applications`
--
ALTER TABLE `enrollment_applications`
  ADD PRIMARY KEY (`application_id`),
  ADD UNIQUE KEY `uq_student_enrollment_year` (`student_id`,`school_year_id`),
  ADD KEY `fk_application_year` (`school_year_id`),
  ADD KEY `fk_application_grade` (`requested_grade_level_id`),
  ADD KEY `fk_application_section` (`assigned_section_id`),
  ADD KEY `fk_application_reviewer` (`reviewed_by`);

--
-- Indexes for table `enrollment_documents`
--
ALTER TABLE `enrollment_documents`
  ADD PRIMARY KEY (`document_id`),
  ADD UNIQUE KEY `uq_application_document` (`application_id`,`document_type`);

--
-- Indexes for table `grade_levels`
--
ALTER TABLE `grade_levels`
  ADD PRIMARY KEY (`grade_level_id`),
  ADD UNIQUE KEY `grade_level` (`grade_level`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`role_id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `scholarship_applications`
--
ALTER TABLE `scholarship_applications`
  ADD PRIMARY KEY (`scholarship_application_id`),
  ADD UNIQUE KEY `uq_student_program_year` (`student_id`,`program_id`,`school_year_id`),
  ADD KEY `fk_scholarship_program` (`program_id`),
  ADD KEY `fk_scholarship_year` (`school_year_id`),
  ADD KEY `fk_scholarship_reviewer` (`reviewed_by`);

--
-- Indexes for table `scholarship_documents`
--
ALTER TABLE `scholarship_documents`
  ADD PRIMARY KEY (`scholarship_document_id`),
  ADD KEY `fk_scholarship_document_application` (`scholarship_application_id`);

--
-- Indexes for table `scholarship_monitoring`
--
ALTER TABLE `scholarship_monitoring`
  ADD PRIMARY KEY (`monitoring_id`),
  ADD KEY `fk_monitoring_application` (`scholarship_application_id`);

--
-- Indexes for table `school_years`
--
ALTER TABLE `school_years`
  ADD PRIMARY KEY (`school_year_id`),
  ADD UNIQUE KEY `school_year` (`school_year`);

--
-- Indexes for table `sections`
--
ALTER TABLE `sections`
  ADD PRIMARY KEY (`section_id`),
  ADD UNIQUE KEY `uq_section_year` (`section_name`,`grade_level_id`,`school_year_id`),
  ADD KEY `fk_sections_grade` (`grade_level_id`),
  ADD KEY `fk_sections_year` (`school_year_id`);

--
-- Indexes for table `special_programs`
--
ALTER TABLE `special_programs`
  ADD PRIMARY KEY (`program_id`),
  ADD UNIQUE KEY `program_name` (`program_name`);

--
-- Indexes for table `staff_profiles`
--
ALTER TABLE `staff_profiles`
  ADD PRIMARY KEY (`staff_profile_id`),
  ADD UNIQUE KEY `employee_id` (`employee_id`),
  ADD UNIQUE KEY `uq_staff_profile_user` (`user_id`);

--
-- Indexes for table `stipend_records`
--
ALTER TABLE `stipend_records`
  ADD PRIMARY KEY (`stipend_id`),
  ADD KEY `fk_stipend_application` (`scholarship_application_id`),
  ADD KEY `fk_stipend_recorder` (`recorded_by`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `lrn` (`lrn`),
  ADD KEY `fk_students_grade` (`current_grade_level_id`),
  ADD KEY `fk_students_section` (`current_section_id`);

--
-- Indexes for table `student_guardians`
--
ALTER TABLE `student_guardians`
  ADD PRIMARY KEY (`guardian_id`),
  ADD KEY `idx_guardian_student` (`student_id`);

--
-- Indexes for table `student_parent_information`
--
ALTER TABLE `student_parent_information`
  ADD PRIMARY KEY (`family_information_id`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `student_subject_enrollments`
--
ALTER TABLE `student_subject_enrollments`
  ADD PRIMARY KEY (`subject_enrollment_id`),
  ADD UNIQUE KEY `uq_student_subject_year` (`student_id`,`subject_id`,`school_year_id`),
  ADD KEY `fk_subject_enrollment_subject` (`subject_id`),
  ADD KEY `fk_subject_enrollment_year` (`school_year_id`),
  ADD KEY `fk_subject_enrollment_assigner` (`assigned_by`);

--
-- Indexes for table `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`subject_id`),
  ADD UNIQUE KEY `subject_code` (`subject_code`),
  ADD KEY `fk_subject_grade` (`grade_level_id`);

--
-- Indexes for table `teacher_section_assignments`
--
ALTER TABLE `teacher_section_assignments`
  ADD PRIMARY KEY (`assignment_id`),
  ADD UNIQUE KEY `uq_teacher_section_year` (`teacher_user_id`,`section_id`,`school_year_id`),
  ADD KEY `fk_teacher_assignment_section` (`section_id`),
  ADD KEY `fk_teacher_assignment_year` (`school_year_id`),
  ADD KEY `fk_teacher_assignment_admin` (`assigned_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_users_role` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_records`
--
ALTER TABLE `academic_records`
  MODIFY `record_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `announcement_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attendance_records`
--
ALTER TABLE `attendance_records`
  MODIFY `attendance_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `audit_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `enrollment_applications`
--
ALTER TABLE `enrollment_applications`
  MODIFY `application_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `enrollment_documents`
--
ALTER TABLE `enrollment_documents`
  MODIFY `document_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `grade_levels`
--
ALTER TABLE `grade_levels`
  MODIFY `grade_level_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `role_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `scholarship_applications`
--
ALTER TABLE `scholarship_applications`
  MODIFY `scholarship_application_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `scholarship_documents`
--
ALTER TABLE `scholarship_documents`
  MODIFY `scholarship_document_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `scholarship_monitoring`
--
ALTER TABLE `scholarship_monitoring`
  MODIFY `monitoring_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `school_years`
--
ALTER TABLE `school_years`
  MODIFY `school_year_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `sections`
--
ALTER TABLE `sections`
  MODIFY `section_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `special_programs`
--
ALTER TABLE `special_programs`
  MODIFY `program_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `staff_profiles`
--
ALTER TABLE `staff_profiles`
  MODIFY `staff_profile_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `stipend_records`
--
ALTER TABLE `stipend_records`
  MODIFY `stipend_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `student_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `student_guardians`
--
ALTER TABLE `student_guardians`
  MODIFY `guardian_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_parent_information`
--
ALTER TABLE `student_parent_information`
  MODIFY `family_information_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `student_subject_enrollments`
--
ALTER TABLE `student_subject_enrollments`
  MODIFY `subject_enrollment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `subjects`
--
ALTER TABLE `subjects`
  MODIFY `subject_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `teacher_section_assignments`
--
ALTER TABLE `teacher_section_assignments`
  MODIFY `assignment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `academic_records`
--
ALTER TABLE `academic_records`
  ADD CONSTRAINT `fk_academic_recorder` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_academic_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`),
  ADD CONSTRAINT `fk_academic_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`),
  ADD CONSTRAINT `fk_academic_year` FOREIGN KEY (`school_year_id`) REFERENCES `school_years` (`school_year_id`);

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `fk_announcement_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD CONSTRAINT `fk_attendance_recorder` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_attendance_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`),
  ADD CONSTRAINT `fk_attendance_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`);

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `enrollment_applications`
--
ALTER TABLE `enrollment_applications`
  ADD CONSTRAINT `fk_application_grade` FOREIGN KEY (`requested_grade_level_id`) REFERENCES `grade_levels` (`grade_level_id`),
  ADD CONSTRAINT `fk_application_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_application_section` FOREIGN KEY (`assigned_section_id`) REFERENCES `sections` (`section_id`),
  ADD CONSTRAINT `fk_application_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`),
  ADD CONSTRAINT `fk_application_year` FOREIGN KEY (`school_year_id`) REFERENCES `school_years` (`school_year_id`);

--
-- Constraints for table `enrollment_documents`
--
ALTER TABLE `enrollment_documents`
  ADD CONSTRAINT `fk_document_application` FOREIGN KEY (`application_id`) REFERENCES `enrollment_applications` (`application_id`) ON DELETE CASCADE;

--
-- Constraints for table `scholarship_applications`
--
ALTER TABLE `scholarship_applications`
  ADD CONSTRAINT `fk_scholarship_program` FOREIGN KEY (`program_id`) REFERENCES `special_programs` (`program_id`),
  ADD CONSTRAINT `fk_scholarship_reviewer` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_scholarship_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`),
  ADD CONSTRAINT `fk_scholarship_year` FOREIGN KEY (`school_year_id`) REFERENCES `school_years` (`school_year_id`);

--
-- Constraints for table `scholarship_documents`
--
ALTER TABLE `scholarship_documents`
  ADD CONSTRAINT `fk_scholarship_document_application` FOREIGN KEY (`scholarship_application_id`) REFERENCES `scholarship_applications` (`scholarship_application_id`) ON DELETE CASCADE;

--
-- Constraints for table `scholarship_monitoring`
--
ALTER TABLE `scholarship_monitoring`
  ADD CONSTRAINT `fk_monitoring_application` FOREIGN KEY (`scholarship_application_id`) REFERENCES `scholarship_applications` (`scholarship_application_id`) ON DELETE CASCADE;

--
-- Constraints for table `sections`
--
ALTER TABLE `sections`
  ADD CONSTRAINT `fk_sections_grade` FOREIGN KEY (`grade_level_id`) REFERENCES `grade_levels` (`grade_level_id`),
  ADD CONSTRAINT `fk_sections_year` FOREIGN KEY (`school_year_id`) REFERENCES `school_years` (`school_year_id`);

--
-- Constraints for table `staff_profiles`
--
ALTER TABLE `staff_profiles`
  ADD CONSTRAINT `fk_staff_profile_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `stipend_records`
--
ALTER TABLE `stipend_records`
  ADD CONSTRAINT `fk_stipend_application` FOREIGN KEY (`scholarship_application_id`) REFERENCES `scholarship_applications` (`scholarship_application_id`),
  ADD CONSTRAINT `fk_stipend_recorder` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `students`
--
ALTER TABLE `students`
  ADD CONSTRAINT `fk_students_grade` FOREIGN KEY (`current_grade_level_id`) REFERENCES `grade_levels` (`grade_level_id`),
  ADD CONSTRAINT `fk_students_section` FOREIGN KEY (`current_section_id`) REFERENCES `sections` (`section_id`),
  ADD CONSTRAINT `fk_students_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `student_guardians`
--
ALTER TABLE `student_guardians`
  ADD CONSTRAINT `fk_guardian_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE;

--
-- Constraints for table `student_parent_information`
--
ALTER TABLE `student_parent_information`
  ADD CONSTRAINT `fk_parent_info_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE;

--
-- Constraints for table `student_subject_enrollments`
--
ALTER TABLE `student_subject_enrollments`
  ADD CONSTRAINT `fk_subject_enrollment_assigner` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_subject_enrollment_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`student_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_subject_enrollment_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`subject_id`),
  ADD CONSTRAINT `fk_subject_enrollment_year` FOREIGN KEY (`school_year_id`) REFERENCES `school_years` (`school_year_id`);

--
-- Constraints for table `subjects`
--
ALTER TABLE `subjects`
  ADD CONSTRAINT `fk_subject_grade` FOREIGN KEY (`grade_level_id`) REFERENCES `grade_levels` (`grade_level_id`);

--
-- Constraints for table `teacher_section_assignments`
--
ALTER TABLE `teacher_section_assignments`
  ADD CONSTRAINT `fk_teacher_assignment_admin` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_teacher_assignment_section` FOREIGN KEY (`section_id`) REFERENCES `sections` (`section_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_teacher_assignment_user` FOREIGN KEY (`teacher_user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_teacher_assignment_year` FOREIGN KEY (`school_year_id`) REFERENCES `school_years` (`school_year_id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`);
CREATE TABLE IF NOT EXISTS teacher_primary_subjects (
    teacher_user_id INT UNSIGNED NOT NULL PRIMARY KEY,
    subject_id INT UNSIGNED NOT NULL,
    CONSTRAINT fk_teacher_primary_user FOREIGN KEY (teacher_user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_teacher_primary_subject FOREIGN KEY (subject_id) REFERENCES subjects(subject_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS teacher_assignment_subjects (
    assignment_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (assignment_id, subject_id),
    CONSTRAINT fk_assignment_subject_assignment FOREIGN KEY (assignment_id) REFERENCES teacher_section_assignments(assignment_id) ON DELETE CASCADE,
    CONSTRAINT fk_assignment_subject_catalog FOREIGN KEY (subject_id) REFERENCES subjects(subject_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS student_observed_values (
    student_id INT UNSIGNED NOT NULL,
    school_year_id INT UNSIGNED NOT NULL,
    indicator VARCHAR(32) NOT NULL,
    grading_period VARCHAR(32) NOT NULL,
    rating ENUM('AO', 'SO', 'RO', 'NO') NOT NULL,
    PRIMARY KEY (student_id, school_year_id, indicator, grading_period),
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (school_year_id) REFERENCES school_years(school_year_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS mapeh_component_grades (
    student_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    school_year_id INT UNSIGNED NOT NULL,
    grading_period VARCHAR(32) NOT NULL,
    component ENUM('music_arts', 'pe_health') NOT NULL,
    grade DECIMAL(5,2) NOT NULL,
    PRIMARY KEY (student_id, subject_id, school_year_id, grading_period, component),
    FOREIGN KEY (student_id) REFERENCES students(student_id) ON DELETE CASCADE,
    FOREIGN KEY (subject_id) REFERENCES subjects(subject_id) ON DELETE CASCADE,
    FOREIGN KEY (school_year_id) REFERENCES school_years(school_year_id) ON DELETE CASCADE
) ENGINE=InnoDB;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- --------------------------------------------------------
-- Consolidated portal migrations
-- The base dump already includes the Continuing Student type, temporary
-- password flag, teacher subject assignments, observed values and MAPEH grades.

-- add_announcement_reads.sql
CREATE TABLE IF NOT EXISTS announcement_reads (
    user_id INT UNSIGNED NOT NULL,
    announcement_id INT UNSIGNED NOT NULL,
    seen_publish_date DATETIME NOT NULL,
    PRIMARY KEY (user_id, announcement_id),
    FOREIGN KEY (user_id) REFERENCES users (user_id) ON DELETE CASCADE,
    FOREIGN KEY (announcement_id) REFERENCES announcements (announcement_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- add_attendance_updates.sql
ALTER TABLE attendance_records
    ADD COLUMN IF NOT EXISTS recorded_at DATETIME(6) DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS student_seen_at DATETIME(6) DEFAULT NULL;

-- add_application_followup.sql
ALTER TABLE enrollment_documents
    ADD COLUMN IF NOT EXISTS student_ready_for_review TINYINT(1) NOT NULL DEFAULT 0;

ALTER TABLE scholarship_applications
    ADD COLUMN IF NOT EXISTS student_message VARCHAR(500) DEFAULT NULL;

-- add_registered_enrollment_grades.sql
CREATE TABLE IF NOT EXISTS registered_enrollment_grades (
    student_id INT UNSIGNED NOT NULL,
    school_year_id INT UNSIGNED NOT NULL,
    grade_level_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (student_id, school_year_id),
    FOREIGN KEY (student_id) REFERENCES students (student_id) ON DELETE CASCADE,
    FOREIGN KEY (school_year_id) REFERENCES school_years (school_year_id) ON DELETE CASCADE,
    FOREIGN KEY (grade_level_id) REFERENCES grade_levels (grade_level_id)
) ENGINE=InnoDB;

-- add_student_dashboard_update_reads.sql
CREATE TABLE IF NOT EXISTS student_dashboard_update_reads (
    student_id INT UNSIGNED NOT NULL,
    update_slot VARCHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    seen_version CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    PRIMARY KEY (student_id, update_slot),
    FOREIGN KEY (student_id) REFERENCES students (student_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- add_dated_account_numbers.sql
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS account_number VARCHAR(18) NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_users_account_number (account_number);

CREATE TABLE IF NOT EXISTS account_number_sequences (
    issued_on DATE NOT NULL PRIMARY KEY,
    last_number INT UNSIGNED NOT NULL
) ENGINE=InnoDB;

-- add_junior_high_subjects.sql
ALTER TABLE subjects ADD COLUMN IF NOT EXISTS is_core TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE student_subject_enrollments ADD COLUMN IF NOT EXISTS auto_assigned TINYINT(1) NOT NULL DEFAULT 0;

INSERT INTO subjects (subject_code, subject_name, grade_level_id, is_core)
SELECT CONCAT(area.code, gl.grade_level), CONCAT(area.name, ' ', gl.grade_level), gl.grade_level_id, 1
FROM grade_levels gl
CROSS JOIN (
    SELECT 'FIL' AS code, 'Filipino' AS name
    UNION ALL SELECT 'ENG', 'English'
    UNION ALL SELECT 'MATH', 'Mathematics'
    UNION ALL SELECT 'SCI', 'Science'
    UNION ALL SELECT 'AP', 'Araling Panlipunan'
    UNION ALL SELECT 'ESP', 'Values Education'
    UNION ALL SELECT 'TLE', 'Technology and Livelihood Education'
    UNION ALL SELECT 'MAPEH', 'MAPEH'
) area
WHERE gl.grade_level BETWEEN 7 AND 10
ON DUPLICATE KEY UPDATE is_core = IF(subjects.grade_level_id = VALUES(grade_level_id), 1, subjects.is_core);

INSERT INTO student_subject_enrollments
    (student_id, subject_id, school_year_id, enrollment_status, auto_assigned)
SELECT DISTINCT roster.student_id, sub.subject_id, roster.school_year_id, 'Enrolled', 1
FROM (
    SELECT ea.student_id, ea.assigned_section_id AS section_id, ea.school_year_id
    FROM enrollment_applications ea
    WHERE ea.application_status = 'Approved' AND ea.assigned_section_id IS NOT NULL
    UNION
    SELECT st.student_id, sec.section_id, sec.school_year_id
    FROM students st
    JOIN sections sec ON sec.section_id = st.current_section_id
    WHERE NOT EXISTS (
        SELECT 1 FROM enrollment_applications ea
        WHERE ea.student_id = st.student_id AND ea.school_year_id = sec.school_year_id
          AND ea.application_status = 'Approved' AND ea.assigned_section_id IS NOT NULL
    )
) roster
JOIN sections sec ON sec.section_id = roster.section_id AND sec.school_year_id = roster.school_year_id
JOIN school_years sy ON sy.school_year_id = sec.school_year_id AND sy.status = 'Active'
JOIN subjects sub ON sub.grade_level_id = sec.grade_level_id AND sub.is_core = 1
ON DUPLICATE KEY UPDATE auto_assigned = student_subject_enrollments.auto_assigned;

-- add_student_record_workflows.sql
ALTER TABLE students ADD COLUMN IF NOT EXISTS archived_at DATETIME NULL;

CREATE TABLE IF NOT EXISTS student_profile_corrections (
    correction_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    request_text VARCHAR(1000) NOT NULL,
    requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME NULL,
    resolved_by INT UNSIGNED NULL,
    resolution_note VARCHAR(1000) NULL,
    INDEX idx_student_profile_corrections_history (student_id, resolved_at),
    FOREIGN KEY (student_id) REFERENCES students (student_id) ON DELETE CASCADE,
    FOREIGN KEY (resolved_by) REFERENCES users (user_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Account-number backfill and local demo data for a fresh import.
-- Demo accounts require a password change on first sign-in.
START TRANSACTION;

UPDATE users SET account_number = '20261117001' WHERE user_id = 1 AND account_number IS NULL;
UPDATE users SET account_number = '20261118001' WHERE user_id = 2 AND account_number IS NULL;
UPDATE users SET account_number = '20261118002' WHERE user_id = 3 AND account_number IS NULL;
UPDATE users SET account_number = '20261120001' WHERE user_id = 4 AND account_number IS NULL;
UPDATE users SET account_number = '20261122001' WHERE user_id = 5 AND account_number IS NULL;
UPDATE users SET account_number = '20261122002' WHERE user_id = 6 AND account_number IS NULL;
UPDATE users SET account_number = '20261122003' WHERE user_id = 7 AND account_number IS NULL;

UPDATE staff_profiles sp
JOIN users u ON u.user_id = sp.user_id
SET sp.employee_id = u.account_number
WHERE sp.employee_id <> u.account_number;

INSERT INTO `account_number_sequences` (`issued_on`, `last_number`) VALUES
('2026-11-17', 1),
('2026-11-18', 2),
('2026-11-20', 1),
('2026-11-22', 3),
('2026-12-10', 9);

INSERT INTO `users` (`user_id`, `role_id`, `username`, `email`, `password_hash`, `must_change_password`, `account_status`, `created_at`, `updated_at`, `account_number`) VALUES
(8, 6, 'demo_approved_scholar', 'demo_approved_scholar@example.test', '$2y$10$4ffvFNJRj4GbzgRWvwhAFOTXeT4G5wGvkLFdBT/o484K4j2KdAtxq', 1, 'Active', '2026-12-10 08:07:47', NULL, '20261210001'),
(9, 6, 'demo_enrolled', 'demo_enrolled@example.test', '$2y$10$/3VkVP.HMXEP8m6ZqSRHI.qQTbWmF4qJYoRzxG3pC5zDhL2GXjtoy', 1, 'Active', '2026-12-10 08:07:47', NULL, '20261210002'),
(10, 6, 'demo_pending', 'demo_pending@example.test', '$2y$10$DchNSWPavVSHC8snIAGEJuOcul8jK7MDTau9fKKNdLaEN3JrtmimG', 1, 'Active', '2026-12-10 08:07:47', NULL, '20261210003'),
(11, 6, 'demo_incomplete', 'demo_incomplete@example.test', '$2y$10$uuFn/3XHjiLn.YYcFG7ELe/o1gaycoxEacTbg0JyPYMAsYNDQ23FG', 1, 'Active', '2026-12-10 08:07:47', NULL, '20261210004'),
(12, 6, 'demo_no_application', 'demo_no_application@example.test', '$2y$10$fsopXt5l8KbdeebkeUAVVuzRLDjXca5FVGrVmDFBrs/wXyuTplxBS', 1, 'Active', '2026-12-10 08:07:47', NULL, '20261210005'),
(13, 6, 'demo_sports', 'demo_sports@example.test', '$2y$10$k9c5/jDN7l/5c.zYC1x16eps9bZYVvbMIgxYnMGV7U9CNIslNkgda', 1, 'Active', '2026-12-10 08:07:47', NULL, '20261210006'),
(14, 6, 'demo_foreign_language', 'demo_foreign_language@example.test', '$2y$10$9VkIFP1GeZneAdqLybHOl.3PEVOaF4Jh2cWk3Pulr1TPqPTRVvDVq', 1, 'Active', '2026-12-10 08:07:47', NULL, '20261210007'),
(15, 6, 'demo_journalism', 'demo_journalism@example.test', '$2y$10$72aeigvltTEBBuSiMDakge1Hih1GlZ8Br8l7NXNfBlIVICDWzbYjC', 1, 'Active', '2026-12-10 08:07:47', NULL, '20261210008'),
(16, 3, 'ramos_e', 'elena.ramos@demo.example.test', '$2y$10$jZLPjSOS4OTBsirVKtXVZOPgQaJyyoN/nL9L5Nr2mB14/BcmN9nzm', 1, 'Active', '2026-12-10 08:07:47', NULL, '20261210009');

INSERT INTO `students` (`student_id`, `user_id`, `lrn`, `first_name`, `middle_name`, `last_name`, `birth_date`, `birthplace`, `sex`, `civil_status`, `nationality`, `religion`, `indigenous_people_status`, `indigenous_people_group`, `is_pwd`, `disability_details`, `contact_number`, `current_address`, `permanent_address`, `current_grade_level_id`, `current_section_id`, `readmission_status`, `created_at`, `updated_at`, `archived_at`) VALUES
(4, 8, '990000000001', 'Juan', NULL, 'Luna', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 11, 'Eligible', '2026-12-10 08:07:47', NULL, NULL),
(5, 9, '990000000002', 'Ana', NULL, 'Reyes', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 11, 'Eligible', '2026-12-10 08:07:47', NULL, NULL),
(6, 10, '990000000003', 'Miguel', NULL, 'Santos', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Eligible', '2026-12-10 08:07:47', NULL, NULL),
(7, 11, '990000000004', 'Sofia', NULL, 'Cruz', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Eligible', '2026-12-10 08:07:47', NULL, NULL),
(8, 12, '990000000005', 'Gabriel', NULL, 'Ramos', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Eligible', '2026-12-10 08:07:47', NULL, NULL),
(9, 13, '990000000006', 'Elena', NULL, 'Garcia', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 2, 8, 'Eligible', '2026-12-10 08:07:47', NULL, NULL),
(10, 14, '990000000007', 'Marco', NULL, 'Rivera', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 3, 1, 'Eligible', '2026-12-10 08:07:47', NULL, NULL),
(11, 15, '990000000008', 'Isabel', NULL, 'Flores', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 4, 2, 'Eligible', '2026-12-10 08:07:47', NULL, NULL);

INSERT INTO `enrollment_applications` (`application_id`, `student_id`, `school_year_id`, `lrn`, `enrollment_type`, `requested_grade_level_id`, `assigned_section_id`, `application_status`, `remarks`, `submitted_at`, `updated_at`, `reviewed_by`, `reviewed_at`) VALUES
(3, 4, 1, '990000000001', 'Incoming Grade 7', 1, 11, 'Approved', NULL, '2026-12-10 08:07:47', NULL, NULL, '2026-12-10 16:07:47'),
(4, 5, 1, '990000000002', 'Incoming Grade 7', 1, 11, 'Approved', NULL, '2026-12-10 08:07:47', NULL, NULL, '2026-12-10 16:07:47'),
(5, 6, 1, '990000000003', 'Incoming Grade 7', 1, NULL, 'Pending Review', NULL, '2026-12-10 08:07:47', NULL, NULL, NULL),
(6, 7, 1, '990000000004', 'Incoming Grade 7', 1, NULL, 'Incomplete Requirements', 'Demo: Please submit your School Form 9 (report card).', '2026-12-10 08:07:47', NULL, NULL, '2026-12-10 16:07:47'),
(7, 9, 1, '990000000006', 'Transferee', 2, 8, 'Approved', NULL, '2026-12-10 08:07:47', NULL, NULL, '2026-12-10 16:07:47'),
(8, 10, 1, '990000000007', 'Transferee', 3, 1, 'Approved', NULL, '2026-12-10 08:07:47', NULL, NULL, '2026-12-10 16:07:47'),
(9, 11, 1, '990000000008', 'Transferee', 4, 2, 'Approved', NULL, '2026-12-10 08:07:47', NULL, NULL, '2026-12-10 16:07:47');

INSERT INTO `enrollment_documents` (`document_id`, `application_id`, `document_type`, `file_path`, `verification_status`, `remarks`, `uploaded_at`, `student_ready_for_review`) VALUES
(4, 3, 'PSA Birth Certificate', NULL, 'Accepted', NULL, NULL, 0),
(5, 3, 'Old School Card (before moving up)', NULL, 'Accepted', NULL, NULL, 0),
(6, 4, 'PSA Birth Certificate', NULL, 'Accepted', NULL, NULL, 0),
(7, 4, 'Old School Card (before moving up)', NULL, 'Accepted', NULL, NULL, 0),
(8, 5, 'PSA Birth Certificate', NULL, 'Not Submitted', NULL, NULL, 0),
(9, 5, 'Old School Card (before moving up)', NULL, 'Not Submitted', NULL, NULL, 0),
(10, 6, 'PSA Birth Certificate', NULL, 'Accepted', NULL, NULL, 0),
(11, 6, 'Old School Card (before moving up)', NULL, 'Not Submitted', 'Demo: Report card still required.', NULL, 0),
(12, 7, 'PSA Birth Certificate', NULL, 'Accepted', NULL, NULL, 0),
(13, 7, 'Old School Card (before moving up)', NULL, 'Accepted', NULL, NULL, 0),
(14, 8, 'PSA Birth Certificate', NULL, 'Accepted', NULL, NULL, 0),
(15, 8, 'Old School Card (before moving up)', NULL, 'Accepted', NULL, NULL, 0),
(16, 9, 'PSA Birth Certificate', NULL, 'Accepted', NULL, NULL, 0),
(17, 9, 'Old School Card (before moving up)', NULL, 'Accepted', NULL, NULL, 0);

INSERT INTO `scholarship_applications` (`scholarship_application_id`, `student_id`, `program_id`, `school_year_id`, `application_status`, `remarks`, `application_date`, `screening_date`, `screening_time`, `screening_venue`, `screening_attendance`, `reviewed_by`, `reviewed_at`, `student_message`) VALUES
(4, 4, 2, 1, 'Approved', 'Demo: Application approved after screening.', '2026-12-10 08:07:47', '2026-12-10', '09:00:00', 'Main Building', 'Present', NULL, '2026-12-10 16:07:47', NULL),
(5, 5, 4, 1, 'Pending Review', NULL, '2026-12-10 08:07:47', NULL, NULL, NULL, 'Pending', NULL, NULL, NULL),
(6, 6, 3, 1, 'For Screening', NULL, '2026-12-10 08:07:47', DATE_ADD(DATE(UTC_TIMESTAMP() + INTERVAL 8 HOUR), INTERVAL 7 DAY), '09:00:00', 'Main Building', 'Pending', NULL, '2026-12-10 16:07:47', NULL),
(7, 9, 1, 1, 'Approved', 'Demo: Application approved after screening.', '2026-12-10 08:07:47', '2026-12-10', '09:00:00', 'Main Building', 'Present', NULL, '2026-12-10 16:07:47', NULL),
(8, 10, 4, 1, 'Approved', 'Demo: Application approved after screening.', '2026-12-10 08:07:47', '2026-12-10', '09:00:00', 'Main Building', 'Present', NULL, '2026-12-10 16:07:47', NULL),
(9, 11, 3, 1, 'Approved', 'Demo: Application approved after screening.', '2026-12-10 08:07:47', '2026-12-10', '09:00:00', 'Main Building', 'Present', NULL, '2026-12-10 16:07:47', NULL);

INSERT INTO `staff_profiles` (`staff_profile_id`, `user_id`, `employee_id`, `first_name`, `middle_name`, `last_name`, `birth_date`, `contact_number`, `address`, `position_title`, `department`, `employment_type`, `hire_date`, `employment_status`, `created_at`, `updated_at`) VALUES
(2, 16, '20261210009', 'Elena', NULL, 'Ramos', NULL, NULL, NULL, 'Teacher', NULL, NULL, NULL, 'Active', '2026-12-10 08:07:47', '2026-12-10 08:07:47');

INSERT INTO `teacher_section_assignments` (`assignment_id`, `teacher_user_id`, `section_id`, `school_year_id`, `assigned_by`, `assigned_at`) VALUES
(3, 16, 8, 1, NULL, '2026-12-10 08:07:47'),
(4, 16, 11, 1, NULL, '2026-12-10 08:07:47');

INSERT INTO `student_subject_enrollments` (`subject_enrollment_id`, `student_id`, `subject_id`, `school_year_id`, `enrollment_status`, `assigned_by`, `assigned_at`, `auto_assigned`) VALUES
(10, 4, 10, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(11, 4, 13, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(12, 4, 16, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(13, 4, 19, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(14, 4, 22, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(15, 4, 25, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(16, 4, 28, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(17, 4, 31, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(25, 5, 10, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(26, 5, 13, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(27, 5, 16, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(28, 5, 19, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(29, 5, 22, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(30, 5, 25, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(31, 5, 28, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(32, 5, 31, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(40, 9, 11, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(41, 9, 14, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(42, 9, 17, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(43, 9, 20, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(44, 9, 23, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(45, 9, 26, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(46, 9, 29, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(47, 9, 32, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(55, 10, 1, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(56, 10, 2, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(57, 10, 3, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(58, 10, 4, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(59, 10, 5, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(60, 10, 6, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(61, 10, 7, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(62, 10, 8, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(70, 11, 9, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(71, 11, 12, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(72, 11, 15, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(73, 11, 18, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(74, 11, 21, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(75, 11, 24, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(76, 11, 27, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1),
(77, 11, 30, 1, 'Enrolled', NULL, '2026-12-10 08:07:47', 1);

INSERT INTO `academic_records` (`record_id`, `student_id`, `subject_id`, `school_year_id`, `grading_period`, `grade`, `remarks`, `recorded_by`, `recorded_at`) VALUES
(40, 4, 22, 1, 'Term 1', '92.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(41, 4, 22, 1, 'Term 2', '93.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(42, 4, 13, 1, 'Term 1', '91.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(43, 4, 13, 1, 'Term 2', '93.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(44, 4, 25, 1, 'Term 1', '94.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(45, 4, 25, 1, 'Term 2', '95.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(46, 4, 10, 1, 'Term 1', '90.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(47, 4, 10, 1, 'Term 2', '92.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(48, 4, 31, 1, 'Term 1', '92.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(49, 4, 31, 1, 'Term 2', '96.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(50, 4, 16, 1, 'Term 1', '87.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(51, 4, 16, 1, 'Term 2', '89.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(52, 4, 19, 1, 'Term 1', '90.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(53, 4, 19, 1, 'Term 2', '91.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(54, 4, 28, 1, 'Term 1', '93.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47'),
(55, 4, 28, 1, 'Term 2', '94.00', 'Demo data for Juan Luna', NULL, '2026-12-10 08:07:47');

INSERT INTO `mapeh_component_grades` (`student_id`, `subject_id`, `school_year_id`, `grading_period`, `component`, `grade`) VALUES
(4, 31, 1, 'Term 1', 'music_arts', '91.00'),
(4, 31, 1, 'Term 1', 'pe_health', '92.00');

INSERT INTO `attendance_records` (`attendance_id`, `student_id`, `subject_id`, `attendance_date`, `attendance_status`, `remarks`, `recorded_by`, `recorded_at`, `student_seen_at`) VALUES
(9, 4, 22, '2026-12-06', 'Present', NULL, 16, NULL, NULL),
(10, 5, 22, '2026-12-06', 'Present', NULL, 16, NULL, NULL);

COMMIT;
