-- MySQL dump 10.13  Distrib 8.0.42, for Linux (x86_64)
--
-- Host: localhost    Database: university_events
-- ------------------------------------------------------
-- Server version	8.0.42

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `category_id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Workshop',NULL),(2,'Events',NULL),(3,'Guest Lectures',NULL);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_categories`
--

DROP TABLE IF EXISTS `event_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_categories` (
  `event_id` int NOT NULL,
  `category_id` int NOT NULL,
  PRIMARY KEY (`event_id`,`category_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `event_categories_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  CONSTRAINT `event_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_categories`
--

LOCK TABLES `event_categories` WRITE;
/*!40000 ALTER TABLE `event_categories` DISABLE KEYS */;
INSERT INTO `event_categories` VALUES (42,1),(45,1),(46,1),(47,1),(41,3),(43,3),(44,3);
/*!40000 ALTER TABLE `event_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `event_registrations`
--

DROP TABLE IF EXISTS `event_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `event_registrations` (
  `registration_id` int NOT NULL AUTO_INCREMENT,
  `event_id` int NOT NULL,
  `user_id` int NOT NULL,
  `registration_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `attendance_status` enum('registered','attended','absent') DEFAULT 'registered',
  PRIMARY KEY (`registration_id`),
  UNIQUE KEY `event_id` (`event_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `event_registrations_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  CONSTRAINT `event_registrations_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `event_registrations`
--

LOCK TABLES `event_registrations` WRITE;
/*!40000 ALTER TABLE `event_registrations` DISABLE KEYS */;
INSERT INTO `event_registrations` VALUES (19,42,30,'2025-05-16 16:42:21','registered'),(20,42,26,'2025-05-16 16:49:41','registered'),(21,41,26,'2025-05-16 16:49:45','registered'),(22,42,31,'2025-05-17 21:30:17','registered'),(23,41,31,'2025-05-17 21:30:21','registered'),(24,46,31,'2025-05-17 22:44:02','registered'),(25,42,32,'2025-05-18 09:51:35','registered'),(26,41,32,'2025-05-18 09:51:40','registered'),(27,46,32,'2025-05-18 09:51:45','registered'),(28,44,32,'2025-05-18 09:51:48','registered'),(29,47,31,'2025-05-18 11:28:52','registered'),(31,41,33,'2025-05-19 09:13:14','registered'),(32,46,33,'2025-05-19 09:13:19','registered'),(33,44,34,'2025-05-19 09:52:16','registered'),(34,41,34,'2025-05-19 09:52:21','registered'),(35,46,34,'2025-05-19 09:52:23','registered');
/*!40000 ALTER TABLE `event_registrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `events` (
  `event_id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(100) NOT NULL,
  `description` text,
  `location` varchar(100) NOT NULL,
  `event_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `max_participants` int DEFAULT NULL,
  `registration_deadline` datetime DEFAULT NULL,
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`event_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `events_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES (41,'Cybersecurity Talk','A talk on the basics of cybersecurity.','ADBU Conference','2025-05-30','12:00:00','13:00:00',20,'2025-05-29 00:00:00',24,'2025-05-16 14:42:15','2025-05-16 16:16:54'),(42,'AI Workshop','Workshop on AI tools.','ADBU AI and ML lab','2025-05-20','12:00:00','16:00:00',25,'2025-05-19 00:00:00',24,'2025-05-16 14:51:13','2025-05-16 16:16:38'),(43,'Alumni Talk','An Alumni talk on real life experiences.','ADBU Conference','2025-05-22','10:00:00','11:00:00',50,'2025-05-17 00:00:00',24,'2025-05-16 15:17:25','2025-05-16 16:08:11'),(44,'Alumni Talk','Alumni Talk','ADBU Conference','2025-06-06','10:00:00','11:00:00',40,'2025-05-30 00:00:00',24,'2025-05-16 15:20:39','2025-05-16 16:17:12'),(45,'Career Counselling','Career Counselling','ADBU Atrium','2025-05-20','09:00:00','10:00:00',10,'2025-05-17 00:00:00',24,'2025-05-16 15:31:21','2025-05-16 15:31:21'),(46,'Drone workshop','Learn to build drone for beginners','ADBU','2025-05-30','10:00:00','12:00:00',40,'2025-05-25 00:00:00',24,'2025-05-16 16:38:30','2025-05-16 16:38:30'),(47,'AI &amp; ML Workshop','Beginner workshop on AI &amp; ML.','ADBU AI &amp; ML lab','2025-05-20','09:00:00','12:00:00',20,'2025-05-19 00:00:00',24,'2025-05-18 11:27:18','2025-05-18 11:27:18');
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `notification_id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `event_id` int DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`notification_id`),
  KEY `user_id` (`user_id`),
  KEY `event_id` (`event_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (19,26,42,'You have successfully registered for the event: AI Workshop',1,'2025-05-16 16:19:20'),(20,26,42,'You have successfully registered for the event: AI Workshop',1,'2025-05-16 16:19:28'),(21,26,45,'You have successfully registered for the event: Career Counselling',1,'2025-05-16 16:19:35'),(22,26,43,'You have successfully registered for the event: Alumni Talk',1,'2025-05-16 16:20:06'),(23,30,41,'You have successfully registered for the event: Cybersecurity Talk',1,'2025-05-16 16:31:17'),(24,30,42,'You have successfully registered for the event: AI Workshop',1,'2025-05-16 16:31:33'),(25,26,NULL,'Hello your workshop will be postpone',1,'2025-05-16 16:40:19'),(26,27,NULL,'Hello your workshop will be postpone',1,'2025-05-16 16:40:19'),(27,30,NULL,'Hello your workshop will be postpone',1,'2025-05-16 16:40:19'),(28,30,NULL,'This is your personal message',1,'2025-05-16 16:41:40'),(29,30,42,'You have successfully registered for the event: AI Workshop',1,'2025-05-16 16:42:21'),(30,26,42,'You have successfully registered for the event: AI Workshop',1,'2025-05-16 16:49:41'),(31,26,41,'You have successfully registered for the event: Cybersecurity Talk',1,'2025-05-16 16:49:45'),(32,31,42,'You have successfully registered for the event: AI Workshop',1,'2025-05-17 21:30:17'),(33,31,41,'You have successfully registered for the event: Cybersecurity Talk',1,'2025-05-17 21:30:21'),(34,31,46,'You have successfully registered for the event: Drone workshop',1,'2025-05-17 22:44:02'),(35,32,42,'You have successfully registered for the event: AI Workshop',1,'2025-05-18 09:51:35'),(36,32,41,'You have successfully registered for the event: Cybersecurity Talk',1,'2025-05-18 09:51:40'),(37,32,46,'You have successfully registered for the event: Drone workshop',1,'2025-05-18 09:51:45'),(38,32,44,'You have successfully registered for the event: Alumni Talk',1,'2025-05-18 09:51:48'),(39,26,NULL,'Everyone must be present for tomorrow&#039;s assembly.',1,'2025-05-18 09:56:11'),(40,27,NULL,'Everyone must be present for tomorrow&#039;s assembly.',0,'2025-05-18 09:56:11'),(41,30,NULL,'Everyone must be present for tomorrow&#039;s assembly.',0,'2025-05-18 09:56:11'),(42,31,NULL,'Everyone must be present for tomorrow&#039;s assembly.',1,'2025-05-18 09:56:11'),(43,32,NULL,'Everyone must be present for tomorrow&#039;s assembly.',1,'2025-05-18 09:56:11'),(44,32,NULL,'You are resticated.',1,'2025-05-18 09:58:18'),(45,31,47,'You have successfully registered for the event: AI &amp; ML Workshop',1,'2025-05-18 11:28:52'),(46,33,41,'You have successfully registered for the event: Cybersecurity Talk',1,'2025-05-19 09:12:42'),(47,33,41,'You have successfully registered for the event: Cybersecurity Talk',1,'2025-05-19 09:13:14'),(48,33,46,'You have successfully registered for the event: Drone workshop',1,'2025-05-19 09:13:19'),(49,34,44,'You have successfully registered for the event: Alumni Talk',1,'2025-05-19 09:52:16'),(50,34,41,'You have successfully registered for the event: Cybersecurity Talk',1,'2025-05-19 09:52:21'),(51,34,46,'You have successfully registered for the event: Drone workshop',1,'2025-05-19 09:52:23');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `user_id` int NOT NULL AUTO_INCREMENT,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','student') NOT NULL DEFAULT 'student',
  `department` varchar(100) DEFAULT NULL,
  `student_id` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (24,'$2y$10$P4tJ/xChsmXk0fapdTddtucFfF/TkmoYQBvKaDtA0SwUPrxrIhhvK','michael@email.com','Michael','admin',NULL,NULL,'2025-05-16 13:58:30'),(26,'$2y$10$ShYcAsFE5jh5xn9TV7HpLuCEULve1qiVL5VthMW7xPGzkFsuldtFy','mike@email.com','Mike','student','','DC2002','2025-05-16 14:15:51'),(27,'$2y$10$tZtAnJHidgVXnnT41Ayl4OZizKMX73/5knPv//cRb3QzjPirrGj8W','donkupar@email.com','Donkupar','student','','DC2001','2025-05-16 14:19:16'),(28,'$2y$10$6bsI2mfLVoj2E/s7oQScuuHPxC/3MG3to9QHF.03oTNFrLrzvIuva','donkupar_admin@email.com','Donkupar','admin','','DC2000','2025-05-16 14:32:16'),(30,'$2y$10$3DToThwVMhfT1/qbfM2MpOkXR/2RJk827nkW7IHR2iI81xq9qDAuG','test@gmail.com','Test','student','Master of Computer Application','DC2024MCA0015','2025-05-16 16:30:38'),(31,'$2y$10$FsXskza/5muzM.VK6Kqa6eCKt6xGCSKTLnYFy49fdnXIxLYnR/TX.','mike@x.com','Mike','student','','DC2003','2025-05-17 21:29:20'),(32,'$2y$10$36a24U5lT/wq8uHsQSmhKuViVbmD1xAdp5fmYkUC4tGI7PO/7HiQm','khraw@x.com','Khraw','student','','DC2000','2025-05-18 09:50:50'),(33,'$2y$10$ka4faIbfJuvh1pJ/0M255.wescI1FE9Ppksu2hr/BsZqbDrW7alFq','nathan@email.com','Nathan','student','MCA','DC2024MCA0023','2025-05-19 09:12:18'),(34,'$2y$10$qoPV45nOj4cZ15I0X2t46O555hevJ6Y5EUOjBSj..dqPbrcdE.8ie','daman@email.com','Daman','student','MCA','DC2024MCA0012','2025-05-19 09:51:27');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-05-22 17:00:38
