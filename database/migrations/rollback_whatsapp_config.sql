-- ====================================================================
-- ZOUZA SHOP - ROLLBACK PHASE B : Configuration WhatsApp dans atelier_info
-- Fichier : database/migrations/rollback_whatsapp_config.sql
-- Description :
--   Supprime uniquement les colonnes `whatsapp_welcome_message` et
--   `whatsapp_enabled` ajoutées par Phase B, tout en conservant intacte
--   la table `atelier_info`, son champ `whatsapp` et toutes ses données.
-- ====================================================================

SET @has_wa_welcome := (
    SELECT COUNT(*)
    FROM `INFORMATION_SCHEMA`.`COLUMNS`
    WHERE `TABLE_SCHEMA` = DATABASE()
      AND `TABLE_NAME` = 'atelier_info'
      AND `COLUMN_NAME` = 'whatsapp_welcome_message'
);
SET @sql_drop_wa_welcome := IF(
    @has_wa_welcome > 0,
    'ALTER TABLE `atelier_info` DROP COLUMN `whatsapp_welcome_message`',
    'DO 0'
);
PREPARE stmt_drop_wa_welcome FROM @sql_drop_wa_welcome;
EXECUTE stmt_drop_wa_welcome;
DEALLOCATE PREPARE stmt_drop_wa_welcome;

SET @has_wa_enabled := (
    SELECT COUNT(*)
    FROM `INFORMATION_SCHEMA`.`COLUMNS`
    WHERE `TABLE_SCHEMA` = DATABASE()
      AND `TABLE_NAME` = 'atelier_info'
      AND `COLUMN_NAME` = 'whatsapp_enabled'
);
SET @sql_drop_wa_enabled := IF(
    @has_wa_enabled > 0,
    'ALTER TABLE `atelier_info` DROP COLUMN `whatsapp_enabled`',
    'DO 0'
);
PREPARE stmt_drop_wa_enabled FROM @sql_drop_wa_enabled;
EXECUTE stmt_drop_wa_enabled;
DEALLOCATE PREPARE stmt_drop_wa_enabled;
