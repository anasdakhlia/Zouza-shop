-- ====================================================================
-- ZOUZA SHOP - ROLLBACK MIGRATION : Coffrets Prédéfinis & Pièces Unifiées
-- Fichier: database/migrations/rollback_predefined_boxes_and_unified_pieces.sql
-- Description: Annulation stricte et sécurisée des modifications additives.
--
-- RÈGLE DE SÉCURITÉ ABSOLUE :
-- Ce rollback n'est possible et autorisé QU'AVANT la création de commandes
-- contenant des coffrets prédéfinis.
-- Si au moins une commande avec item_type = 'predefined_box' existe,
-- le rollback est IMMÉDIATEMENT INTERROMPU avec un message d'erreur explicite
-- afin de ne jamais corrompre ni supprimer d'historique de commande.
-- Les commandes historiques antérieures (produits classiques et custom_box)
-- sont intégralement préservées quoi qu'il arrive.
-- ====================================================================

USE `zouza_shop`;

-- --------------------------------------------------------------------
-- Étape 0 : Contrôle d'intégrité pré-rollback
-- --------------------------------------------------------------------
DELIMITER $$

CREATE OR REPLACE PROCEDURE check_rollback_preconditions()
BEGIN
    DECLARE v_predefined_count INT DEFAULT 0;

    -- Vérification si la colonne item_type existe et si des lignes 'predefined_box' sont enregistrées
    IF EXISTS (
        SELECT 1 
        FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
          AND TABLE_NAME = 'order_items' 
          AND COLUMN_NAME = 'item_type'
    ) THEN
        SELECT COUNT(*) INTO v_predefined_count 
        FROM `order_items` 
        WHERE `item_type` = 'predefined_box';

        IF v_predefined_count > 0 THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'ABANDON DU ROLLBACK : Des commandes historiques contenant des coffrets prédéfinis existent déjà. Le rollback est interdit pour préserver l intégrité des commandes.';
        END IF;
    END IF;
END$$

DELIMITER ;

-- Exécution du contrôle : interrompt le script en cas de risque
CALL check_rollback_preconditions();
DROP PROCEDURE IF EXISTS check_rollback_preconditions;

-- --------------------------------------------------------------------
-- Étape 1 : Annulation sur order_box_flavors
-- --------------------------------------------------------------------
SET FOREIGN_KEY_CHECKS = 0;

ALTER TABLE `order_box_flavors` DROP FOREIGN KEY IF EXISTS `fk_order_box_flavors_product`;
ALTER TABLE `order_box_flavors` DROP INDEX IF EXISTS `idx_order_box_flavors_product_id`;
ALTER TABLE `order_box_flavors` DROP COLUMN IF EXISTS `product_id`;

-- --------------------------------------------------------------------
-- Étape 2 : Annulation sur order_items
--           (Seulement si 0 commande 'predefined_box')
-- --------------------------------------------------------------------
ALTER TABLE `order_items` DROP FOREIGN KEY IF EXISTS `fk_order_items_predefined_box`;
ALTER TABLE `order_items` DROP INDEX IF EXISTS `idx_order_items_predefined_box_id`;
ALTER TABLE `order_items` DROP COLUMN IF EXISTS `predefined_box_nom`;
ALTER TABLE `order_items` DROP COLUMN IF EXISTS `predefined_box_id`;
ALTER TABLE `order_items` MODIFY COLUMN `item_type` ENUM('product', 'custom_box') NOT NULL DEFAULT 'product';

-- --------------------------------------------------------------------
-- Étape 3 : Suppression des tables spécifiques aux coffrets prédéfinis
-- --------------------------------------------------------------------
DROP TABLE IF EXISTS `predefined_box_items`;
DROP TABLE IF EXISTS `predefined_boxes`;

SET FOREIGN_KEY_CHECKS = 1;
