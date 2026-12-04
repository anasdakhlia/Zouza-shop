<?php
/**
 * ZOUZA SHOP - Modèle Notifications & Modèles WhatsApp Cloud API (Phase C)
 *
 * Gère les modèles par événement de commande, la file d'attente,
 * l'historique des envois, la prévention anti-doublon via dedup_key UNIQUE,
 * et les mises à jour de statut issues du Webhook Meta.
 */

require_once __DIR__ . '/../core/Model.php';

class WhatsAppNotification extends Model
{
    public const STATUS_PENDING   = 'pending';
    public const STATUS_SENT      = 'sent';
    public const STATUS_FAILED    = 'failed';
    public const STATUS_SKIPPED   = 'skipped';
    public const STATUS_SIMULATED = 'simulated';

    public const ALLOWED_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_SENT,
        self::STATUS_FAILED,
        self::STATUS_SKIPPED,
        self::STATUS_SIMULATED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_PENDING   => 'En attente',
        self::STATUS_SENT      => 'Envoyé',
        self::STATUS_FAILED    => 'Échec',
        self::STATUS_SKIPPED   => 'Ignoré',
        self::STATUS_SIMULATED => 'Simulé',
    ];

    public const DEFAULT_MAX_ATTEMPTS = 3;

    private ?bool $hasTablesCache = null;

    /**
     * Vérifie la disponibilité des tables Phase C (compatibilité pré-migration)
     */
    public function hasNotificationTables(): bool
    {
        if ($this->hasTablesCache !== null) {
            return $this->hasTablesCache;
        }

        try {
            $t1 = $this->db->query("SHOW TABLES LIKE 'whatsapp_notification_templates'");
            $t2 = $this->db->query("SHOW TABLES LIKE 'whatsapp_notifications'");
            $this->hasTablesCache = ($t1 !== false && $t1->fetch() !== false && $t2 !== false && $t2->fetch() !== false);
        } catch (Throwable $e) {
            $this->hasTablesCache = false;
        }

        return $this->hasTablesCache;
    }

    /**
     * Liste par défaut des modèles alignés sur les statuts réels de Order::ALLOWED_STATUSES
     * (utilisée en repli pré-migration sans écriture en base).
     */
    public static function getDefaultTemplates(): array
    {
        return [
            [
                'event_status'         => 'confirmed',
                'event_label'          => 'Confirmation de commande',
                'meta_template_name'   => 'zouza_order_confirmed',
                'language_code'        => 'fr',
                'body_preview'         => 'Bonjour {{1}}, Sweet Zouzza — By Cyrine confirme votre commande #{{2}}. {{3}}',
                'include_tracking_url' => 1,
                'is_active'            => 1,
            ],
            [
                'event_status'         => 'preparing',
                'event_label'          => 'Commande en préparation',
                'meta_template_name'   => 'zouza_order_preparing',
                'language_code'        => 'fr',
                'body_preview'         => 'Bonjour {{1}}, vos Zouzzas artisanales pour la commande #{{2}} sont actuellement en préparation dans notre atelier. {{3}}',
                'include_tracking_url' => 1,
                'is_active'            => 1,
            ],
            [
                'event_status'         => 'ready',
                'event_label'          => 'Commande prête',
                'meta_template_name'   => 'zouza_order_ready',
                'language_code'        => 'fr',
                'body_preview'         => 'Bonjour {{1}}, bonne nouvelle : votre commande #{{2}} Sweet Zouzza — By Cyrine est prête ({{3}}).',
                'include_tracking_url' => 1,
                'is_active'            => 1,
            ],
            [
                'event_status'         => 'delivered',
                'event_label'          => 'Commande livrée / retirée',
                'meta_template_name'   => 'zouza_order_delivered',
                'language_code'        => 'fr',
                'body_preview'         => 'Bonjour {{1}}, votre commande #{{2}} Sweet Zouzza — By Cyrine a bien été livrée/retirée. Merci pour votre confiance ! {{3}}',
                'include_tracking_url' => 1,
                'is_active'            => 1,
            ],
            [
                'event_status'         => 'cancelled',
                'event_label'          => 'Annulation de commande',
                'meta_template_name'   => 'zouza_order_cancelled',
                'language_code'        => 'fr',
                'body_preview'         => 'Bonjour {{1}}, votre commande #{{2}} Sweet Zouzza — By Cyrine a été annulée. Pour toute précision, répondez à ce message. {{3}}',
                'include_tracking_url' => 1,
                'is_active'            => 1,
            ],
        ];
    }

    /**
     * Retourne tous les modèles configurés ordonnés selon le workflow de commande
     */
    public function getAllTemplates(): array
    {
        if (!$this->hasNotificationTables()) {
            return self::getDefaultTemplates();
        }

        $sql = "SELECT template_id, event_status, event_label, meta_template_name,
                       language_code, body_preview, include_tracking_url, is_active, updated_at
                FROM whatsapp_notification_templates
                ORDER BY FIELD(event_status, 'confirmed', 'preparing', 'ready', 'delivered', 'cancelled'), template_id ASC";
        $stmt = $this->db->query($sql);
        $rows = $stmt !== false ? $stmt->fetchAll() : [];

        return !empty($rows) ? $rows : self::getDefaultTemplates();
    }

    public function getTemplateByStatus(string $eventStatus): ?array
    {
        if (!$this->hasNotificationTables()) {
            foreach (self::getDefaultTemplates() as $tpl) {
                if ($tpl['event_status'] === $eventStatus) {
                    return $tpl;
                }
            }
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT template_id, event_status, event_label, meta_template_name, language_code, body_preview, include_tracking_url, is_active
             FROM whatsapp_notification_templates
             WHERE event_status = :status
             LIMIT 1'
        );
        $stmt->execute([':status' => trim($eventStatus)]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function updateTemplate(string $eventStatus, string $metaName, string $languageCode, string $bodyPreview, int $includeTrackingUrl, int $isActive): bool
    {
        if (!$this->hasNotificationTables()) {
            return false;
        }

        $stmt = $this->db->prepare(
            'UPDATE whatsapp_notification_templates
             SET meta_template_name = :meta_name,
                 language_code = :lang,
                 body_preview = :preview,
                 include_tracking_url = :track,
                 is_active = :active,
                 updated_at = NOW()
             WHERE event_status = :status'
        );

        return $stmt->execute([
            ':meta_name' => trim($metaName),
            ':lang'      => trim($languageCode),
            ':preview'   => trim($bodyPreview),
            ':track'     => ($includeTrackingUrl === 1) ? 1 : 0,
            ':active'    => ($isActive === 1) ? 1 : 0,
            ':status'    => trim($eventStatus),
        ]);
    }

    public function findById(int $notificationId): ?array
    {
        if (!$this->hasNotificationTables() || $notificationId <= 0) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT * FROM whatsapp_notifications WHERE notification_id = :id LIMIT 1');
        $stmt->execute([':id' => $notificationId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function findByDedupKey(string $dedupKey): ?array
    {
        if (!$this->hasNotificationTables() || trim($dedupKey) === '') {
            return null;
        }

        $stmt = $this->db->prepare('SELECT * FROM whatsapp_notifications WHERE dedup_key = :dk LIMIT 1');
        $stmt->execute([':dk' => trim($dedupKey)]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Enregistre une nouvelle entrée en respectant l'unicité anti-doublon dedup_key
     *
     * @return array{inserted: bool, duplicate: bool, notification_id: int}
     */
    public function enqueue(array $data): array
    {
        if (!$this->hasNotificationTables()) {
            return ['inserted' => false, 'duplicate' => false, 'notification_id' => 0];
        }

        $dedupKey = trim((string)($data['dedup_key'] ?? ''));
        $sql = 'INSERT INTO whatsapp_notifications (
                    order_id, order_reference, event_status, dedup_key,
                    recipient_phone, template_name, language_code, message_preview,
                    status, attempts, max_attempts, error_code, error_message, is_simulated
                ) VALUES (
                    :order_id, :order_reference, :event_status, :dedup_key,
                    :recipient_phone, :template_name, :language_code, :message_preview,
                    :status, :attempts, :max_attempts, :error_code, :error_message, :is_simulated
                )';

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':order_id'        => (int)$data['order_id'],
                ':order_reference' => trim((string)$data['order_reference']),
                ':event_status'    => trim((string)$data['event_status']),
                ':dedup_key'       => $dedupKey,
                ':recipient_phone' => !empty($data['recipient_phone']) ? trim((string)$data['recipient_phone']) : null,
                ':template_name'   => trim((string)$data['template_name']),
                ':language_code'   => trim((string)($data['language_code'] ?? 'fr')),
                ':message_preview' => $data['message_preview'] ?? null,
                ':status'          => (string)($data['status'] ?? self::STATUS_PENDING),
                ':attempts'        => (int)($data['attempts'] ?? 0),
                ':max_attempts'    => max(1, (int)($data['max_attempts'] ?? self::DEFAULT_MAX_ATTEMPTS)),
                ':error_code'      => $data['error_code'] ?? null,
                ':error_message'   => $data['error_message'] ?? null,
                ':is_simulated'    => !empty($data['is_simulated']) ? 1 : 0,
            ]);

            return [
                'inserted'        => true,
                'duplicate'       => false,
                'notification_id' => (int)$this->db->lastInsertId(),
            ];
        } catch (PDOException $e) {
            if ((string)$e->getCode() === '23000') {
                $existing = $this->findByDedupKey($dedupKey);
                return [
                    'inserted'        => false,
                    'duplicate'       => true,
                    'notification_id' => (int)($existing['notification_id'] ?? 0),
                ];
            }
            throw $e;
        }
    }

    /**
     * Réserve atomiquement une notification pour envoi (protection contre double traitement concurrent).
     * Refuse toute ligne déjà envoyée ('sent'), ignorée ('skipped') ou simulée ('simulated').
     */
    public function claimForProcessing(int $notificationId, int $expectedAttempts, bool $allowRetryFromFailed = false): bool
    {
        if (!$this->hasNotificationTables() || $notificationId <= 0) {
            return false;
        }

        $statusCond = $allowRetryFromFailed
            ? "status IN ('pending', 'failed')"
            : "status = 'pending'";

        $sql = "UPDATE whatsapp_notifications
                SET status = 'pending',
                    attempts = attempts + 1,
                    last_attempt_at = NOW(),
                    next_retry_at = DATE_ADD(NOW(), INTERVAL 120 SECOND),
                    updated_at = NOW()
                WHERE notification_id = :id
                  AND {$statusCond}
                  AND attempts = :expected_attempts
                  AND attempts < max_attempts
                  AND (next_retry_at IS NULL OR next_retry_at <= NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':id'                => $notificationId,
            ':expected_attempts' => $expectedAttempts,
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Autorise une relance manuelle admin sur une ligne en échec uniquement (incrémente max_attempts si atteint)
     */
    public function prepareManualRetry(int $notificationId): bool
    {
        if (!$this->hasNotificationTables() || $notificationId <= 0) {
            return false;
        }

        $sql = "UPDATE whatsapp_notifications
                SET max_attempts = GREATEST(max_attempts, attempts + 1),
                    next_retry_at = NOW(),
                    updated_at = NOW()
                WHERE notification_id = :id
                  AND status = 'failed'";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $notificationId]);

        return $stmt->rowCount() === 1;
    }

    public function markSent(int $notificationId, string $metaMessageId, int $httpStatus): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE whatsapp_notifications
             SET status = 'sent',
                 meta_message_id = :wamid,
                 http_status = :http_status,
                 delivery_status = 'accepted',
                 delivery_updated_at = NOW(),
                 sent_at = NOW(),
                 next_retry_at = NULL,
                 error_code = NULL,
                 error_message = NULL,
                 is_simulated = 0,
                 updated_at = NOW()
             WHERE notification_id = :id"
        );

        return $stmt->execute([
            ':wamid'       => trim($metaMessageId),
            ':http_status' => $httpStatus,
            ':id'          => $notificationId,
        ]);
    }

    public function markSimulated(int $notificationId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE whatsapp_notifications
             SET status = 'simulated',
                 is_simulated = 1,
                 http_status = NULL,
                 meta_message_id = NULL,
                 sent_at = NULL,
                 next_retry_at = NULL,
                 error_code = 'SIMULATION_MODE',
                 error_message = 'Envoi simulé localement sans appel réel Meta Cloud API.',
                 updated_at = NOW()
             WHERE notification_id = :id"
        );

        return $stmt->execute([':id' => $notificationId]);
    }

    public function markFailed(int $notificationId, int $httpStatus, string $errorCode, string $errorMessage, bool $retryable, int $attemptsAfterIncrement, int $maxAttempts): bool
    {
        $nextRetry = null;
        if ($retryable && $attemptsAfterIncrement < $maxAttempts) {
            $delaySeconds = match ($attemptsAfterIncrement) {
                1       => 120,  // +2 minutes
                2       => 600,  // +10 minutes
                default => 1800, // +30 minutes
            };
            $nextRetry = date('Y-m-d H:i:s', time() + $delaySeconds);
        }

        $stmt = $this->db->prepare(
            "UPDATE whatsapp_notifications
             SET status = 'failed',
                 http_status = :http_status,
                 next_retry_at = :next_retry_at,
                 error_code = :err_code,
                 error_message = :err_msg,
                 updated_at = NOW()
             WHERE notification_id = :id"
        );

        return $stmt->execute([
            ':http_status'   => $httpStatus > 0 ? $httpStatus : null,
            ':next_retry_at' => $nextRetry,
            ':err_code'      => mb_substr(trim($errorCode), 0, 64),
            ':err_msg'       => mb_substr(trim($errorMessage), 0, 500),
            ':id'            => $notificationId,
        ]);
    }

    public function markSkipped(int $notificationId, string $reasonCode, string $reasonMessage): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE whatsapp_notifications
             SET status = 'skipped',
                 next_retry_at = NULL,
                 error_code = :code,
                 error_message = :msg,
                 updated_at = NOW()
             WHERE notification_id = :id"
        );

        return $stmt->execute([
            ':code' => mb_substr(trim($reasonCode), 0, 64),
            ':msg'  => mb_substr(trim($reasonMessage), 0, 500),
            ':id'   => $notificationId,
        ]);
    }

    /**
     * Met à jour le suivi de livraison reçu via Webhook Meta (sent, delivered, read, failed)
     */
    public function updateDeliveryStatusByMetaMessageId(string $wamid, string $deliveryStatus, ?string $errorCode = null, ?string $errorMessage = null): bool
    {
        if (!$this->hasNotificationTables() || trim($wamid) === '') {
            return false;
        }

        $cleanDelivery = trim($deliveryStatus);
        if (!in_array($cleanDelivery, ['sent', 'delivered', 'read', 'failed', 'deleted'], true)) {
            return false;
        }

        $sql = "UPDATE whatsapp_notifications
                SET delivery_status = :dstatus,
                    delivery_updated_at = NOW(),
                    error_code = COALESCE(:err_code, error_code),
                    error_message = COALESCE(:err_msg, error_message),
                    updated_at = NOW()
                WHERE meta_message_id = :wamid";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':dstatus'  => $cleanDelivery,
            ':err_code' => $errorCode !== null ? mb_substr(trim($errorCode), 0, 64) : null,
            ':err_msg'  => $errorMessage !== null ? mb_substr(trim($errorMessage), 0, 500) : null,
            ':wamid'    => trim($wamid),
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Retourne les tâches en attente ou en échec éligibles pour un traitement/renvoi
     */
    public function getQueueBatch(int $limit = 20): array
    {
        if (!$this->hasNotificationTables()) {
            return [];
        }

        $limit = max(1, min(100, $limit));
        $sql = "SELECT *
                FROM whatsapp_notifications
                WHERE attempts < max_attempts
                  AND (next_retry_at IS NULL OR next_retry_at <= NOW())
                  AND status IN ('pending', 'failed')
                ORDER BY created_at ASC, notification_id ASC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getByOrderId(int $orderId): array
    {
        if (!$this->hasNotificationTables() || $orderId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare(
            'SELECT * FROM whatsapp_notifications WHERE order_id = :oid ORDER BY created_at DESC, notification_id DESC'
        );
        $stmt->execute([':oid' => $orderId]);
        return $stmt->fetchAll();
    }

    public function getNotifications(?string $status = null, int $limit = 30): array
    {
        if (!$this->hasNotificationTables()) {
            return [];
        }

        $limit = max(1, min(100, $limit));
        $sql = 'SELECT * FROM whatsapp_notifications';
        $params = [];

        if ($status !== null && in_array($status, self::ALLOWED_STATUSES, true)) {
            $sql .= ' WHERE status = :status';
            $params[':status'] = $status;
        }

        $sql .= ' ORDER BY created_at DESC, notification_id DESC LIMIT :limit';
        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getStatusCounts(): array
    {
        $counts = array_fill_keys(self::ALLOWED_STATUSES, 0);
        $counts['all'] = 0;

        if (!$this->hasNotificationTables()) {
            return $counts;
        }

        $stmt = $this->db->query('SELECT status, COUNT(*) AS cnt FROM whatsapp_notifications GROUP BY status');
        if ($stmt !== false) {
            foreach ($stmt->fetchAll() as $row) {
                $st = (string)$row['status'];
                $ct = (int)$row['cnt'];
                if (isset($counts[$st])) {
                    $counts[$st] = $ct;
                }
                $counts['all'] += $ct;
            }
        }

        return $counts;
    }
}
