-- ====================================================================
-- ZOUZA SHOP - MIGRATION : GESTION "À PROPOS" & INFORMATIONS ATELIER
-- Fichier : database/migrations/add_atelier_info.sql
-- Objectif :
--   1. Créer la table atelier_info (configuration unique du projet & lieu)
--      pour gérer dynamiquement les informations de l'atelier en Back Office
--      et les afficher sur la page "À propos" et lors du retrait en atelier.
--   2. Insérer la fiche initiale de l'atelier Sweet Zouzza — By Cyrine
--      uniquement si la table est vide (migration idempotente).
-- ====================================================================

USE `zouza_shop`;

CREATE TABLE IF NOT EXISTS `atelier_info` (
    `atelier_id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `nom_atelier` VARCHAR(150) NOT NULL DEFAULT 'Sweet Zouzza — By Cyrine',
    `slogan` VARCHAR(200) NOT NULL DEFAULT 'Le goût qui fait la différence',
    `histoire` TEXT NOT NULL,
    `adresse` VARCHAR(255) NOT NULL,
    `ville` VARCHAR(100) NOT NULL,
    `horaires` TEXT NOT NULL,
    `telephone` VARCHAR(30) NOT NULL,
    `whatsapp` VARCHAR(30) NULL,
    `email` VARCHAR(191) NOT NULL,
    `google_maps_url` VARCHAR(500) NULL,
    `instructions_retrait` TEXT NULL,
    `image` VARCHAR(255) NULL,
    `instagram_url` VARCHAR(255) NULL,
    `facebook_url` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `atelier_info` (
    `nom_atelier`,
    `slogan`,
    `histoire`,
    `adresse`,
    `ville`,
    `horaires`,
    `telephone`,
    `whatsapp`,
    `email`,
    `google_maps_url`,
    `instructions_retrait`,
    `image`,
    `instagram_url`,
    `facebook_url`
)
SELECT
    'Sweet Zouzza — By Cyrine',
    'Le goût qui fait la différence',
    'Depuis 2008, Sweet Zouzza — By Cyrine perpétue l''art de la Zouza tunisienne faite maison avec passion et exigence. Chaque pièce est préparée à la commande dans notre atelier artisanal à Menzel Bouzelfa (Nabeul) à partir d''ingrédients soigneusement sélectionnés : amandes torréfiées, pistaches fraîches, noisettes, caramel maison et chocolat fin.',
    'Menzel Bouzelfa',
    'Nabeul, Tunisie',
    'Tous les jours sauf le lundi',
    '99324295',
    '21699324295',
    'sweetzouzza@gmail.com',
    NULL,
    'Le retrait gratuit s''effectue directement à notre atelier à Menzel Bouzelfa, Nabeul (ouvert tous les jours sauf le lundi). Après validation de votre commande, notre équipe vous contactera et vous enverra la localisation exacte (lien Google Maps) par WhatsApp au 99 324 295.',
    NULL,
    'https://www.instagram.com/sweetzouzza.bycyrine/',
    'https://www.facebook.com/sweetzouzza.bycyrine/'
WHERE NOT EXISTS (SELECT 1 FROM `atelier_info`);
