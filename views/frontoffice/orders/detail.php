<?php
$trackingToken      = $trackingToken ?? '';
$trackingUrl        = $trackingUrl ?? (BASE_URL . '/orders/detail?ref=' . urlencode((string)$order['reference']));
$hasPersistentToken = !empty($hasPersistentToken);

$st = (string)($order['statut'] ?? 'pending');
$stLabel = Order::STATUS_LABELS[$st] ?? ucfirst($st);

$steps = [
    'pending'   => ['label' => 'En attente', 'icon' => '1'],
    'confirmed' => ['label' => 'Confirmée', 'icon' => '2'],
    'preparing' => ['label' => 'En préparation', 'icon' => '3'],
    'ready'     => ['label' => ($order['type_livraison'] === 'a_emporter' ? 'Prête au retrait' : 'Prête'), 'icon' => '4'],
    'delivered' => ['label' => ($order['type_livraison'] === 'a_emporter' ? 'Retirée' : 'Livrée'), 'icon' => '5'],
];
$stepKeys     = array_keys($steps);
$currentIndex = array_search($st, $stepKeys, true);
?>
<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/" class="text-decoration-none text-zouza">Accueil</a></li>
        <?php if (Session::isAdmin()): ?>
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/orders" class="text-decoration-none text-zouza">Administration des Commandes</a></li>
        <?php else: ?>
            <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/orders" class="text-decoration-none text-zouza">Mes Commandes</a></li>
        <?php endif; ?>
        <li class="breadcrumb-item active" aria-current="page">Commande #<?= e($order['reference']) ?></li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Suivi de commande #<?= e($order['reference']) ?></h1>
        <p class="text-muted small mb-0">
            Passée le <?= date('d/m/Y à H:i', strtotime((string)$order['date_commande'])) ?>
        </p>
    </div>
    <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="status-badge status-<?= e($st) ?> fs-6 px-3 py-2"><?= e($stLabel) ?></span>
    </div>
</div>

<!-- Barre de progression visuelle du statut -->
<div class="card card-zouza p-4 bg-white mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="h6 fw-bold text-dark mb-0">Avancement de votre commande</h2>
        <span class="small text-muted">Actualisé en temps réel par notre atelier</span>
    </div>

    <?php if ($st === 'cancelled'): ?>
        <div class="alert alert-danger border mb-0 d-flex align-items-center gap-2">
            <span class="fs-5" aria-hidden="true">&#9888;</span>
            <div>
                <strong>Commande annulée :</strong> cette commande a été annulée. Pour toute question, veuillez contacter l'atelier.
            </div>
        </div>
    <?php else: ?>
        <div class="order-progress-track">
            <?php foreach ($stepKeys as $idx => $key): ?>
                <?php
                    $stepInfo = $steps[$key];
                    $stateClass = '';
                    $marker = $stepInfo['icon'];
                    if ($currentIndex !== false) {
                        if ($idx < $currentIndex) {
                            $stateClass = 'is-done';
                            $marker = '&#10003;';
                        } elseif ($idx === $currentIndex) {
                            $stateClass = 'is-current';
                            $marker = ($idx === count($stepKeys) - 1) ? '&#10003;' : $stepInfo['icon'];
                        }
                    }
                ?>
                <div class="order-progress-step <?= $stateClass ?>">
                    <div class="order-progress-step-icon"><?= $marker ?></div>
                    <div>
                        <div class="small fw-semibold text-dark"><?= e($stepInfo['label']) ?></div>
                        <?php if ($stateClass === 'is-current'): ?>
                            <div class="text-zouza" style="font-size: 0.72rem; font-weight: 600;">Étape en cours</div>
                        <?php elseif ($stateClass === 'is-done'): ?>
                            <div class="text-success" style="font-size: 0.72rem;">Validée</div>
                        <?php else: ?>
                            <div class="text-muted" style="font-size: 0.72rem;">À venir</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<div class="row g-4">
    <!-- Détails livraison & lien de suivi -->
    <div class="col-lg-7">
        <div class="card card-zouza p-4 bg-white mb-4">
            <h2 class="h5 fw-bold text-dark mb-3 border-bottom pb-2">Informations de livraison / retrait</h2>

            <div class="row g-3">
                <div class="col-sm-6">
                    <span class="text-muted small d-block">Destinataire :</span>
                    <strong class="text-dark"><?= e($order['prenom_client'] . ' ' . $order['nom_client']) ?></strong>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted small d-block">Téléphone :</span>
                    <strong class="text-dark"><?= e($order['telephone']) ?></strong>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted small d-block">Email :</span>
                    <span class="text-dark"><?= e($order['email']) ?></span>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted small d-block">Mode de réception :</span>
                    <span class="badge bg-secondary">
                        <?= $order['type_livraison'] === 'a_emporter' ? '&#127978; Retrait en atelier' : '&#128666; Livraison à domicile' ?>
                    </span>
                </div>

                <?php if (array_key_exists('whatsapp_opt_in', $order)): ?>
                    <div class="col-12">
                        <span class="text-muted small d-block">Suivi automatique WhatsApp :</span>
                        <?php if ((int)$order['whatsapp_opt_in'] === 1): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                &#10003; Consentement activé lors de la commande
                            </span>
                        <?php else: ?>
                            <span class="badge bg-light text-muted border">
                                Non demandé
                            </span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($order['type_livraison'] === 'livraison'): ?>
                    <div class="col-12">
                        <span class="text-muted small d-block">Adresse de livraison :</span>
                        <div class="p-3 bg-light rounded-3 border">
                            <?= e($order['adresse']) ?><br>
                            <strong><?= e($order['ville']) ?></strong>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($order['notes'])): ?>
                    <div class="col-12">
                        <span class="text-muted small d-block">Instructions particulières :</span>
                        <div class="p-3 bg-light rounded-3 border fst-italic text-secondary">
                            <?= nl2br(e($order['notes'])) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Lien personnel de suivi sécurisé -->
        <?php if ($trackingToken !== ''): ?>
            <div class="card card-zouza p-4 bg-white">
                <h2 class="h6 fw-bold text-dark mb-2"><span aria-hidden="true">&#128279;</span> Lien sécurisé de suivi</h2>
                <p class="small text-muted mb-3">
                    <?= $hasPersistentToken
                        ? 'Conservez ce lien personnel pour consulter l\'évolution de votre commande à tout moment sans créer de compte.'
                        : 'Lien de suivi de votre session courante (pensez également à noter votre référence #' . e($order['reference']) . ' pour la retrouver depuis Mes commandes).' ?>
                </p>
                <div class="tracking-link-box d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2">
                    <input type="text"
                           id="orderTrackingUrlInput"
                           class="form-control form-control-sm bg-white border font-monospace"
                           value="<?= e($trackingUrl) ?>"
                           readonly
                           aria-label="Lien de suivi de commande">
                    <button type="button"
                            class="btn btn-sm btn-zouza-caramel text-nowrap"
                            id="copyTrackingUrlBtn"
                            onclick="copyOrderTrackingLink('orderTrackingUrlInput', 'copyTrackingUrlBtn')">
                        Copier le lien
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Articles commandés & ventilation des montants -->
    <div class="col-lg-5">
        <div class="card card-zouza p-4 bg-white">
            <?php
                $showDateInSummary = false;
                $showStatusBadge   = false;
                include __DIR__ . '/_order_items_card.php';
            ?>

            <div class="d-grid gap-2 mt-4">
                <?php include __DIR__ . '/_whatsapp_order_action.php'; ?>
                <?php if (Session::isAdmin()): ?>
                    <a href="<?= BASE_URL ?>/admin/orders/detail?id=<?= (int)$order['order_id'] ?>" class="btn btn-zouza py-2">
                        Gérer en Administration &rarr;
                    </a>
                    <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-outline-secondary py-2">
                        &larr; Retour à la gestion des commandes
                    </a>
                <?php else: ?>
                    <a href="<?= e(Lang::url('/orders')) ?>" class="btn btn-zouza py-2">
                        &larr; <?= e(__('orders.all_orders_btn')) ?>
                    </a>
                    <a href="<?= e(Lang::url('/products')) ?>" class="btn btn-outline-secondary py-2">
                        &larr; <?= e(__('cart.continue_shopping')) ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
function copyOrderTrackingLink(inputId, btnId) {
    const input = document.getElementById(inputId);
    const btn = document.getElementById(btnId);
    if (!input) return;

    input.select();
    input.setSelectionRange(0, 99999);

    const markCopied = function () {
        if (!btn) return;
        const original = btn.textContent;
        btn.textContent = 'Lien copié ✓';
        btn.classList.remove('btn-zouza-caramel');
        btn.classList.add('btn-success');
        setTimeout(function () {
            btn.textContent = original;
            btn.classList.remove('btn-success');
            btn.classList.add('btn-zouza-caramel');
        }, 2500);
    };

    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(input.value).then(markCopied).catch(function () {
            try { document.execCommand('copy'); markCopied(); } catch (e) {}
        });
    } else {
        try { document.execCommand('copy'); markCopied(); } catch (e) {}
    }
}
</script>
