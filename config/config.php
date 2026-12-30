<?php
/**
 * ZOUZA SHOP - Configuration Generale
 *
 * Hierarchie de configuration (sans exposer de secrets dans Git) :
 * 1. Fichier local/serveur non versionne `config/config.local.php` (prioritaire s'il definit des constantes)
 * 2. Variables d'environnement serveur ($_ENV / getenv())
 * 3. Fichier `.env` a la racine s'il existe (non versionne)
 * 4. Valeurs de repli securisees pour le developpement local XAMPP
 */

// 0. Racine physique du projet sur le serveur
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

// 0b. Chargement optionnel d'un fichier .env non versionne sans ecraser les variables systeme
(static function (): void {
    $dotEnvFile = ROOT_PATH . '/.env';
    if (!is_file($dotEnvFile) || !is_readable($dotEnvFile)) {
        return;
    }

    $lines = file($dotEnvFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!is_array($lines)) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }

        [$rawKey, $rawVal] = explode('=', $trimmed, 2);
        $key = trim($rawKey);
        if ($key === '' || preg_match('/^[A-Z0-9_]+$/', $key) !== 1) {
            continue;
        }

        // Ne jamais ecraser une variable d'environnement deja fournie par le serveur/OS
        if (array_key_exists($key, $_ENV) || getenv($key) !== false) {
            continue;
        }

        $val = trim($rawVal);
        $len = strlen($val);
        if ($len >= 2 && (($val[0] === '"' && $val[$len - 1] === '"') || ($val[0] === "'" && $val[$len - 1] === "'"))) {
            $val = substr($val, 1, -1);
        }

        $_ENV[$key] = $val;
    }
})();

if (!function_exists('appEnv')) {
    /**
     * Lit un parametre depuis les variables d'environnement ($_ENV ou getenv) avec repli.
     */
    function appEnv(string $name, ?string $default = null, bool $allowEmpty = false): ?string
    {
        if (array_key_exists($name, $_ENV) && is_string($_ENV[$name])) {
            $val = trim($_ENV[$name]);
            if ($allowEmpty || $val !== '') {
                return $val;
            }
        }

        $env = getenv($name);
        if (is_string($env)) {
            $val = trim($env);
            if ($allowEmpty || $val !== '') {
                return $val;
            }
        }

        return $default;
    }
}

// 1. Chargement de la configuration locale personnalisee si elle existe
// (config.local.php est exclu de Git par .gitignore pour proteger les identifiants)
$localConfigFile = __DIR__ . '/config.local.php';
if (file_exists($localConfigFile)) {
    require_once $localConfigFile;
}

// 2. Definition de l'environnement ('development' ou 'production')
// En local sans surcharge, reste par defaut sur 'development'.
// Toute valeur inconnue bascule par securite vers 'production' afin de ne jamais divulguer d'erreurs.
if (!defined('APP_ENV')) {
    $rawEnv = strtolower((string)appEnv('APP_ENV', 'development'));
    if (in_array($rawEnv, ['development', 'dev', 'local'], true)) {
        define('APP_ENV', 'development');
    } elseif (in_array($rawEnv, ['production', 'prod'], true)) {
        define('APP_ENV', 'production');
    } else {
        define('APP_ENV', 'production');
    }
}

// 2b. Forcage HTTPS explicite (recommande derriere un proxy TLS en production)
if (!defined('FORCE_HTTPS')) {
    $rawForceHttps = strtolower((string)appEnv('FORCE_HTTPS', 'false'));
    define('FORCE_HTTPS', in_array($rawForceHttps, ['1', 'true', 'yes', 'on'], true));
}

// 2c. Fuseau horaire applicatif et delai d'expiration d'inactivite admin (en secondes)
if (!defined('APP_TIMEZONE')) {
    define('APP_TIMEZONE', appEnv('APP_TIMEZONE', 'Africa/Tunis') ?? 'Africa/Tunis');
}
@date_default_timezone_set(APP_TIMEZONE);

if (!defined('ADMIN_SESSION_IDLE_TIMEOUT')) {
    $rawIdleTimeout = appEnv('ADMIN_SESSION_IDLE_TIMEOUT', '1800');
    $parsedTimeout  = filter_var($rawIdleTimeout, FILTER_VALIDATE_INT);
    $idleTimeout    = ($parsedTimeout !== false && $parsedTimeout >= 300) ? $parsedTimeout : 1800;
    define('ADMIN_SESSION_IDLE_TIMEOUT', $idleTimeout);
}

if (!function_exists('isHttpsRequest')) {
    /**
     * Detecte si la requete courante est en HTTPS (direct ou via reverse proxy TLS / FORCE_HTTPS).
     */
    function isHttpsRequest(): bool
    {
        if (defined('FORCE_HTTPS') && FORCE_HTTPS === true) {
            return true;
        }

        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }

        if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
            return true;
        }

        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower(trim((string)$_SERVER['HTTP_X_FORWARDED_PROTO'])) === 'https') {
            return true;
        }

        if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower(trim((string)$_SERVER['HTTP_X_FORWARDED_SSL'])) === 'on') {
            return true;
        }

        if (!empty($_SERVER['HTTP_CF_VISITOR']) && str_contains((string)$_SERVER['HTTP_CF_VISITOR'], '"scheme":"https"')) {
            return true;
        }

        return false;
    }
}

// 3. Parametres generaux du site
if (!defined('APP_NAME'))              define('APP_NAME', appEnv('APP_NAME', 'Zouza Shop') ?? 'Zouza Shop');
if (!defined('APP_TAGLINE'))           define('APP_TAGLINE', 'Patisserie Artisanale Tunisienne');
if (!defined('APP_CURRENCY'))          define('APP_CURRENCY', 'TND');
if (!defined('APP_CURRENCY_DECIMALS')) define('APP_CURRENCY_DECIMALS', 3);
if (!defined('APP_CURRENCY_SYMBOL'))   define('APP_CURRENCY_SYMBOL', 'DT');

// 3b. Identifiants optionnels de suivi marketing (actifs uniquement en production si renseignes)
if (!defined('GA4_MEASUREMENT_ID'))    define('GA4_MEASUREMENT_ID', trim((string)(appEnv('GA4_MEASUREMENT_ID', '') ?? '')));
if (!defined('META_PIXEL_ID'))         define('META_PIXEL_ID', trim((string)(appEnv('META_PIXEL_ID', '') ?? '')));

// 4. Detection de l'URL de base (en production, definir BASE_URL explicitement via env ou config.local.php)
if (!defined('BASE_URL')) {
    $envBaseUrl = appEnv('BASE_URL');
    if ($envBaseUrl !== null) {
        define('BASE_URL', rtrim($envBaseUrl, '/'));
    } elseif (PHP_SAPI === 'cli') {
        define('BASE_URL', 'http://localhost');
    } else {
        $protocol = isHttpsRequest() ? 'https://' : 'http://';
        $rawHost  = trim((string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $host     = (preg_match('/^([a-zA-Z0-9.\-]+|\[[0-9a-fA-F:]+\])(:\d{1,5})?$/', $rawHost) === 1)
            ? $rawHost
            : 'localhost';
        $rawDir    = dirname($_SERVER['SCRIPT_NAME'] ?? '');
        $scriptDir = str_replace('\\', '/', $rawDir);
        if ($scriptDir === '.' || $scriptDir === '/') {
            $scriptDir = '';
        } elseif ($scriptDir !== '' && !str_starts_with($scriptDir, '/')) {
            $scriptDir = '/' . $scriptDir;
        }
        $baseUrl = rtrim($protocol . $host . $scriptDir, '/');
        define('BASE_URL', $baseUrl);
    }
}

// 5. Parametres de la base de donnees (env / config.local.php, sinon XAMPP local)
if (!defined('DB_HOST'))    define('DB_HOST', appEnv('DB_HOST', '127.0.0.1') ?? '127.0.0.1');
if (!defined('DB_PORT'))    define('DB_PORT', appEnv('DB_PORT', '3306') ?? '3306');
if (!defined('DB_NAME'))    define('DB_NAME', appEnv('DB_NAME', 'zouza_shop') ?? 'zouza_shop');
if (!defined('DB_USER'))    define('DB_USER', appEnv('DB_USER', 'root') ?? 'root');
if (!defined('DB_PASS'))    define('DB_PASS', appEnv('DB_PASS', '', true) ?? '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', appEnv('DB_CHARSET', 'utf8mb4') ?? 'utf8mb4');

// 6. Gestion de l'affichage et de la journalisation des erreurs selon l'environnement
if (!defined('APP_LOG_FILE')) {
    define('APP_LOG_FILE', appEnv('APP_LOG_FILE', ROOT_PATH . '/logs/php_errors.log') ?? (ROOT_PATH . '/logs/php_errors.log'));
}

ini_set('log_errors', '1');
$logDir = dirname(APP_LOG_FILE);
if (!is_dir($logDir)) {
    @mkdir($logDir, 0750, true);
}
if (is_dir($logDir) && is_writable($logDir) && (!file_exists(APP_LOG_FILE) || is_writable(APP_LOG_FILE))) {
    ini_set('error_log', APP_LOG_FILE);
}

if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    ini_set('html_errors', PHP_SAPI === 'cli' ? '0' : '1');
    error_reporting(E_ALL);
} else {
    // En production : ne jamais afficher d'erreurs aux visiteurs, mais continuer a tout journaliser.
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    ini_set('html_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);
}

// 7. Fonctions d'aide globales (Helpers)
if (!function_exists('e')) {
    /**
     * Échappe une chaîne de caractères pour un affichage HTML sécurisé (anti-XSS)
     */
    function e(?string $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('formatPrice')) {
    /**
     * Formate un montant dans la devise de la boutique (Dinar Tunisien avec 3 décimales)
     */
    function formatPrice(float|int|string $price): string
    {
        $decimals = defined('APP_CURRENCY_DECIMALS') ? APP_CURRENCY_DECIMALS : 3;
        $symbol   = defined('APP_CURRENCY_SYMBOL') ? APP_CURRENCY_SYMBOL : 'DT';
        return number_format((float)$price, $decimals, '.', ' ') . ' ' . $symbol;
    }
}
