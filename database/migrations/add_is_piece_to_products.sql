-- ============================================================================
-- ZOUZA SHOP - MIGRATION PHASE C3 : QUALIFICATION DES PIÈCES INDIVIDUELLES
-- ============================================================================
-- Objectif :
--   1. Ajouter la colonne booléenne `is_piece` (TINYINT(1) UNSIGNED NOT NULL DEFAULT 0)
--      dans la table `products` pour distinguer les véritables pièces individuelles
--      des anciens produits/packs sans recourir à des identifiants en dur.
--   2. Qualifier le produit #7 ('Zouzza chocolat', 1.200 DT) comme pièce individuelle
--      (`is_piece = 1`) après vérification de son identité.
--   3. Maintenir les produits #1 à #6 à `is_piece = 0`.
-- ============================================================================

USE `zouza_shop`;

-- 1. Ajout de la colonne is_piece et de son index pour les requêtes catalogue/configurateur
ALTER TABLE `products`
    ADD COLUMN `is_piece` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0
        COMMENT '1 = Pièce individuelle pour coffret, 0 = Ancien pack ou offre standard'
        AFTER `disponible`,
    ADD INDEX `idx_products_piece_dispo` (`is_piece`, `disponible`);

-- 2. Qualification ciblée et sécurisée du produit #7 (vérification de l'ID et du prix unitaire)
UPDATE `products`
SET `is_piece` = 1
WHERE `product_id` = 7
  AND `prix` = 1.200;

