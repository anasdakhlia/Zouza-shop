-- ====================================================================
-- ZOUZA SHOP - MIGRATION PHASE B : Configuration WhatsApp dans atelier_info
-- Fichier : database/migrations/add_whatsapp_config.sql
-- Description :
--   Migration 100% additive, idempotente et non destructive
--   (compatible MariaDB 10.4+ et MySQL 8.x, zéro avertissement).
--   1. Garantit la présence de la table existante `atelier_info`
--      sans altérer ni avertir si elle existe déjà.
--   2. Ajoute uniquement les deux colonnes :
--      - `whatsapp_enabled` (TINYINT(1) NOT NULL DEFAULT 1)
--      - `whatsapp_welcome_message` (TEXT NULL)
--   3. Initialise `whatsapp_welcome_message` uniquement si encore NULL,
--      sans modifier le numéro `whatsapp` existant ni les autres champs,
--      ni aucune commande historique (`orders`, `order_items`, `order_box_flavors`).
-- ====================================================================

-- 1. Création conditionnelle de `atelier_info` uniquement sur base vierge
SET @has_atelier_table := (
    SELECT COUNT(*)
    FROM `INFORMATION_SCHEMA`.`TABLES`
    WHERE `TABLE_SCHEMA` = DATABASE()
      AND `TABLE_NAME` = 'atelier_info'
);
SET @sql_create_atelier := IF(
    @has_atelier_table = 0,
    'CREATE TABLE `atelier_info` (
        `atelier_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `nom_atelier` VARCHAR(150) NOT NULL DEFAULT ''Sweet Zouzza — By Cyrine'',
        `slogan` VARCHAR(200) NOT NULL DEFAULT ''Le goût qui fait la différence'',
        `histoire` TEXT NOT NULL,
        `adresse` VARCHAR(255) NOT NULL,
        `ville` VARCHAR(100) NOT NULL,
        `horaires` TEXT NOT NULL,
        `telephone` VARCHAR(30) NOT NULL,
        `whatsapp` VARCHAR(30) NULL,
        `email` VARCHAR(191) NOT NULL,
        `google_maps_url` VARCHAR(500) NULL,
        `instructions_retrait` TEXT NULL,
        `image` VARCHAR(255) NULL,
        `instagram_url` VARCHAR(255) NULL,
        `facebook_url` VARCHAR(255) NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
    'DO 0'
);
PREPARE stmt_create_atelier FROM @sql_create_atelier;
EXECUTE stmt_create_atelier;
DEALLOCATE PREPARE stmt_create_atelier;

-- 2. Ajout conditionnel de la colonne `whatsapp_enabled`
SET @has_wa_enabled := (
    SELECT COUNT(*)
    FROM `INFORMATION_SCHEMA`.`COLUMNS`
    WHERE `TABLE_SCHEMA` = DATABASE()
      AND `TABLE_NAME` = 'atelier_info'
      AND `COLUMN_NAME` = 'whatsapp_enabled'
);
SET @sql_wa_enabled := IF(
    @has_wa_enabled = 0,
    'ALTER TABLE `atelier_info` ADD COLUMN `whatsapp_enabled` TINYINT(1) NOT NULL DEFAULT 1 COMMENT ''Activation des boutons WhatsApp sur la boutique'' AFTER `whatsapp`',
    'DO 0'
);
PREPARE stmt_wa_enabled FROM @sql_wa_enabled;
EXECUTE stmt_wa_enabled;
DEALLOCATE PREPARE stmt_wa_enabled;

-- 3. Ajout conditionnel de la colonne `whatsapp_welcome_message`
SET @has_wa_welcome := (
    SELECT COUNT(*)
    FROM `INFORMATION_SCHEMA`.`COLUMNS`
    WHERE `TABLE_SCHEMA` = DATABASE()
      AND `TABLE_NAME` = 'atelier_info'
      AND `COLUMN_NAME` = 'whatsapp_welcome_message'
);
SET @sql_wa_welcome := IF(
    @has_wa_welcome = 0,
    'ALTER TABLE `atelier_info` ADD COLUMN `whatsapp_welcome_message` TEXT NULL COMMENT ''Message de bienvenue personnalise pour WhatsApp Click to Chat'' AFTER `whatsapp_enabled`',
    'DO 0'
);
PREPARE stmt_wa_welcome FROM @sql_wa_welcome;
EXECUTE stmt_wa_welcome;
DEALLOCATE PREPARE stmt_wa_welcome;

-- 4. Fiche initiale uniquement si la table était vide (ne modifie rien sur zouza_shop)
INSERT INTO `atelier_info` (
    `nom_atelier`,
    `slogan`,
    `histoire`,
    `adresse`,
    `ville`,
    `horaires`,
    `telephone`,
    `whatsapp`,
    `whatsapp_enabled`,
    `whatsapp_welcome_message`,
    `email`,
    `google_maps_url`,
    `instructions_retrait`,
    `image`,
    `instagram_url`,
    `facebook_url`
)
SELECT
    'Sweet Zouzza — By Cyrine',
    'Le goût qui fait la différence',
    'Depuis 2008, Sweet Zouzza — By Cyrine perpétue l''art de la Zouza tunisienne faite maison avec passion et exigence.',
    'Menzel Bouzelfa',
    'Nabeul, Tunisie',
    'Tous les jours sauf le lundi',
    '99324295',
    '21699324295',
    1,
    'Bonjour Sweet Zouzza — By Cyrine, je souhaite obtenir des renseignements sur vos pâtisseries et commandes.',
    'sweetzouzza@gmail.com',
    NULL,
    NULL,
    NULL,
    NULL,
    NULL
WHERE NOT EXISTS (SELECT 1 FROM `atelier_info`);

-- 5. Initialisation non destructive du message par défaut si encore NULL
UPDATE `atelier_info`
SET `whatsapp_welcome_message` = 'Bonjour Sweet Zouzza — By Cyrine, je souhaite obtenir des renseignements sur vos pâtisseries et commandes.'
WHERE `whatsapp_welcome_message` IS NULL;
