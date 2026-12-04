<?php
/**
 * ZOUZA SHOP - Service Centralisé des Notifications Commandes WhatsApp (Phase C)
 *
 * Gère le déclenchement centralisé sur changement de statut de commande,
 * le contrôle strict du consentement client (opt-in), l'anti-doublon,
 * le rendu des modèles français sans fuite de PII, le mode simulation,
 * les appels Meta Cloud API et le traitement/relance de la file d'attente.
 */

require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/ShopSettings.php';
require_once __DIR__ . '/../models/WhatsAppNotification.php';
require_once __DIR__ . '/WhatsApp.php';
require_once __DIR__ . '/WhatsAppCloudClient.php';

class OrderNotificationService
{
    private Order $orderModel;
    private ShopSettings $settingsModel;
    private WhatsAppNotification $notifModel;
    private WhatsAppCloudClient $cloudClient;

    public function __construct(
        ?Order $orderModel = null,
        ?ShopSettings $settingsModel = null,
        ?WhatsAppNotification $notifModel = null,
        ?WhatsAppCloudClient $cloudClient = null
    ) {
        $this->orderModel    = $orderModel ?? new Order();
        $this->settingsModel = $settingsModel ?? new ShopSettings();
        $this->notifModel    = $notifModel ?? new WhatsAppNotification();
        $this->cloudClient   = $cloudClient ?? new WhatsAppCloudClient();
    }

    /**
     * Déclenche une notification lors d'une transition réelle de statut d'une commande.
     *
     * @return array{action: string, status: ?string, notification_id: int, message: string}
     */
    public function handleOrderStatusChange(int $orderId, string $previousStatus, string $newStatus): array
    {
        if ($orderId <= 0 || $previousStatus === $newStatus) {
            return [
                'action'          => 'ignored',
                'status'          => null,
                'notification_id' => 0,
                'message'         => 'Aucun changement de statut détecté.',
            ];
        }

        if (!$this->notifModel->hasNotificationTables()) {
            return [
                'action'          => 'schema_pending',
                'status'          => null,
                'notification_id' => 0,
                'message'         => 'Tables Phase C non encore migrées.',
            ];
        }

        $config = $this->settingsModel->getWhatsAppConfig();
        if ((int)($config['whatsapp_api_enabled'] ?? 0) !== 1) {
            return [
                'action'          => 'disabled',
                'status'          => null,
                'notification_id' => 0,
                'message'         => 'Notifications automatiques WhatsApp désactivées.',
            ];
        }

        $template = $this->notifModel->getTemplateByStatus($newStatus);
        if (!$template || (int)($template['is_active'] ?? 0) !== 1) {
            return [
                'action'          => 'template_inactive',
                'status'          => null,
                'notification_id' => 0,
                'message'         => 'Aucun modèle actif configuré pour ce statut.',
            ];
        }

        $order = $this->orderModel->findById($orderId);
        if (!$order) {
            return [
                'action'          => 'order_not_found',
                'status'          => null,
                'notification_id' => 0,
                'message'         => 'Commande introuvable.',
            ];
        }

        $dedupKey = self::buildDedupKey($orderId, $newStatus);
        $existing = $this->notifModel->findByDedupKey($dedupKey);
        if ($existing !== null) {
            return [
                'action'          => 'duplicate_prevented',
                'status'          => (string)$existing['status'],
                'notification_id' => (int)$existing['notification_id'],
                'message'         => 'Notification déjà enregistrée pour ce statut (anti-doublon).',
            ];
        }

        $rendered = $this->buildTemplateContent($order, $template);

        // Vérification stricte du consentement explicite client (opt-in)
        $hasOptIn = ((int)($order['whatsapp_opt_in'] ?? 0) === 1);
        if (!$hasOptIn) {
            $ins = $this->notifModel->enqueue([
                'order_id'        => $orderId,
                'order_reference' => (string)$order['reference'],
                'event_status'    => $newStatus,
                'dedup_key'       => $dedupKey,
                'recipient_phone' => null,
                'template_name'   => (string)$template['meta_template_name'],
                'language_code'   => (string)$template['language_code'],
                'message_preview' => $rendered['preview'],
                'status'          => WhatsAppNotification::STATUS_SKIPPED,
                'error_code'      => 'NO_OPT_IN',
                'error_message'   => 'Client n\'ayant pas consenti aux notifications WhatsApp.',
            ]);

            return [
                'action'          => $ins['duplicate'] ? 'duplicate_prevented' : 'skipped',
                'status'          => WhatsAppNotification::STATUS_SKIPPED,
                'notification_id' => $ins['notification_id'],
                'message'         => 'Notification ignorée : consentement WhatsApp non donné par le client.',
            ];
        }

        // Validation stricte du numéro destinataire client
        $phoneCheck = WhatsApp::validatePhone((string)($order['telephone'] ?? ''));
        if (!$phoneCheck['valid']) {
            $ins = $this->notifModel->enqueue([
                'order_id'        => $orderId,
                'order_reference' => (string)$order['reference'],
                'event_status'    => $newStatus,
                'dedup_key'       => $dedupKey,
                'recipient_phone' => null,
                'template_name'   => (string)$template['meta_template_name'],
                'language_code'   => (string)$template['language_code'],
                'message_preview' => $rendered['preview'],
                'status'          => WhatsAppNotification::STATUS_SKIPPED,
                'error_code'      => 'INVALID_RECIPIENT_PHONE',
                'error_message'   => 'Numéro client absent ou invalide pour WhatsApp.',
            ]);

            return [
                'action'          => $ins['duplicate'] ? 'duplicate_prevented' : 'skipped',
                'status'          => WhatsAppNotification::STATUS_SKIPPED,
                'notification_id' => $ins['notification_id'],
                'message'         => 'Notification ignorée : numéro client absent ou invalide.',
            ];
        }

        // Insertion en file d'attente puis traitement immédiat
        $enq = $this->notifModel->enqueue([
            'order_id'        => $orderId,
            'order_reference' => (string)$order['reference'],
            'event_status'    => $newStatus,
            'dedup_key'       => $dedupKey,
            'recipient_phone' => $phoneCheck['normalized'],
            'template_name'   => (string)$template['meta_template_name'],
            'language_code'   => (string)$template['language_code'],
            'message_preview' => $rendered['preview'],
            'status'          => WhatsAppNotification::STATUS_PENDING,
            'attempts'        => 0,
            'max_attempts'    => WhatsAppNotification::DEFAULT_MAX_ATTEMPTS,
            'is_simulated'    => (($config['whatsapp_api_mode'] ?? 'simulation') === 'simulation') ? 1 : 0,
        ]);

        if (!$enq['inserted'] || $enq['notification_id'] <= 0) {
            return [
                'action'          => 'duplicate_prevented',
                'status'          => null,
                'notification_id' => $enq['notification_id'],
                'message'         => 'Notification déjà présente en base.',
            ];
        }

        $proc = $this->processNotification($enq['notification_id'], false);
        return [
            'action'          => 'processed',
            'status'          => $proc['status'],
            'notification_id' => $enq['notification_id'],
            'message'         => $proc['message'],
        ];
    }

    /**
     * Exécute l'envoi ou la simulation pour une notification en file d'attente
     *
     * @return array{status: string, message: string, http_status: int, meta_message_id: ?string}
     */
    public function processNotification(int $notificationId, bool $allowFailedRetry = false): array
    {
        $row = $this->notifModel->findById($notificationId);
        if (!$row) {
            return [
                'status'          => WhatsAppNotification::STATUS_FAILED,
                'message'         => 'Notification introuvable.',
                'http_status'     => 0,
                'meta_message_id' => null,
            ];
        }

        if ($row['status'] === WhatsAppNotification::STATUS_SENT) {
            return [
                'status'          => WhatsAppNotification::STATUS_SENT,
                'message'         => 'Notification déjà envoyée et confirmée par Meta.',
                'http_status'     => (int)($row['http_status'] ?? 200),
                'meta_message_id' => $row['meta_message_id'],
            ];
        }

        if (in_array($row['status'], [WhatsAppNotification::STATUS_SKIPPED, WhatsAppNotification::STATUS_SIMULATED], true)) {
            return [
                'status'          => (string)$row['status'],
                'message'         => 'Notification déjà clôturée (' . $row['status'] . ').',
                'http_status'     => 0,
                'meta_message_id' => null,
            ];
        }

        $currentAttempts = (int)$row['attempts'];
        if (!$this->notifModel->claimForProcessing($notificationId, $currentAttempts, $allowFailedRetry)) {
            return [
                'status'          => (string)$row['status'],
                'message'         => 'Traitement ignoré (verrouillage anti-doublon ou nombre maximal de tentatives atteint).',
                'http_status'     => (int)($row['http_status'] ?? 0),
                'meta_message_id' => $row['meta_message_id'],
            ];
        }

        $attemptsNow = $currentAttempts + 1;
        $maxAttempts = (int)$row['max_attempts'];
        $config      = $this->settingsModel->getWhatsAppConfig();
        $mode        = (string)($config['whatsapp_api_mode'] ?? 'simulation');

        $order = $this->orderModel->findById((int)$row['order_id']);
        if (!$order) {
            $this->notifModel->markSkipped($notificationId, 'ORDER_MISSING', 'Commande introuvable au moment du traitement.');
            return [
                'status'          => WhatsAppNotification::STATUS_SKIPPED,
                'message'         => 'Commande introuvable.',
                'http_status'     => 0,
                'meta_message_id' => null,
            ];
        }

        if ((int)($order['whatsapp_opt_in'] ?? 0) !== 1) {
            $this->notifModel->markSkipped($notificationId, 'NO_OPT_IN', 'Consentement WhatsApp absent.');
            return [
                'status'          => WhatsAppNotification::STATUS_SKIPPED,
                'message'         => 'Consentement client absent.',
                'http_status'     => 0,
                'meta_message_id' => null,
            ];
        }

        $phoneCheck = WhatsApp::validatePhone((string)($row['recipient_phone'] ?: ($order['telephone'] ?? '')));
        if (!$phoneCheck['valid']) {
            $this->notifModel->markSkipped($notificationId, 'INVALID_RECIPIENT_PHONE', 'Numéro client invalide.');
            return [
                'status'          => WhatsAppNotification::STATUS_SKIPPED,
                'message'         => 'Numéro client invalide.',
                'http_status'     => 0,
                'meta_message_id' => null,
            ];
        }

        if ($mode !== 'live') {
            $this->notifModel->markSimulated($notificationId);
            return [
                'status'          => WhatsAppNotification::STATUS_SIMULATED,
                'message'         => 'Notification enregistrée en mode simulation (aucun appel Meta effectué).',
                'http_status'     => 0,
                'meta_message_id' => null,
            ];
        }

        // Envoi réel officiel via Meta Cloud API
        $template = $this->notifModel->getTemplateByStatus((string)$row['event_status']) ?? [
            'event_status'         => (string)$row['event_status'],
            'meta_template_name'   => (string)$row['template_name'],
            'language_code'        => (string)$row['language_code'],
            'body_preview'         => (string)($row['message_preview'] ?? ''),
            'include_tracking_url' => 1,
        ];
        $rendered = $this->buildTemplateContent($order, $template);

        $phoneNumberId = trim((string)($config['whatsapp_phone_number_id'] ?? ''));
        if ($phoneNumberId === '') {
            $phoneNumberId = WhatsAppCloudClient::getServerSetting('META_WHATSAPP_PHONE_NUMBER_ID');
        }
        $apiVersion  = trim((string)($config['whatsapp_api_version'] ?? WhatsAppCloudClient::DEFAULT_API_VERSION));
        $accessToken = WhatsAppCloudClient::getServerSetting('META_WHATSAPP_ACCESS_TOKEN');

        $apiRes = $this->cloudClient->sendTemplateMessage(
            $phoneNumberId,
            $accessToken,
            $apiVersion,
            $phoneCheck['normalized'],
            (string)$row['template_name'],
            (string)$row['language_code'],
            $rendered['parameters']
        );

        if ($apiRes['accepted'] && !empty($apiRes['meta_message_id'])) {
            $this->notifModel->markSent($notificationId, (string)$apiRes['meta_message_id'], (int)$apiRes['http_status']);
            return [
                'status'          => WhatsAppNotification::STATUS_SENT,
                'message'         => 'Notification acceptée par Meta Cloud API.',
                'http_status'     => (int)$apiRes['http_status'],
                'meta_message_id' => (string)$apiRes['meta_message_id'],
            ];
        }

        $this->notifModel->markFailed(
            $notificationId,
            (int)$apiRes['http_status'],
            (string)($apiRes['error_code'] ?? 'META_API_ERROR'),
            (string)($apiRes['error_message'] ?? 'Erreur Meta Cloud API'),
            (bool)$apiRes['retryable'],
            $attemptsNow,
            $maxAttempts
        );

        return [
            'status'          => WhatsAppNotification::STATUS_FAILED,
            'message'         => (string)($apiRes['error_message'] ?? 'Échec de l\'envoi Meta Cloud API.'),
            'http_status'     => (int)$apiRes['http_status'],
            'meta_message_id' => null,
        ];
    }

    /**
     * Relance manuellement une notification en échec avec garde stricte anti-doublon
     */
    public function retryFailedNotification(int $notificationId): array
    {
        $row = $this->notifModel->findById($notificationId);
        if (!$row) {
            return ['ok' => false, 'message' => 'Notification introuvable.'];
        }

        if ($row['status'] !== WhatsAppNotification::STATUS_FAILED) {
            return ['ok' => false, 'message' => 'Seules les notifications en échec peuvent être relancées (contrôle anti-doublon).'];
        }

        if (!$this->notifModel->prepareManualRetry($notificationId)) {
            return ['ok' => false, 'message' => 'Impossible de préparer la relance pour cette notification.'];
        }

        $res = $this->processNotification($notificationId, true);
        return [
            'ok'     => in_array($res['status'], [WhatsAppNotification::STATUS_SENT, WhatsAppNotification::STATUS_SIMULATED], true),
            'status' => $res['status'],
            'message'=> $res['message'],
        ];
    }

    /**
     * Traite un lot de notifications en attente ou éligibles au renvoi automatique
     */
    public function processPendingQueue(int $limit = 20): array
    {
        $batch = $this->notifModel->getQueueBatch($limit);
        $stats = ['total' => count($batch), 'sent' => 0, 'simulated' => 0, 'failed' => 0, 'skipped' => 0];

        foreach ($batch as $row) {
            $res = $this->processNotification((int)$row['notification_id'], true);
            $st  = $res['status'];
            if (isset($stats[$st])) {
                $stats[$st]++;
            }
        }

        return $stats;
    }

    /**
     * Exécute un test complet en mode simulation (sans aucun envoi ni appel réseau Meta)
     */
    public function buildSimulationPreview(string $eventStatus, string $testPhoneRaw = '99 324 295'): array
    {
        $template = $this->notifModel->getTemplateByStatus($eventStatus);
        if (!$template) {
            $defaults = WhatsAppNotification::getDefaultTemplates();
            $template = $defaults[0];
        }

        $phoneCheck = WhatsApp::validatePhone($testPhoneRaw);
        $config     = $this->settingsModel->getWhatsAppConfig();

        $sampleOrder = [
            'order_id'       => 0,
            'reference'      => 'ZS-' . date('Ymd') . '-DEMO',
            'tracking_token' => str_repeat('a', 64),
            'prenom_client'  => 'Amira',
            'nom_client'     => 'Client Démo',
            'type_livraison' => 'livraison',
            'statut'         => $eventStatus,
        ];

        $rendered = $this->buildTemplateContent($sampleOrder, $template);
        $payload  = $this->cloudClient->buildTemplatePayload(
            $phoneCheck['valid'] ? $phoneCheck['normalized'] : '21699324295',
            (string)$template['meta_template_name'],
            (string)$template['language_code'],
            $rendered['parameters']
        );

        $phoneNumberId = trim((string)($config['whatsapp_phone_number_id'] ?? '')) ?: 'PHONE_NUMBER_ID_NON_CONFIGURE';
        $apiVersion    = trim((string)($config['whatsapp_api_version'] ?? WhatsAppCloudClient::DEFAULT_API_VERSION));

        return [
            'simulated'       => true,
            'endpoint'        => "https://graph.facebook.com/{$apiVersion}/{$phoneNumberId}/messages",
            'event_status'    => (string)$template['event_status'],
            'template_name'   => (string)$template['meta_template_name'],
            'recipient_valid' => $phoneCheck['valid'],
            'recipient_phone' => $phoneCheck['valid'] ? $phoneCheck['normalized'] : $testPhoneRaw,
            'message_preview' => $rendered['preview'],
            'payload_json'    => json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];
    }

    /**
     * Génère la clé d'unicité anti-doublon par commande et statut cible
     */
    public static function buildDedupKey(int $orderId, string $eventStatus): string
    {
        return 'order:' . $orderId . ':event:' . trim($eventStatus);
    }

    /**
     * Prépare les paramètres de modèle {{1}}, {{2}}, {{3}} et l'aperçu français lisible
     * en excluant strictement adresse, email, téléphone client et données sensibles.
     *
     * @return array{parameters: string[], preview: string}
     */
    public function buildTemplateContent(array $order, array $template): array
    {
        $clientName = WhatsApp::sanitizeInlineText(
            trim((string)($order['prenom_client'] ?? '') . ' ' . (string)($order['nom_client'] ?? '')),
            80
        );
        if ($clientName === '') {
            $clientName = 'Client';
        }

        $reference = WhatsApp::sanitizeInlineText((string)($order['reference'] ?? ''), 40);
        $event     = (string)($template['event_status'] ?? $order['statut'] ?? 'confirmed');
        $isPickup  = (($order['type_livraison'] ?? 'livraison') === 'a_emporter');

        $contextDetail = match ($event) {
            'confirmed' => $isPickup
                ? 'Retrait prévu à l\'atelier Sweet Zouzza — By Cyrine.'
                : 'Préparation programmée pour votre livraison.',
            'preparing' => 'Nos pâtissiers préparent votre commande avec soin.',
            'ready'     => $isPickup
                ? 'Votre commande est prête pour retrait à notre atelier.'
                : 'Votre commande est prête et va être remise au livreur.',
            'delivered' => $isPickup
                ? 'Merci pour votre visite à notre atelier.'
                : 'Commande livrée. Bonne dégustation !',
            'cancelled' => 'Commande annulée conformément au suivi atelier.',
            default     => 'Suivi mis à jour.',
        };

        $trackingSuffix = '';
        if (!empty($template['include_tracking_url']) && !empty($order['tracking_token']) && $reference !== '') {
            $base = defined('BASE_URL') ? rtrim((string)BASE_URL, '/') : '';
            if ($base !== '') {
                $trackingUrl = $base . '/orders/detail?ref=' . urlencode($reference) . '&token=' . urlencode((string)$order['tracking_token']);
                $trackingSuffix = ' Suivi : ' . $trackingUrl;
            }
        }

        $param3 = WhatsApp::sanitizeInlineText($contextDetail . $trackingSuffix, 450);

        $previewTpl = trim((string)($template['body_preview'] ?? 'Bonjour {{1}}, commande #{{2}} : {{3}}'));
        $preview    = str_replace(['{{1}}', '{{2}}', '{{3}}'], [$clientName, $reference, $param3], $previewTpl);

        return [
            'parameters' => [$clientName, $reference, $param3],
            'preview'    => $preview,
        ];
    }
}
