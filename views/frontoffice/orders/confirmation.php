<?php
$trackingToken      = $trackingToken ?? trim((string)($_GET['token'] ?? ''));
$trackingUrl        = $trackingUrl ?? (Lang::url('/orders/detail?ref=' . urlencode((string)$order['reference']) . ($trackingToken !== '' ? '&token=' . urlencode($trackingToken) : '')));
$hasPersistentToken = !empty($hasPersistentToken);
?>
<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(Lang::url('/')) ?>" class="text-decoration-none text-zouza"><?= e(__('nav.home')) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= e(Lang::url('/orders')) ?>" class="text-decoration-none text-zouza"><?= e(__('nav.orders')) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page">#<?= e($order['reference']) ?></li>
    </ol>
</nav>

<div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white text-center mb-4 card-zouza">
    <div class="mb-3">
        <div class="display-3 text-success" aria-hidden="true">&#10004;</div>
    </div>
    <h1 class="h3 fw-bold text-dark mb-2">Merci pour votre commande !</h1>
    <p class="text-muted mx-auto" style="max-width: 650px;">
        Votre commande a été enregistrée avec succès. Notre atelier artisanal prépare vos Zouzzas avec le plus grand soin.
    </p>

    <div class="d-inline-flex flex-wrap align-items-center justify-content-center gap-2 p-3 bg-light rounded-3 border mx-auto mt-2">
        <span class="text-muted">Référence de commande :</span>
        <strong class="fs-5 text-dark"><?= e($order['reference']) ?></strong>
    </div>
</div>

<div class="row g-4">
    <!-- Détails de la commande et du client -->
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
                    <span class="text-muted small d-block">Email de confirmation :</span>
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
                        <span class="text-muted small d-block">Notifications automatiques WhatsApp :</span>
                        <?php if ((int)$order['whatsapp_opt_in'] === 1): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                &#10003; Demandées sur votre numéro
                            </span>
                        <?php else: ?>
                            <span class="badge bg-light text-muted border">
                                Non demandées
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

        <!-- Lien sécurisé de suivi invité -->
        <?php if ($trackingToken !== ''): ?>
            <div class="card card-zouza p-4 bg-white mb-4">
                <h2 class="h5 fw-bold text-dark mb-2"><span aria-hidden="true">&#128279;</span> Lien de suivi sécurisé</h2>
                <p class="small text-muted mb-3">
                    <?= $hasPersistentToken
                        ? 'Enregistrez ou copiez ce lien unique pour suivre l\'avancement de votre commande à tout moment, même depuis un autre appareil.'
                        : 'Conservez votre référence #' . e($order['reference']) . ' et vos coordonnées (email ou téléphone) pour retrouver votre commande sur la page Mes Commandes.' ?>
                </p>
                <div class="tracking-link-box d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2">
                    <input type="text"
                           id="confirmationTrackingUrlInput"
                           class="form-control form-control-sm bg-white border font-monospace"
                           value="<?= e($trackingUrl) ?>"
                           readonly
                           aria-label="Lien de suivi sécurisé">
                    <button type="button"
                            class="btn btn-sm btn-zouza-caramel text-nowrap"
                            id="copyConfirmationTrackingBtn"
                            onclick="copyConfirmationTrackingLink()">
                        Copier le lien
                    </button>
                </div>
            </div>
        <?php endif; ?>

        <div class="card card-zouza p-4 bg-white">
            <h2 class="h5 fw-bold text-dark mb-3 border-bottom pb-2">Prochaines étapes</h2>
            <ol class="text-muted mb-0 ps-3">
                <li class="mb-2"><strong>Confirmation téléphonique :</strong> Notre équipe vous contactera brièvement au <strong><?= e($order['telephone']) ?></strong> pour valider l'heure de livraison ou de retrait.</li>
                <li class="mb-2"><strong>Préparation artisanale :</strong> Vos délices sont confectionnés à la commande pour une fraîcheur optimale.</li>
                <li><strong>Règlement :</strong> Le paiement de <strong><?= Money::format((string)($order['total'] ?? '0.000')) ?></strong> sera effectué en espèces à la réception.</li>
            </ol>
        </div>
    </div>

    <!-- Récapitulatif des articles commandés -->
    <div class="col-lg-5">
        <div class="card card-zouza p-4 bg-white">
            <?php
                $showDateInSummary = true;
                $showStatusBadge   = true;
                include __DIR__ . '/_order_items_card.php';
            ?>

            <div class="d-grid gap-2 mt-4">
                <a href="<?= e($trackingUrl) ?>" class="btn btn-zouza py-2">
                    <?= e(__('orders.track_detail_btn')) ?> &rarr;
                </a>
                <?php include __DIR__ . '/_whatsapp_order_action.php'; ?>
                <a href="<?= e(Lang::url('/orders')) ?>" class="btn btn-zouza-outline py-2">
                    <?= e(__('orders.all_orders_btn')) ?>
                </a>
                <a href="<?= e(Lang::url('/products')) ?>" class="btn btn-outline-secondary py-2">
                    &larr; <?= e(__('orders.discover_more_btn')) ?>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function copyConfirmationTrackingLink() {
    const input = document.getElementById('confirmationTrackingUrlInput');
    const btn = document.getElementById('copyConfirmationTrackingBtn');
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
document.addEventListener('DOMContentLoaded', function () {
    if (window.ZouzaTracking) {
        window.ZouzaTracking.track('Purchase', {
            transaction_id: <?= json_encode((string)($order['reference'] ?? '')) ?>,
            value: <?= json_encode((float)($order['total'] ?? 0)) ?>,
            currency: 'TND'
        });
    }
});
</script>
