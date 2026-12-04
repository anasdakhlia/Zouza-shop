-- ====================================================================
-- ZOUZA SHOP - ROLLBACK : Suppression du jeton de suivi invité
-- Fichier : database/migrations/rollback_order_tracking_token.sql
-- Description :
--   Supprime uniquement l'index unique et la colonne `tracking_token`
--   sans altérer aucune commande ni aucun snapshot historique.
-- ====================================================================

ALTER TABLE `orders`
    DROP INDEX `uq_orders_tracking_token`,
    DROP COLUMN `tracking_token`;
