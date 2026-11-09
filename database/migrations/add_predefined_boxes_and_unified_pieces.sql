-- ====================================================================
-- ZOUZA SHOP - MIGRATION : Coffrets Prédéfinis & Unification des Pièces
-- Fichier: database/migrations/add_predefined_boxes_and_unified_pieces.sql
-- Description: Migration SQL 100% additive et non-destructive.
-- Moteur cible: MariaDB 10.4.32+ / MySQL 8.x
-- ====================================================================

USE `zouza_shop`;

-- --------------------------------------------------------------------
-- 1. Table: predefined_boxes (Coffrets de Zouza prêts à l'achat)
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `predefined_boxes` (
    `predefined_box_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `box_id` INT UNSIGNED NOT NULL COMMENT 'Format/Gabarit de boîte associé (définit la capacité requise)',
    `nom` VARCHAR(150) NOT NULL COMMENT 'Nom commercial du coffret (ex: Coffret Découverte, Coffret Signature)',
    `slug` VARCHAR(180) NOT NULL UNIQUE,
    `description` TEXT NULL COMMENT 'Description commerciale et histoire de la composition',
    `image` VARCHAR(255) NULL COMMENT 'Visuel du coffret pré-composé',
    `actif` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = Visible et commandable, 0 = Masqué',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_predefined_boxes_box`
        FOREIGN KEY (`box_id`) REFERENCES `boxes` (`box_id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    INDEX `idx_predefined_boxes_box_id` (`box_id`),
    INDEX `idx_predefined_boxes_actif` (`actif`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 2. Table: predefined_box_items (Composition fixe des pièces du coffret)
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `predefined_box_items` (
    `predefined_box_item_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `predefined_box_id` INT UNSIGNED NOT NULL COMMENT 'Coffret prédéfini parent',
    `product_id` INT UNSIGNED NOT NULL COMMENT 'Pièce de Zouza issue du catalogue unifié',
    `quantite` INT UNSIGNED NOT NULL COMMENT 'Nombre de pièces de cette recette dans le coffret',
    CONSTRAINT `fk_pbi_predefined_box`
        FOREIGN KEY (`predefined_box_id`) REFERENCES `predefined_boxes` (`predefined_box_id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT `fk_pbi_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    INDEX `idx_pbi_predefined_box_id` (`predefined_box_id`),
    INDEX `idx_pbi_product_id` (`product_id`),
    CONSTRAINT `chk_pbi_quantite_positive` CHECK (`quantite` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------------------
-- 3. Évolution non-destructive de order_items
--    Support du type 'predefined_box' et snapshot immuable du coffret
-- --------------------------------------------------------------------

-- Élargissement de l'énumération des types de lignes d'articles tout en préservant le défaut 'product'
ALTER TABLE `order_items` 
    MODIFY COLUMN `item_type` ENUM('product', 'custom_box', 'predefined_box') NOT NULL DEFAULT 'product';

-- Ajout de la clé de coffret prédéfini et du snapshot de nom commercial
ALTER TABLE `order_items`
    ADD COLUMN `predefined_box_id` INT UNSIGNED NULL AFTER `box_capacite`,
    ADD COLUMN `predefined_box_nom` VARCHAR(150) NULL AFTER `predefined_box_id`;

-- Clé étrangère ON DELETE RESTRICT :
-- Interdit formellement toute suppression physique en BDD d'un coffret prédéfini ayant déjà été commandé.
-- L'archivage doit obligatoirement se faire par désactivation (actif = 0).
-- Les snapshots immuables (predefined_box_nom, box_nom, box_capacite) restent scellés.
ALTER TABLE `order_items`
    ADD CONSTRAINT `fk_order_items_predefined_box`
        FOREIGN KEY (`predefined_box_id`) REFERENCES `predefined_boxes` (`predefined_box_id`)
        ON DELETE RESTRICT
        ON UPDATE CASCADE;

ALTER TABLE `order_items`
    ADD INDEX `idx_order_items_predefined_box_id` (`predefined_box_id`);

-- --------------------------------------------------------------------
-- 4. Évolution non-destructive de order_box_flavors
--    Liaison directe avec les pièces du catalogue unifié (products)
--    tout en conservant flavor_id pour les anciennes commandes
-- --------------------------------------------------------------------
ALTER TABLE `order_box_flavors`
    ADD COLUMN `product_id` INT UNSIGNED NULL AFTER `flavor_id`;

ALTER TABLE `order_box_flavors`
    ADD CONSTRAINT `fk_order_box_flavors_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
        ON DELETE SET NULL
        ON UPDATE CASCADE;

ALTER TABLE `order_box_flavors`
    ADD INDEX `idx_order_box_flavors_product_id` (`product_id`);

