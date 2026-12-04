<?php
/**
 * ZOUZA SHOP - Modèle de Configuration Boutique / WhatsApp (ShopSettings)
 *
 * Réutilise la table existante `atelier_info` sans créer de table redondante
 * ni modifier les informations éditoriales/pratiques déjà enregistrées.
 * Utilise exclusivement PDO avec requêtes préparées et tolère l'absence
 * temporaire des colonnes Phase B avant migration SQL.
 */

require_once __DIR__ . '/../core/Model.php';
require_once __DIR__ . '/../core/WhatsApp.php';
require_once __DIR__ . '/../core/WhatsAppCloudClient.php';

class ShopSettings extends Model
{
    private ?bool $atelierTableExistsCache = null;

    /** @var array<string, bool>|null */
    private ?array $atelierColumnsCache = null;

    /**
     * Valeurs de repli sûres lorsque la table ou les nouvelles colonnes sont absentes
     */
    public static function getDefaultWhatsAppConfig(): array
    {
        return [
            'atelier_id'                   => null,
            'nom_atelier'                  => WhatsApp::DEFAULT_SHOP_NAME,
            'whatsapp'                     => '',
            'whatsapp_enabled'             => 1,
            'whatsapp_welcome_message'     => WhatsApp::DEFAULT_WELCOME_MESSAGE,
            'whatsapp_api_enabled'         => 0,
            'whatsapp_api_mode'            => 'simulation',
            'whatsapp_phone_number_id'     => WhatsAppCloudClient::getServerSetting('META_WHATSAPP_PHONE_NUMBER_ID'),
            'whatsapp_business_account_id' => WhatsAppCloudClient::getServerSetting('META_WHATSAPP_BUSINESS_ACCOUNT_ID'),
            'whatsapp_api_version'         => WhatsAppCloudClient::getServerSetting('META_WHATSAPP_API_VERSION') ?: WhatsAppCloudClient::DEFAULT_API_VERSION,
            'instagram_url'                => '',
            'facebook_url'                 => '',
            'updated_at'                   => null,
            'has_atelier_table'            => false,
            'has_whatsapp_enabled_col'     => false,
            'has_welcome_message_col'      => false,
            'schema_complete'              => false,
            'has_phase_c_api_cols'         => false,
        ];
    }

    /**
     * Valide et nettoie une URL externe http/https (réseaux sociaux)
     */
    public static function sanitizeExternalUrl(?string $rawUrl): string
    {
        $url = trim((string)($rawUrl ?? ''));
        if ($url === '' || mb_strlen($url) > 500) {
            return '';
        }

        if (stripos($url, 'http://') !== 0 && stripos($url, 'https://') !== 0) {
            return '';
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : '';
    }

    /**
     * Vérifie si la table `atelier_info` existe dans la base courante
     */
    public function hasAtelierTable(): bool
    {
        if ($this->atelierTableExistsCache !== null) {
            return $this->atelierTableExistsCache;
        }

        try {
            $stmt = $this->db->query("SHOW TABLES LIKE 'atelier_info'");
            $this->atelierTableExistsCache = ($stmt !== false && $stmt->fetch() !== false);
        } catch (Throwable $e) {
            $this->atelierTableExistsCache = false;
        }

        return $this->atelierTableExistsCache;
    }

    /**
     * Retourne les colonnes disponibles sur `atelier_info`
     *
     * @return array<string, bool>
     */
    private function getAtelierColumns(): array
    {
        if ($this->atelierColumnsCache !== null) {
            return $this->atelierColumnsCache;
        }

        $columns = [];
        if ($this->hasAtelierTable()) {
            try {
                $stmt = $this->db->query('SHOW COLUMNS FROM `atelier_info`');
                if ($stmt !== false) {
                    foreach ($stmt->fetchAll() as $col) {
                        if (!empty($col['Field'])) {
                            $columns[(string)$col['Field']] = true;
                        }
                    }
                }
            } catch (Throwable $e) {
                $columns = [];
            }
        }

        $this->atelierColumnsCache = $columns;
        return $this->atelierColumnsCache;
    }

    /**
     * Charge la configuration WhatsApp active depuis `atelier_info`
     */
    public function getWhatsAppConfig(): array
    {
        $config = self::getDefaultWhatsAppConfig();

        if (!$this->hasAtelierTable()) {
            return $config;
        }

        $cols = $this->getAtelierColumns();
        $config['has_atelier_table']        = true;
        $config['has_whatsapp_enabled_col'] = !empty($cols['whatsapp_enabled']);
        $config['has_welcome_message_col']  = !empty($cols['whatsapp_welcome_message']);
        $config['schema_complete']          = $config['has_whatsapp_enabled_col'] && $config['has_welcome_message_col'];
        $config['has_phase_c_api_cols']     = !empty($cols['whatsapp_api_enabled'])
            && !empty($cols['whatsapp_api_mode'])
            && !empty($cols['whatsapp_phone_number_id'])
            && !empty($cols['whatsapp_business_account_id'])
            && !empty($cols['whatsapp_api_version']);

        $selectable = [
            'atelier_id',
            'nom_atelier',
            'whatsapp',
            'whatsapp_enabled',
            'whatsapp_welcome_message',
            'whatsapp_api_enabled',
            'whatsapp_api_mode',
            'whatsapp_phone_number_id',
            'whatsapp_business_account_id',
            'whatsapp_api_version',
            'instagram_url',
            'facebook_url',
            'updated_at',
        ];
        $fieldsSql  = [];
        foreach ($selectable as $field) {
            if (!empty($cols[$field])) {
                $fieldsSql[] = "`{$field}`";
            }
        }

        if (empty($fieldsSql)) {
            return $config;
        }

        try {
            $sql = 'SELECT ' . implode(', ', $fieldsSql) . ' FROM `atelier_info` ORDER BY `atelier_id` ASC LIMIT 1';
            $stmt = $this->db->query($sql);
            $row = $stmt !== false ? $stmt->fetch() : false;

            if (is_array($row)) {
                if (!empty($row['atelier_id'])) {
                    $config['atelier_id'] = (int)$row['atelier_id'];
                }
                if (isset($row['nom_atelier']) && trim((string)$row['nom_atelier']) !== '') {
                    $config['nom_atelier'] = trim((string)$row['nom_atelier']);
                }
                if (array_key_exists('whatsapp', $row)) {
                    $config['whatsapp'] = trim((string)($row['whatsapp'] ?? ''));
                }
                if (array_key_exists('whatsapp_enabled', $row)) {
                    $config['whatsapp_enabled'] = ((int)$row['whatsapp_enabled'] === 1) ? 1 : 0;
                }
                if (array_key_exists('whatsapp_welcome_message', $row) && $row['whatsapp_welcome_message'] !== null) {
                    $msg = trim((string)$row['whatsapp_welcome_message']);
                    if ($msg !== '') {
                        $config['whatsapp_welcome_message'] = $msg;
                    }
                }
                if (array_key_exists('whatsapp_api_enabled', $row)) {
                    $config['whatsapp_api_enabled'] = ((int)$row['whatsapp_api_enabled'] === 1) ? 1 : 0;
                }
                if (!empty($row['whatsapp_api_mode']) && in_array($row['whatsapp_api_mode'], ['simulation', 'live'], true)) {
                    $config['whatsapp_api_mode'] = (string)$row['whatsapp_api_mode'];
                }
                if (!empty($row['whatsapp_phone_number_id'])) {
                    $config['whatsapp_phone_number_id'] = trim((string)$row['whatsapp_phone_number_id']);
                }
                if (!empty($row['whatsapp_business_account_id'])) {
                    $config['whatsapp_business_account_id'] = trim((string)$row['whatsapp_business_account_id']);
                }
                if (!empty($row['whatsapp_api_version'])) {
                    $config['whatsapp_api_version'] = trim((string)$row['whatsapp_api_version']);
                }
                foreach (['instagram_url', 'facebook_url'] as $socialCol) {
                    if (array_key_exists($socialCol, $row)) {
                        $config[$socialCol] = self::sanitizeExternalUrl((string)($row[$socialCol] ?? ''));
                    }
                }
                if (array_key_exists('updated_at', $row)) {
                    $config['updated_at'] = $row['updated_at'];
                }
            }
        } catch (Throwable $e) {
            error_log('ShopSettings::getWhatsAppConfig fallback : ' . $e->getMessage());
        }

        return $config;
    }

    /**
     * Met à jour uniquement la configuration WhatsApp dans `atelier_info`
     * sans altérer les autres informations de l'atelier.
     *
     * @return array{saved: bool, schema_complete: bool, missing_columns: string[]}
     */
    public function updateWhatsAppConfig(string $normalizedWhatsapp, int $enabled, string $welcomeMessage): array
    {
        if (!$this->hasAtelierTable()) {
            return [
                'saved'           => false,
                'schema_complete' => false,
                'missing_columns' => ['atelier_info'],
            ];
        }

        $cols = $this->getAtelierColumns();
        $hasEnabledCol = !empty($cols['whatsapp_enabled']);
        $hasWelcomeCol = !empty($cols['whatsapp_welcome_message']);

        $missing = [];
        if (!$hasEnabledCol) {
            $missing[] = 'whatsapp_enabled';
        }
        if (!$hasWelcomeCol) {
            $missing[] = 'whatsapp_welcome_message';
        }

        $whatsappVal = trim($normalizedWhatsapp) !== '' ? trim($normalizedWhatsapp) : null;
        $enabledVal  = ($enabled === 1) ? 1 : 0;
        $welcomeVal  = trim($welcomeMessage) !== '' ? trim($welcomeMessage) : null;

        $stmtExisting = $this->db->query('SELECT `atelier_id` FROM `atelier_info` ORDER BY `atelier_id` ASC LIMIT 1');
        $existingId   = $stmtExisting !== false ? $stmtExisting->fetchColumn() : false;

        if ($existingId) {
            $setClauses = ['`whatsapp` = :whatsapp'];
            $params     = [
                ':whatsapp' => $whatsappVal,
                ':id'       => (int)$existingId,
            ];

            if ($hasEnabledCol) {
                $setClauses[]        = '`whatsapp_enabled` = :enabled';
                $params[':enabled']  = $enabledVal;
            }
            if ($hasWelcomeCol) {
                $setClauses[]        = '`whatsapp_welcome_message` = :welcome';
                $params[':welcome']  = $welcomeVal;
            }
            if (!empty($cols['updated_at'])) {
                $setClauses[] = '`updated_at` = NOW()';
            }

            $sql = 'UPDATE `atelier_info` SET ' . implode(', ', $setClauses) . ' WHERE `atelier_id` = :id';
            $upd = $this->db->prepare($sql);
            $ok  = $upd->execute($params);

            return [
                'saved'           => $ok,
                'schema_complete' => empty($missing),
                'missing_columns' => $missing,
            ];
        }

        // Cas d'une base neuve vide après migration : insère la fiche de base sans écraser de données
        $insertCols = [
            'nom_atelier' => WhatsApp::DEFAULT_SHOP_NAME,
            'slogan'      => 'Le goût qui fait la différence',
            'histoire'    => 'Pâtisserie artisanale tunisienne spécialisée dans les Zouzzas faites maison.',
            'adresse'     => 'Menzel Bouzelfa',
            'ville'       => 'Nabeul, Tunisie',
            'horaires'    => 'Tous les jours sauf le lundi',
            'telephone'   => $whatsappVal ?? '99324295',
            'whatsapp'    => $whatsappVal,
            'email'       => 'sweetzouzza@gmail.com',
        ];
        if ($hasEnabledCol) {
            $insertCols['whatsapp_enabled'] = $enabledVal;
        }
        if ($hasWelcomeCol) {
            $insertCols['whatsapp_welcome_message'] = $welcomeVal;
        }

        $colNamesSql = [];
        $placeSql    = [];
        $params      = [];
        foreach ($insertCols as $colName => $val) {
            if (!empty($cols[$colName])) {
                $colNamesSql[]         = "`{$colName}`";
                $placeSql[]            = ":{$colName}";
                $params[":{$colName}"] = $val;
            }
        }

        $sql = 'INSERT INTO `atelier_info` (' . implode(', ', $colNamesSql) . ') VALUES (' . implode(', ', $placeSql) . ')';
        $ins = $this->db->prepare($sql);
        $ok  = $ins->execute($params);

        return [
            'saved'           => $ok,
            'schema_complete' => empty($missing),
            'missing_columns' => $missing,
        ];
    }

    /**
     * Retourne l'état masqué des secrets serveur Meta (sans exposer les valeurs réelles)
     */
    public static function getServerMetaSecretsStatus(): array
    {
        return [
            'access_token'         => WhatsAppCloudClient::getSecretMaskInfo('META_WHATSAPP_ACCESS_TOKEN'),
            'app_secret'           => WhatsAppCloudClient::getSecretMaskInfo('META_WHATSAPP_APP_SECRET'),
            'webhook_verify_token' => WhatsAppCloudClient::getSecretMaskInfo('META_WHATSAPP_WEBHOOK_VERIFY_TOKEN'),
        ];
    }

    /**
     * Met à jour uniquement les paramètres techniques non secrets Meta Cloud API (Phase C)
     *
     * @return array{saved: bool, missing_columns: string[]}
     */
    public function updateCloudApiConfig(
        int $apiEnabled,
        string $apiMode,
        string $phoneNumberId,
        string $wabaId,
        string $apiVersion
    ): array {
        if (!$this->hasAtelierTable()) {
            return ['saved' => false, 'missing_columns' => ['atelier_info']];
        }

        $cols = $this->getAtelierColumns();
        $requiredCols = [
            'whatsapp_api_enabled',
            'whatsapp_api_mode',
            'whatsapp_phone_number_id',
            'whatsapp_business_account_id',
            'whatsapp_api_version',
        ];
        $missing = [];
        foreach ($requiredCols as $c) {
            if (empty($cols[$c])) {
                $missing[] = $c;
            }
        }

        if (!empty($missing)) {
            return ['saved' => false, 'missing_columns' => $missing];
        }

        $stmtExisting = $this->db->query('SELECT `atelier_id` FROM `atelier_info` ORDER BY `atelier_id` ASC LIMIT 1');
        $existingId   = $stmtExisting !== false ? $stmtExisting->fetchColumn() : false;
        if (!$existingId) {
            return ['saved' => false, 'missing_columns' => ['atelier_info_row']];
        }

        $cleanMode    = ($apiMode === 'live') ? 'live' : 'simulation';
        $cleanVersion = trim($apiVersion) !== '' ? trim($apiVersion) : WhatsAppCloudClient::DEFAULT_API_VERSION;

        $sql = 'UPDATE `atelier_info`
                SET `whatsapp_api_enabled` = :enabled,
                    `whatsapp_api_mode` = :mode,
                    `whatsapp_phone_number_id` = :phone_id,
                    `whatsapp_business_account_id` = :waba_id,
                    `whatsapp_api_version` = :api_version,
                    `updated_at` = NOW()
                WHERE `atelier_id` = :id';

        $stmt = $this->db->prepare($sql);
        $ok = $stmt->execute([
            ':enabled'     => ($apiEnabled === 1) ? 1 : 0,
            ':mode'        => $cleanMode,
            ':phone_id'    => trim($phoneNumberId) !== '' ? trim($phoneNumberId) : null,
            ':waba_id'     => trim($wabaId) !== '' ? trim($wabaId) : null,
            ':api_version' => $cleanVersion,
            ':id'          => (int)$existingId,
        ]);

        return ['saved' => $ok, 'missing_columns' => []];
    }
}
