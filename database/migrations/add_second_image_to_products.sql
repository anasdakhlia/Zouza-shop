-- ====================================================================
-- ZOUZA SHOP - MIGRATION : Seconde photo pour les produits
-- Fichier: database/migrations/add_second_image_to_products.sql
-- Description: Migration SQL 100% additive et non-destructive.
--   Ajoute la colonne `image_2` dans `products` (2ème photo produit).
-- ====================================================================

USE `zouza_shop`;

ALTER TABLE `products`
    ADD COLUMN IF NOT EXISTS `image_2` VARCHAR(255) NULL
        COMMENT 'Seconde photo illustrative du produit (ex: autre angle ou détail)'
        AFTER `image`;
