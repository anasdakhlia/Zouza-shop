<?php
/**
 * ZOUZA SHOP - Contrôleur Webhook Officiel Meta WhatsApp Cloud API (Phase C)
 *
 * Expose :
 * - GET  /webhooks/whatsapp : Challenge de vérification Meta (hub.mode, hub.verify_token, hub.challenge)
 * - POST /webhooks/whatsapp : Réception des événements de livraison/erreur signés via X-Hub-Signature-256
 *
 * Aucun secret n'est journalisé ni retourné dans les réponses HTTP.
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/WhatsAppCloudClient.php';
require_once __DIR__ . '/../models/WhatsAppNotification.php';

class WhatsAppWebhookController extends Controller
{
    private WhatsAppNotification $notifModel;

    public function __construct(?WhatsAppNotification $notifModel = null)
    {
        $this->notifModel = $notifModel ?? new WhatsAppNotification();
    }

    /**
     * GET /webhooks/whatsapp : Vérification du webhook par Meta
     */
    public function verify(): void
    {
        $mode      = (string)($_GET['hub_mode'] ?? $_GET['hub.mode'] ?? '');
        $token     = (string)($_GET['hub_verify_token'] ?? $_GET['hub.verify_token'] ?? '');
        $challenge = (string)($_GET['hub_challenge'] ?? $_GET['hub.challenge'] ?? '');

        $expectedToken = WhatsAppCloudClient::getServerSetting('META_WHATSAPP_WEBHOOK_VERIFY_TOKEN');
        if ($expectedToken === '') {
            http_response_code(503);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Webhook non configuré.';
            exit;
        }

        if ($mode !== 'subscribe' || $token === '' || !hash_equals($expectedToken, $token)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Vérification refusée.';
            exit;
        }

        $safeChallenge = preg_replace('/[^a-zA-Z0-9_\-.]/', '', $challenge) ?? '';
        http_response_code(200);
        header('Content-Type: text/plain; charset=utf-8');
        echo $safeChallenge;
        exit;
    }

    /**
     * POST /webhooks/whatsapp : Réception HTTP des événements Meta signés
     */
    public function handle(): void
    {
        $rawBody   = (string)file_get_contents('php://input');
        $signature = (string)($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '');
        $appSecret = WhatsAppCloudClient::getServerSetting('META_WHATSAPP_APP_SECRET');

        $result = $this->processSignedWebhook($rawBody, $signature, $appSecret);
        $this->json($result['body'], $result['http_status']);
    }

    /**
     * Traite et valide un payload webhook signé (séparé pour testabilité sans exit HTTP)
     *
     * @return array{http_status: int, body: array}
     */
    public function processSignedWebhook(string $rawBody, string $signatureHeader, string $appSecret): array
    {
        if (trim($appSecret) === '') {
            return [
                'http_status' => 503,
                'body'        => ['error' => 'webhook_secret_not_configured'],
            ];
        }

        if (!WhatsAppCloudClient::verifyWebhookSignature($rawBody, $signatureHeader, $appSecret)) {
            return [
                'http_status' => 403,
                'body'        => ['error' => 'invalid_signature'],
            ];
        }

        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            return [
                'http_status' => 400,
                'body'        => ['error' => 'invalid_json'],
            ];
        }

        $objectType = (string)($decoded['object'] ?? '');
        if ($objectType !== '' && $objectType !== 'whatsapp_business_account') {
            return [
                'http_status' => 200,
                'body'        => ['status' => 'ignored', 'updated' => 0],
            ];
        }

        $updatedCount = 0;
        foreach (($decoded['entry'] ?? []) as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            foreach (($entry['changes'] ?? []) as $change) {
                $statuses = $change['value']['statuses'] ?? [];
                if (!is_array($statuses)) {
                    continue;
                }
                foreach ($statuses as $st) {
                    if (!is_array($st)) {
                        continue;
                    }
                    $wamid  = trim((string)($st['id'] ?? ''));
                    $status = trim((string)($st['status'] ?? ''));
                    if ($wamid === '' || $status === '') {
                        continue;
                    }

                    $errCode = null;
                    $errMsg  = null;
                    if (!empty($st['errors'][0]) && is_array($st['errors'][0])) {
                        $errCode = isset($st['errors'][0]['code']) ? (string)$st['errors'][0]['code'] : null;
                        $errMsg  = (string)($st['errors'][0]['title'] ?? $st['errors'][0]['message'] ?? '');
                        $errMsg  = $errMsg !== '' ? trim($errMsg) : null;
                    }

                    if ($this->notifModel->updateDeliveryStatusByMetaMessageId($wamid, $status, $errCode, $errMsg)) {
                        $updatedCount++;
                    }
                }
            }
        }

        return [
            'http_status' => 200,
            'body'        => ['status' => 'ok', 'updated' => $updatedCount],
        ];
    }
}
