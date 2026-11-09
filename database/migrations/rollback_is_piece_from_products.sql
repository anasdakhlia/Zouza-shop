-- ============================================================================
-- ZOUZA SHOP - ROLLBACK PHASE C3 : RETRAIT DE LA COLONNE is_piece
-- ============================================================================
-- Supprime l'index et la colonne `is_piece` de la table `products`
-- sans modifier les produits, prix, disponibilités ou commandes historiques.
-- ============================================================================

USE `zouza_shop`;

ALTER TABLE `products`
    DROP INDEX `idx_products_piece_dispo`,
    DROP COLUMN `is_piece`;

