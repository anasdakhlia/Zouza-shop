-- Rollback : suppression des colonnes boxes.prix et order_items.box_prix
-- Ne supprime aucune commande ni aucun format existant

ALTER TABLE `order_items`
    DROP CHECK `chk_order_items_box_prix_positive`,
    DROP COLUMN `box_prix`;

ALTER TABLE `boxes`
    DROP CHECK `chk_boxes_prix_positive`,
    DROP COLUMN `prix`;
