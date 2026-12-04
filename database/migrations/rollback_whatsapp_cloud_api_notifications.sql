-- ====================================================================
-- ZOUZA SHOP - ROLLBACK PHASE C : WhatsApp Business Cloud API & Notifications
-- Fichier : database/migrations/rollback_whatsapp_cloud_api_notifications.sql
-- Description :
--   Supprime uniquement les tables et colonnes ajoutées par la Phase C,
--   sans altérer les données Phase A, Phase B (`atelier_info.whatsapp`,
--   `whatsapp_enabled`, `whatsapp_welcome_message`), ni les commandes/snapshots.
-- ====================================================================

SET @t := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`TABLES` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'whatsapp_notifications');
SET @sql := IF(@t > 0, 'DROP TABLE `whatsapp_notifications`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @t := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`TABLES` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'whatsapp_notification_templates');
SET @sql := IF(@t > 0, 'DROP TABLE `whatsapp_notification_templates`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'orders' AND `COLUMN_NAME` = 'whatsapp_opt_in_at');
SET @sql := IF(@c > 0, 'ALTER TABLE `orders` DROP COLUMN `whatsapp_opt_in_at`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'orders' AND `COLUMN_NAME` = 'whatsapp_opt_in');
SET @sql := IF(@c > 0, 'ALTER TABLE `orders` DROP COLUMN `whatsapp_opt_in`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'atelier_info' AND `COLUMN_NAME` = 'whatsapp_api_version');
SET @sql := IF(@c > 0, 'ALTER TABLE `atelier_info` DROP COLUMN `whatsapp_api_version`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'atelier_info' AND `COLUMN_NAME` = 'whatsapp_business_account_id');
SET @sql := IF(@c > 0, 'ALTER TABLE `atelier_info` DROP COLUMN `whatsapp_business_account_id`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'atelier_info' AND `COLUMN_NAME` = 'whatsapp_phone_number_id');
SET @sql := IF(@c > 0, 'ALTER TABLE `atelier_info` DROP COLUMN `whatsapp_phone_number_id`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'atelier_info' AND `COLUMN_NAME` = 'whatsapp_api_mode');
SET @sql := IF(@c > 0, 'ALTER TABLE `atelier_info` DROP COLUMN `whatsapp_api_mode`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @c := (SELECT COUNT(*) FROM `INFORMATION_SCHEMA`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'atelier_info' AND `COLUMN_NAME` = 'whatsapp_api_enabled');
SET @sql := IF(@c > 0, 'ALTER TABLE `atelier_info` DROP COLUMN `whatsapp_api_enabled`', 'DO 0');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
