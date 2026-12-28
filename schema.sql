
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

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `alnasr_academy` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `alnasr_academy`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admins` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admins_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `courses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `duration` varchar(255) DEFAULT NULL,
  `schedule` varchar(255) DEFAULT NULL,
  `fee` decimal(12,2) DEFAULT NULL,
  `billing_basis` varchar(20) NOT NULL DEFAULT 'monthly',
  `fee_note` varchar(255) DEFAULT NULL,
  `admission_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `seats` int(10) unsigned DEFAULT NULL,
  `mode` varchar(20) NOT NULL DEFAULT 'physical',
  `start_date` date DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_hostel` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `courses_slug_unique` (`slug`),
  KEY `courses_is_active_index` (`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `courses` WRITE;
/*!40000 ALTER TABLE `courses` DISABLE KEYS */;
INSERT INTO `courses` VALUES (1,'Local English classes — daily session','daily-english','Local students can choose one daily English session in the morning or afternoon.',NULL,'Morning or afternoon',2000.00,'monthly',NULL,15000.00,NULL,'physical',NULL,NULL,1,0,'2026-12-09 06:08:44','2026-12-09 06:08:44'),(2,'Local English classes — full day','full-day-english','Full-day English classes for local students, from morning to night.',NULL,'Morning to night',3000.00,'monthly',NULL,15000.00,NULL,'physical',NULL,NULL,1,0,'2026-12-09 06:08:44','2026-12-09 06:08:44'),(3,'Hostel English study','hostel-english','Live and learn in a 24-hour English-speaking environment in Chakdara. Food, hostel rent and English tuition are billed separately.',NULL,'24-hour hostel study environment',5000.00,'monthly',NULL,15000.00,NULL,'physical',NULL,NULL,1,1,'2026-12-09 06:08:44','2026-12-09 06:08:44'),(4,'Online English — 2 months','online-english-2-months','Online English learning for students in different cities and countries who cannot physically attend the academy.','2 months',NULL,10000.00,'package',NULL,0.00,NULL,'online',NULL,NULL,1,0,'2026-12-09 06:08:44','2026-12-09 06:08:44'),(5,'Online English — 3 months','online-english-3-months','Online English learning for students in different cities and countries who cannot physically attend the academy.','3 months',NULL,15000.00,'package',NULL,0.00,NULL,'online',NULL,NULL,1,0,'2026-12-09 06:08:44','2026-12-09 06:08:44'),(6,'Online English — 6 months','online-english-6-months','Online English learning for students in different cities and countries who cannot physically attend the academy.','6 months',NULL,25000.00,'package',NULL,0.00,NULL,'online',NULL,NULL,1,0,'2026-12-09 06:08:44','2026-12-09 06:08:44'),(7,'Kids English program','kids-english','A one-year English course divided into four phases of three months each. The published first-phase fee is Rs. 10,000. Fees for phases 2, 3 and 4 will be announced.','1 year — four phases of 3 months',NULL,10000.00,'phase','First 3-month phase only. Later-phase fees are to be announced.',0.00,NULL,'physical',NULL,NULL,1,0,'2026-12-09 06:08:44','2026-12-09 06:08:44'),(8,'Female students’ English classes','female-english','Separate classes and proper learning arrangements for female students, with physical and online learning opportunities. Contact the academy for the applicable study option and fee.',NULL,NULL,NULL,'unannounced',NULL,0.00,NULL,'both',NULL,NULL,1,0,'2026-12-09 06:08:44','2026-12-09 06:08:44'),(9,'Content Creation, Video Shooting & Editing','content-creation-video-shooting-editing','Learn how to become a confident and skilled content creator. This one-month practical course is designed for beginners and aspiring social media creators who want to create engaging videos for platforms like Facebook, YouTube, Instagram and TikTok.\n\nWhat you will learn\n• Introduction to content creation\n• How to find creative video ideas\n• Scriptwriting and content planning\n• Mobile video shooting techniques\n• Camera angles, framing and lighting\n• How to record clear audio\n• Video editing using mobile applications\n• Adding captions, transitions and effects\n• Creating engaging reels and short videos\n• Social media content uploading and presentation\n• Building your personal brand as a content creator\n\nWho can join?\nBeginners interested in content creation, students and young entrepreneurs, social media enthusiasts, and anyone who wants to learn video shooting and editing.\n\nStart your journey as a content creator with practical skills and confidence!','1 month',NULL,10000.00,'package',NULL,0.00,NULL,'both',NULL,NULL,1,0,'2026-12-09 06:08:44','2026-12-09 06:08:44'),(10,'IELTS Preparation','ielts-preparation','Our 45-day IELTS preparation course is designed to help students develop the English language skills and exam techniques required for the IELTS test. The course focuses on all four modules, with guided practice, feedback and preparation strategies.\n\nListening\n• IELTS listening test format\n• Listening strategies and techniques\n• Practice with IELTS listening tests\n• Improving listening comprehension\n\nReading\n• Skimming and scanning techniques\n• Understanding different question types\n• Time management\n• Reading practice with IELTS materials\n\nWriting\n• Academic Task 1 and Task 2\n• General Training writing tasks\n• Essay structure and organization\n• Grammar, vocabulary and coherence\n• Writing practice and feedback\n\nSpeaking\n• IELTS Speaking Parts 1, 2 and 3\n• Fluency and pronunciation\n• Vocabulary development\n• Confidence-building activities\n• Mock speaking tests and feedback\n\nCourse highlights\nComplete IELTS module preparation, practical exercises and assignments, speaking practice sessions, writing guidance and feedback, mock tests and performance evaluation, exam strategies and time management.\n\nWho can join?\nStudents planning to study abroad, apply for international opportunities, or achieve their desired IELTS band score.\n\nStarting 1 January 2027, In Sha Allah.\nPrepare with confidence. Practice with dedication. Achieve your goals!','45 days',NULL,25000.00,'package',NULL,0.00,NULL,'both','2027-01-01',NULL,1,0,'2026-12-09 06:08:44','2026-12-09 06:08:44');
/*!40000 ALTER TABLE `courses` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `enrollments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(32) NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `course_id` bigint(20) unsigned NOT NULL,
  `mode` varchar(20) NOT NULL,
  `preferred_schedule` varchar(255) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `source` varchar(10) NOT NULL DEFAULT 'web',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `enrollments_reference_unique` (`reference`),
  KEY `enrollments_student_id_foreign` (`student_id`),
  KEY `enrollments_course_id_foreign` (`course_id`),
  KEY `enrollments_status_index` (`status`),
  CONSTRAINT `enrollments_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`),
  CONSTRAINT `enrollments_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `enrollments` WRITE;
/*!40000 ALTER TABLE `enrollments` DISABLE KEYS */;
/*!40000 ALTER TABLE `enrollments` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fees` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `enrollment_id` bigint(20) unsigned NOT NULL,
  `billing_period` varchar(40) NOT NULL,
  `course_name` varchar(255) NOT NULL,
  `tuition_amount` decimal(12,2) NOT NULL,
  `admission_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `food_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `rent_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fees_enrollment_id_billing_period_unique` (`enrollment_id`,`billing_period`),
  CONSTRAINT `fees_enrollment_id_foreign` FOREIGN KEY (`enrollment_id`) REFERENCES `enrollments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `fees` WRITE;
/*!40000 ALTER TABLE `fees` DISABLE KEYS */;
/*!40000 ALTER TABLE `fees` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hostel_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `course_id` bigint(20) unsigned NOT NULL,
  `food_fee` decimal(12,2) NOT NULL DEFAULT 15000.00,
  `rent_fee` decimal(12,2) NOT NULL DEFAULT 3000.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hostel_settings_course_id_unique` (`course_id`),
  CONSTRAINT `hostel_settings_course_id_foreign` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `hostel_settings` WRITE;
/*!40000 ALTER TABLE `hostel_settings` DISABLE KEYS */;
INSERT INTO `hostel_settings` VALUES (1,3,15000.00,3000.00,'2026-12-09 06:08:44','2026-12-09 06:08:44');
/*!40000 ALTER TABLE `hostel_settings` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2026_12_09_000001_create_alnasr_tables',1),(2,'2026_12_12_000001_reconcile_public_courses',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `fee_id` bigint(20) unsigned NOT NULL,
  `admin_id` bigint(20) unsigned DEFAULT NULL,
  `receipt_number` varchar(40) NOT NULL,
  `request_key` varchar(64) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_date` date NOT NULL,
  `method` varchar(30) NOT NULL DEFAULT 'cash',
  `receipt_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`receipt_snapshot`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_receipt_number_unique` (`receipt_number`),
  UNIQUE KEY `payments_request_key_unique` (`request_key`),
  KEY `payments_fee_id_foreign` (`fee_id`),
  KEY `payments_admin_id_foreign` (`admin_id`),
  CONSTRAINT `payments_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`),
  CONSTRAINT `payments_fee_id_foreign` FOREIGN KEY (`fee_id`) REFERENCES `fees` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `students` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `full_name` varchar(255) NOT NULL,
  `father_name` varchar(255) DEFAULT NULL,
  `gender` varchar(10) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `phone` varchar(30) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `students_phone_index` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `students` WRITE;
/*!40000 ALTER TABLE `students` DISABLE KEYS */;
/*!40000 ALTER TABLE `students` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

