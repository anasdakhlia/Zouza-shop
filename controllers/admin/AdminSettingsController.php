<?php
/**
 * ZOUZA SHOP - Contrôleur d'Administration des Paramètres WhatsApp (Phases B & C)
 *
 * Gère :
 * - Phase B : bouton Click to Chat (numéro boutique, activation, message d'accueil)
 * - Phase C : notifications automatiques Meta Cloud API (mode simulation/live,
 *   identifiants techniques non secrets, modèles par statut, file d'attente,
 *   historique, test de simulation et relance manuelle anti-doublon).
 *
 * Strictement protégé par RBAC administrateur et jeton CSRF.
 */

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/WhatsApp.php';
require_once __DIR__ . '/../../core/WhatsAppCloudClient.php';
require_once __DIR__ . '/../../core/OrderNotificationService.php';
require_once __DIR__ . '/../../models/ShopSettings.php';
require_once __DIR__ . '/../../models/WhatsAppNotification.php';
require_once __DIR__ . '/../../models/Order.php';

class AdminSettingsController extends Controller
{
    private ShopSettings $settingsModel;
    private WhatsAppNotification $notifModel;
    private OrderNotificationService $notificationService;

    public function __construct()
    {
        $this->requireAdmin();
        $this->settingsModel       = new ShopSettings();
        $this->notifModel          = new WhatsAppNotification();
        $this->notificationService = new OrderNotificationService(null, $this->settingsModel, $this->notifModel);
    }

    /**
     * Affiche la page de configuration WhatsApp (Phase B + Phase C)
     */
    public function whatsapp(): void
    {
        $this->requireAdmin();

        $config     = $this->settingsModel->getWhatsAppConfig();
        $old        = $_SESSION['_whatsapp_old'] ?? [];
        $errors     = $_SESSION['_whatsapp_errors'] ?? [];
        $apiOld     = $_SESSION['_whatsapp_api_old'] ?? [];
        $apiErrors  = $_SESSION['_whatsapp_api_errors'] ?? [];
        $tplErrors  = $_SESSION['_whatsapp_tpl_errors'] ?? [];
        $simPreview = $_SESSION['_whatsapp_sim_preview'] ?? null;
        unset(
            $_SESSION['_whatsapp_old'],
            $_SESSION['_whatsapp_errors'],
            $_SESSION['_whatsapp_api_old'],
            $_SESSION['_whatsapp_api_errors'],
            $_SESSION['_whatsapp_tpl_errors'],
            $_SESSION['_whatsapp_sim_preview']
        );

        $previewUrl   = WhatsApp::buildFloatingContactUrl($config);
        $metaSecrets  = ShopSettings::getServerMetaSecretsStatus();
        $hasPhaseCTables = $this->notifModel->hasNotificationTables();
        $templates    = $this->notifModel->getAllTemplates();

        $notifStatusFilter = trim((string)($_GET['notif_status'] ?? ''));
        if (!in_array($notifStatusFilter, WhatsAppNotification::ALLOWED_STATUSES, true)) {
            $notifStatusFilter = '';
        }
        $notifications = $this->notifModel->getNotifications($notifStatusFilter !== '' ? $notifStatusFilter : null, 30);
        $notifCounts   = $this->notifModel->getStatusCounts();

        $this->render('backoffice/settings/whatsapp', [
            'pageTitle'         => 'Configuration WhatsApp',
            'config'            => $config,
            'old'               => $old,
            'errors'            => $errors,
            'apiOld'            => $apiOld,
            'apiErrors'         => $apiErrors,
            'tplErrors'         => $tplErrors,
            'simPreview'        => $simPreview,
            'previewUrl'        => $previewUrl,
            'maxLength'         => WhatsApp::MAX_WELCOME_LENGTH,
            'metaSecrets'       => $metaSecrets,
            'hasPhaseCTables'   => $hasPhaseCTables,
            'templates'         => $templates,
            'notifications'     => $notifications,
            'notifCounts'       => $notifCounts,
            'notifStatusFilter' => $notifStatusFilter,
            'statusLabels'      => Order::STATUS_LABELS,
            'webhookUrl'        => BASE_URL . '/webhooks/whatsapp',
        ], 'admin');
    }

    /**
     * Phase B : Valide et enregistre les paramètres Click to Chat dans `atelier_info`
     */
    public function updateWhatsapp(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $enabled    = (isset($_POST['whatsapp_enabled']) && $_POST['whatsapp_enabled'] === '1') ? 1 : 0;
        $rawPhone   = trim((string)($_POST['whatsapp'] ?? ''));
        $welcomeMsg = trim(str_replace("\0", '', (string)($_POST['whatsapp_welcome_message'] ?? '')));

        $errors          = [];
        $normalizedPhone = '';

        if ($enabled === 1 || $rawPhone !== '') {
            $phoneCheck = WhatsApp::validatePhone($rawPhone);
            if (!$phoneCheck['valid']) {
                $errors['whatsapp'] = (string)$phoneCheck['error'];
            } else {
                $normalizedPhone = $phoneCheck['normalized'];
            }
        }

        if ($enabled === 1 && $welcomeMsg === '') {
            $errors['whatsapp_welcome_message'] = 'Le message d\'accueil personnalisé est obligatoire lorsque WhatsApp est activé.';
        } elseif (mb_strlen($welcomeMsg) > WhatsApp::MAX_WELCOME_LENGTH) {
            $errors['whatsapp_welcome_message'] = 'Le message d\'accueil ne doit pas dépasser ' . WhatsApp::MAX_WELCOME_LENGTH . ' caractères.';
        }

        if (!empty($errors)) {
            $_SESSION['_whatsapp_old']    = $_POST;
            $_SESSION['_whatsapp_errors'] = $errors;
            Session::setFlash('error', 'Veuillez corriger les erreurs signalées dans le formulaire.');
            $this->redirect('/admin/settings/whatsapp');
        }

        try {
            $finalWelcome = $welcomeMsg !== '' ? $welcomeMsg : WhatsApp::DEFAULT_WELCOME_MESSAGE;
            $result       = $this->settingsModel->updateWhatsAppConfig($normalizedPhone, $enabled, $finalWelcome);

            if (!$result['saved']) {
                Session::setFlash('error', 'La table atelier_info est introuvable. Impossible d\'enregistrer la configuration WhatsApp.');
            } elseif (!$result['schema_complete']) {
                Session::setFlash(
                    'info',
                    'Le numéro WhatsApp a été enregistré dans atelier_info. Exécutez la migration database/migrations/add_whatsapp_config.sql pour sauvegarder l\'activation et le message d\'accueil en base.'
                );
            } else {
                Session::setFlash('success', 'La configuration WhatsApp de la boutique a été mise à jour avec succès.');
            }
        } catch (Throwable $e) {
            error_log('Erreur mise à jour configuration WhatsApp : ' . $e->getMessage());
            $_SESSION['_whatsapp_old'] = $_POST;
            Session::setFlash('error', 'Une erreur technique est survenue lors de l\'enregistrement.');
        }

        $this->redirect('/admin/settings/whatsapp');
    }

    /**
     * Phase C : Enregistre la configuration technique Meta Cloud API (non secrète)
     */
    public function updateCloudApi(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $apiEnabled    = (isset($_POST['whatsapp_api_enabled']) && $_POST['whatsapp_api_enabled'] === '1') ? 1 : 0;
        $apiMode       = trim((string)($_POST['whatsapp_api_mode'] ?? 'simulation'));
        $phoneNumberId = trim((string)($_POST['whatsapp_phone_number_id'] ?? ''));
        $wabaId        = trim((string)($_POST['whatsapp_business_account_id'] ?? ''));
        $apiVersion    = trim((string)($_POST['whatsapp_api_version'] ?? WhatsAppCloudClient::DEFAULT_API_VERSION));

        $errors = [];
        if (!in_array($apiMode, ['simulation', 'live'], true)) {
            $errors['whatsapp_api_mode'] = 'Mode invalide (simulation ou live uniquement).';
        }

        if ($phoneNumberId !== '' && !WhatsAppCloudClient::isValidMetaNumericId($phoneNumberId)) {
            $errors['whatsapp_phone_number_id'] = 'Phone Number ID invalide (5 à 40 chiffres uniquement).';
        }

        if ($wabaId !== '' && !WhatsAppCloudClient::isValidMetaNumericId($wabaId)) {
            $errors['whatsapp_business_account_id'] = 'WhatsApp Business Account ID invalide (5 à 40 chiffres uniquement).';
        }

        if (!WhatsAppCloudClient::isValidApiVersion($apiVersion)) {
            $errors['whatsapp_api_version'] = 'Version API Meta invalide (format attendu : ex. v21.0).';
        }

        // Garde-fou strict : impossible d'activer le mode réel 'live' sans Phone Number ID ni Access Token serveur
        $effectivePhoneId = $phoneNumberId !== '' ? $phoneNumberId : WhatsAppCloudClient::getServerSetting('META_WHATSAPP_PHONE_NUMBER_ID');
        $hasServerToken   = WhatsAppCloudClient::getServerSetting('META_WHATSAPP_ACCESS_TOKEN') !== '';
        if ($apiMode === 'live') {
            if ($effectivePhoneId === '' || !WhatsAppCloudClient::isValidMetaNumericId($effectivePhoneId)) {
                $errors['whatsapp_phone_number_id'] = 'Un Phone Number ID valide est obligatoire pour activer le mode Production (live).';
            }
            if (!$hasServerToken) {
                $errors['whatsapp_api_mode'] = 'Impossible d\'activer le mode Production sans META_WHATSAPP_ACCESS_TOKEN configuré côté serveur (config.local.php ou variables d\'environnement).';
            }
        }

        if (!empty($errors)) {
            $_SESSION['_whatsapp_api_old']    = $_POST;
            $_SESSION['_whatsapp_api_errors'] = $errors;
            Session::setFlash('error', 'Paramètres Meta Cloud API invalides ou incomplets.');
            $this->redirect('/admin/settings/whatsapp#cloud-api');
        }

        try {
            $res = $this->settingsModel->updateCloudApiConfig($apiEnabled, $apiMode, $phoneNumberId, $wabaId, $apiVersion);
            if (!empty($res['missing_columns'])) {
                Session::setFlash(
                    'error',
                    'Migration Phase C requise : exécutez database/migrations/add_whatsapp_cloud_api_notifications.sql avant d\'enregistrer ces paramètres.'
                );
            } elseif ($res['saved']) {
                Session::setFlash('success', 'Paramètres Meta Cloud API enregistrés avec succès.');
            } else {
                Session::setFlash('error', 'Impossible d\'enregistrer les paramètres Meta Cloud API.');
            }
        } catch (Throwable $e) {
            error_log('Erreur enregistrement Cloud API : ' . $e->getMessage());
            Session::setFlash('error', 'Une erreur technique est survenue lors de l\'enregistrement.');
        }

        $this->redirect('/admin/settings/whatsapp#cloud-api');
    }

    /**
     * Phase C : Met à jour les modèles de notifications par statut réel de commande
     */
    public function updateTemplates(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        if (!$this->notifModel->hasNotificationTables()) {
            Session::setFlash('error', 'Tables Phase C non encore migrées. Exécutez add_whatsapp_cloud_api_notifications.sql.');
            $this->redirect('/admin/settings/whatsapp#templates');
        }

        $submitted = $_POST['templates'] ?? [];
        if (!is_array($submitted)) {
            Session::setFlash('error', 'Données de modèles invalides.');
            $this->redirect('/admin/settings/whatsapp#templates');
        }

        $errors = [];
        $cleanBatch = [];

        foreach (['confirmed', 'preparing', 'ready', 'delivered', 'cancelled'] as $statusKey) {
            $row = $submitted[$statusKey] ?? null;
            if (!is_array($row)) {
                continue;
            }

            $metaName = trim((string)($row['meta_template_name'] ?? ''));
            $langCode = trim((string)($row['language_code'] ?? 'fr'));
            $preview  = trim(str_replace("\0", '', (string)($row['body_preview'] ?? '')));
            $trackUrl = (isset($row['include_tracking_url']) && $row['include_tracking_url'] === '1') ? 1 : 0;
            $isActive = (isset($row['is_active']) && $row['is_active'] === '1') ? 1 : 0;

            if ($metaName === '' || preg_match('/^[a-z0-9_]{1,128}$/', $metaName) !== 1) {
                $errors[$statusKey] = "Nom de modèle Meta invalide pour '{$statusKey}' (minuscules, chiffres et _ uniquement).";
            } elseif (preg_match('/^[a-z]{2}(_[A-Z]{2})?$/', $langCode) !== 1) {
                $errors[$statusKey] = "Code langue invalide pour '{$statusKey}' (ex: fr ou fr_FR).";
            } elseif ($preview === '' || mb_strlen($preview) > 500) {
                $errors[$statusKey] = "L'aperçu français pour '{$statusKey}' doit contenir entre 1 et 500 caractères.";
            } else {
                $cleanBatch[$statusKey] = [
                    'meta_name' => $metaName,
                    'lang'      => $langCode,
                    'preview'   => $preview,
                    'track'     => $trackUrl,
                    'active'    => $isActive,
                ];
            }
        }

        if (!empty($errors)) {
            $_SESSION['_whatsapp_tpl_errors'] = $errors;
            Session::setFlash('error', 'Certains modèles de notification contiennent des erreurs.');
            $this->redirect('/admin/settings/whatsapp#templates');
        }

        foreach ($cleanBatch as $statusKey => $tpl) {
            $this->notifModel->updateTemplate(
                $statusKey,
                $tpl['meta_name'],
                $tpl['lang'],
                $tpl['preview'],
                $tpl['track'],
                $tpl['active']
            );
        }

        Session::setFlash('success', 'Modèles de notifications WhatsApp mis à jour avec succès.');
        $this->redirect('/admin/settings/whatsapp#templates');
    }

    /**
     * Phase C : Lance un test de simulation complet (aucun appel réel vers Meta)
     */
    public function simulate(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $eventStatus = trim((string)($_POST['sim_event_status'] ?? 'confirmed'));
        $allowedEvents = ['confirmed', 'preparing', 'ready', 'delivered', 'cancelled'];
        if (!in_array($eventStatus, $allowedEvents, true)) {
            $eventStatus = 'confirmed';
        }

        $testPhone = trim((string)($_POST['sim_phone'] ?? '99 324 295'));
        $phoneCheck = WhatsApp::validatePhone($testPhone);
        if (!$phoneCheck['valid']) {
            Session::setFlash('error', 'Numéro de test invalide pour la simulation : ' . $phoneCheck['error']);
            $this->redirect('/admin/settings/whatsapp#cloud-api');
        }

        $_SESSION['_whatsapp_sim_preview'] = $this->notificationService->buildSimulationPreview($eventStatus, $testPhone);
        Session::setFlash('info', 'Simulation générée avec succès : aucun vrai message WhatsApp n\'a été envoyé.');
        $this->redirect('/admin/settings/whatsapp#cloud-api');
    }

    /**
     * Phase C : Relance manuellement une notification en échec (contrôle anti-doublon)
     */
    public function retryNotification(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $notificationId = filter_input(INPUT_POST, 'notification_id', FILTER_VALIDATE_INT);
        $returnTo       = trim((string)($_POST['return_to'] ?? 'settings'));

        if (!$notificationId || $notificationId <= 0) {
            Session::setFlash('error', 'Identifiant de notification invalide.');
            $this->redirect('/admin/settings/whatsapp#history');
        }

        $existing = $this->notifModel->findById($notificationId);
        $res      = $this->notificationService->retryFailedNotification((int)$notificationId);
        Session::setFlash($res['ok'] ? 'success' : 'error', $res['message']);

        if ($returnTo === 'order' && $existing && !empty($existing['order_id'])) {
            $this->redirect('/admin/orders/detail?id=' . (int)$existing['order_id']);
        }

        $this->redirect('/admin/settings/whatsapp#history');
    }

    /**
     * Phase C : Traite manuellement les notifications en file d'attente / éligibles au renvoi
     */
    public function processQueue(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        if (!$this->notifModel->hasNotificationTables()) {
            Session::setFlash('error', 'Tables Phase C non encore migrées.');
            $this->redirect('/admin/settings/whatsapp#history');
        }

        $stats = $this->notificationService->processPendingQueue(20);
        Session::setFlash(
            'info',
            sprintf(
                'File traitée (%d) : %d envoyé(s), %d simulé(s), %d échec(s), %d ignoré(s).',
                $stats['total'],
                $stats['sent'],
                $stats['simulated'],
                $stats['failed'],
                $stats['skipped']
            )
        );
        $this->redirect('/admin/settings/whatsapp#history');
    }
}
