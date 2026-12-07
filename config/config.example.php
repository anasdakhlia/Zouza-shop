<?php
/**
 * ZOUZA SHOP - Exemple de Configuration Locale / Production
 *
 * Ce fichier sert de modele pour `config/config.local.php` (ignore par Git).
 * Sur l'hebergement de production, vous pouvez utiliser soit :
 *   Option A : copier ce fichier en `config/config.local.php` et decommenter vos valeurs
 *   Option B : definir des variables d'environnement serveur (.env, Apache SetEnv, cPanel, PHP-FPM)
 *
 * IMPORTANT : ne commitez JAMAIS `config/config.local.php` ni `.env` dans Git.
 */

// 1. Environnement d'execution ('development' en local, 'production' en ligne)
// define('APP_ENV', 'production');

// 2. Forcage HTTPS et URL canonique publique (fortement recommande en production, sans slash final)
// define('FORCE_HTTPS', true);
// define('BASE_URL', 'https://www.exemple-sweetzouzza.tn');

// 3. Fuseau horaire applicatif, expiration session admin et fichier de journalisation PHP (optionnels)
// define('APP_TIMEZONE', 'Africa/Tunis');
// define('ADMIN_SESSION_IDLE_TIMEOUT', 1800);
// define('APP_LOG_FILE', dirname(__DIR__) . '/logs/php_errors.log');

// 4. Parametres de connexion MySQL / MariaDB
// define('DB_HOST', '127.0.0.1');
// define('DB_PORT', '3306');
// define('DB_NAME', 'zouza_shop');
// define('DB_USER', 'root');
// define('DB_PASS', '');
// define('DB_CHARSET', 'utf8mb4');

// 5. Parametres secrets Meta WhatsApp Business Platform (Cloud API - a configurer uniquement plus tard)
// IMPORTANT : ne jamais commiter de vrais jetons ou secrets dans Git.
// define('META_WHATSAPP_ACCESS_TOKEN', '');
// define('META_WHATSAPP_APP_SECRET', '');
// define('META_WHATSAPP_WEBHOOK_VERIFY_TOKEN', '');
// define('META_WHATSAPP_PHONE_NUMBER_ID', '');
// define('META_WHATSAPP_BUSINESS_ACCOUNT_ID', '');
// define('META_WHATSAPP_API_VERSION', 'v21.0');
