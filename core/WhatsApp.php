<?php
/**
 * ZOUZA SHOP - Utilitaire WhatsApp Click to Chat (wa.me)
 *
 * Centralise la normalisation et la validation du numéro WhatsApp de la boutique,
 * l'encodage RFC 3986 des URL officielles https://wa.me/, ainsi que la génération
 * des messages d'accueil et de contact commande sans fuite de données personnelles.
 */

class WhatsApp
{
    public const DEFAULT_SHOP_NAME       = 'Sweet Zouzza — By Cyrine';
    public const DEFAULT_WELCOME_MESSAGE = 'Bonjour Sweet Zouzza — By Cyrine, je souhaite obtenir des renseignements sur vos pâtisseries et commandes.';
    public const MAX_WELCOME_LENGTH      = 500;
    public const MAX_SUGGESTION_LENGTH   = 200;

    /**
     * Valide et normalise un numéro WhatsApp saisi pour un usage wa.me (chiffres E.164 sans + ni 00).
     *
     * @return array{valid: bool, normalized: string, error: ?string}
     */
    public static function validatePhone(?string $raw): array
    {
        $clean = trim((string)($raw ?? ''));

        if ($clean === '') {
            return [
                'valid'      => false,
                'normalized' => '',
                'error'      => 'Le numéro WhatsApp de la boutique est obligatoire lorsque WhatsApp est activé.',
            ];
        }

        if (mb_strlen($clean) > 30 || !preg_match('/^\+?[0-9\s\-().]{6,30}$/', $clean)) {
            return [
                'valid'      => false,
                'normalized' => '',
                'error'      => 'Format invalide : utilisez uniquement des chiffres, espaces, tirets ou un + initial (ex: 99324295 ou +216 99 324 295).',
            ];
        }

        $digits = preg_replace('/\D+/', '', $clean) ?? '';
        if (str_starts_with($digits, '00') && strlen($digits) > 2) {
            $digits = substr($digits, 2);
        }

        // Format local tunisien à 8 chiffres (ex: 99 324 295 -> 21699324295)
        if (strlen($digits) === 8 && preg_match('/^[2-9][0-9]{7}$/', $digits)) {
            $digits = '216' . $digits;
        }

        if (str_starts_with($digits, '216')) {
            if (!preg_match('/^216[2-9][0-9]{7}$/', $digits)) {
                return [
                    'valid'      => false,
                    'normalized' => '',
                    'error'      => 'Numéro tunisien invalide : renseignez 8 chiffres valides (ex: 99 324 295 ou +216 99 324 295).',
                ];
            }
        } elseif (!preg_match('/^[1-9][0-9]{7,14}$/', $digits)) {
            return [
                'valid'      => false,
                'normalized' => '',
                'error'      => 'Le numéro WhatsApp doit contenir entre 8 et 15 chiffres internationaux valides (sans zéro initial).',
            ];
        }

        return [
            'valid'      => true,
            'normalized' => $digits,
            'error'      => null,
        ];
    }

    /**
     * Retourne uniquement les chiffres E.164 du numéro s'il est valide, sinon chaîne vide.
     */
    public static function normalizeNumber(?string $raw): string
    {
        $res = self::validatePhone($raw);
        return $res['valid'] ? $res['normalized'] : '';
    }

    /**
     * Formate un numéro WhatsApp pour un affichage local lisible sans indicatif (ex: 99 324 295).
     */
    public static function formatDisplayNumber(?string $raw): string
    {
        $digits = self::normalizeNumber($raw);
        if ($digits === '') {
            return '';
        }

        if (preg_match('/^216(\d{2})(\d{3})(\d{3})$/', $digits, $m)) {
            return $m[1] . ' ' . $m[2] . ' ' . $m[3];
        }

        return '+' . $digits;
    }

    /**
     * Indique si l'intégration WhatsApp est active et correctement configurée pour le Front Office.
     */
    public static function isEnabled(array $config): bool
    {
        $enabled = !isset($config['whatsapp_enabled']) || (int)$config['whatsapp_enabled'] === 1;
        return $enabled && self::normalizeNumber((string)($config['whatsapp'] ?? '')) !== '';
    }

    /**
     * Construit une URL officielle WhatsApp Click to Chat (https://wa.me/{numero}?text=...).
     */
    public static function buildUrl(?string $rawNumber, string $message = ''): string
    {
        $digits = self::normalizeNumber($rawNumber);
        if ($digits === '') {
            return '';
        }

        $url = 'https://wa.me/' . $digits;
        $cleanMessage = trim($message);
        if ($cleanMessage !== '') {
            $url .= '?text=' . rawurlencode($cleanMessage);
        }

        return $url;
    }

    /**
     * Nettoie une valeur dynamique insérée sur une seule ligne de message WhatsApp.
     */
    public static function sanitizeInlineText(?string $value, int $maxLength = 120): string
    {
        $clean = str_replace(["\r", "\n", "\t"], ' ', (string)($value ?? ''));
        $clean = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $clean) ?? '';
        $clean = trim(preg_replace('/\s{2,}/u', ' ', $clean) ?? '');

        if ($clean !== '' && mb_strlen($clean) > $maxLength) {
            $clean = mb_substr($clean, 0, $maxLength);
        }

        return $clean;
    }

    /**
     * Retourne le message d'accueil général configuré (avec repli par défaut).
     */
    public static function buildWelcomeMessage(array $config): string
    {
        $custom = trim((string)($config['whatsapp_welcome_message'] ?? ''));
        return $custom !== '' ? $custom : self::DEFAULT_WELCOME_MESSAGE;
    }

    /**
     * Retourne l'URL Click to Chat du bouton flottant Front Office (vide si désactivé ou invalide).
     */
    public static function buildFloatingContactUrl(array $config): string
    {
        if (!self::isEnabled($config)) {
            return '';
        }

        return self::buildUrl(
            (string)($config['whatsapp'] ?? ''),
            self::buildWelcomeMessage($config)
        );
    }

    /**
     * Prépare le message prérempli pour contacter la boutique au sujet d'une commande.
     * Exclut strictement adresse, ville, email, téléphone client et données internes.
     */
    public static function buildOrderMessage(array $order, array $config, string $trackingUrl = ''): string
    {
        $shopName = self::sanitizeInlineText((string)($config['nom_atelier'] ?? ''), 120);
        if ($shopName === '') {
            $shopName = self::DEFAULT_SHOP_NAME;
        }

        $reference  = self::sanitizeInlineText((string)($order['reference'] ?? ''), 40);
        $clientName = self::sanitizeInlineText(
            trim((string)($order['prenom_client'] ?? '') . ' ' . (string)($order['nom_client'] ?? '')),
            120
        );

        $lines = [
            "Bonjour {$shopName},",
        ];

        if ($reference !== '' && $clientName !== '') {
            $lines[] = "Je vous contacte au sujet de ma commande #{$reference} (Client : {$clientName}).";
        } elseif ($reference !== '') {
            $lines[] = "Je vous contacte au sujet de ma commande #{$reference}.";
        } else {
            $lines[] = "Je vous contacte au sujet de ma commande.";
        }

        $lines[] = "Pouvez-vous me confirmer la prise en charge et le suivi ?";

        $cleanUrl = trim($trackingUrl);
        if (
            $cleanUrl !== ''
            && (str_starts_with($cleanUrl, 'http://') || str_starts_with($cleanUrl, 'https://'))
            && filter_var($cleanUrl, FILTER_VALIDATE_URL) !== false
        ) {
            $lines[] = "Lien de suivi : {$cleanUrl}";
        }

        return implode("\n", $lines);
    }

    /**
     * Retourne l'icône SVG WhatsApp sans duplication entre vues
     */
    public static function iconSvg(int $size = 20): string
    {
        $s = max(12, min(48, $size));
        return '<svg viewBox="0 0 32 32" width="' . $s . '" height="' . $s . '" fill="currentColor" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">'
             . '<path d="M16.01 3.2C8.94 3.2 3.2 8.94 3.2 16.01c0 2.26.59 4.46 1.71 6.4L3.09 29l6.77-1.78a12.76 12.76 0 0 0 6.15 1.57h.01c7.07 0 12.81-5.74 12.81-12.81 0-3.42-1.33-6.64-3.75-9.06A12.74 12.74 0 0 0 16.01 3.2Zm7.46 18.18c-.32.9-1.85 1.72-2.55 1.82-.65.1-1.48.14-2.38-.15-.55-.18-1.26-.41-2.16-.8-3.8-1.64-6.28-5.47-6.47-5.72-.19-.25-1.55-2.06-1.55-3.94 0-1.88.98-2.8 1.33-3.18.35-.38.76-.48 1.01-.48.25 0 .5 0 .72.01.23.01.54-.09.85.65.32.76 1.08 2.63 1.18 2.82.1.19.16.41.03.66-.13.25-.19.41-.38.63-.19.22-.4.5-.57.67-.19.19-.39.4-.17.78.22.38.98 1.62 2.11 2.62 1.45 1.29 2.68 1.69 3.06 1.88.38.19.6.16.82-.1.22-.25.95-1.11 1.2-1.49.25-.38.51-.32.85-.19.35.13 2.21 1.04 2.59 1.23.38.19.63.28.72.44.1.16.1.92-.22 1.82Z"/>'
             . '</svg>';
    }

    /**
     * Prépare le message prérempli pour une suggestion client de saveur ou produit.
     */
    public static function buildSuggestionMessage(string $suggestion, array $config): string
    {
        $shopName = self::sanitizeInlineText((string)($config['nom_atelier'] ?? ''), 120);
        if ($shopName === '') {
            $shopName = self::DEFAULT_SHOP_NAME;
        }

        $cleanSuggestion = self::sanitizeInlineText($suggestion, self::MAX_SUGGESTION_LENGTH);
        if ($cleanSuggestion === '') {
            return '';
        }

        return "Bonjour {$shopName},\n"
             . "Je souhaite suggérer une nouvelle saveur ou un nouveau produit : \"{$cleanSuggestion}\".";
    }

    /**
     * Retourne l'URL Click to Chat préremplie pour une suggestion client (vide si désactivé ou invalide).
     */
    public static function buildSuggestionUrl(string $suggestion, array $config): string
    {
        if (!self::isEnabled($config)) {
            return '';
        }

        $message = self::buildSuggestionMessage($suggestion, $config);
        if ($message === '') {
            return '';
        }

        return self::buildUrl(
            (string)($config['whatsapp'] ?? ''),
            $message
        );
    }

    /**
     * Retourne l'URL Click to Chat préremplie pour une commande (vide si désactivé ou invalide).
     */
    public static function buildOrderContactUrl(array $config, array $order, string $trackingUrl = ''): string
    {
        if (!self::isEnabled($config)) {
            return '';
        }

        return self::buildUrl(
            (string)($config['whatsapp'] ?? ''),
            self::buildOrderMessage($order, $config, $trackingUrl)
        );
    }
}
