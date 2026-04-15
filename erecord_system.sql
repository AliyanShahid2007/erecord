-- ============================================================
-- E Record System - Complete Database Schema
-- ============================================================
-- Database: erecord_system
-- Version: 1.0
-- Description: Full schema + demo data for E Record System
-- ============================================================

CREATE DATABASE IF NOT EXISTS `erecord_system` 
  CHARACTER SET utf8mb4 
  COLLATE utf8mb4_unicode_ci;

USE `erecord_system`;

-- MariaDB dump 10.19  Distrib 10.11.14-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: erecord_system
-- ------------------------------------------------------
-- Server version	10.11.14-MariaDB-0+deb12u2

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_role` varchar(30) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `module` varchar(50) DEFAULT NULL,
  `record_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_coaching` (`coaching_id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES
(1,1,1,'coaching_admin','Added student','Added: Muhammad Irfan (ADM: ADM-2026-0007)','students',7,'10.64.184.82','2026-04-06 17:45:37'),
(2,1,1,'coaching_admin','Marked attendance','Marked 7 students for 2026-04-06','attendance',NULL,'10.64.184.82','2026-04-06 17:46:17'),
(3,1,1,'coaching_admin','Marked attendance','Marked 7 students for 2026-04-06','attendance',NULL,'10.64.184.82','2026-04-06 17:46:27'),
(4,1,2,'teacher','Marked attendance','Marked 1 students for 2026-04-06','attendance',NULL,'10.64.184.82','2026-04-06 18:09:48'),
(5,1,2,'teacher','Marked attendance','Marked 2 students for 2026-04-06','attendance',NULL,'10.64.184.82','2026-04-06 18:09:58'),
(6,NULL,1,'super_admin','Updated coaching','Updated: Excel Academy','coachings',1,'10.64.82.222','2026-04-07 16:07:09'),
(7,1,1,'coaching_admin','Created course','Created course: New Test Course','courses',NULL,'127.0.0.1','2026-04-08 09:19:13'),
(8,1,1,'coaching_admin','Added teacher','Added: New Teacher','teachers',4,'127.0.0.1','2026-04-08 09:19:57'),
(9,1,1,'coaching_admin','Added student','Added: Test Student (ADM: ADM-2026-0008)','students',8,'127.0.0.1','2026-04-08 09:20:23'),
(10,1,1,'coaching_admin','Created course','Created course: CRUD Test Course','courses',NULL,'127.0.0.1','2026-04-08 09:22:53'),
(11,1,1,'coaching_admin','Updated course','Updated course: Updated Course','courses',1,'127.0.0.1','2026-04-08 09:22:53'),
(12,1,1,'coaching_admin','Added teacher','Added: CRUD Test Teacher','teachers',5,'127.0.0.1','2026-04-08 09:22:53'),
(13,1,1,'coaching_admin','Added student','Added: CRUD Test Student (ADM: ADM-2026-0009)','students',9,'127.0.0.1','2026-04-08 09:22:53'),
(14,1,1,'coaching_admin','Updated student','Updated: Muhammad Irfan','students',7,'10.64.43.96','2026-04-08 09:24:31'),
(15,1,1,'coaching_admin','Created course','Created course: Software Engineering','courses',NULL,'10.64.43.96','2026-04-08 09:25:06'),
(16,1,1,'coaching_admin','Marked attendance','Marked 9 students for 2026-04-08','attendance',NULL,'10.64.43.96','2026-04-08 09:25:51'),
(17,1,1,'coaching_admin','Created assignment','Assignment: Learn  Question 4 & 5','assignments',NULL,'10.64.43.96','2026-04-08 09:27:39'),
(18,1,9,'teacher','Marked attendance','Marked 2 students for 2026-04-08','attendance',NULL,'10.64.43.96','2026-04-08 09:31:45'),
(19,NULL,1,'super_admin','Created coaching center','Created: ND Grammer School','coachings',2,'10.64.43.96','2026-04-08 09:35:29'),
(20,1,1,'coaching_admin','Created exam','Created: Basic Computer','exams',NULL,'10.64.221.44','2026-04-09 12:00:24'),
(21,1,1,'coaching_admin','Sent notification','Sent: fee','notifications',NULL,'10.64.221.44','2026-04-09 12:00:51'),
(22,1,1,'coaching_admin','Created subject','Created: Mathematics','subjects',NULL,'127.0.0.1','2026-04-09 12:09:30'),
(23,1,1,'coaching_admin','Added timetable','Added class schedule','timetable',NULL,'127.0.0.1','2026-04-09 12:09:55'),
(24,1,1,'coaching_admin','Marked attendance','Marked 9 students for 2026-04-09','attendance',NULL,'10.64.132.198','2026-04-09 14:20:27'),
(25,1,2,'teacher','Marked attendance','Marked 1 students for 2026-04-09','attendance',NULL,'10.64.245.104','2026-04-09 18:07:45'),
(26,1,2,'teacher','Marked attendance','Marked 4 students for 2026-04-09','attendance',NULL,'10.64.245.104','2026-04-09 18:07:59'),
(27,1,1,'coaching_admin','Added timetable','Added class schedule','timetable',NULL,'127.0.0.1','2026-04-10 13:46:55'),
(28,1,1,'coaching_admin','Created subject','Created: Physics','subjects',NULL,'127.0.0.1','2026-04-10 13:46:55'),
(29,1,1,'coaching_admin','Uploaded material','Uploaded: Test PDF Material','materials',NULL,'127.0.0.1','2026-04-10 13:47:02'),
(30,1,1,'coaching_admin','Added parent','Added parent: Test Parent','parents',NULL,'127.0.0.1','2026-04-10 13:47:02');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `assignment_submissions`
--

DROP TABLE IF EXISTS `assignment_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `assignment_submissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `marks_obtained` int(11) DEFAULT NULL,
  `submission_date` datetime DEFAULT current_timestamp(),
  `obtained_marks` decimal(5,2) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `graded_at` datetime DEFAULT NULL,
  `graded_by` int(11) DEFAULT NULL,
  `status` enum('submitted','reviewed','graded') DEFAULT 'submitted',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_coaching` (`coaching_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `assignment_submissions`
--

LOCK TABLES `assignment_submissions` WRITE;
/*!40000 ALTER TABLE `assignment_submissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `assignment_submissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `assignments`
--

DROP TABLE IF EXISTS `assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `assignments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `total_marks` int(11) DEFAULT 100,
  `max_marks` int(11) DEFAULT 100,
  `status` enum('active','closed') DEFAULT 'active',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_coaching` (`coaching_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `assignments`
--

LOCK TABLES `assignments` WRITE;
/*!40000 ALTER TABLE `assignments` DISABLE KEYS */;
INSERT INTO `assignments` VALUES
(1,1,3,1,'Learn  Question 4 & 5','',NULL,'2026-03-27',100,100,'active',1,'2026-04-08 09:27:39','2026-04-08 09:27:39');
/*!40000 ALTER TABLE `assignments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendance`
--

DROP TABLE IF EXISTS `attendance`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendance` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `date` date NOT NULL,
  `status` enum('present','absent','late','leave') DEFAULT 'present',
  `marked_by` int(11) DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_attendance` (`coaching_id`,`student_id`,`date`,`course_id`),
  KEY `idx_coaching` (`coaching_id`),
  KEY `idx_student` (`student_id`),
  KEY `idx_date` (`date`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance`
--

LOCK TABLES `attendance` WRITE;
/*!40000 ALTER TABLE `attendance` DISABLE KEYS */;
INSERT INTO `attendance` VALUES
(1,1,1,1,'2026-04-05','present',2,NULL,'2026-04-06 15:34:28'),
(2,1,2,2,'2026-04-05','present',2,NULL,'2026-04-06 15:34:28'),
(3,1,3,1,'2026-04-05','absent',2,NULL,'2026-04-06 15:34:28'),
(4,1,4,3,'2026-04-05','late',2,NULL,'2026-04-06 15:34:28'),
(5,1,5,4,'2026-04-05','present',2,NULL,'2026-04-06 15:34:28'),
(6,1,1,1,'2026-04-04','present',2,NULL,'2026-04-06 15:34:28'),
(7,1,2,2,'2026-04-04','absent',2,NULL,'2026-04-06 15:34:28'),
(8,1,3,1,'2026-04-04','present',2,NULL,'2026-04-06 15:34:28'),
(9,1,4,3,'2026-04-04','present',2,NULL,'2026-04-06 15:34:28'),
(10,1,5,4,'2026-04-04','present',2,NULL,'2026-04-06 15:34:28'),
(11,1,1,NULL,'2026-04-06','present',2,'','2026-04-06 17:46:17'),
(12,1,5,NULL,'2026-04-06','present',1,'','2026-04-06 17:46:17'),
(13,1,2,NULL,'2026-04-06','present',1,'','2026-04-06 17:46:17'),
(14,1,7,NULL,'2026-04-06','absent',1,'','2026-04-06 17:46:17'),
(15,1,6,NULL,'2026-04-06','present',1,'','2026-04-06 17:46:17'),
(16,1,3,NULL,'2026-04-06','present',2,'','2026-04-06 17:46:17'),
(17,1,4,NULL,'2026-04-06','present',2,'','2026-04-06 17:46:17'),
(18,1,1,NULL,'2026-04-08','present',1,'','2026-04-08 09:25:51'),
(19,1,5,NULL,'2026-04-08','present',9,'','2026-04-08 09:25:51'),
(20,1,9,NULL,'2026-04-08','present',1,'','2026-04-08 09:25:51'),
(21,1,2,NULL,'2026-04-08','present',1,'','2026-04-08 09:25:51'),
(22,1,7,NULL,'2026-04-08','present',9,'','2026-04-08 09:25:51'),
(23,1,6,NULL,'2026-04-08','present',1,'','2026-04-08 09:25:51'),
(24,1,8,NULL,'2026-04-08','present',1,'','2026-04-08 09:25:51'),
(25,1,3,NULL,'2026-04-08','present',1,'','2026-04-08 09:25:51'),
(26,1,4,NULL,'2026-04-08','present',1,'','2026-04-08 09:25:51'),
(27,1,1,NULL,'2026-04-09','present',2,'','2026-04-09 14:20:27'),
(28,1,5,NULL,'2026-04-09','present',1,'','2026-04-09 14:20:27'),
(29,1,9,NULL,'2026-04-09','present',2,'','2026-04-09 14:20:27'),
(30,1,2,NULL,'2026-04-09','present',1,'','2026-04-09 14:20:27'),
(31,1,7,NULL,'2026-04-09','present',1,'','2026-04-09 14:20:27'),
(32,1,6,NULL,'2026-04-09','present',1,'','2026-04-09 14:20:27'),
(33,1,8,NULL,'2026-04-09','present',2,'','2026-04-09 14:20:27'),
(34,1,3,NULL,'2026-04-09','present',2,'','2026-04-09 14:20:27'),
(35,1,4,NULL,'2026-04-09','present',2,'','2026-04-09 14:20:27');
/*!40000 ALTER TABLE `attendance` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `coachings`
--

DROP TABLE IF EXISTS `coachings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `coachings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  `subscription_plan` enum('basic','standard','premium') DEFAULT 'standard',
  `subscription_expires` date DEFAULT NULL,
  `total_students_limit` int(11) DEFAULT 500,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `coachings`
--

LOCK TABLES `coachings` WRITE;
/*!40000 ALTER TABLE `coachings` DISABLE KEYS */;
INSERT INTO `coachings` VALUES
(1,'Excel Academy','admin@excelacademy.com','03009876543','123 Main Street, Block A','Lahore',NULL,'active','premium','2026-12-31',500,1,'2026-04-06 15:07:06','2026-04-06 15:07:06'),
(2,'ND Grammer School','nd@erecord.om','03202002','Orangi TOwn','Karachi',NULL,'active','premium','2027-04-08',1500,1,'2026-04-08 09:35:29','2026-04-08 09:35:29');
/*!40000 ALTER TABLE `coachings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `courses`
--

DROP TABLE IF EXISTS `courses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `courses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `duration` varchar(50) DEFAULT NULL,
  `fee` decimal(10,2) DEFAULT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `max_students` int(11) DEFAULT 30,
  PRIMARY KEY (`id`),
  KEY `idx_coaching` (`coaching_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `courses`
--

LOCK TABLES `courses` WRITE;
/*!40000 ALTER TABLE `courses` DISABLE KEYS */;
INSERT INTO `courses` VALUES
(1,1,'Updated Course','MAT-SCI','Updated','2 Years',4000.00,NULL,'active','2026-04-06 15:34:28','2026-04-08 09:22:53',25),
(2,1,'FSc Pre-Medical','FSC-MED','FSc Pre-Medical preparation course','2 years',3000.00,NULL,'active','2026-04-06 15:34:28','2026-04-06 15:34:28',30),
(3,1,'FSc Pre-Engineering','FSC-ENG','FSc Pre-Engineering course','2 years',3000.00,NULL,'active','2026-04-06 15:34:28','2026-04-06 15:34:28',30),
(4,1,'Entry Test Preparation','ENTRY-TEST','MDCAT/ECAT preparation','1 year',4000.00,NULL,'active','2026-04-06 15:34:28','2026-04-06 15:34:28',30),
(5,1,'New Test Course',NULL,'Test Description','6 Months',5000.00,NULL,'active','2026-04-08 09:19:13','2026-04-08 09:19:13',25),
(6,1,'CRUD Test Course',NULL,'Test','1 Year',3000.00,NULL,'active','2026-04-08 09:22:53','2026-04-08 09:22:53',20),
(7,1,'Software Engineering',NULL,'','3 years',8000.00,NULL,'active','2026-04-08 09:25:06','2026-04-08 09:25:06',30);
/*!40000 ALTER TABLE `courses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `exams`
--

DROP TABLE IF EXISTS `exams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `exams` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `exam_type` enum('class_test','monthly','midterm','final','mock') DEFAULT 'monthly',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `total_marks` int(11) DEFAULT 100,
  `pass_marks` int(11) DEFAULT 40,
  `status` enum('scheduled','ongoing','completed','cancelled') DEFAULT 'scheduled',
  `instructions` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_coaching` (`coaching_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `exams`
--

LOCK TABLES `exams` WRITE;
/*!40000 ALTER TABLE `exams` DISABLE KEYS */;
INSERT INTO `exams` VALUES
(1,1,'Monthly Test - March 2025',1,'monthly','2025-03-15','2025-03-15',100,40,'completed',NULL,2,'2026-04-06 15:34:28','2026-04-06 15:34:28'),
(2,1,'Midterm Exam 2025',NULL,'midterm','2025-02-10','2025-02-15',100,40,'completed',NULL,2,'2026-04-06 15:34:28','2026-04-06 15:34:28'),
(3,1,'Class Test - April',1,'class_test','2025-04-10','2025-04-10',50,20,'scheduled',NULL,2,'2026-04-06 15:34:28','2026-04-06 15:34:28'),
(4,1,'Basic Computer',7,'final','2026-11-30','2026-12-31',100,40,'scheduled','',1,'2026-04-09 12:00:24','2026-04-09 12:00:24');
/*!40000 ALTER TABLE `exams` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fees`
--

DROP TABLE IF EXISTS `fees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `fee_type` varchar(50) DEFAULT 'monthly',
  `month` varchar(20) DEFAULT NULL,
  `year` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `discount` decimal(10,2) DEFAULT 0.00,
  `paid_amount` decimal(10,2) DEFAULT 0.00,
  `status` enum('pending','partial','paid','overdue') DEFAULT 'pending',
  `due_date` date DEFAULT NULL,
  `paid_date` date DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `receipt_no` varchar(50) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `collected_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `payment_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_coaching` (`coaching_id`),
  KEY `idx_student` (`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fees`
--

LOCK TABLES `fees` WRITE;
/*!40000 ALTER TABLE `fees` DISABLE KEYS */;
INSERT INTO `fees` VALUES
(1,1,1,1,'monthly','March',2025,2500.00,0.00,2500.00,'paid','2025-03-28',NULL,NULL,'RCP-0001',NULL,NULL,'2026-04-06 15:34:28','2026-04-06 15:34:28',NULL,NULL),
(2,1,2,2,'monthly','March',2025,3000.00,0.00,3000.00,'paid','2025-03-28',NULL,NULL,'RCP-0002',NULL,NULL,'2026-04-06 15:34:28','2026-04-06 15:34:28',NULL,NULL),
(3,1,3,1,'monthly','March',2025,2500.00,0.00,0.00,'pending','2025-03-28',NULL,NULL,'RCP-0003',NULL,NULL,'2026-04-06 15:34:28','2026-04-06 15:34:28',NULL,NULL),
(4,1,4,3,'monthly','March',2025,3000.00,0.00,1500.00,'partial','2025-03-28',NULL,NULL,'RCP-0004',NULL,NULL,'2026-04-06 15:34:28','2026-04-06 15:34:28',NULL,NULL),
(5,1,5,4,'monthly','March',2025,4000.00,0.00,0.00,'overdue','2025-03-10',NULL,NULL,'RCP-0005',NULL,NULL,'2026-04-06 15:34:28','2026-04-06 15:34:28',NULL,NULL),
(6,1,6,2,'monthly','March',2025,3000.00,0.00,3000.00,'paid','2025-03-28',NULL,NULL,'RCP-0006',NULL,NULL,'2026-04-06 15:34:28','2026-04-06 15:34:28',NULL,NULL),
(7,1,1,1,'monthly','April',2025,2500.00,0.00,0.00,'pending','2025-04-28',NULL,NULL,'RCP-0007',NULL,NULL,'2026-04-06 15:34:28','2026-04-06 15:34:28',NULL,NULL),
(8,1,7,4,'monthly','April',2026,4000.00,0.00,4000.00,'paid','2026-04-28','2026-04-06','cash',NULL,NULL,1,'2026-04-06 17:45:37','2026-04-06 17:49:48',NULL,NULL),
(9,1,1,1,'monthly','April',2026,2500.00,0.00,2500.00,'paid','2026-04-28','2026-04-06','cash','RCP-69D3F2A9',NULL,1,'2026-04-06 17:51:37','2026-04-06 17:55:35',NULL,NULL),
(10,1,2,2,'monthly','April',2026,3000.00,0.00,3000.00,'paid','2026-04-28','2026-04-06','cash','RCP-69D3F2A9',NULL,1,'2026-04-06 17:51:37','2026-04-06 17:55:39',NULL,NULL),
(11,1,3,1,'monthly','April',2026,2500.00,0.00,2500.00,'paid','2026-04-28','2026-04-06','cash','RCP-69D3F2A9',NULL,1,'2026-04-06 17:51:37','2026-04-06 17:55:42',NULL,NULL),
(12,1,4,3,'monthly','April',2026,3000.00,0.00,3000.00,'paid','2026-04-28','2026-04-06','cash','RCP-69D3F2A9',NULL,1,'2026-04-06 17:51:37','2026-04-06 17:55:52',NULL,NULL),
(13,1,5,4,'monthly','April',2026,4000.00,0.00,4000.00,'paid','2026-04-28','2026-04-06','cash','RCP-69D3F2A9',NULL,1,'2026-04-06 17:51:37','2026-04-06 17:55:57',NULL,NULL),
(14,1,6,2,'monthly','April',2026,3000.00,0.00,3000.00,'paid','2026-04-28','2026-04-08','cash','RCP-69D3F2A9',NULL,1,'2026-04-06 17:51:37','2026-04-08 09:25:31',NULL,NULL),
(15,1,8,1,'monthly','April',2026,2500.00,0.00,2500.00,'paid','2026-04-28','2026-04-08','cash',NULL,NULL,1,'2026-04-08 09:20:23','2026-04-08 09:25:25',NULL,NULL),
(16,1,9,1,'monthly','April',2026,4000.00,0.00,4000.00,'paid','2026-04-28','2026-04-08','cash',NULL,NULL,1,'2026-04-08 09:22:53','2026-04-08 09:25:21',NULL,NULL);
/*!40000 ALTER TABLE `fees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) DEFAULT 'general',
  `target_audience` varchar(50) DEFAULT 'all',
  `target_role` enum('all','teacher','student','parent','coaching_admin') DEFAULT 'all',
  `target_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `is_read` tinyint(4) DEFAULT 0,
  `sent_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_coaching` (`coaching_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES
(1,1,'April Fee Due','April monthly fees are now due. Please pay before 28th April 2025.','general','all','student',NULL,NULL,0,2,'2026-04-06 15:34:28'),
(2,1,'Midterm Results Released','Midterm 2025 results are now available. Check your results portal.','general','all','student',NULL,NULL,0,2,'2026-04-06 15:34:28'),
(3,1,'Class Suspension Notice','Classes on 15th April are suspended due to school event.','general','all','all',NULL,NULL,0,2,'2026-04-06 15:34:28'),
(4,1,'fee','pay your feee','exam','all_students','all',NULL,1,0,NULL,'2026-04-09 12:00:51');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `parents`
--

DROP TABLE IF EXISTS `parents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `parents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `cnic` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `occupation` varchar(100) DEFAULT NULL,
  `relation` enum('father','mother','guardian') DEFAULT 'father',
  `photo` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `coaching_id` (`coaching_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `parents`
--

LOCK TABLES `parents` WRITE;
/*!40000 ALTER TABLE `parents` DISABLE KEYS */;
INSERT INTO `parents` VALUES
(1,1,12,'Ali Hassan Father','parent@excelacademy.com','03001234567',NULL,NULL,NULL,'father',NULL,'active','2026-04-10 13:40:15'),
(2,1,14,'Test Parent','testparent@test.com','0300-1234567','','','','father',NULL,'active','2026-04-10 13:47:02');
/*!40000 ALTER TABLE `parents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `results`
--

DROP TABLE IF EXISTS `results`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `results` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `obtained_marks` decimal(5,2) DEFAULT NULL,
  `total_marks` int(11) DEFAULT 100,
  `percentage` decimal(5,2) DEFAULT NULL,
  `grade` varchar(5) DEFAULT NULL,
  `status` enum('pass','fail') DEFAULT 'fail',
  `remarks` text DEFAULT NULL,
  `entered_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `marks_obtained` decimal(10,2) DEFAULT 0.00,
  `is_pass` tinyint(4) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_coaching` (`coaching_id`),
  KEY `idx_exam` (`exam_id`),
  KEY `idx_student` (`student_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `results`
--

LOCK TABLES `results` WRITE;
/*!40000 ALTER TABLE `results` DISABLE KEYS */;
INSERT INTO `results` VALUES
(1,1,1,1,NULL,85.00,100,85.00,'A','pass',NULL,1,'2026-04-06 15:34:28','2026-04-08 09:26:48',0.00,0),
(2,1,1,3,NULL,45.00,100,45.00,'F','pass',NULL,1,'2026-04-06 15:34:28','2026-04-08 09:26:48',0.00,0),
(3,1,2,1,NULL,78.00,100,78.00,'B','pass',NULL,2,'2026-04-06 15:34:28','2026-04-06 15:34:28',0.00,0),
(4,1,2,2,NULL,92.00,100,92.00,'A+','pass',NULL,2,'2026-04-06 15:34:28','2026-04-06 15:34:28',0.00,0),
(5,1,2,4,NULL,55.00,100,55.00,'C','pass',NULL,2,'2026-04-06 15:34:28','2026-04-06 15:34:28',0.00,0),
(6,1,2,5,NULL,38.00,100,38.00,'F','fail',NULL,2,'2026-04-06 15:34:28','2026-04-06 15:34:28',0.00,0),
(7,1,1,9,NULL,75.00,100,75.00,'B','pass',NULL,1,'2026-04-08 09:26:48','2026-04-08 09:26:48',0.00,0),
(8,1,1,8,NULL,50.00,100,50.00,'D','pass',NULL,1,'2026-04-08 09:26:48','2026-04-08 09:26:48',0.00,0);
/*!40000 ALTER TABLE `results` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_parents`
--

DROP TABLE IF EXISTS `student_parents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `student_parents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `coaching_id` int(11) NOT NULL,
  `relation` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  KEY `parent_id` (`parent_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_parents`
--

LOCK TABLES `student_parents` WRITE;
/*!40000 ALTER TABLE `student_parents` DISABLE KEYS */;
INSERT INTO `student_parents` VALUES
(1,4,1,1,'father');
/*!40000 ALTER TABLE `student_parents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `students`
--

DROP TABLE IF EXISTS `students`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `admission_no` varchar(50) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `father_name` varchar(100) DEFAULT NULL,
  `mother_name` varchar(100) DEFAULT NULL,
  `cnic` varchar(20) DEFAULT NULL,
  `dob` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `parent_phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `class_name` varchar(50) DEFAULT NULL,
  `section` varchar(20) DEFAULT NULL,
  `admission_date` date DEFAULT NULL,
  `status` enum('active','inactive','graduated','dropped') DEFAULT 'active',
  `emergency_contact` varchar(20) DEFAULT NULL,
  `blood_group` varchar(5) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `parent_id` int(11) DEFAULT NULL,
  `parent_name` varchar(100) DEFAULT NULL,
  `parent_email` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_coaching` (`coaching_id`),
  KEY `idx_course` (`course_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `students`
--

LOCK TABLES `students` WRITE;
/*!40000 ALTER TABLE `students` DISABLE KEYS */;
INSERT INTO `students` VALUES
(1,1,4,'ADM-2024-0001','Ali Hassan','Hasan Ali',NULL,'35202-1234567-1',NULL,'male','03001111111','03001111112','ali@student.com',NULL,'Lahore',NULL,1,'Matric','A','2024-01-15','active',NULL,'B+','2026-04-06 15:34:28','2026-04-10 13:40:15',NULL,NULL,'parent@excelacademy.com'),
(2,1,5,'ADM-2024-0002','Fatima Malik','Tariq Malik',NULL,'35202-2345678-2',NULL,'female','03001222222','03001222223','fatima@student.com',NULL,'Lahore',NULL,2,'FSc','B','2024-02-01','active',NULL,'A+','2026-04-06 15:34:28','2026-04-06 15:34:28',NULL,NULL,NULL),
(3,1,NULL,'ADM-2024-0003','Usman Ahmed','Riaz Ahmed',NULL,'35202-3456789-3',NULL,'male','03001333333','03001333334','usman@student.com',NULL,'Lahore',NULL,1,'Matric','A','2024-01-20','active',NULL,'O+','2026-04-06 15:34:28','2026-04-06 15:34:28',NULL,NULL,NULL),
(4,1,NULL,'ADM-2024-0004','Zainab Nawaz','Nawaz Iqbal',NULL,'35202-4567890-4',NULL,'female','03001444444','03001444445','zainab@student.com',NULL,'Lahore',NULL,3,'FSc','A','2024-03-10','active',NULL,'AB+','2026-04-06 15:34:28','2026-04-10 13:43:12',NULL,NULL,'parent@excelacademy.com'),
(5,1,NULL,'ADM-2024-0005','Bilal Khan','Asif Khan',NULL,'35202-5678901-5',NULL,'male','03001555555','03001555556','bilal@student.com',NULL,'Lahore',NULL,4,'FSc','C','2024-01-05','active',NULL,'B-','2026-04-06 15:34:28','2026-04-06 15:34:28',NULL,NULL,NULL),
(6,1,NULL,'ADM-2024-0006','Sara Hussain','Anwar Hussain',NULL,'35202-6789012-6',NULL,'female','03001666666','03001666667','sara@student.com',NULL,'Lahore',NULL,2,'FSc','B','2024-02-15','active',NULL,'O-','2026-04-06 15:34:28','2026-04-06 15:34:28',NULL,NULL,NULL),
(7,1,6,'ADM-2026-0007','Muhammad Irfan','Niaz Ahme',NULL,'4240192569','2010-12-31','male','03211104095','031392280','irfan@excel.com','Orangi Town','Karachi',NULL,4,'9','B','2025-04-06','active','','A-','2026-04-06 17:45:37','2026-04-08 09:24:31',NULL,NULL,NULL),
(8,1,8,'ADM-2026-0008','Test Student','Test Father',NULL,'','2005-01-01','male','03009998887','','teststudent@test.com','','',NULL,1,'','','2026-04-01','active','','','2026-04-08 09:20:23','2026-04-08 09:20:23',NULL,NULL,NULL),
(9,1,10,'ADM-2026-0009','CRUD Test Student','Test Father',NULL,'','2005-01-01','male','03003334444','','crudstudent@test.com','','',NULL,1,'','','2026-04-01','active','','','2026-04-08 09:22:53','2026-04-08 09:22:53',NULL,NULL,NULL);
/*!40000 ALTER TABLE `students` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `study_materials`
--

DROP TABLE IF EXISTS `study_materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `study_materials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `material_type` varchar(50) DEFAULT 'document',
  `file_size` int(11) DEFAULT NULL,
  `downloads` int(11) DEFAULT 0,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_coaching` (`coaching_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `study_materials`
--

LOCK TABLES `study_materials` WRITE;
/*!40000 ALTER TABLE `study_materials` DISABLE KEYS */;
INSERT INTO `study_materials` VALUES
(1,1,1,NULL,NULL,NULL,'Test Material','Test','materials/69d798a1992c2_1775736993.pdf','pdf','document',13,0,'active','2026-04-09 12:16:33'),
(2,1,1,NULL,NULL,1,'Test PDF Material','Test upload',NULL,NULL,'document',0,0,'active','2026-04-10 13:47:02');
/*!40000 ALTER TABLE `study_materials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subjects`
--

DROP TABLE IF EXISTS `subjects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `subjects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `total_marks` int(11) DEFAULT 100,
  `pass_marks` int(11) DEFAULT 40,
  `teacher_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  PRIMARY KEY (`id`),
  KEY `idx_coaching` (`coaching_id`),
  KEY `idx_course` (`course_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subjects`
--

LOCK TABLES `subjects` WRITE;
/*!40000 ALTER TABLE `subjects` DISABLE KEYS */;
INSERT INTO `subjects` VALUES
(1,1,1,'Mathematics','MATH101',100,40,1,'2026-04-09 12:09:30','Basic Math','active'),
(2,1,1,'Physics','PHY101',100,40,NULL,'2026-04-10 13:46:55','Physics Subject','active');
/*!40000 ALTER TABLE `subjects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `super_admins`
--

DROP TABLE IF EXISTS `super_admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `super_admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `super_admins`
--

LOCK TABLES `super_admins` WRITE;
/*!40000 ALTER TABLE `super_admins` DISABLE KEYS */;
INSERT INTO `super_admins` VALUES
(1,'Super Admin','superadmin@erecord.com','$2y$10$27ztTxHj67GWQJIeRUASnOu7zjgYZLsNBuGelWSri1E949dAaGQtW','03001234567',NULL,'2026-04-06 15:07:06','2026-04-10 13:43:05');
/*!40000 ALTER TABLE `super_admins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teacher_courses`
--

DROP TABLE IF EXISTS `teacher_courses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `teacher_courses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_teacher_course` (`teacher_id`,`course_id`,`coaching_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teacher_courses`
--

LOCK TABLES `teacher_courses` WRITE;
/*!40000 ALTER TABLE `teacher_courses` DISABLE KEYS */;
INSERT INTO `teacher_courses` VALUES
(1,1,1,1,'2026-04-06 15:34:28'),
(2,1,1,3,'2026-04-06 15:34:28'),
(3,1,2,2,'2026-04-06 15:34:28'),
(4,1,3,1,'2026-04-06 15:34:28'),
(5,1,3,4,'2026-04-06 15:34:28');
/*!40000 ALTER TABLE `teacher_courses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teachers`
--

DROP TABLE IF EXISTS `teachers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `teachers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `employee_id` varchar(50) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `cnic` varchar(20) DEFAULT NULL,
  `qualification` varchar(100) DEFAULT NULL,
  `specialization` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `join_date` date DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_coaching` (`coaching_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teachers`
--

LOCK TABLES `teachers` WRITE;
/*!40000 ALTER TABLE `teachers` DISABLE KEYS */;
INSERT INTO `teachers` VALUES
(1,1,NULL,2,'EMP-2024-001','Dr. Muhammad Hassan','hassan@excelacademy.com','03011234567',NULL,'PhD Physics','Physics & Math',NULL,NULL,'2023-01-15',35000.00,'active','2026-04-06 15:34:28','2026-04-06 15:34:28'),
(3,1,NULL,NULL,'EMP-2024-003','Sir Imran Butt','imran@excelacademy.com','03021234567',NULL,'MSc Mathematics','Mathematics',NULL,NULL,'2023-06-15',28000.00,'active','2026-04-06 15:34:28','2026-04-06 15:34:28');
/*!40000 ALTER TABLE `teachers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `timetable`
--

DROP TABLE IF EXISTS `timetable`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `timetable` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `room_no` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `room` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_coaching` (`coaching_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `timetable`
--

LOCK TABLES `timetable` WRITE;
/*!40000 ALTER TABLE `timetable` DISABLE KEYS */;
INSERT INTO `timetable` VALUES
(1,1,1,NULL,1,'Monday','08:00:00','09:30:00','R-101','active','2026-04-06 15:34:28','R-101'),
(2,1,2,NULL,2,'Monday','09:45:00','11:15:00','R-102','active','2026-04-06 15:34:28','R-102'),
(3,1,3,NULL,1,'Tuesday','08:00:00','09:30:00','R-101','active','2026-04-06 15:34:28','R-101'),
(4,1,4,NULL,3,'Wednesday','10:00:00','11:30:00','R-103','active','2026-04-06 15:34:28','R-103'),
(5,1,1,NULL,3,'Thursday','08:00:00','09:30:00','R-101','active','2026-04-06 15:34:28','R-101'),
(6,1,2,NULL,2,'Saturday','09:00:00','10:30:00','R-102','active','2026-04-06 15:34:28','R-102'),
(7,1,1,1,2,'Wednesday','10:00:00','11:00:00','Room B','active','2026-04-09 12:09:55','Room B'),
(8,1,1,1,NULL,'Monday','09:00:00','10:00:00',NULL,'active','2026-04-10 13:46:55','Room 201');
/*!40000 ALTER TABLE `timetable` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `coaching_id` int(11) NOT NULL,
  `role` enum('coaching_admin','teacher','student','parent') NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_email_coaching` (`email`,`coaching_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,1,'coaching_admin','Ahmad Ali','admin@excelacademy.com','$2y$10$27ztTxHj67GWQJIeRUASnOu7zjgYZLsNBuGelWSri1E949dAaGQtW','03009876543',NULL,'active','2026-04-10 13:46:41','2026-04-06 15:07:06','2026-04-10 13:46:41'),
(2,1,'teacher','Dr. Muhammad Hassan','hassan@excelacademy.com','$2y$10$27ztTxHj67GWQJIeRUASnOu7zjgYZLsNBuGelWSri1E949dAaGQtW','03011234567',NULL,'active','2026-04-10 13:46:55','2026-04-06 15:34:28','2026-04-10 13:46:55'),
(3,1,'teacher','Prof. Ayesha Khan','ayesha@excelacademy.com','$2y$10$27ztTxHj67GWQJIeRUASnOu7zjgYZLsNBuGelWSri1E949dAaGQtW','03019876543',NULL,'active',NULL,'2026-04-06 15:34:28','2026-04-10 13:32:13'),
(4,1,'student','Ali Hassan','ali@student.com','$2y$10$27ztTxHj67GWQJIeRUASnOu7zjgYZLsNBuGelWSri1E949dAaGQtW','03001111111',NULL,'active','2026-04-10 13:46:55','2026-04-06 15:34:28','2026-04-10 13:46:55'),
(5,1,'student','Fatima Malik','fatima@student.com','$2y$10$27ztTxHj67GWQJIeRUASnOu7zjgYZLsNBuGelWSri1E949dAaGQtW','03001222222',NULL,'active',NULL,'2026-04-06 15:34:28','2026-04-10 13:32:13'),
(6,1,'student','Muhammad Irfan','irfan@excel.com','$2y$10$27ztTxHj67GWQJIeRUASnOu7zjgYZLsNBuGelWSri1E949dAaGQtW','03211104095',NULL,'active','2026-04-09 14:27:05','2026-04-06 17:45:37','2026-04-10 13:32:13'),
(7,1,'teacher','New Teacher','newteacher@test.com','$2y$10$27ztTxHj67GWQJIeRUASnOu7zjgYZLsNBuGelWSri1E949dAaGQtW','03001234567',NULL,'active',NULL,'2026-04-08 09:19:57','2026-04-10 13:32:13'),
(8,1,'student','Test Student','teststudent@test.com','$2y$10$27ztTxHj67GWQJIeRUASnOu7zjgYZLsNBuGelWSri1E949dAaGQtW','03009998887',NULL,'active',NULL,'2026-04-08 09:20:23','2026-04-10 13:32:13'),
(9,1,'teacher','CRUD Test Teacher','crudteacher@test.com','$2y$10$27ztTxHj67GWQJIeRUASnOu7zjgYZLsNBuGelWSri1E949dAaGQtW','03001112222',NULL,'active','2026-04-08 09:31:23','2026-04-08 09:22:53','2026-04-10 13:32:13'),
(10,1,'student','CRUD Test Student','crudstudent@test.com','$2y$10$27ztTxHj67GWQJIeRUASnOu7zjgYZLsNBuGelWSri1E949dAaGQtW','03003334444',NULL,'active','2026-04-09 12:06:36','2026-04-08 09:22:53','2026-04-10 13:32:13'),
(11,2,'coaching_admin','Babar','babar@nd.com','$2y$10$27ztTxHj67GWQJIeRUASnOu7zjgYZLsNBuGelWSri1E949dAaGQtW','03202021',NULL,'active','2026-04-08 09:35:56','2026-04-08 09:35:29','2026-04-10 13:32:13'),
(12,1,'parent','Ali Hassan Father','parent@excelacademy.com','$2y$10$27ztTxHj67GWQJIeRUASnOu7zjgYZLsNBuGelWSri1E949dAaGQtW','03001234567',NULL,'active','2026-04-10 13:46:55','2026-04-10 13:40:15','2026-04-10 13:46:55'),
(14,1,'parent','Test Parent','testparent@test.com','$2y$10$HSMpu6TkC54k4bAteU5VQOMYRqqKe7FcSh33vJmS.AN1oUWm3YI3u',NULL,NULL,'active',NULL,'2026-04-10 13:47:02','2026-04-10 13:47:02');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'erecord_system'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-04-10 13:47:20
