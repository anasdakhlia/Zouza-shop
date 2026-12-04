<?php
$hasOld          = !empty($old);
$displayPhone    = WhatsApp::formatDisplayNumber($config['whatsapp'] ?? '');
$normalizedSaved = WhatsApp::normalizeNumber($config['whatsapp'] ?? '');
$valPhone        = $hasOld
    ? (string)($old['whatsapp'] ?? '')
    : ($displayPhone !== '' ? $displayPhone : (string)($config['whatsapp'] ?? ''));
$valEnabled = $hasOld
    ? ((isset($old['whatsapp_enabled']) && $old['whatsapp_enabled'] === '1') ? 1 : 0)
    : (int)($config['whatsapp_enabled'] ?? 1);
$valWelcome = $hasOld
    ? (string)($old['whatsapp_welcome_message'] ?? '')
    : (string)($config['whatsapp_welcome_message'] ?? WhatsApp::DEFAULT_WELCOME_MESSAGE);

$schemaComplete  = !empty($config['schema_complete']);
$hasPhaseCApi    = !empty($config['has_phase_c_api_cols']);
$hasPhaseCTables = !empty($hasPhaseCTables);
$maxLength       = (int)($maxLength ?? WhatsApp::MAX_WELCOME_LENGTH);

// Valeurs Phase C Cloud API
$hasApiOld       = !empty($apiOld);
$valApiEnabled   = $hasApiOld
    ? ((isset($apiOld['whatsapp_api_enabled']) && $apiOld['whatsapp_api_enabled'] === '1') ? 1 : 0)
    : (int)($config['whatsapp_api_enabled'] ?? 0);
$valApiMode      = $hasApiOld
    ? (string)($apiOld['whatsapp_api_mode'] ?? 'simulation')
    : (string)($config['whatsapp_api_mode'] ?? 'simulation');
$valPhoneNumId   = $hasApiOld
    ? (string)($apiOld['whatsapp_phone_number_id'] ?? '')
    : (string)($config['whatsapp_phone_number_id'] ?? '');
$valWabaId       = $hasApiOld
    ? (string)($apiOld['whatsapp_business_account_id'] ?? '')
    : (string)($config['whatsapp_business_account_id'] ?? '');
$valApiVersion   = $hasApiOld
    ? (string)($apiOld['whatsapp_api_version'] ?? WhatsAppCloudClient::DEFAULT_API_VERSION)
    : (string)($config['whatsapp_api_version'] ?? WhatsAppCloudClient::DEFAULT_API_VERSION);

$templates         = $templates ?? [];
$notifications     = $notifications ?? [];
$notifCounts       = $notifCounts ?? [];
$notifStatusFilter = $notifStatusFilter ?? '';
$metaSecrets       = $metaSecrets ?? [];
$statusLabels      = $statusLabels ?? Order::STATUS_LABELS;
$webhookUrl        = $webhookUrl ?? (BASE_URL . '/webhooks/whatsapp');
?>
<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin" class="text-decoration-none">Tableau de bord</a></li>
        <li class="breadcrumb-item active" aria-current="page">Configuration WhatsApp</li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Configuration WhatsApp (Click to Chat &amp; Cloud API)</h1>
        <p class="text-muted small mb-0">
            Configurez le contact client (Phase B) et les notifications automatiques officielles Meta (Phase C) pour <strong><?= e($config['nom_atelier'] ?? WhatsApp::DEFAULT_SHOP_NAME) ?></strong>.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="#cloud-api" class="btn btn-outline-primary btn-sm">Cloud API Meta</a>
        <a href="#templates" class="btn btn-outline-primary btn-sm">Modèles</a>
        <a href="#history" class="btn btn-outline-primary btn-sm">Historique (<?= (int)($notifCounts['all'] ?? 0) ?>)</a>
        <a href="<?= BASE_URL ?>/admin" class="btn btn-outline-secondary btn-sm">&larr; Tableau de bord</a>
    </div>
</div>

<?php if (!$schemaComplete): ?>
    <div class="alert alert-warning border shadow-sm mb-3">
        <strong>Compatibilité pré-migration Phase B :</strong> exécutez <code>database/migrations/add_whatsapp_config.sql</code> si ce n'est pas déjà fait.
    </div>
<?php endif; ?>

<?php if (!$hasPhaseCApi || !$hasPhaseCTables): ?>
    <div class="alert alert-info border shadow-sm mb-4">
        <strong>Compatibilité pré-migration Phase C active :</strong> les tables/colonnes Phase C (<code>whatsapp_notification_templates</code>, <code>whatsapp_notifications</code>, paramètres Cloud API et opt-in) ne sont pas encore installées sur la base active.
        Le mode simulation aperçu fonctionne déjà ; exécutez <code>database/migrations/add_whatsapp_cloud_api_notifications.sql</code> après validation pour activer l'enregistrement et l'historique complet en base.
    </div>
<?php endif; ?>

<!-- ====================================================================== -->
<!-- PHASE B : CLICK TO CHAT (CONSERVÉE INTÉGRALEMENT)                      -->
<!-- ====================================================================== -->
<div class="row g-4 mb-5">
    <div class="col-lg-7">
        <div class="card admin-card p-4">
            <h2 class="h5 fw-bold text-dark mb-3 border-bottom pb-2">1. Contact WhatsApp Click to Chat (Phase B)</h2>

            <form method="POST" action="<?= BASE_URL ?>/admin/settings/whatsapp" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="mb-4 p-3 rounded-3 bg-light border d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <label class="form-check-label fw-semibold text-dark d-block" for="whatsapp_enabled">
                            Activer les boutons WhatsApp sur le site
                        </label>
                        <small class="text-muted">
                            Affiche le bouton flottant sur le Front Office et le bouton de contact sur les pages de confirmation et suivi de commande.
                        </small>
                    </div>
                    <div class="form-check form-switch fs-4 mb-0">
                        <input class="form-check-input"
                               type="checkbox"
                               role="switch"
                               id="whatsapp_enabled"
                               name="whatsapp_enabled"
                               value="1"
                               <?= $valEnabled === 1 ? 'checked' : '' ?>>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="whatsapp" class="form-label fw-semibold">
                        Numéro WhatsApp de la boutique <span class="text-danger">*</span>
                    </label>
                    <input type="tel"
                           id="whatsapp"
                           name="whatsapp"
                           class="form-control <?= !empty($errors['whatsapp']) ? 'is-invalid' : '' ?>"
                           value="<?= e($valPhone) ?>"
                           placeholder="Ex: 99 324 295"
                           maxlength="30">
                    <?php if (!empty($errors['whatsapp'])): ?>
                        <div class="invalid-feedback"><?= e($errors['whatsapp']) ?></div>
                    <?php endif; ?>
                    <div class="form-text">
                        Affiché sous le format <code>99 324 295</code> et stocké en base au format international <code>21699324295</code> dans <code>atelier_info.whatsapp</code> pour les liens <code>https://wa.me/</code>.
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="whatsapp_welcome_message" class="form-label fw-semibold mb-0">
                            Message d'accueil personnalisé <span class="text-danger">*</span>
                        </label>
                        <span class="small text-muted" id="welcomeCharCounter">
                            <?= mb_strlen($valWelcome) ?> / <?= $maxLength ?>
                        </span>
                    </div>
                    <textarea id="whatsapp_welcome_message"
                              name="whatsapp_welcome_message"
                              rows="3"
                              maxlength="<?= $maxLength ?>"
                              class="form-control <?= !empty($errors['whatsapp_welcome_message']) ? 'is-invalid' : '' ?>"
                              placeholder="Bonjour Sweet Zouzza — By Cyrine, je souhaite obtenir des renseignements..."><?= e($valWelcome) ?></textarea>
                    <?php if (!empty($errors['whatsapp_welcome_message'])): ?>
                        <div class="invalid-feedback"><?= e($errors['whatsapp_welcome_message']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <button type="submit" class="btn btn-zouza px-4">
                        Enregistrer Click to Chat
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card admin-card p-4 h-100">
            <h2 class="h5 fw-bold text-dark mb-3 border-bottom pb-2">État Click to Chat &amp; Aperçu</h2>

            <div class="mb-3">
                <span class="text-muted small d-block">Statut Front Office :</span>
                <?php if (WhatsApp::isEnabled($config)): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">
                        &#10003; Actif et prêt
                    </span>
                <?php else: ?>
                    <span class="badge bg-secondary-subtle text-secondary border px-3 py-2 rounded-pill">
                        Désactivé ou numéro non configuré
                    </span>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <span class="text-muted small d-block">Numéro affiché / lien E.164 :</span>
                <?php if ($normalizedSaved !== ''): ?>
                    <strong class="text-dark d-block"><?= e($displayPhone) ?></strong>
                    <code class="small text-muted">https://wa.me/<?= e($normalizedSaved) ?></code>
                <?php else: ?>
                    <span class="text-muted small fst-italic">Aucun numéro valide enregistré</span>
                <?php endif; ?>
            </div>

            <div class="mb-0">
                <span class="text-muted small d-block mb-1">Aperçu dynamique du lien Click to Chat :</span>
                <div class="p-3 bg-light border rounded-3 small">
                    <div class="text-break font-monospace text-muted mb-2" id="waPreviewUrlText">
                        <?= $previewUrl !== '' ? e($previewUrl) : 'Lien indisponible (désactivé ou numéro vide)' ?>
                    </div>
                    <?php if ($previewUrl !== ''): ?>
                        <a href="<?= e($previewUrl) ?>"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn btn-sm btn-success rounded-pill px-3">
                            Tester le lien wa.me &nearr;
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ====================================================================== -->
<!-- PHASE C : NOTIFICATIONS AUTOMATIQUES META WHATSAPP CLOUD API           -->
<!-- ====================================================================== -->
<div class="row g-4 mb-5" id="cloud-api">
    <div class="col-lg-7">
        <div class="card admin-card p-4">
            <h2 class="h5 fw-bold text-dark mb-3 border-bottom pb-2">
                2. Notifications automatiques — Meta Cloud API (Phase C)
            </h2>

            <form method="POST" action="<?= BASE_URL ?>/admin/settings/whatsapp/api" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="mb-3 p-3 rounded-3 bg-light border d-flex align-items-center justify-content-between gap-3">
                    <div>
                        <label class="form-check-label fw-semibold text-dark d-block" for="whatsapp_api_enabled">
                            Activer les notifications automatiques sur changement de statut
                        </label>
                        <small class="text-muted">
                            Exige en plus le consentement explicite (<code>opt-in</code>) du client lors de sa commande.
                        </small>
                    </div>
                    <div class="form-check form-switch fs-4 mb-0">
                        <input class="form-check-input"
                               type="checkbox"
                               role="switch"
                               id="whatsapp_api_enabled"
                               name="whatsapp_api_enabled"
                               value="1"
                               <?= $valApiEnabled === 1 ? 'checked' : '' ?>>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="whatsapp_api_mode" class="form-label fw-semibold">Mode d'exécution</label>
                    <select id="whatsapp_api_mode"
                            name="whatsapp_api_mode"
                            class="form-select <?= !empty($apiErrors['whatsapp_api_mode']) ? 'is-invalid' : '' ?>">
                        <option value="simulation" <?= $valApiMode !== 'live' ? 'selected' : '' ?>>
                            Simulation (aucun appel réel vers Meta — recommandé sans accès)
                        </option>
                        <option value="live" <?= $valApiMode === 'live' ? 'selected' : '' ?>>
                            Production Meta Cloud API (envoi réel avec jetons serveur)
                        </option>
                    </select>
                    <?php if (!empty($apiErrors['whatsapp_api_mode'])): ?>
                        <div class="invalid-feedback"><?= e($apiErrors['whatsapp_api_mode']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="whatsapp_phone_number_id" class="form-label fw-semibold">Meta Phone Number ID</label>
                        <input type="text"
                               id="whatsapp_phone_number_id"
                               name="whatsapp_phone_number_id"
                               class="form-control <?= !empty($apiErrors['whatsapp_phone_number_id']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valPhoneNumId) ?>"
                               placeholder="Ex: 123456789012345"
                               maxlength="64">
                        <?php if (!empty($apiErrors['whatsapp_phone_number_id'])): ?>
                            <div class="invalid-feedback"><?= e($apiErrors['whatsapp_phone_number_id']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label for="whatsapp_business_account_id" class="form-label fw-semibold">WhatsApp Business Account ID (WABA)</label>
                        <input type="text"
                               id="whatsapp_business_account_id"
                               name="whatsapp_business_account_id"
                               class="form-control <?= !empty($apiErrors['whatsapp_business_account_id']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valWabaId) ?>"
                               placeholder="Ex: 987654321098765"
                               maxlength="64">
                        <?php if (!empty($apiErrors['whatsapp_business_account_id'])): ?>
                            <div class="invalid-feedback"><?= e($apiErrors['whatsapp_business_account_id']) ?></div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="whatsapp_api_version" class="form-label fw-semibold">Version Meta Graph API</label>
                    <input type="text"
                           id="whatsapp_api_version"
                           name="whatsapp_api_version"
                           class="form-control <?= !empty($apiErrors['whatsapp_api_version']) ? 'is-invalid' : '' ?>"
                           value="<?= e($valApiVersion) ?>"
                           placeholder="v21.0"
                           maxlength="16">
                    <?php if (!empty($apiErrors['whatsapp_api_version'])): ?>
                        <div class="invalid-feedback"><?= e($apiErrors['whatsapp_api_version']) ?></div>
                    <?php endif; ?>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary px-4">
                        Enregistrer la config Cloud API
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Panneau secrets serveur masqués + Simulateur -->
    <div class="col-lg-5">
        <div class="card admin-card p-4 mb-4">
            <h3 class="h6 fw-bold text-dark mb-3 border-bottom pb-2">Secrets serveur Meta (masqués)</h3>
            <p class="small text-muted mb-2">
                Les jetons secrets doivent être définis uniquement côté serveur dans <code>config/config.local.php</code> ou variables d'environnement (jamais exposés en HTML ni BDD publique).
            </p>
            <ul class="list-group list-group-flush small mb-3">
                <?php
                    $secretLabels = [
                        'access_token'         => 'META_WHATSAPP_ACCESS_TOKEN',
                        'app_secret'           => 'META_WHATSAPP_APP_SECRET',
                        'webhook_verify_token' => 'META_WHATSAPP_WEBHOOK_VERIFY_TOKEN',
                    ];
                ?>
                <?php foreach ($secretLabels as $sKey => $constName): ?>
                    <?php $sInfo = $metaSecrets[$sKey] ?? ['configured' => false, 'source' => 'non_configuré', 'masked' => 'Non configuré']; ?>
                    <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <code class="text-dark"><?= e($constName) ?></code>
                            <div class="text-muted" style="font-size: 0.72rem;">Source : <?= e($sInfo['source']) ?></div>
                        </div>
                        <span class="badge <?= !empty($sInfo['configured']) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border' ?>">
                            <?= e($sInfo['masked']) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="small bg-light p-2 rounded border">
                <span class="text-muted d-block">URL Webhook Meta à déclarer :</span>
                <code class="text-break"><?= e($webhookUrl) ?></code>
            </div>
        </div>

        <div class="card admin-card p-4">
            <h3 class="h6 fw-bold text-dark mb-2 border-bottom pb-2">Tester en mode simulation (sans envoi)</h3>
            <form method="POST" action="<?= BASE_URL ?>/admin/settings/whatsapp/simulate" class="row g-2 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="col-sm-6">
                    <label for="sim_event_status" class="form-label small fw-semibold">Événement</label>
                    <select id="sim_event_status" name="sim_event_status" class="form-select form-select-sm">
                        <?php foreach (['confirmed', 'preparing', 'ready', 'delivered', 'cancelled'] as $ev): ?>
                            <option value="<?= e($ev) ?>"><?= e($statusLabels[$ev] ?? $ev) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label for="sim_phone" class="form-label small fw-semibold">Tél. test</label>
                    <input type="text" id="sim_phone" name="sim_phone" class="form-control form-control-sm" value="99 324 295">
                </div>
                <div class="col-12 d-grid mt-2">
                    <button type="submit" class="btn btn-sm btn-outline-primary">
                        &#129514; Générer une simulation (0 envoi réel)
                    </button>
                </div>
            </form>

            <?php if (!empty($simPreview) && is_array($simPreview)): ?>
                <div class="mt-3 p-3 rounded-3 border bg-light small">
                    <div class="fw-semibold text-primary mb-1">
                        Résultat simulation — Modèle : <code><?= e($simPreview['template_name']) ?></code>
                    </div>
                    <div class="mb-2 text-dark"><?= e($simPreview['message_preview']) ?></div>
                    <div class="text-muted mb-1" style="font-size: 0.72rem;">Endpoint : <code><?= e($simPreview['endpoint']) ?></code></div>
                    <pre class="bg-white border rounded p-2 mb-0" style="max-height: 180px; overflow: auto; font-size: 0.72rem;"><?= e($simPreview['payload_json']) ?></pre>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ====================================================================== -->
<!-- MODÈLES PAR STATUT RÉEL DE COMMANDE                                    -->
<!-- ====================================================================== -->
<div class="card admin-card p-4 mb-5" id="templates">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 border-bottom pb-2 gap-2">
        <div>
            <h2 class="h5 fw-bold text-dark mb-1">3. Modèles approuvés Meta par statut de commande</h2>
            <p class="text-muted small mb-0">
                Mappés sur les statuts réels de <code>orders.statut</code> (<code>confirmed</code>, <code>preparing</code>, <code>ready</code>, <code>delivered</code>, <code>cancelled</code>).
                Le statut « expédiée » n'existe pas dans le workflow actuel ; <code>ready</code> et <code>delivered</code> couvrent l'expédition, le retrait et la remise finale.
            </p>
        </div>
    </div>

    <form method="POST" action="<?= BASE_URL ?>/admin/settings/whatsapp/templates">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Événement</th>
                        <th>Actif</th>
                        <th>Nom modèle Meta</th>
                        <th>Langue</th>
                        <th>Aperçu français (<code>{{1}}</code> client, <code>{{2}}</code> réf., <code>{{3}}</code> détail/lien)</th>
                        <th class="text-center">Lien suivi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($templates as $tpl): ?>
                        <?php $stKey = (string)$tpl['event_status']; ?>
                        <tr>
                            <td class="fw-semibold small text-nowrap">
                                <?= e($tpl['event_label'] ?? ($statusLabels[$stKey] ?? $stKey)) ?>
                                <div class="text-muted fw-normal" style="font-size: 0.72rem;"><code><?= e($stKey) ?></code></div>
                            </td>
                            <td>
                                <input class="form-check-input"
                                       type="checkbox"
                                       name="templates[<?= e($stKey) ?>][is_active]"
                                       value="1"
                                       <?= !empty($tpl['is_active']) ? 'checked' : '' ?>
                                       aria-label="Activer le modèle <?= e($stKey) ?>">
                            </td>
                            <td>
                                <input type="text"
                                       name="templates[<?= e($stKey) ?>][meta_template_name]"
                                       class="form-control form-control-sm <?= !empty($tplErrors[$stKey]) ? 'is-invalid' : '' ?>"
                                       value="<?= e($tpl['meta_template_name']) ?>"
                                       maxlength="128"
                                       required>
                            </td>
                            <td style="width: 90px;">
                                <input type="text"
                                       name="templates[<?= e($stKey) ?>][language_code]"
                                       class="form-control form-control-sm"
                                       value="<?= e($tpl['language_code']) ?>"
                                       maxlength="16"
                                       required>
                            </td>
                            <td>
                                <textarea name="templates[<?= e($stKey) ?>][body_preview]"
                                          rows="2"
                                          maxlength="500"
                                          class="form-control form-control-sm"><?= e($tpl['body_preview']) ?></textarea>
                                <?php if (!empty($tplErrors[$stKey])): ?>
                                    <div class="text-danger small mt-1"><?= e($tplErrors[$stKey]) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <input class="form-check-input"
                                       type="checkbox"
                                       name="templates[<?= e($stKey) ?>][include_tracking_url]"
                                       value="1"
                                       <?= !empty($tpl['include_tracking_url']) ? 'checked' : '' ?>
                                       aria-label="Inclure lien de suivi pour <?= e($stKey) ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-end mt-2">
            <button type="submit" class="btn btn-primary px-4" <?= !$hasPhaseCTables ? 'disabled' : '' ?>>
                Enregistrer les modèles
            </button>
        </div>
    </form>
</div>

<!-- ====================================================================== -->
<!-- FILE D'ATTENTE & HISTORIQUE DES NOTIFICATIONS                          -->
<!-- ====================================================================== -->
<div class="card admin-card p-4" id="history">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 border-bottom pb-2">
        <div>
            <h2 class="h5 fw-bold text-dark mb-1">4. File d'attente &amp; Historique des notifications</h2>
            <p class="text-muted small mb-0">
                Suivi anti-doublon des envois (<code>En attente</code>, <code>Envoyé</code>, <code>Échec</code>, <code>Ignoré</code>, <code>Simulé</code>).
            </p>
        </div>
        <form method="POST" action="<?= BASE_URL ?>/admin/settings/whatsapp/process-queue">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <button type="submit" class="btn btn-sm btn-outline-dark" <?= !$hasPhaseCTables ? 'disabled' : '' ?>>
                &#9654; Traiter la file d'attente
            </button>
        </form>
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a href="<?= BASE_URL ?>/admin/settings/whatsapp#history"
           class="order-filter-pill <?= $notifStatusFilter === '' ? 'active' : '' ?>">
            Toutes <span class="badge <?= $notifStatusFilter === '' ? 'bg-light text-dark' : 'bg-secondary-subtle text-secondary' ?>"><?= (int)($notifCounts['all'] ?? 0) ?></span>
        </a>
        <?php foreach (WhatsAppNotification::ALLOWED_STATUSES as $nKey): ?>
            <?php $isNActive = ($notifStatusFilter === $nKey); ?>
            <a href="<?= BASE_URL ?>/admin/settings/whatsapp?notif_status=<?= urlencode($nKey) ?>#history"
               class="order-filter-pill <?= $isNActive ? 'active' : '' ?>">
                <?= e(WhatsAppNotification::STATUS_LABELS[$nKey] ?? $nKey) ?>
                <span class="badge <?= $isNActive ? 'bg-light text-dark' : 'bg-secondary-subtle text-secondary' ?>"><?= (int)($notifCounts[$nKey] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (empty($notifications)): ?>
        <div class="text-center py-4 text-muted small">
            Aucune notification WhatsApp enregistrée<?= $notifStatusFilter !== '' ? ' pour ce filtre' : '' ?>.
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-admin table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Commande</th>
                        <th>Événement</th>
                        <th>Destinataire</th>
                        <th>Modèle</th>
                        <th>Statut</th>
                        <th>Essais</th>
                        <th>Détail Meta / Motif</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notifications as $n): ?>
                        <?php
                            $st    = (string)$n['status'];
                            $label = WhatsAppNotification::STATUS_LABELS[$st] ?? $st;
                            $badge = match ($st) {
                                'sent'      => 'bg-success-subtle text-success border border-success-subtle',
                                'failed'    => 'bg-danger-subtle text-danger border border-danger-subtle',
                                'pending'   => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                'simulated' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                                default     => 'bg-secondary-subtle text-secondary border',
                            };
                            $recDisplay = !empty($n['recipient_phone']) ? WhatsApp::formatDisplayNumber((string)$n['recipient_phone']) : '—';
                        ?>
                        <tr>
                            <td class="small text-nowrap"><?= date('d/m/Y H:i', strtotime((string)$n['created_at'])) ?></td>
                            <td class="small">
                                <a href="<?= BASE_URL ?>/admin/orders/detail?id=<?= (int)$n['order_id'] ?>" class="fw-semibold text-decoration-none">
                                    #<?= e($n['order_reference']) ?>
                                </a>
                            </td>
                            <td class="small"><?= e($statusLabels[$n['event_status']] ?? $n['event_status']) ?></td>
                            <td class="small text-nowrap"><?= e($recDisplay) ?></td>
                            <td class="small"><code><?= e($n['template_name']) ?></code></td>
                            <td><span class="badge <?= $badge ?>"><?= e($label) ?></span></td>
                            <td class="small text-center"><?= (int)$n['attempts'] ?>/<?= (int)$n['max_attempts'] ?></td>
                            <td class="small" style="max-width: 280px;">
                                <?php if (!empty($n['meta_message_id'])): ?>
                                    <div class="text-truncate text-success">
                                        <code><?= e($n['meta_message_id']) ?></code>
                                        <?php if (!empty($n['delivery_status'])): ?>
                                            <span class="text-muted">(<?= e($n['delivery_status']) ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($n['error_message'])): ?>
                                    <div class="text-muted text-truncate" title="<?= e($n['error_message']) ?>">
                                        <?= e($n['error_code'] ? '[' . $n['error_code'] . '] ' : '') ?><?= e($n['error_message']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <?php if ($st === 'failed'): ?>
                                    <form method="POST" action="<?= BASE_URL ?>/admin/settings/whatsapp/retry" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="notification_id" value="<?= (int)$n['notification_id'] ?>">
                                        <input type="hidden" name="return_to" value="settings">
                                        <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">
                                            Relancer
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const phoneInput   = document.getElementById('whatsapp');
    const msgInput     = document.getElementById('whatsapp_welcome_message');
    const counter      = document.getElementById('welcomeCharCounter');
    const previewText  = document.getElementById('waPreviewUrlText');
    const enabledCheck = document.getElementById('whatsapp_enabled');
    const maxLen       = <?= $maxLength ?>;

    function normalizePreviewPhone(raw) {
        let digits = String(raw || '').replace(/\D+/g, '');
        if (digits.startsWith('00') && digits.length > 2) {
            digits = digits.slice(2);
        }
        if (/^[2-9][0-9]{7}$/.test(digits)) {
            digits = '216' + digits;
        }
        return /^[1-9][0-9]{7,14}$/.test(digits) ? digits : '';
    }

    function refreshPreview() {
        if (msgInput && counter) {
            counter.textContent = msgInput.value.length + ' / ' + maxLen;
        }
        if (!previewText) return;
        const active = enabledCheck ? enabledCheck.checked : true;
        const digits = normalizePreviewPhone(phoneInput ? phoneInput.value : '');
        const msg    = msgInput ? msgInput.value.trim() : '';

        if (!active || !digits) {
            previewText.textContent = 'Boutons masqués sur la boutique (désactivé ou numéro à valider).';
            return;
        }

        let url = 'https://wa.me/' + digits;
        if (msg !== '') {
            url += '?text=' + encodeURIComponent(msg);
        }
        previewText.textContent = url;
    }

    [phoneInput, msgInput, enabledCheck].forEach(function (el) {
        if (el) el.addEventListener('input', refreshPreview);
        if (el) el.addEventListener('change', refreshPreview);
    });
});
</script>
