-- ====================================================================
-- ZOUZA SHOP - MIGRATION : Photos multiples pour Coffrets & Formats
-- Fichier: database/migrations/add_multi_images_to_boxes.sql
-- Description: Migration SQL 100% additive et non-destructive.
--   1. Ajoute la colonne `image_2` dans `boxes` (2ème photo d'un format).
--   2. Crée la table `predefined_box_images` pour stocker plusieurs photos
--      explicatives (galerie) sur chaque coffret prédéfini.
-- ====================================================================

USE `zouza_shop`;

-- --------------------------------------------------------------------
-- 1. Ajout de la 2ème image sur les formats de coffrets personnalisables
-- --------------------------------------------------------------------
ALTER TABLE `boxes`
    ADD COLUMN IF NOT EXISTS `image_2` VARCHAR(255) NULL
        COMMENT 'Seconde photo illustrative du format de coffret (ex: boîte ouverte)'
        AFTER `image`;

-- --------------------------------------------------------------------
-- 2. Table: predefined_box_images (Galerie photos des coffrets prédéfinis)
-- --------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `predefined_box_images` (
    `predefined_box_image_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `predefined_box_id` INT UNSIGNED NOT NULL COMMENT 'Coffret prédéfini parent',
    `image` VARCHAR(255) NOT NULL COMMENT 'Nom du fichier stocké dans uploads/boxes/',
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Ordre d affichage dans la galerie',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_pbi_img_predefined_box`
        FOREIGN KEY (`predefined_box_id`) REFERENCES `predefined_boxes` (`predefined_box_id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    INDEX `idx_pbi_img_predefined_box_id` (`predefined_box_id`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
