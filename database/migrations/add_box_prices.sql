-- Migration : ajout du prix dynamique sur les formats de coffrets (boxes.prix)
--             et du snapshot historique sur les lignes de commande (order_items.box_prix)
-- Base cible : zouza_shop (developpement uniquement)

ALTER TABLE `boxes`
    ADD COLUMN `prix` DECIMAL(10,3) NOT NULL DEFAULT 0.000
    COMMENT 'Tarif unitaire du format de coffret en DT'
    AFTER `capacite`;

ALTER TABLE `order_items`
    ADD COLUMN `box_prix` DECIMAL(10,3) NOT NULL DEFAULT 0.000
    COMMENT 'Snapshot historique du tarif du format de coffret applique lors de la commande'
    AFTER `box_capacite`;

-- Contraintes de positivite
ALTER TABLE `boxes`
    ADD CONSTRAINT `chk_boxes_prix_positive` CHECK (`prix` >= 0);

ALTER TABLE `order_items`
    ADD CONSTRAINT `chk_order_items_box_prix_positive` CHECK (`box_prix` >= 0);

-- Tarifs des 7 formats existants
UPDATE `boxes` SET `prix` = 3.500, `updated_at` = NOW() WHERE `capacite` IN (10, 16, 20, 25);
UPDATE `boxes` SET `prix` = 5.000, `updated_at` = NOW() WHERE `capacite` IN (35, 40, 49);

-- Ajout du format manquant Coffret 30 pieces (si absent)
INSERT INTO `boxes` (`nom`, `slug`, `description`, `capacite`, `prix`, `actif`, `created_at`, `updated_at`)
SELECT 'Coffret 30 pièces', 'coffret-30-pieces', NULL, 30, 5.000, 1, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `boxes` WHERE `capacite` = 30);
