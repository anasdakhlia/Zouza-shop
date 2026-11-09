-- ====================================================================
-- ZOUZA SHOP - ROLLBACK SÉCURISÉ : Coffrets Zouza Personnalisables
-- Fichier: database/migrations/rollback_custom_boxes.sql
-- Description: Retour arrière conditionnel avec protection de l'historique des commandes.
-- ====================================================================

USE `zouza_shop`;

DELIMITER $$

DROP PROCEDURE IF EXISTS `sp_safe_rollback_custom_boxes`$$

CREATE PROCEDURE `sp_safe_rollback_custom_boxes`()
BEGIN
    DECLARE v_custom_count INT DEFAULT 0;

    -- 1. Vérification préalable : existence de commandes contenant des coffrets personnalisés
    SELECT COUNT(*) INTO v_custom_count 
    FROM `order_items` 
    WHERE `item_type` = 'custom_box' OR `product_id` IS NULL;

    -- 2. Si des commandes réelles existent, REFUS STRICT DU ROLLBACK
    IF v_custom_count > 0 THEN
        SIGNAL SQLSTATE '45000' 
            SET MESSAGE_TEXT = 'ROLLBACK REFUSÉ : Des commandes contiennent des coffrets personnalisés. Suppression interdite pour préserver l historique client et comptable.';
    END IF;

    -- 3. Aucun historique de coffret n'existe : exécution sécurisée du rollback
    DROP TABLE IF EXISTS `order_box_flavors`;

    -- Suppression des contraintes et colonnes ajoutées à order_items
    ALTER TABLE `order_items` DROP FOREIGN KEY `fk_order_items_box`;
    ALTER TABLE `order_items` DROP INDEX `idx_order_items_box_id`;
    ALTER TABLE `order_items` 
        DROP COLUMN `box_capacite`,
        DROP COLUMN `box_nom`,
        DROP COLUMN `box_id`,
        DROP COLUMN `item_type`;

    -- Rétablissement de la contrainte NOT NULL sur product_id
    ALTER TABLE `order_items` MODIFY COLUMN `product_id` INT(10) UNSIGNED NOT NULL;

    -- Suppression des tables de formats et de saveurs
    DROP TABLE IF EXISTS `flavors`;
    DROP TABLE IF EXISTS `boxes`;

END$$

DELIMITER ;

-- Exécution de la procédure sécurisée puis nettoyage
CALL `sp_safe_rollback_custom_boxes`();
DROP PROCEDURE IF EXISTS `sp_safe_rollback_custom_boxes`;

