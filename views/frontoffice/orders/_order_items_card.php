<?php
/**
 * Composant partiel : Récapitulatif détaillé des articles et montants d'une commande
 *
 * Variables attendues :
 * - array $order Commande complète avec sa clé 'items'
 * - bool  $showDateInSummary Afficher la ligne Date dans le récapitulatif financier (défaut: false)
 * - bool  $showStatusBadge   Afficher le badge de statut en haut de carte (défaut: false)
 */
$showDateInSummary = !empty($showDateInSummary);
$showStatusBadge   = !empty($showStatusBadge);

$st = (string)($order['statut'] ?? 'pending');
$stLabel = Order::STATUS_LABELS[$st] ?? ucfirst($st);

$resolveSafeThumb = static function (?string $filename, string $folder): ?string {
    $clean = trim((string)$filename);
    if ($clean === '') {
        return null;
    }
    $path = (defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3)) . '/uploads/' . $folder . '/' . $clean;
    return file_exists($path) ? (BASE_URL . '/uploads/' . $folder . '/' . rawurlencode($clean)) : null;
};
?>
<div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
    <h2 class="h5 fw-bold text-dark mb-0">Articles commandés</h2>
    <?php if ($showStatusBadge): ?>
        <span class="status-badge status-<?= e($st) ?>"><?= e($stLabel) ?></span>
    <?php else: ?>
        <span class="badge rounded-pill bg-light text-dark border small">
            <?= count($order['items'] ?? []) ?> ligne(s)
        </span>
    <?php endif; ?>
</div>

<div class="checkout-items-scroll mb-3" style="max-height: 320px; overflow-y: auto; overflow-x: hidden; padding-right: 4px;">
    <div class="list-group list-group-flush">
        <?php foreach (($order['items'] ?? []) as $item): ?>
            <?php $itemType = $item['item_type'] ?? 'product'; ?>
            <?php if ($itemType === 'predefined_box'): ?>
                <?php
                    $thumbUrl = $resolveSafeThumb($item['predefined_box_image'] ?? null, 'boxes')
                             ?? $resolveSafeThumb($item['box_image'] ?? null, 'boxes')
                             ?? $resolveSafeThumb($item['box_image_2'] ?? null, 'boxes');
                ?>
                <div class="list-group-item px-0 py-3 d-flex align-items-start gap-3">
                    <div class="checkout-thumb">
                        <?php if ($thumbUrl !== null): ?>
                            <img src="<?= e($thumbUrl) ?>"
                                 alt="<?= e($item['predefined_box_nom'] ?? $item['box_nom'] ?? 'Coffret prédéfini') ?>"
                                 onerror="this.onerror=null; this.parentElement.innerHTML='<span style=&quot;font-size:1.25rem;&quot;>&#127873;</span>';">
                        <?php else: ?>
                            <span style="font-size: 1.25rem;">&#127873;</span>
                        <?php endif; ?>
                    </div>

                    <div class="flex-grow-1" style="min-width: 0;">
                        <div class="d-flex align-items-center flex-wrap gap-1 mb-1">
                            <span class="fw-semibold text-dark small mb-0"><?= e($item['predefined_box_nom'] ?? $item['box_nom'] ?? 'Coffret prédéfini') ?></span>
                            <span class="badge badge-gold rounded-pill" style="font-size: 0.65rem;">
                                Prédéfini
                            </span>
                            <span class="badge bg-light text-muted border" style="font-size: 0.65rem;">
                                Format : <?= e($item['box_nom'] ?? '') ?> (<?= (int)($item['box_capacite'] ?? 0) ?> pcs)
                            </span>
                        </div>
                        <?php if (!empty($item['flavors'])): ?>
                            <div class="small text-muted mb-1">
                                <?php foreach ($item['flavors'] as $f): ?>
                                    <span class="badge bg-light text-dark border me-1 mb-1 text-wrap text-start" style="font-size: 0.70rem; line-height: 1.3;">
                                        <strong><?= (int)$f['quantite'] ?>&times;</strong> <?= e($f['nom_saveur']) ?>
                                        <span class="text-success ms-1"><?= Money::format((string)($f['prix_unitaire'] ?? '0.000')) ?></span>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (Money::decimalToMillimes((string)($item['box_prix'] ?? '0.000')) > 0): ?>
                            <span class="text-muted small d-block">
                                Prix du format / boîte : <?= Money::format((string)$item['box_prix']) ?>
                            </span>
                        <?php endif; ?>
                        <span class="text-muted small">
                            <?= (int)$item['quantite'] ?> &times; <?= Money::format((string)($item['prix_unitaire'] ?? '0.000')) ?>
                        </span>
                    </div>

                    <div class="text-end price-highlight flex-shrink-0">
                        <?= Money::format((string)($item['sous_total'] ?? '0.000')) ?>
                    </div>
                </div>
            <?php elseif ($itemType === 'custom_box'): ?>
                <?php
                    $thumbUrl = $resolveSafeThumb($item['box_image'] ?? null, 'boxes')
                             ?? $resolveSafeThumb($item['box_image_2'] ?? null, 'boxes');
                ?>
                <div class="list-group-item px-0 py-3 d-flex align-items-start gap-3">
                    <div class="checkout-thumb">
                        <?php if ($thumbUrl !== null): ?>
                            <img src="<?= e($thumbUrl) ?>"
                                 alt="<?= e($item['box_nom'] ?? 'Coffret personnalisé') ?>"
                                 onerror="this.onerror=null; this.parentElement.innerHTML='<span aria-hidden=\'true\' style=&quot;font-size:1.25rem;&quot;>&#127852;</span>';">
                        <?php else: ?>
                            <span aria-hidden="true" style="font-size: 1.25rem;">&#127852;</span>
                        <?php endif; ?>
                    </div>

                    <div class="flex-grow-1" style="min-width: 0;">
                        <div class="d-flex align-items-center flex-wrap gap-1 mb-1">
                            <span class="fw-semibold text-dark small mb-0"><?= e($item['box_nom'] ?? 'Coffret personnalisé') ?></span>
                            <span class="badge badge-caramel rounded-pill" style="font-size: 0.68rem;">
                                <?= (int)($item['box_capacite'] ?? 0) ?> pcs (Sur-mesure)
                            </span>
                        </div>
                        <?php if (!empty($item['flavors'])): ?>
                            <div class="small text-muted mb-1">
                                <?php foreach ($item['flavors'] as $f): ?>
                                    <span class="badge bg-light text-dark border me-1 mb-1 text-wrap text-start" style="font-size: 0.70rem; line-height: 1.3;">
                                        <strong><?= (int)$f['quantite'] ?>&times;</strong> <?= e($f['nom_saveur']) ?>
                                        <span class="text-success ms-1"><?= Money::format((string)($f['prix_unitaire'] ?? '0.000')) ?></span>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (Money::decimalToMillimes((string)($item['box_prix'] ?? '0.000')) > 0): ?>
                            <span class="text-muted small d-block">
                                Prix du format / boîte : <?= Money::format((string)$item['box_prix']) ?>
                            </span>
                        <?php endif; ?>
                        <span class="text-muted small">
                            <?= (int)$item['quantite'] ?> &times; <?= Money::format((string)($item['prix_unitaire'] ?? '0.000')) ?>
                        </span>
                    </div>

                    <div class="text-end price-highlight flex-shrink-0">
                        <?= Money::format((string)($item['sous_total'] ?? '0.000')) ?>
                    </div>
                </div>
            <?php else: ?>
                <?php
                    $thumbUrl = $resolveSafeThumb($item['product_image'] ?? null, 'products')
                             ?? $resolveSafeThumb($item['product_image_2'] ?? null, 'products');
                ?>
                <div class="list-group-item px-0 py-3 d-flex align-items-center gap-3">
                    <div class="checkout-thumb">
                        <?php if ($thumbUrl !== null): ?>
                            <img src="<?= e($thumbUrl) ?>"
                                 alt="<?= e($item['product_nom'] ?? 'Produit') ?>"
                                 onerror="this.onerror=null; this.parentElement.innerHTML='<span style=&quot;font-size:1.25rem;&quot;>&#129367;</span>';">
                        <?php else: ?>
                            <span style="font-size: 1.25rem;">&#129367;</span>
                        <?php endif; ?>
                    </div>

                    <div class="flex-grow-1" style="min-width: 0;">
                        <div class="fw-semibold text-dark small mb-0"><?= e($item['product_nom'] ?? 'Produit archivé') ?></div>
                        <?php if (Money::decimalToMillimes((string)($item['box_prix'] ?? '0.000')) > 0): ?>
                            <span class="text-muted small d-block">
                                Prix du format / boîte : <?= Money::format((string)$item['box_prix']) ?>
                            </span>
                        <?php endif; ?>
                        <span class="text-muted small">
                            <?= (int)$item['quantite'] ?> &times; <?= Money::format((string)($item['prix_unitaire'] ?? '0.000')) ?>
                        </span>
                    </div>

                    <div class="text-end flex-shrink-0">
                        <span class="price-highlight">
                            <?= Money::format((string)($item['sous_total'] ?? '0.000')) ?>
                        </span>
                    </div>
                </div>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</div>

<?php
    $orderBreakdown = Order::formatOrderBreakdown($order);
    $isPickupFree   = (($order['type_livraison'] ?? 'livraison') === 'a_emporter')
                      && Money::decimalToMillimes((string)$orderBreakdown['frais_livraison']) === 0;
?>
<div class="border-top pt-3">
    <?php if ($showDateInSummary): ?>
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="text-muted">Date :</span>
            <span class="small text-dark"><?= date('d/m/Y à H:i', strtotime((string)$order['date_commande'])) ?></span>
        </div>
    <?php endif; ?>
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-muted">Sous-total articles :</span>
        <span class="fw-semibold text-dark"><?= Money::format($orderBreakdown['sous_total']) ?></span>
    </div>
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-muted">Frais service :</span>
        <span class="fw-semibold text-dark"><?= Money::format($orderBreakdown['frais_service']) ?></span>
    </div>
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="text-muted">Frais de livraison :</span>
        <?php if ($isPickupFree): ?>
            <span class="fw-semibold text-success">Gratuit (0.000 DT)</span>
        <?php else: ?>
            <span class="fw-semibold text-dark"><?= Money::format($orderBreakdown['frais_livraison']) ?></span>
        <?php endif; ?>
    </div>
    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
        <span class="fs-5 fw-bold text-dark">Total à payer :</span>
        <span class="fs-4 price-highlight">
            <?= Money::format($orderBreakdown['total']) ?>
        </span>
    </div>
</div>
