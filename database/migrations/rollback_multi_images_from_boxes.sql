-- ====================================================================
-- ZOUZA SHOP - ROLLBACK : Suppression multi-images Coffrets & Formats
-- Fichier: database/migrations/rollback_multi_images_from_boxes.sql
-- ====================================================================

USE `zouza_shop`;

DROP TABLE IF EXISTS `predefined_box_images`;

ALTER TABLE `boxes`
    DROP COLUMN IF EXISTS `image_2`;
