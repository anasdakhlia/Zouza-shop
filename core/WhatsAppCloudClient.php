<?php
/**
 * ZOUZA SHOP - Client Officiel Meta WhatsApp Business Platform (Cloud API)
 *
 * Gère exclusivement les échanges officiels HTTPS avec Graph API Meta :
 *   POST https://graph.facebook.com/{api_version}/{phone_number_id}/messages
 * ainsi que la vérification des signatures Webhook X-Hub-Signature-256.
 *
 * Aucun secret n'est stocké dans cette classe : ils sont lus uniquement
 * depuis les variables d'environnement serveur ou config/config.local.php.
 */

class WhatsAppCloudClient
{
    public const DEFAULT_API_VERSION = 'v21.0';
    private const GRAPH_BASE_URL     = 'https://graph.facebook.com';
    private const REQUEST_TIMEOUT    = 15;
    private const CONNECT_TIMEOUT    = 5;

    /** @var callable|null */
    private $httpTransport;

    /**
     * @param callable|null $httpTransport Transport HTTP injectable pour les tests unitaires/simulation
     *                                     Signature: fn(string $url, array $headers, string $jsonBody): array{status: int, body: string, error: string}
     */
    public function __construct(?callable $httpTransport = null)
    {
        $this->httpTransport = $httpTransport;
    }

    /**
     * Résout une configuration serveur (variable d'environnement prioritaire, sinon constante PHP)
     */
    public static function getServerSetting(string $name): string
    {
        if (isset($_ENV[$name]) && is_string($_ENV[$name]) && trim($_ENV[$name]) !== '') {
            return trim($_ENV[$name]);
        }

        $env = getenv($name);
        if (is_string($env) && trim($env) !== '') {
            return trim($env);
        }

        if (defined($name)) {
            $val = constant($name);
            if (is_string($val) && trim($val) !== '') {
                return trim($val);
            }
        }

        return '';
    }

    /**
     * Indique la source d'un paramètre serveur sans exposer la valeur brute
     */
    public static function getSecretMaskInfo(string $name): array
    {
        $source = 'non_configuré';
        $val    = '';

        if (isset($_ENV[$name]) && is_string($_ENV[$name]) && trim($_ENV[$name]) !== '') {
            $source = 'env';
            $val    = trim($_ENV[$name]);
        } elseif (is_string($g = getenv($name)) && trim($g) !== '') {
            $source = 'env';
            $val    = trim($g);
        } elseif (defined($name) && is_string($c = constant($name)) && trim($c) !== '') {
            $source = 'config.local.php';
            $val    = trim($c);
        }

        $configured = ($val !== '');
        $masked     = 'Non configuré';
        if ($configured) {
            $len    = strlen($val);
            $masked = $len >= 8 ? ('****' . substr($val, -4)) : '****';
        }

        return [
            'configured' => $configured,
            'source'     => $source,
            'masked'     => $masked,
        ];
    }

    public static function isValidApiVersion(string $version): bool
    {
        return preg_match('/^v[1-9][0-9]*\.[0-9]+$/', trim($version)) === 1;
    }

    public static function isValidMetaNumericId(string $id): bool
    {
        return preg_match('/^[0-9]{5,40}$/', trim($id)) === 1;
    }

    /**
     * Vérifie la signature officielle Meta X-Hub-Signature-256 en temps constant
     */
    public static function verifyWebhookSignature(string $rawBody, ?string $signatureHeader, string $appSecret): bool
    {
        $cleanSecret = trim($appSecret);
        $cleanHeader = trim((string)$signatureHeader);

        if ($cleanSecret === '' || $cleanHeader === '' || !str_starts_with($cleanHeader, 'sha256=')) {
            return false;
        }

        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $cleanSecret);
        return hash_equals($expected, $cleanHeader);
    }

    /**
     * Construit le payload officiel Meta Cloud API pour un message modèle (Utility Template)
     *
     * @param string[] $bodyParameters Paramètres positionnels {{1}}, {{2}}, ...
     */
    public function buildTemplatePayload(
        string $recipientPhoneE164,
        string $templateName,
        string $languageCode,
        array $bodyParameters = []
    ): array {
        $components = [];
        if (!empty($bodyParameters)) {
            $params = [];
            foreach ($bodyParameters as $val) {
                $params[] = [
                    'type' => 'text',
                    'text' => (string)$val,
                ];
            }
            $components[] = [
                'type'       => 'body',
                'parameters' => $params,
            ];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type'    => 'individual',
            'to'                => $recipientPhoneE164,
            'type'              => 'template',
            'template'          => [
                'name'     => trim($templateName),
                'language' => [
                    'code' => trim($languageCode) !== '' ? trim($languageCode) : 'fr',
                ],
            ],
        ];

        if (!empty($components)) {
            $payload['template']['components'] = $components;
        }

        return $payload;
    }

    /**
     * Envoie un message modèle via l'API officielle Meta Cloud API.
     * Retourne accepted=true UNIQUEMENT si Meta répond 2xx ET fournit un messages[0].id valide.
     *
     * @return array{
     *   accepted: bool,
     *   retryable: bool,
     *   http_status: int,
     *   meta_message_id: ?string,
     *   error_code: ?string,
     *   error_message: ?string
     * }
     */
    public function sendTemplateMessage(
        string $phoneNumberId,
        string $accessToken,
        string $apiVersion,
        string $recipientPhoneE164,
        string $templateName,
        string $languageCode,
        array $bodyParameters = []
    ): array {
        $cleanPhoneId   = trim($phoneNumberId);
        $cleanToken     = trim($accessToken);
        $cleanVersion   = trim($apiVersion) !== '' ? trim($apiVersion) : self::DEFAULT_API_VERSION;
        $cleanRecipient = trim($recipientPhoneE164);
        $cleanTemplate  = trim($templateName);

        if (!self::isValidMetaNumericId($cleanPhoneId)) {
            return $this->errorResult(false, 0, 'INVALID_PHONE_NUMBER_ID', 'Identifiant Meta Phone Number ID manquant ou invalide.');
        }

        if ($cleanToken === '') {
            return $this->errorResult(false, 0, 'MISSING_ACCESS_TOKEN', 'Jeton d\'accès Meta (META_WHATSAPP_ACCESS_TOKEN) absent côté serveur.');
        }

        if (!self::isValidApiVersion($cleanVersion)) {
            return $this->errorResult(false, 0, 'INVALID_API_VERSION', 'Version Graph API Meta invalide (ex: v21.0).');
        }

        if (preg_match('/^[1-9][0-9]{7,14}$/', $cleanRecipient) !== 1) {
            return $this->errorResult(false, 0, 'INVALID_RECIPIENT_PHONE', 'Numéro destinataire non conforme au format E.164.');
        }

        if ($cleanTemplate === '' || preg_match('/^[a-z0-9_]{1,128}$/', $cleanTemplate) !== 1) {
            return $this->errorResult(false, 0, 'INVALID_TEMPLATE_NAME', 'Nom de modèle Meta invalide (minuscules, chiffres et _ uniquement).');
        }

        $url = self::GRAPH_BASE_URL . '/' . $cleanVersion . '/' . $cleanPhoneId . '/messages';
        $payload = $this->buildTemplatePayload($cleanRecipient, $cleanTemplate, $languageCode, $bodyParameters);
        $jsonBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (!is_string($jsonBody)) {
            return $this->errorResult(false, 0, 'JSON_ENCODE_ERROR', 'Impossible d\'encoder la requête Cloud API.');
        }

        $headers = [
            'Authorization: Bearer ' . $cleanToken,
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        $response = $this->dispatchHttpPost($url, $headers, $jsonBody);
        $httpStatus = (int)($response['status'] ?? 0);
        $curlError  = trim((string)($response['error'] ?? ''));
        $rawBody    = (string)($response['body'] ?? '');

        if ($curlError !== '' || $httpStatus === 0) {
            return $this->errorResult(
                true,
                $httpStatus,
                'HTTP_TRANSPORT_ERROR',
                $this->sanitizeErrorMessage($curlError !== '' ? $curlError : 'Erreur réseau lors de l\'appel Meta Cloud API.', $cleanToken)
            );
        }

        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            $retryable = ($httpStatus >= 500 || $httpStatus === 429);
            return $this->errorResult(
                $retryable,
                $httpStatus,
                'INVALID_API_RESPONSE',
                'Réponse JSON Meta invalide (HTTP ' . $httpStatus . ').'
            );
        }

        // Acceptation stricte : HTTP 2xx + identifiant wamid retourné dans messages[0].id
        $wamid = $decoded['messages'][0]['id'] ?? null;
        if ($httpStatus >= 200 && $httpStatus < 300 && is_string($wamid) && trim($wamid) !== '') {
            return [
                'accepted'        => true,
                'retryable'       => false,
                'http_status'     => $httpStatus,
                'meta_message_id' => trim($wamid),
                'error_code'      => null,
                'error_message'   => null,
            ];
        }

        $metaErrCode = isset($decoded['error']['code']) ? (string)$decoded['error']['code'] : ('HTTP_' . $httpStatus);
        $metaErrMsg  = isset($decoded['error']['message'])
            ? (string)$decoded['error']['message']
            : 'Réponse Meta sans identifiant de message confirmé.';

        // Codes temporaires / limites de débit Meta : 429, 5xx ou code rate limit 130429 / 131056
        $retryable = ($httpStatus === 429 || $httpStatus >= 500 || in_array($metaErrCode, ['130429', '131056', '131016', '2'], true));

        return $this->errorResult(
            $retryable,
            $httpStatus,
            mb_substr($metaErrCode, 0, 64),
            $this->sanitizeErrorMessage($metaErrMsg, $cleanToken)
        );
    }

    /**
     * Exécute l'appel HTTP POST via cURL ou transport de test injecté
     *
     * @return array{status: int, body: string, error: string}
     */
    private function dispatchHttpPost(string $url, array $headers, string $jsonBody): array
    {
        if ($this->httpTransport !== null) {
            $res = ($this->httpTransport)($url, $headers, $jsonBody);
            return [
                'status' => (int)($res['status'] ?? 0),
                'body'   => (string)($res['body'] ?? ''),
                'error'  => (string)($res['error'] ?? ''),
            ];
        }

        if (!function_exists('curl_init')) {
            return [
                'status' => 0,
                'body'   => '',
                'error'  => 'Extension PHP cURL indisponible.',
            ];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $jsonBody,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
            CURLOPT_TIMEOUT        => self::REQUEST_TIMEOUT,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $body   = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error  = curl_error($ch);
        curl_close($ch);

        return [
            'status' => $status,
            'body'   => is_string($body) ? $body : '',
            'error'  => (string)$error,
        ];
    }

    private function errorResult(bool $retryable, int $httpStatus, string $errorCode, string $errorMessage): array
    {
        return [
            'accepted'        => false,
            'retryable'       => $retryable,
            'http_status'     => $httpStatus,
            'meta_message_id' => null,
            'error_code'      => $errorCode,
            'error_message'   => $errorMessage,
        ];
    }

    private function sanitizeErrorMessage(string $message, string $secretToRedact): string
    {
        $clean = trim(str_replace(["\r", "\n"], ' ', $message));
        if ($secretToRedact !== '') {
            $clean = str_replace($secretToRedact, '[REDACTED]', $clean);
        }
        return mb_substr($clean, 0, 500);
    }
}
