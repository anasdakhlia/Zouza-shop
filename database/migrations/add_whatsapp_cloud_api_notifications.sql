-- ====================================================================
-- ZOUZA SHOP - MIGRATION PHASE C : WhatsApp Business Cloud API & Notifications
-- Fichier : database/migrations/add_whatsapp_cloud_api_notifications.sql
-- Description :
--   Migration 100% additive, idempotente et non destructive
--   (compatible MariaDB 10.4+ / MySQL 8.x, zéro avertissement).
--   1. Ajoute dans `atelier_info` les paramètres techniques non secrets Meta :
--      - `whatsapp_api_enabled` (TINYINT(1) NOT NULL DEFAULT 0)
--      - `whatsapp_api_mode` (ENUM('simulation','live') NOT NULL DEFAULT 'simulation')
--      - `whatsapp_phone_number_id` (VARCHAR(64) NULL)
--      - `whatsapp_business_account_id` (VARCHAR(64) NULL)
--      - `whatsapp_api_version` (VARCHAR(16) NOT NULL DEFAULT 'v21.0')
--      (Les secrets Access Token, App Secret et Verify Token restent hors BDD,
--       côté serveur dans config/config.local.php ou variables d'environnement.)
--   2. Ajoute dans `orders` le consentement opt-in explicite client :
--      - `whatsapp_opt_in` (TINYINT(1) NOT NULL DEFAULT 0)
--      - `whatsapp_opt_in_at` (DATETIME NULL)
--      sans modifier aucune commande historique ni aucun snapshot.
--   3. Crée `whatsapp_notification_templates` (modèles liés aux statuts réels
--      du projet : confirmed, preparing, ready, delivered, cancelled).
--   4. Crée `whatsapp_notifications` (file d'attente, anti-doublon UNIQUE dedup_key,
--      tentatives, statuts pending/sent/failed/skipped/simulated et WAMID Meta).
-- ====================================================================

-- --------------------------------------------------------------------
-- 1. Colonnes techniques Meta non secrètes dans `atelier_info`
-- --------------------------------------------------------------------
SET @c := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'atelier_info' AND `COLUMN_NAME` = 'whatsapp_api_enabled');
SET @sql := IF(@c = 0, 'ALTER TABLE `atelier_info` ADD COLUMN `whatsapp_api_enabled` TINYINT(1) NOT NULL DEFAULT 0 COMMENT ''Activation des notifications automatiques WhatsApp Cloud API'' AFTER `whatsapp_welcome_message`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'atelier_info' AND `COLUMN_NAME` = 'whatsapp_api_mode');
SET @sql := IF(@c = 0, 'ALTER TABLE `atelier_info` ADD COLUMN `whatsapp_api_mode` ENUM(''simulation'', ''live'') NOT NULL DEFAULT ''simulation'' COMMENT ''Mode d execution Cloud API (simulation par defaut ou live)'' AFTER `whatsapp_api_enabled`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'atelier_info' AND `COLUMN_NAME` = 'whatsapp_phone_number_id');
SET @sql := IF(@c = 0, 'ALTER TABLE `atelier_info` ADD COLUMN `whatsapp_phone_number_id` VARCHAR(64) NULL COMMENT ''Identifiant Meta Phone Number ID'' AFTER `whatsapp_api_mode`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'atelier_info' AND `COLUMN_NAME` = 'whatsapp_business_account_id');
SET @sql := IF(@c = 0, 'ALTER TABLE `atelier_info` ADD COLUMN `whatsapp_business_account_id` VARCHAR(64) NULL COMMENT ''Identifiant Meta WhatsApp Business Account (WABA)'' AFTER `whatsapp_phone_number_id`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'atelier_info' AND `COLUMN_NAME` = 'whatsapp_api_version');
SET @sql := IF(@c = 0, 'ALTER TABLE `atelier_info` ADD COLUMN `whatsapp_api_version` VARCHAR(16) NOT NULL DEFAULT ''v21.0'' COMMENT ''Version Meta Graph API'' AFTER `whatsapp_business_account_id`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- --------------------------------------------------------------------
-- 2. Colonnes consentement WhatsApp sur `orders` (0 sur historique)
-- --------------------------------------------------------------------
SET @c := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'orders' AND `COLUMN_NAME` = 'whatsapp_opt_in');
SET @sql := IF(@c = 0, 'ALTER TABLE `orders` ADD COLUMN `whatsapp_opt_in` TINYINT(1) NOT NULL DEFAULT 0 COMMENT ''Consentement explicite client aux notifications WhatsApp'' AFTER `tracking_token`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'orders' AND `COLUMN_NAME` = 'whatsapp_opt_in_at');
SET @sql := IF(@c = 0, 'ALTER TABLE `orders` ADD COLUMN `whatsapp_opt_in_at` DATETIME NULL COMMENT ''Date du consentement WhatsApp client'' AFTER `whatsapp_opt_in`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- --------------------------------------------------------------------
-- 3. Table `whatsapp_notification_templates` (statuts réels du projet)
-- --------------------------------------------------------------------
SET @t := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`TABLES` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'whatsapp_notification_templates');
SET @sql := IF(@t = 0, 'CREATE TABLE `whatsapp_notification_templates` (
    `template_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `event_status` VARCHAR(32) NOT NULL UNIQUE,
    `event_label` VARCHAR(120) NOT NULL,
    `meta_template_name` VARCHAR(128) NOT NULL,
    `language_code` VARCHAR(16) NOT NULL DEFAULT ''fr'',
    `body_preview` TEXT NOT NULL,
    `include_tracking_url` TINYINT(1) NOT NULL DEFAULT 1,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Modèles initiaux alignés strictement sur Order::ALLOWED_STATUSES (sans warning à la réexécution)
INSERT INTO `whatsapp_notification_templates` (
    `event_status`, `event_label`, `meta_template_name`, `language_code`, `body_preview`, `include_tracking_url`, `is_active`
)
SELECT defaults.`event_status`, defaults.`event_label`, defaults.`meta_template_name`, defaults.`language_code`, defaults.`body_preview`, defaults.`include_tracking_url`, defaults.`is_active`
FROM (
    SELECT 'confirmed' AS `event_status`, 'Confirmation de commande' AS `event_label`, 'zouza_order_confirmed' AS `meta_template_name`, 'fr' AS `language_code`, 'Bonjour {{1}}, Sweet Zouzza — By Cyrine confirme votre commande #{{2}}. {{3}}' AS `body_preview`, 1 AS `include_tracking_url`, 1 AS `is_active`
    UNION ALL
    SELECT 'preparing', 'Commande en préparation', 'zouza_order_preparing', 'fr', 'Bonjour {{1}}, vos Zouzzas artisanales pour la commande #{{2}} sont actuellement en préparation dans notre atelier. {{3}}', 1, 1
    UNION ALL
    SELECT 'ready', 'Commande prête', 'zouza_order_ready', 'fr', 'Bonjour {{1}}, bonne nouvelle : votre commande #{{2}} Sweet Zouzza — By Cyrine est prête ({{3}}).', 1, 1
    UNION ALL
    SELECT 'delivered', 'Commande livrée / retirée', 'zouza_order_delivered', 'fr', 'Bonjour {{1}}, votre commande #{{2}} Sweet Zouzza — By Cyrine a bien été livrée/retirée. Merci pour votre confiance ! {{3}}', 1, 1
    UNION ALL
    SELECT 'cancelled', 'Annulation de commande', 'zouza_order_cancelled', 'fr', 'Bonjour {{1}}, votre commande #{{2}} Sweet Zouzza — By Cyrine a été annulée. Pour toute précision, répondez à ce message. {{3}}', 1, 1
) AS defaults
WHERE NOT EXISTS (
    SELECT 1 FROM `whatsapp_notification_templates` t WHERE t.`event_status` = defaults.`event_status`
);

-- --------------------------------------------------------------------
-- 4. Table `whatsapp_notifications` (File d'attente + Historique + Anti-doublon)
-- --------------------------------------------------------------------
SET @t := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`TABLES` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'whatsapp_notifications');
SET @sql := IF(@t = 0, 'CREATE TABLE `whatsapp_notifications` (
    `notification_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT UNSIGNED NOT NULL,
    `order_reference` VARCHAR(40) NOT NULL,
    `event_status` VARCHAR(32) NOT NULL,
    `dedup_key` VARCHAR(120) NOT NULL UNIQUE,
    `recipient_phone` VARCHAR(30) NULL,
    `template_name` VARCHAR(128) NOT NULL,
    `language_code` VARCHAR(16) NOT NULL DEFAULT ''fr'',
    `message_preview` TEXT NULL,
    `status` ENUM(''pending'', ''sent'', ''failed'', ''skipped'', ''simulated'') NOT NULL DEFAULT ''pending'',
    `attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `max_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 3,
    `next_retry_at` DATETIME NULL,
    `last_attempt_at` DATETIME NULL,
    `sent_at` DATETIME NULL,
    `http_status` SMALLINT UNSIGNED NULL,
    `meta_message_id` VARCHAR(191) NULL,
    `delivery_status` VARCHAR(32) NULL,
    `delivery_updated_at` DATETIME NULL,
    `error_code` VARCHAR(64) NULL,
    `error_message` VARCHAR(500) NULL,
    `is_simulated` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_wa_notif_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX `idx_wa_notif_order_id` (`order_id`),
    INDEX `idx_wa_notif_status_retry` (`status`, `next_retry_at`),
    INDEX `idx_wa_notif_meta_msg_id` (`meta_message_id`),
    INDEX `idx_wa_notif_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
