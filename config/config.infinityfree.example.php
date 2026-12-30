<?php
/**
 * ZOUZA SHOP - Modèle de Configuration Production InfinityFree (SANS SECRETS)
 *
 * Instructions pour le futur transfert sur InfinityFree :
 * 1. Copiez ce fichier vers `config/config.local.php` DANS le dossier `htdocs` d'InfinityFree uniquement.
 * 2. Remplacez les valeurs DB_* ci-dessous par vos vrais paramètres affichés dans
 *    InfinityFree -> Hosting Account -> MySQL Databases.
 * 3. Ne commitez JAMAIS `config/config.local.php` dans Git et ne le laissez pas hors du serveur cible.
 */

// 1. Environnement production (masque les erreurs PHP détaillées aux visiteurs)
define('APP_ENV', 'production');

// 2. Domaine définitif & HTTPS forcé
// Activer FORCE_HTTPS à true uniquement une fois le certificat SSL installé sur InfinityFree
define('FORCE_HTTPS', true);
define('BASE_URL', 'https://sweetzouzza.com');

// 3. Fuseau horaire, session admin & journalisation locale privée (protégée par logs/.htaccess)
define('APP_TIMEZONE', 'Africa/Tunis');
define('ADMIN_SESSION_IDLE_TIMEOUT', 1800);
define('APP_LOG_FILE', dirname(__DIR__) . '/logs/php_errors.log');

// 4. Paramètres MySQL InfinityFree (NE PAS UTILISER 127.0.0.1 sur InfinityFree !)
// Exemple Hostname : sqlXXX.infinityfree.com (voir votre panneau InfinityFree)
define('DB_HOST', 'REMPLACER_PAR_MYSQL_HOSTNAME_INFINITYFREE');
define('DB_PORT', '3306');
define('DB_NAME', 'REMPLACER_PAR_NOM_BASE_INFINITYFREE');
define('DB_USER', 'REMPLACER_PAR_UTILISATEUR_INFINITYFREE');
define('DB_PASS', 'REMPLACER_PAR_MOT_DE_PASSE_MYSQL_INFINITYFREE');
define('DB_CHARSET', 'utf8mb4');

// 5. Tracking & Analytics (optionnels — laisser vides tant que non configurés)
define('GA4_MEASUREMENT_ID', '');
define('META_PIXEL_ID', '');

// 6. Meta WhatsApp Cloud API (laisser vide — Click to Chat WhatsApp fonctionne sans API Cloud)
define('META_WHATSAPP_ACCESS_TOKEN', '');
define('META_WHATSAPP_APP_SECRET', '');
define('META_WHATSAPP_WEBHOOK_VERIFY_TOKEN', '');
define('META_WHATSAPP_PHONE_NUMBER_ID', '');
define('META_WHATSAPP_BUSINESS_ACCOUNT_ID', '');
define('META_WHATSAPP_API_VERSION', 'v21.0');
