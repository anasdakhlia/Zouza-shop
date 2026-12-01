-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: zouza_shop
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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
-- Table structure for table `boxes`
--

DROP TABLE IF EXISTS `boxes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `boxes` (
  `box_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(120) NOT NULL,
  `slug` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `capacite` int(10) unsigned NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`box_id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_boxes_actif` (`actif`),
  KEY `idx_boxes_capacite` (`capacite`),
  CONSTRAINT `chk_boxes_capacite_positive` CHECK (`capacite` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=77 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `boxes`
--

LOCK TABLES `boxes` WRITE;
/*!40000 ALTER TABLE `boxes` DISABLE KEYS */;
INSERT INTO `boxes` VALUES (2,'Coffret Dégustation 12 pièces','coffret-degustation-12-pieces','Coffret prestige de 12 piÞces au choix',12,NULL,1,'2026-11-07 17:06:51','2026-11-08 12:10:12'),(10,'Boîte Découverte 7 délices','boite-decouverte-7-delices','Nouvelle description mise à jour',7,'box_b3b54c8507d0ee77a44ea8dd076a3e52.png',1,'2026-11-07 17:36:50','2026-11-08 12:16:02'),(11,'Coffret Dégustation 12 pièces','coffret-degustation-12-pieces-3','Coffret prestige de 12 pièces au choix',12,NULL,1,'2026-11-07 17:36:50','2026-11-07 17:36:50'),(21,'Coffret Dégustation 12 pièces','coffret-degustation-12-pieces-4','Coffret prestige de 12 pièces au choix',12,NULL,1,'2026-11-07 17:55:50','2026-11-07 17:55:50'),(29,'Boîte Découverte 6 délices','boite-decouverte-6-delices-5','Nouvelle description mise à jour',6,NULL,1,'2026-11-07 18:39:23','2026-11-08 11:42:47'),(30,'Coffret Dégustation 12 pièces','coffret-degustation-12-pieces-5','Coffret prestige de 12 pièces au choix',12,NULL,1,'2026-11-07 18:39:23','2026-11-07 18:39:23'),(35,'Boîte Découverte 6 délices','boite-decouverte-6-delices','Nouvelle description mise à jour',14,NULL,1,'2026-11-07 19:09:18','2026-11-07 23:54:03'),(36,'Coffret Dégustation 12 pièces','coffret-degustation-12-pieces-6','Coffret prestige de 12 pièces au choix',12,NULL,1,'2026-11-07 19:09:18','2026-11-07 19:09:18'),(38,'boite magique','boite-magique','7ot li theb',88,NULL,1,'2026-11-07 23:36:35','2026-11-07 23:36:35'),(43,'Coffret Dégustation 12 pièces','coffret-degustation-12-pieces-7','Coffret prestige de 12 pièces au choix',12,NULL,1,'2026-11-07 23:36:47','2026-11-07 23:36:47'),(45,'Boîte Découverte 8 délices','boite-decouverte-8-delices','Nouvelle description mise à jour 1',8,NULL,1,'2026-11-08 00:04:38','2026-11-09 22:20:56'),(46,'Coffret Dégustation 13 pièces','coffret-degustation-13-pieces','Coffret prestige de 13pièces au choix',13,NULL,1,'2026-11-08 00:04:38','2026-11-09 19:18:18'),(62,'Coffret Festif 18 délices E2E','coffret-festif-18-delices-e2e-2','Superbe coffret créé pendant le test automatisé Étape 3',18,NULL,1,'2026-11-09 18:27:50','2026-11-09 18:27:50'),(65,'Coffret Festif 18 délices E2E','coffret-festif-18-delices-e2e-3','Superbe coffret créé pendant le test automatisé Étape 3',18,NULL,1,'2026-11-09 18:45:24','2026-11-09 18:45:24'),(72,'10','10','10',10,NULL,1,'2026-11-09 19:18:50','2026-11-09 19:18:50');
/*!40000 ALTER TABLE `boxes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `category_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_categories_nom` (`nom`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (4,'Patte Cacao','patte-cacao',NULL,'2026-11-01 20:11:11'),(5,'Fruits sec','fruits-sec',NULL,'2026-11-09 19:13:44'),(7,'Caramel','caramel',NULL,'2026-11-29 18:31:28'),(8,'Fruits','fruits',NULL,'2026-11-29 18:31:43'),(9,'Sallés','salles',NULL,'2026-11-29 19:11:17');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `flavors`
--

DROP TABLE IF EXISTS `flavors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `flavors` (
  `flavor_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `prix_unitaire` decimal(10,3) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `disponible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`flavor_id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_flavors_disponible` (`disponible`),
  CONSTRAINT `chk_flavors_prix_positive` CHECK (`prix_unitaire` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `flavors`
--

LOCK TABLES `flavors` WRITE;
/*!40000 ALTER TABLE `flavors` DISABLE KEYS */;
INSERT INTO `flavors` VALUES (1,'Zouza Chocolat Praliné','zouza-chocolat-praline','Coeur praliné noisette enrobé de chocolat noir',1.200,NULL,1,'2026-11-07 17:06:51','2026-11-08 11:42:47'),(2,'Zouza Citron Fondant','zouza-citron-fondant','Crème acidulée au citron de Tunisie',1.500,NULL,1,'2026-11-07 17:06:51','2026-11-07 17:06:51'),(3,'Zouza Pistache Pure','zouza-pistache-pure','Pistache pure concassée',2.000,NULL,1,'2026-11-07 17:06:51','2026-11-07 17:06:51'),(5,'Zouza Chocolat Praliné','zouza-chocolat-praline-2','Coeur praliné noisette enrobé de chocolat noir',1.200,NULL,1,'2026-11-07 17:23:12','2026-11-07 17:23:12'),(6,'Zouza Citron Fondant','zouza-citron-fondant-2','Crème acidulée au citron de Tunisie',1.500,NULL,1,'2026-11-07 17:23:12','2026-11-07 17:23:12'),(7,'Zouza Pistache Pure','zouza-pistache-pure-2','Pistache pure concassée',2.000,NULL,1,'2026-11-07 17:23:12','2026-11-07 17:23:12'),(10,'Zouza Chocolat Praliné','zouza-chocolat-praline-3','Coeur praliné noisette enrobé de chocolat noir',1.200,NULL,1,'2026-11-07 17:36:50','2026-11-07 17:36:50'),(11,'Zouza Citron Fondant','zouza-citron-fondant-3','Crème acidulée au citron de Tunisie',1.500,NULL,1,'2026-11-07 17:36:50','2026-11-07 17:36:50'),(12,'Zouza Pistache Pure','zouza-pistache-pure-3','Pistache pure concassée',2.000,NULL,1,'2026-11-07 17:36:50','2026-11-07 17:36:50'),(19,'Zouza Chocolat Praliné','zouza-chocolat-praline-4','Coeur praliné noisette enrobé de chocolat noir',1.200,NULL,1,'2026-11-07 17:55:50','2026-11-07 17:55:50'),(20,'Zouza Citron Fondant','zouza-citron-fondant-4','Crème acidulée au citron de Tunisie',1.500,NULL,1,'2026-11-07 17:55:50','2026-11-07 17:55:50'),(21,'Zouza Pistache Pure','zouza-pistache-pure-4','Pistache pure concassée',2.000,NULL,1,'2026-11-07 17:55:50','2026-11-07 17:55:50'),(25,'Zouza Chocolat Praliné','zouza-chocolat-praline-5','Coeur praliné noisette enrobé de chocolat noir',1.200,NULL,1,'2026-11-07 18:39:23','2026-11-07 18:39:23'),(26,'Zouza Citron Fondant','zouza-citron-fondant-5','Crème acidulée au citron de Tunisie',1.500,NULL,1,'2026-11-07 18:39:23','2026-11-07 18:39:23'),(27,'Zouza Pistache Pure','zouza-pistache-pure-5','Pistache pure concassée',2.000,NULL,1,'2026-11-07 18:39:23','2026-11-07 18:39:24'),(31,'Zouza Chocolat Praliné','zouza-chocolat-praline-6','Coeur praliné noisette enrobé de chocolat noir',1.200,NULL,1,'2026-11-07 19:09:18','2026-11-07 19:09:18'),(32,'Zouza Citron Fondant','zouza-citron-fondant-6','Crème acidulée au citron de Tunisie',1.500,NULL,1,'2026-11-07 19:09:18','2026-11-07 19:09:18'),(37,'Zouza Chocolat Praliné','zouza-chocolat-praline-7','Coeur praliné noisette enrobé de chocolat noir',1.200,NULL,1,'2026-11-07 23:36:47','2026-11-07 23:36:47'),(38,'Zouza Citron Fondant','zouza-citron-fondant-7','Crème acidulée au citron de Tunisie',1.500,NULL,1,'2026-11-07 23:36:47','2026-11-07 23:36:47'),(39,'Zouza Pistache Pure','zouza-pistache-pure-7','Pistache pure concassée',2.000,NULL,1,'2026-11-07 23:36:47','2026-11-07 23:36:47'),(41,'Zouza Chocolat Praliné','zouza-chocolat-praline-8','Coeur praliné noisette enrobé de chocolat noir',1.200,NULL,1,'2026-11-08 00:04:38','2026-11-08 00:04:38'),(42,'Zouza Citron Fondant','zouza-citron-fondant-8','Crème acidulée au citron de Tunisie',1.500,NULL,1,'2026-11-08 00:04:38','2026-11-08 00:04:38'),(43,'Zouza Pistache Pure','zouza-pistache-pure-8','Pistache pure concassée',2.000,NULL,1,'2026-11-08 00:04:38','2026-11-08 00:04:38');
/*!40000 ALTER TABLE `flavors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_box_flavors`
--

DROP TABLE IF EXISTS `order_box_flavors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_box_flavors` (
  `order_box_flavor_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_item_id` int(10) unsigned NOT NULL,
  `flavor_id` int(10) unsigned DEFAULT NULL,
  `product_id` int(10) unsigned DEFAULT NULL,
  `nom_saveur` varchar(100) NOT NULL,
  `quantite` int(10) unsigned NOT NULL,
  `prix_unitaire` decimal(10,3) NOT NULL,
  `sous_total` decimal(10,3) NOT NULL,
  PRIMARY KEY (`order_box_flavor_id`),
  KEY `fk_order_box_flavors_flavor` (`flavor_id`),
  KEY `idx_order_box_flavors_item_id` (`order_item_id`),
  KEY `idx_order_box_flavors_product_id` (`product_id`),
  CONSTRAINT `fk_order_box_flavors_flavor` FOREIGN KEY (`flavor_id`) REFERENCES `flavors` (`flavor_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_order_box_flavors_item` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`order_item_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_box_flavors_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_order_box_flavors_quantite` CHECK (`quantite` > 0),
  CONSTRAINT `chk_order_box_flavors_prix` CHECK (`prix_unitaire` >= 0),
  CONSTRAINT `chk_order_box_flavors_sous_total` CHECK (`sous_total` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_box_flavors`
--

LOCK TABLES `order_box_flavors` WRITE;
/*!40000 ALTER TABLE `order_box_flavors` DISABLE KEYS */;
INSERT INTO `order_box_flavors` VALUES (21,23,1,NULL,'Zouza Chocolat Praliné',2,1.200,2.400),(22,23,10,NULL,'Zouza Chocolat Praliné',1,1.200,1.200),(23,23,25,NULL,'Zouza Chocolat Praliné',1,1.200,1.200),(24,23,31,NULL,'Zouza Chocolat Praliné',2,1.200,2.400),(87,87,NULL,7,'Zouzza chocolat',6,1.200,7.200),(88,87,NULL,NULL,'zouza clasic',1,1.000,1.000),(97,100,NULL,NULL,'zouza clasic',7,1.000,7.000),(98,101,NULL,7,'Zouzza chocolat',6,1.200,7.200),(99,102,NULL,NULL,'zouza clasic',6,1.000,6.000);
/*!40000 ALTER TABLE `order_box_flavors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_items` (
  `order_item_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `item_type` enum('product','custom_box','predefined_box') NOT NULL DEFAULT 'product',
  `product_id` int(10) unsigned DEFAULT NULL,
  `box_id` int(10) unsigned DEFAULT NULL,
  `box_nom` varchar(120) DEFAULT NULL,
  `box_capacite` int(10) unsigned DEFAULT NULL,
  `predefined_box_id` int(10) unsigned DEFAULT NULL,
  `predefined_box_nom` varchar(150) DEFAULT NULL,
  `quantite` int(10) unsigned NOT NULL DEFAULT 1,
  `prix_unitaire` decimal(10,3) NOT NULL,
  `sous_total` decimal(10,3) NOT NULL,
  PRIMARY KEY (`order_item_id`),
  KEY `idx_order_items_order_id` (`order_id`),
  KEY `idx_order_items_product_id` (`product_id`),
  KEY `idx_order_items_box_id` (`box_id`),
  KEY `idx_order_items_predefined_box_id` (`predefined_box_id`),
  CONSTRAINT `fk_order_items_box` FOREIGN KEY (`box_id`) REFERENCES `boxes` (`box_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_predefined_box` FOREIGN KEY (`predefined_box_id`) REFERENCES `predefined_boxes` (`predefined_box_id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_order_items_quantite_positive` CHECK (`quantite` > 0),
  CONSTRAINT `chk_order_items_prix_positive` CHECK (`prix_unitaire` >= 0),
  CONSTRAINT `chk_order_items_sous_total_positive` CHECK (`sous_total` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_items`
--

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
INSERT INTO `order_items` VALUES (1,1,'product',1,NULL,NULL,NULL,NULL,NULL,1,18.500,18.500),(2,1,'product',3,NULL,NULL,NULL,NULL,NULL,1,23.500,23.500),(3,2,'product',7,NULL,NULL,NULL,NULL,NULL,1,1.200,1.200),(23,14,'custom_box',NULL,29,'Boîte Découverte 6 délices',6,NULL,NULL,1,7.200,7.200),(24,15,'product',7,NULL,NULL,NULL,NULL,NULL,1,1.200,1.200),(85,47,'product',22,NULL,NULL,NULL,NULL,NULL,2,1.500,3.000),(86,47,'product',5,NULL,NULL,NULL,NULL,NULL,1,48.000,48.000),(87,47,'custom_box',NULL,10,'Boîte Découverte 7 délices',7,NULL,NULL,1,8.200,8.200),(100,54,'custom_box',NULL,10,'Boîte Découverte 7 délices',7,NULL,NULL,1,7.000,7.000),(101,55,'custom_box',NULL,29,'Boîte Découverte 6 délices',6,NULL,NULL,1,7.200,7.200),(102,55,'custom_box',NULL,29,'Boîte Découverte 6 délices',6,NULL,NULL,1,6.000,6.000);
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `order_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(40) NOT NULL,
  `user_id` int(10) unsigned DEFAULT NULL,
  `nom_client` varchar(100) NOT NULL,
  `prenom_client` varchar(100) NOT NULL,
  `telephone` varchar(30) NOT NULL,
  `email` varchar(191) NOT NULL,
  `adresse` text DEFAULT NULL,
  `ville` varchar(100) DEFAULT NULL,
  `type_livraison` enum('livraison','a_emporter') NOT NULL DEFAULT 'livraison',
  `sous_total` decimal(10,3) NOT NULL DEFAULT 0.000 COMMENT 'Sous-total figé des articles hors frais (en DT)',
  `frais_service` decimal(10,3) NOT NULL DEFAULT 0.000 COMMENT 'Frais fixes d''utilisation du site figés (ex: 0.100 DT)',
  `frais_livraison` decimal(10,3) NOT NULL DEFAULT 0.000 COMMENT 'Frais fixes de livraison figés (ex: 7.000 DT)',
  `total` decimal(10,3) NOT NULL DEFAULT 0.000,
  `statut` enum('pending','confirmed','preparing','ready','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `date_commande` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `idx_orders_user_id` (`user_id`),
  KEY `idx_orders_statut` (`statut`),
  KEY `idx_orders_date_commande` (`date_commande`),
  CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_orders_total_positive` CHECK (`total` >= 0),
  CONSTRAINT `chk_orders_sous_total_positive` CHECK (`sous_total` >= 0),
  CONSTRAINT `chk_orders_frais_service_positive` CHECK (`frais_service` >= 0),
  CONSTRAINT `chk_orders_frais_livraison_positive` CHECK (`frais_livraison` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,'ZS-2026-00001',NULL,'Ben Ali','Sarra','+216 98 123 456','sarra.benali@example.com','Avenue Habib Bourguiba','Tunis','livraison',42.000,0.000,0.000,42.000,'cancelled','Merci de livrer apres 15h.','2026-11-01 19:58:16'),(2,'ZS-20261107-D1D6',1,'Admin','Zouza','+21628337563','admin@zouza.local','menzelbouzelfa','Tunis','livraison',1.200,0.000,0.000,1.200,'cancelled',NULL,'2026-11-07 17:10:07'),(14,'ZS-20261107-1775',1,'Admin','Zouza','+21628337563','admin@zouza.local','menzelbouzelfa','Tunis','livraison',7.200,0.000,0.000,7.200,'cancelled',NULL,'2026-11-07 23:50:12'),(15,'ZS-20261107-3BD7',1,'Admin','Zouza','+216 20 000 000','admin@zouza.local','sdfrgthyjukj','Tunis','livraison',1.200,0.000,0.000,1.200,'cancelled',NULL,'2026-11-07 23:51:33'),(47,'ZS-20261109-4E75',1,'Admin','Zouza','+216 20 000 000','admin@zouza.local',NULL,NULL,'a_emporter',59.200,0.000,0.000,59.200,'delivered',NULL,'2026-11-09 22:28:48'),(54,'ZS-20261113-1FB4',1,'dakhlia','rihab','+216 20 000 000','admin@zouza.local','menzel bouzelfa','Tunis','livraison',7.000,0.100,7.000,14.100,'cancelled','belehi moins sucré','2026-11-13 20:30:02'),(55,'ZS-20261114-6069',1,'Admin','saida','+21628337563','admin@zouza.local','menzelbouzelfa','Tunis','livraison',13.200,0.100,7.000,20.300,'cancelled',NULL,'2026-11-14 17:20:39');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `predefined_box_items`
--

DROP TABLE IF EXISTS `predefined_box_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `predefined_box_items` (
  `predefined_box_item_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `predefined_box_id` int(10) unsigned NOT NULL COMMENT 'Coffret prédéfini parent',
  `product_id` int(10) unsigned NOT NULL COMMENT 'Pièce de Zouza issue du catalogue unifié',
  `quantite` int(10) unsigned NOT NULL COMMENT 'Nombre de pièces de cette recette dans le coffret',
  PRIMARY KEY (`predefined_box_item_id`),
  KEY `idx_pbi_predefined_box_id` (`predefined_box_id`),
  KEY `idx_pbi_product_id` (`product_id`),
  CONSTRAINT `fk_pbi_predefined_box` FOREIGN KEY (`predefined_box_id`) REFERENCES `predefined_boxes` (`predefined_box_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pbi_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_pbi_quantite_positive` CHECK (`quantite` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `predefined_box_items`
--

LOCK TABLES `predefined_box_items` WRITE;
/*!40000 ALTER TABLE `predefined_box_items` DISABLE KEYS */;
INSERT INTO `predefined_box_items` VALUES (9,3,5,6),(62,35,7,88);
/*!40000 ALTER TABLE `predefined_box_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `predefined_boxes`
--

DROP TABLE IF EXISTS `predefined_boxes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `predefined_boxes` (
  `predefined_box_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `box_id` int(10) unsigned NOT NULL COMMENT 'Format/Gabarit de boîte associé (définit la capacité requise)',
  `nom` varchar(150) NOT NULL COMMENT 'Nom commercial du coffret (ex: Coffret Découverte, Coffret Signature)',
  `slug` varchar(180) NOT NULL,
  `description` text DEFAULT NULL COMMENT 'Description commerciale et histoire de la composition',
  `image` varchar(255) DEFAULT NULL COMMENT 'Visuel du coffret pré-composé',
  `actif` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1 = Visible et commandable, 0 = Masqué',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`predefined_box_id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_predefined_boxes_box_id` (`box_id`),
  KEY `idx_predefined_boxes_actif` (`actif`),
  CONSTRAINT `fk_predefined_boxes_box` FOREIGN KEY (`box_id`) REFERENCES `boxes` (`box_id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `predefined_boxes`
--

LOCK TABLES `predefined_boxes` WRITE;
/*!40000 ALTER TABLE `predefined_boxes` DISABLE KEYS */;
INSERT INTO `predefined_boxes` VALUES (3,29,'Coffret Inactif Test C1','coffret-inactif-test-c1','Test C1',NULL,1,'2026-11-09 18:43:39','2026-11-09 20:25:00'),(35,38,'Coffret l 3jab','coffret-l-3jab','jbnkn','predefined_box_a638a63521fac1a6e4c36e118a7c75d7.png',1,'2026-11-09 22:22:18','2026-11-09 23:16:58');
/*!40000 ALTER TABLE `predefined_boxes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `product_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(10) unsigned NOT NULL,
  `nom` varchar(150) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `description` text DEFAULT NULL,
  `prix` decimal(10,3) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `disponible` tinyint(1) NOT NULL DEFAULT 1,
  `is_piece` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '1 = Pi├â┬¿ce individuelle pour coffret, 0 = Ancien pack ou offre standard',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`product_id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `idx_products_category_id` (`category_id`),
  KEY `idx_products_disponible` (`disponible`),
  KEY `idx_products_nom` (`nom`),
  KEY `idx_products_piece_dispo` (`is_piece`,`disponible`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_products_prix_positive` CHECK (`prix` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,8,'Zouzza Fromboise','zouzza-fromboise','Boite de 500g de Zouza traditionnelle garnie au caramel maison fondant.',1.900,'zouza-caramel.jpg',1,1,'2026-11-01 19:58:16','2026-11-29 18:47:00'),(3,8,'Zouzza Citron Amande','zouzza-citron-amande','Boite de 500g de Zouza au coeur praline chocolat noir et noisettes entieres.',1.200,'zouza-chocolat-noisette.jpg',1,1,'2026-11-01 19:58:16','2026-11-29 18:46:25'),(5,8,'Zouzza Citron Pistache','zouzza-citron-pistache','Plateau cadeau luxe de 1 kg regroupant nos meilleures varietes de Zouza.',1.700,'coffret-prestige.jpg',1,1,'2026-11-01 19:58:16','2026-11-29 18:44:54'),(7,8,'Zouzza Fromboise chocolat','zouzza-fromboise-chocolat',NULL,1.600,'940f14f0e7c202ac1f8db6078c5478eb.png',1,1,'2026-11-01 20:13:12','2026-11-29 18:47:39'),(22,8,'Zouzza citron','zouzza-citron','Nouvelle produit avec gout citron',1.400,'1657ee80a745b652434bdb51987f8e98.png',1,1,'2026-11-09 19:15:00','2026-11-29 18:48:52'),(43,8,'Zouzza Fromboise Pistache','zouzza-fromboise-pistache',NULL,1.800,NULL,1,1,'2026-11-29 18:48:40','2026-11-29 18:48:40'),(44,7,'Zouzza Caramel','zouzza-caramel',NULL,1.000,NULL,1,1,'2026-11-29 18:58:23','2026-11-29 19:05:08'),(45,7,'Zouzza Caramel noisette','zouzza-caramel-noisette',NULL,1.200,NULL,1,1,'2026-11-29 18:59:21','2026-11-29 19:00:15'),(46,7,'Zouzza Caramel pistache','zouzza-caramel-pistache',NULL,99.000,NULL,1,1,'2026-11-29 19:00:04','2026-11-29 19:00:04'),(47,7,'Zouzza Caramel cacahuète','zouzza-caramel-cacahuete',NULL,99.000,NULL,1,1,'2026-11-29 19:01:35','2026-11-29 19:01:35'),(48,7,'Zouzza Caramel pepite chocolat','zouzza-caramel-pepite-chocolat',NULL,1.200,NULL,1,1,'2026-11-29 19:01:55','2026-11-29 19:03:18'),(49,7,'Zouzza Caramel blanc','zouzza-caramel-blanc',NULL,99.000,NULL,1,1,'2026-11-29 19:02:15','2026-11-29 19:02:15'),(50,7,'Zouzza Caramel noire','zouzza-caramel-noire',NULL,99.000,NULL,1,1,'2026-11-29 19:02:27','2026-11-29 19:02:27'),(51,7,'Zouzza Caramel chocolat','zouzza-caramel-chocolat',NULL,1.200,NULL,1,1,'2026-11-29 19:02:47','2026-11-29 19:02:47'),(52,5,'Zouzza Noisette','zouzza-noisette',NULL,1.500,NULL,1,1,'2026-11-29 19:03:58','2026-11-29 19:03:58'),(53,5,'Zouzza Pistache','zouzza-pistache',NULL,1.700,NULL,1,1,'2026-11-29 19:04:18','2026-11-29 19:04:18'),(54,5,'Zouzza Amande','zouzza-amande',NULL,1.400,NULL,1,1,'2026-11-29 19:04:42','2026-11-29 19:04:42'),(55,5,'Zouzza Sesame','zouzza-sesame',NULL,1.200,NULL,1,1,'2026-11-29 19:05:36','2026-11-29 19:05:36'),(56,4,'Zouzza Chocolat 72%','zouzza-chocolat-72',NULL,1.800,NULL,1,1,'2026-11-29 19:07:47','2026-11-29 19:07:47'),(57,4,'Zouzza Café','zouzza-cafe',NULL,1.900,NULL,1,1,'2026-11-29 19:08:10','2026-11-29 19:08:10'),(58,4,'Zouzza Chocolat Noisette','zouzza-chocolat-noisette',NULL,99.000,NULL,1,1,'2026-11-29 19:09:05','2026-11-29 19:09:05'),(59,4,'Zouzza Chocolat Pistache','zouzza-chocolat-pistache',NULL,99.000,NULL,1,1,'2026-11-29 19:09:16','2026-11-29 19:09:16'),(60,4,'Zouzza Chocolat Amande','zouzza-chocolat-amande',NULL,99.000,NULL,1,1,'2026-11-29 19:09:37','2026-11-29 19:09:37'),(61,4,'Zouzza Chocolat Sesame','zouzza-chocolat-sesame',NULL,99.000,NULL,1,1,'2026-11-29 19:09:48','2026-11-29 19:09:52'),(63,9,'Zouza Thon','zouza-thon',NULL,99.000,NULL,1,1,'2026-11-29 19:11:32','2026-11-29 19:11:32'),(64,9,'Zouzza Crevette','zouzza-crevette',NULL,99.000,NULL,1,1,'2026-11-29 19:11:51','2026-11-29 19:11:51'),(65,9,'Zouzza Poulé epinard','zouzza-poule-epinard',NULL,99.000,NULL,1,1,'2026-11-29 19:12:21','2026-11-29 19:12:21');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `user_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(191) NOT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','customer') NOT NULL DEFAULT 'customer',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_role` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Admin','Zouza','admin@zouza.local','+216 20 000 000','$2y$10$Y585wdcaaKWNHTNAbsscoeTdbqVIEtHbzqR4S1kGMYEzS5g9qJcja','admin','2026-11-01 19:58:16'),(2,'Client','Test','customer@zouza.local','+216 21 111 222','$2y$10$cnZWuXeQpnOQPy8N19pv6.gHH5KXKLO3hRKZ9dqwLCKWoQPb.GL3S','customer','2026-11-01 19:58:16');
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

-- Dump completed on 2026-12-01 12:35:17
