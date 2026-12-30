-- ====================================================================
-- ZOUZA SHOP - Migration Multilingue & SEO (FR / EN / AR)
-- Base cible : zouza_shop uniquement
-- Non destructif : n'altère aucune table ou commande historique existante
-- ====================================================================

CREATE TABLE IF NOT EXISTS `category_translations` (
    `category_id` INT UNSIGNED NOT NULL,
    `locale` ENUM('fr', 'en', 'ar') NOT NULL,
    `nom` VARCHAR(120) NOT NULL,
    `slug` VARCHAR(140) NOT NULL,
    `description` TEXT NULL,
    `seo_title` VARCHAR(180) NULL,
    `meta_description` VARCHAR(255) NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`category_id`, `locale`),
    UNIQUE KEY `uniq_cat_locale_slug` (`locale`, `slug`),
    CONSTRAINT `fk_cat_trans_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_translations` (
    `product_id` INT UNSIGNED NOT NULL,
    `locale` ENUM('fr', 'en', 'ar') NOT NULL,
    `nom` VARCHAR(160) NOT NULL,
    `slug` VARCHAR(180) NOT NULL,
    `description` TEXT NULL,
    `seo_title` VARCHAR(180) NULL,
    `meta_description` VARCHAR(255) NULL,
    `alt_text` VARCHAR(200) NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`product_id`, `locale`),
    UNIQUE KEY `uniq_prod_locale_slug` (`locale`, `slug`),
    CONSTRAINT `fk_prod_trans_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `box_translations` (
    `box_id` INT UNSIGNED NOT NULL,
    `locale` ENUM('fr', 'en', 'ar') NOT NULL,
    `nom` VARCHAR(140) NOT NULL,
    `slug` VARCHAR(160) NOT NULL,
    `description` TEXT NULL,
    `seo_title` VARCHAR(180) NULL,
    `meta_description` VARCHAR(255) NULL,
    `alt_text` VARCHAR(200) NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`box_id`, `locale`),
    UNIQUE KEY `uniq_box_locale_slug` (`locale`, `slug`),
    CONSTRAINT `fk_box_trans_box` FOREIGN KEY (`box_id`) REFERENCES `boxes` (`box_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `predefined_box_translations` (
    `predefined_box_id` INT UNSIGNED NOT NULL,
    `locale` ENUM('fr', 'en', 'ar') NOT NULL,
    `nom` VARCHAR(160) NOT NULL,
    `description` TEXT NULL,
    `seo_title` VARCHAR(180) NULL,
    `meta_description` VARCHAR(255) NULL,
    `alt_text` VARCHAR(200) NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`predefined_box_id`, `locale`),
    CONSTRAINT `fk_pb_trans_predefined_box` FOREIGN KEY (`predefined_box_id`) REFERENCES `predefined_boxes` (`predefined_box_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `atelier_translations` (
    `atelier_id` INT UNSIGNED NOT NULL,
    `locale` ENUM('fr', 'en', 'ar') NOT NULL,
    `nom_atelier` VARCHAR(160) NOT NULL,
    `slogan` VARCHAR(255) NULL,
    `histoire` TEXT NULL,
    `horaires` VARCHAR(255) NULL,
    `instructions_retrait` TEXT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`atelier_id`, `locale`),
    CONSTRAINT `fk_atelier_trans_atelier` FOREIGN KEY (`atelier_id`) REFERENCES `atelier_info` (`atelier_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
