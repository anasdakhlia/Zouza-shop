-- ====================================================================
-- ZOUZA SHOP - MIGRATION PROPOSÉE : Suivi sécurisé des commandes invitées
-- Fichier : database/migrations/add_order_tracking_token.sql
-- Description :
--   Migration SQL 100% additive et non-destructive (MariaDB 10.4+ / MySQL 8.x).
--   1. Ajoute la colonne `tracking_token` (VARCHAR(64) NULL) dans `orders`
--      afin de dissocier l'accès invité de la session PHP courante.
--   2. Ajoute un index unique `uq_orders_tracking_token` sur `tracking_token`.
--   3. Initialise un jeton unique de 64 caractères hexadécimaux pour les
--      commandes historiques existantes sans modifier leurs montants, statuts
--      ni snapshots (`sous_total`, `frais_service`, `frais_livraison`, `total`,
--      `order_items`, `order_box_flavors`).
-- ====================================================================

ALTER TABLE `orders`
    ADD COLUMN `tracking_token` VARCHAR(64) NULL
        COMMENT 'Jeton unique cryptographique pour le suivi invité sécurisé'
        AFTER `reference`,
    ADD UNIQUE INDEX `uq_orders_tracking_token` (`tracking_token`);

-- Backfill sécurisé des commandes existantes dont le jeton est encore NULL
-- Compatible MariaDB 10.4+ et MySQL 8.x (ne modifie aucun snapshot)
UPDATE `orders`
SET `tracking_token` = LOWER(
    SHA2(
        CONCAT(
            UUID(),
            '-',
            `order_id`,
            '-',
            `reference`,
            '-',
            DATE_FORMAT(`date_commande`, '%Y%m%d%H%i%s'),
            '-',
            RAND()
        ),
        256
    )
)
WHERE `tracking_token` IS NULL;
