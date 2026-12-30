<?php
/**
 * ZOUZA SHOP - Gestionnaire Multilingue (FR / EN / AR)
 *
 * URLs propres :
 * - Français (défaut) : /...
 * - Anglais           : /en/...
 * - Arabe (RTL)       : /ar/...
 */

class Lang
{
    public const DEFAULT_LOCALE = 'fr';
    public const SUPPORTED_LOCALES = ['fr', 'en', 'ar'];
    public const RTL_LOCALES = ['ar'];

    private static string $current = self::DEFAULT_LOCALE;

    /** @var array<string, array<string, string>> */
    private static array $dictionaries = [];

    /**
     * Détecte et extrait le préfixe de langue (/en ou /ar) depuis un chemin normalisé
     * Retourne le chemin interne sans préfixe de langue.
     */
    public static function detectFromPath(string $normalizedPath): string
    {
        $path = '/' . ltrim($normalizedPath, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        foreach (['en', 'ar'] as $loc) {
            if ($path === '/' . $loc) {
                self::$current = $loc;
                return '/';
            }
            if (str_starts_with($path, '/' . $loc . '/')) {
                self::$current = $loc;
                $stripped = substr($path, strlen('/' . $loc));
                return $stripped !== '' ? $stripped : '/';
            }
        }

        self::$current = self::DEFAULT_LOCALE;
        return $path;
    }

    public static function setCurrent(string $locale): void
    {
        self::$current = in_array($locale, self::SUPPORTED_LOCALES, true)
            ? $locale
            : self::DEFAULT_LOCALE;
    }

    public static function current(): string
    {
        return self::$current;
    }

    public static function isRtl(?string $locale = null): bool
    {
        $loc = $locale ?? self::$current;
        return in_array($loc, self::RTL_LOCALES, true);
    }

    public static function dir(?string $locale = null): string
    {
        return self::isRtl($locale) ? 'rtl' : 'ltr';
    }

    public static function ogLocale(?string $locale = null): string
    {
        return match ($locale ?? self::$current) {
            'en'    => 'en_US',
            'ar'    => 'ar_TN',
            default => 'fr_FR',
        };
    }

    /**
     * Génère une URL absolue (ou relative si $absolute = false) pour la langue souhaitée
     */
    public static function url(string $path = '/', ?string $locale = null, bool $absolute = true): string
    {
        $loc = ($locale !== null && in_array($locale, self::SUPPORTED_LOCALES, true))
            ? $locale
            : self::$current;

        $cleanPath = '/' . ltrim($path, '/');
        $prefix = ($loc === self::DEFAULT_LOCALE) ? '' : ('/' . $loc);

        $relative = $prefix . ($cleanPath === '/' ? '/' : $cleanPath);
        if (!$absolute) {
            return $relative;
        }

        $base = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
        return $base . $relative;
    }

    /**
     * Génère les URLs hreflang pour une route interne donnée (ex: '/products' ou '/products/detail?slug=...')
     *
     * @return array<string, string>
     */
    public static function buildHreflangMap(string $internalPathWithQuery): array
    {
        $map = [];
        foreach (self::SUPPORTED_LOCALES as $loc) {
            $map[$loc] = self::url($internalPathWithQuery, $loc, true);
        }
        $map['x-default'] = self::url($internalPathWithQuery, self::DEFAULT_LOCALE, true);
        return $map;
    }

    /**
     * Traduit une clé depuis resources/lang/{locale}.php avec repli français
     */
    public static function get(string $key, array $replace = [], ?string $locale = null): string
    {
        $loc = ($locale !== null && in_array($locale, self::SUPPORTED_LOCALES, true))
            ? $locale
            : self::$current;

        $dict = self::loadDictionary($loc);
        $text = $dict[$key] ?? null;

        if ($text === null && $loc !== self::DEFAULT_LOCALE) {
            $fallback = self::loadDictionary(self::DEFAULT_LOCALE);
            $text = $fallback[$key] ?? $key;
        }

        $result = (string)($text ?? $key);
        foreach ($replace as $k => $v) {
            $result = str_replace(':' . $k, (string)$v, $result);
        }

        return $result;
    }

    /**
     * @return array<string, string>
     */
    private static function loadDictionary(string $locale): array
    {
        if (isset(self::$dictionaries[$locale])) {
            return self::$dictionaries[$locale];
        }

        $root = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__);
        $file = $root . '/resources/lang/' . $locale . '.php';
        if (is_file($file)) {
            $data = require $file;
            if (is_array($data)) {
                self::$dictionaries[$locale] = $data;
                return $data;
            }
        }

        self::$dictionaries[$locale] = [];
        return [];
    }
}

if (!function_exists('__')) {
    function __(string $key, array $replace = []): string
    {
        return Lang::get($key, $replace);
    }
}
