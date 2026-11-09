-- ====================================================================
-- ZOUZA SHOP - ROLLBACK : FRAIS FIXES DE SERVICE ET DE LIVRAISON
-- Fichier : database/migrations/rollback_fees_from_orders.sql
-- Objectif :
--   Retirer les contraintes et colonnes sous_total, frais_service
--   et frais_livraison de la table orders.
-- ====================================================================

ALTER TABLE `orders`
    DROP CONSTRAINT `chk_orders_sous_total_positive`,
    DROP CONSTRAINT `chk_orders_frais_service_positive`,
    DROP CONSTRAINT `chk_orders_frais_livraison_positive`,
    DROP COLUMN `frais_livraison`,
    DROP COLUMN `frais_service`,
    DROP COLUMN `sous_total`;

