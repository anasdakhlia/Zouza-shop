-- ====================================================================
-- ZOUZA SHOP - ROLLBACK : Suppression seconde photo des produits
-- Fichier: database/migrations/rollback_second_image_from_products.sql
-- ====================================================================

USE `zouza_shop`;

ALTER TABLE `products`
    DROP COLUMN IF EXISTS `image_2`;
