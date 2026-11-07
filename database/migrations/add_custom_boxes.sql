-- ====================================================================
-- ZOUZA SHOP - MIGRATION : Coffrets Zouza Personnalisables
-- Fichier: database/migrations/add_custom_boxes.sql
-- Description: Migration SQL 100% additive et non-destructive.
-- ====================================================================

USE `zouza_shop`;

-- 1. Table: boxes (Types et formats de boîtes personnalisables)
CREATE TABLE IF NOT EXISTS `boxes` (
    `box_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(120) NOT NULL,
    `slug` VARCHAR(150) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `capacite` INT UNSIGNED NOT NULL,
    `image` VARCHAR(255) NULL,
    `actif` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_boxes_actif` (`actif`),
    INDEX `idx_boxes_capacite` (`capacite`),
    CONSTRAINT `chk_boxes_capacite_positive` CHECK (`capacite` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Table: flavors (Saveurs individuelles de Zouza pour la confection des boîtes)
CREATE TABLE IF NOT EXISTS `flavors` (
    `flavor_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nom` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(120) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `prix_unitaire` DECIMAL(10,3) NOT NULL,
    `image` VARCHAR(255) NULL,
    `disponible` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_flavors_disponible` (`disponible`),
    CONSTRAINT `chk_flavors_prix_positive` CHECK (`prix_unitaire` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Évolution non-destructive de order_items
-- Rendre product_id nullable pour autoriser les lignes représentant des boîtes sur-mesure
ALTER TABLE `order_items` MODIFY COLUMN `product_id` INT(10) UNSIGNED NULL;

-- Ajout du discriminant de ligne d'article
ALTER TABLE `order_items` 
    ADD COLUMN `item_type` ENUM('product', 'custom_box') NOT NULL DEFAULT 'product' AFTER `order_id`;

-- Ajout de la référence de boîte et de l'historisation immuable (nom + capacité figés à la commande)
ALTER TABLE `order_items` 
    ADD COLUMN `box_id` INT(10) UNSIGNED NULL AFTER `product_id`,
    ADD COLUMN `box_nom` VARCHAR(120) NULL AFTER `box_id`,
    ADD COLUMN `box_capacite` INT(10) UNSIGNED NULL AFTER `box_nom`;

-- Ajout de la clé étrangère vers boxes (ON DELETE SET NULL préserve l'historique en cas d'archivage)
ALTER TABLE `order_items`
    ADD CONSTRAINT `fk_order_items_box`
    FOREIGN KEY (`box_id`) REFERENCES `boxes` (`box_id`)
    ON DELETE SET NULL
    ON UPDATE CASCADE;

-- Index sur box_id pour optimiser les requêtes
ALTER TABLE `order_items` ADD INDEX `idx_order_items_box_id` (`box_id`);

-- 4. Table: order_box_flavors (Historisation exacte de la composition de chaque coffret commandé)
CREATE TABLE IF NOT EXISTS `order_box_flavors` (
    `order_box_flavor_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `order_item_id` INT UNSIGNED NOT NULL,
    `flavor_id` INT UNSIGNED NULL,
    `nom_saveur` VARCHAR(100) NOT NULL,
    `quantite` INT UNSIGNED NOT NULL,
    `prix_unitaire` DECIMAL(10,3) NOT NULL,
    `sous_total` DECIMAL(10,3) NOT NULL,
    CONSTRAINT `fk_order_box_flavors_item`
        FOREIGN KEY (`order_item_id`)
        REFERENCES `order_items` (`order_item_id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT `fk_order_box_flavors_flavor`
        FOREIGN KEY (`flavor_id`)
        REFERENCES `flavors` (`flavor_id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    INDEX `idx_order_box_flavors_item_id` (`order_item_id`),
    CONSTRAINT `chk_order_box_flavors_quantite` CHECK (`quantite` > 0),
    CONSTRAINT `chk_order_box_flavors_prix` CHECK (`prix_unitaire` >= 0),
    CONSTRAINT `chk_order_box_flavors_sous_total` CHECK (`sous_total` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

