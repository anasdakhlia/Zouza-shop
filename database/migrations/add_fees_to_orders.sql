-- ====================================================================
-- ZOUZA SHOP - MIGRATION : FRAIS FIXES DE SERVICE ET DE LIVRAISON
-- Fichier : database/migrations/add_fees_to_orders.sql
-- Objectif :
--   1. Ajouter les colonnes sous_total, frais_service et frais_livraison
--      dans la table orders afin d'historiser (snapshot) le détail des
--      montants de chaque commande.
--   2. Initialiser le sous_total des commandes historiques existantes
--      avec leur total d'origine (leurs frais historiques restant à 0.000 DT).
-- ====================================================================

ALTER TABLE `orders`
    ADD COLUMN `sous_total` DECIMAL(10,3) NOT NULL DEFAULT 0.000
        COMMENT 'Sous-total figé des articles hors frais (en DT)' AFTER `type_livraison`,
    ADD COLUMN `frais_service` DECIMAL(10,3) NOT NULL DEFAULT 0.000
        COMMENT 'Frais fixes d''utilisation du site figés (ex: 0.100 DT)' AFTER `sous_total`,
    ADD COLUMN `frais_livraison` DECIMAL(10,3) NOT NULL DEFAULT 0.000
        COMMENT 'Frais fixes de livraison figés (ex: 7.000 DT)' AFTER `frais_service`,
    ADD CONSTRAINT `chk_orders_sous_total_positive` CHECK (`sous_total` >= 0),
    ADD CONSTRAINT `chk_orders_frais_service_positive` CHECK (`frais_service` >= 0),
    ADD CONSTRAINT `chk_orders_frais_livraison_positive` CHECK (`frais_livraison` >= 0);

-- Initialisation des commandes historiques existantes :
-- sous_total = total d'origine, frais_service = 0.000, frais_livraison = 0.000
UPDATE `orders`
SET `sous_total` = `total`
WHERE `sous_total` = 0.000 AND `frais_service` = 0.000 AND `frais_livraison` = 0.000;

