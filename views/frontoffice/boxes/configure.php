<?php
$pieces = $pieces ?? $flavors ?? [];
$allBoxes = $allBoxes ?? [];
$preselectPiece = $preselectPiece ?? null;
?>
<div class="container py-2"
     id="boxConfiguratorApp"
     data-box-id="<?= (int)$box['box_id'] ?>"
     data-capacity="<?= (int)$box['capacite'] ?>"
     data-box-price="<?= e($box['prix'] ?? '0.000') ?>"
     data-msg-remaining="<?= e(__('cfg.remaining_prefix') . ' :rem ' . __('cfg.remaining_suffix')) ?>"
     data-msg-complete-prefix="<?= e(__('cfg.complete_prefix')) ?>"
     data-msg-complete-suffix="<?= e(__('cfg.complete_suffix')) ?>"
     data-msg-over="<?= e(__('cfg.over_msg')) ?>"
     data-msg-empty="<?= e(__('cfg.empty_selection')) ?>">
    <!-- Fil d'Ariane & Sélecteur rapide de format -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <a href="<?= e(Lang::url('/boxes#custom-boxes')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            &larr; <?= e(__('cfg.back_boxes')) ?>
        </a>
        <?php if (count($allBoxes) > 1 && empty($editBoxKey)): ?>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="small text-muted fw-medium"><?= e(__('cfg.box_format')) ?></span>
                <?php foreach ($allBoxes as $bOpt): ?>
                    <?php
                    $isCurrentBox = ((int)$bOpt['box_id'] === (int)$box['box_id']);
                    $switchPath = '/boxes/configure?id=' . (int)$bOpt['box_id'];
                    if (!empty($preselectPiece['product_id'])) {
                        $switchPath .= '&preselect_piece=' . (int)$preselectPiece['product_id'];
                    }
                    $switchUrl = Lang::url($switchPath);
                    ?>
                    <a href="<?= e($switchUrl) ?>"
                       class="btn btn-sm rounded-pill px-3 <?= $isCurrentBox ? 'btn-zouza fw-semibold' : 'btn-outline-secondary' ?>">
                        <?= e($bOpt['nom']) ?> (<?= (int)$bOpt['capacite'] ?> <?= e(__('common.pieces')) ?> &bull; <?= Money::format((string)($bOpt['prix'] ?? '0.000')) ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bannière récapitulative du coffret sélectionné -->
    <div class="card card-zouza mb-4 overflow-hidden bg-white">
        <div class="row g-0 align-items-center">
            <div class="col-md-4">
                <?php
                $carouselId = 'box-configure-carousel-' . (int)$box['box_id'];
                $carouselImages = array_values(array_filter([$box['image'] ?? null, $box['image_2'] ?? null]));
                $carouselAlt = !empty($box['alt_text']) ? $box['alt_text'] : $box['nom'];
                $carouselTitle = $box['nom'] . ' (' . (int)$box['capacite'] . ' ' . __('common.pieces') . ')';
                $carouselFallbackIcon = '&#127852;';
                $carouselFallbackLabel = __('common.artisanal_box');
                $carouselBadgeHtml = '';
                $carouselHeight = '185px';
                include __DIR__ . '/_box_carousel.php';
                ?>
            </div>
            <div class="col-md-8 p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <h1 class="h3 fw-bold text-dark mb-0"><?= e($box['nom']) ?></h1>
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge badge-zouza fs-6 px-3 py-2 rounded-pill">
                            <?= e(__('cfg.capacity')) ?> <span id="boxCapacityBadge"><?= (int)$box['capacite'] ?></span> <?= e(__('common.pieces')) ?>
                        </span>
                        <span class="badge bg-light text-dark border fs-6 px-3 py-2 rounded-pill">
                            <?= e(__('cfg.format')) ?> <strong class="price-tag"><?= Money::format((string)($box['prix'] ?? '0.000')) ?></strong>
                        </span>
                    </div>
                </div>
                <p class="text-muted small mb-0">
                    <?= !empty($box['description']) ? e($box['description']) : e(__('boxes.custom_sub')) ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Bannière mode édition depuis le panier -->
    <?php if (!empty($currentComposition['is_edit_mode'])): ?>
        <div class="alert alert-info border-0 shadow-sm rounded-4 mb-4 p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-2">
                <span class="fs-4 text-primary">&#9998;</span>
                <div>
                    <strong class="text-dark"><?= e(__('cfg.edit_title')) ?></strong>
                    <div class="small text-muted"><?= e(__('cfg.edit_desc')) ?></div>
                </div>
            </div>
            <a href="<?= e(Lang::url('/cart')) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                &larr; <?= e(__('cfg.edit_cancel')) ?>
            </a>
        </div>
    <?php elseif (!empty($currentComposition)): ?>
        <!-- Récapitulatif si une composition a déjà été validée en session -->
        <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4 p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="fs-5 text-success">&#10003;</span>
                    <strong class="text-dark"><?= e(__('cfg.saved_title')) ?></strong>
                </div>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <?php if (is_array($currentComposition['flavors'])): ?>
                        <?php foreach ($currentComposition['flavors'] as $item): ?>
                            <?php if (is_array($item) && isset($item['nom'])): ?>
                                <span class="badge bg-white text-dark border px-3 py-2 rounded-pill">
                                    <?= (int)$item['quantite'] ?> &times; <?= e($item['nom']) ?> (<?= Money::format($item['sous_total']) ?>)
                                </span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
                <div class="small text-muted">
                    <?= e(__('common.total')) ?> : <strong class="text-success fs-6"><?= e($currentComposition['prix_formatte'] ?? Money::format($currentComposition['prix_total'] ?? '0')) ?></strong>
                </div>
            </div>
            <div>
                <form method="POST" action="<?= e(Lang::url('/cart/add-box')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="btn btn-zouza px-4 py-2 fw-semibold shadow-sm">
                        &#128722; <?= e(__('cfg.add_saved_to_cart')) ?> &rarr;
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Formulaire principal du configurateur -->
    <form method="POST" action="<?= e(Lang::url('/boxes/configure')) ?>" id="configuratorForm">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="box_id" value="<?= (int)$box['box_id'] ?>">
        <?php if (!empty($editBoxKey)): ?>
            <input type="hidden" name="edit_box_key" value="<?= e($editBoxKey) ?>">
        <?php endif; ?>

        <div class="row g-4">
            <!-- Colonne gauche : Grille des pièces individuelles sélectionnables -->
            <div class="col-lg-8">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="h5 fw-bold text-dark mb-0">&#127851; <?= e(__('cfg.choose_pieces')) ?></h2>
                    <small class="text-muted"><?= e(__('cfg.available_count', ['count' => count($pieces)])) ?></small>
                </div>

                <?php if (!empty($preselectPiece) && empty($currentComposition)): ?>
                    <div class="alert alert-info border-0 shadow-sm rounded-4 mb-3 py-2 px-3 small d-flex align-items-center gap-2">
                        <span>&#127852;</span>
                        <span><?= e(__('cfg.preselected_info', ['name' => $preselectPiece['nom']])) ?></span>
                    </div>
                <?php endif; ?>

                <div class="row g-3" id="flavorsGrid">
                    <?php foreach ($pieces as $piece): ?>
                        <?php
                        $pId = (int)($piece['product_id'] ?? $piece['flavor_id'] ?? 0);
                        $unitPrice = (string)($piece['prix'] ?? $piece['prix_unitaire'] ?? '0.000');

                        $prefilledQty = 0;
                        $compList = $currentComposition['pieces'] ?? $currentComposition['flavors'] ?? [];
                        if (!empty($compList)) {
                            if (isset($compList[$pId]) && !is_array($compList[$pId])) {
                                $prefilledQty = (int)$compList[$pId];
                            } else {
                                foreach ($compList as $fComp) {
                                    $compId = (int)($fComp['product_id'] ?? $fComp['flavor_id'] ?? 0);
                                    if (is_array($fComp) && $compId === $pId) {
                                        $prefilledQty = (int)($fComp['quantite'] ?? 0);
                                        break;
                                    }
                                }
                            }
                        } elseif (!empty($preselectPiece) && (int)($preselectPiece['product_id'] ?? 0) === $pId) {
                            $prefilledQty = 1;
                        }
                        ?>
                        <div class="col-md-6">
                            <div class="card h-100 shadow-sm border-0 rounded-4 p-3 bg-white flavor-card" data-flavor-id="<?= $pId ?>" data-piece-id="<?= $pId ?>" data-unit-price="<?= e($unitPrice) ?>">
                                <div class="d-flex gap-3 align-items-center">
                                    <?php
                                    $rootDirCfg   = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3);
                                    $pImg1Cfg     = trim((string)($piece['image'] ?? ''));
                                    $pImg2Cfg     = trim((string)($piece['image_2'] ?? ''));
                                    $pieceImgFile = ($pImg1Cfg !== '' && file_exists($rootDirCfg . '/uploads/products/' . $pImg1Cfg))
                                        ? $pImg1Cfg
                                        : (($pImg2Cfg !== '' && file_exists($rootDirCfg . '/uploads/products/' . $pImg2Cfg)) ? $pImg2Cfg : '');
                                    $hasPieceImg  = ($pieceImgFile !== '');
                                    ?>
                                    <div class="rounded-3 d-flex align-items-center justify-content-center border flex-shrink-0" style="width: 64px; height: 64px; overflow: hidden;">
                                        <?php if ($hasPieceImg): ?>
                                            <img src="<?= BASE_URL ?>/uploads/products/<?= e(rawurlencode($pieceImgFile)) ?>"
                                                 alt="<?= e(!empty($piece['alt_text']) ? $piece['alt_text'] : $piece['nom']) ?>"
                                                 class="w-100 h-100"
                                                 style="object-fit: cover;"
                                                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'zouza-thumb-fallback\' aria-hidden=\'true\'><svg width=\'24\' height=\'24\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'currentColor\' stroke-width=\'1.75\'><path d=\'M12 3c4.5 0 8 3.6 8 8.5 0 4.8-3.6 9.5-8 9.5s-8-4.7-8-9.5C4 6.6 7.5 3 12 3Z\'/><path d=\'M12 3v18\'/></svg></div>';">
                                        <?php else: ?>
                                            <div class="zouza-thumb-fallback" aria-hidden="true">
                                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3c4.5 0 8 3.6 8 8.5 0 4.8-3.6 9.5-8 9.5s-8-4.7-8-9.5C4 6.6 7.5 3 12 3Z"/><path d="M12 3v18"/></svg>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="flex-grow-1" style="min-width: 0;">
                                        <?php if (!empty($piece['category_name'])): ?>
                                            <span class="badge badge-caramel rounded-pill px-2 py-1 mb-1" style="font-size: 0.68rem;">
                                                <?= e($piece['category_name']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <h3 class="h6 fw-bold text-dark mb-1"><?= e($piece['nom']) ?></h3>
                                        <div class="price-tag small mb-1">
                                            <?= Money::format($unitPrice) ?> <span class="text-muted fw-normal"><?= e(__('common.per_piece')) ?></span>
                                        </div>
                                        <?php if (!empty($piece['description'])): ?>
                                            <p class="text-muted small mb-0 text-truncate" title="<?= e($piece['description']) ?>">
                                                <?= e($piece['description']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="mt-3 pt-3 border-top d-flex align-items-center justify-content-between">
                                    <span class="small text-muted fw-medium"><?= e(__('common.quantity_colon')) ?></span>
                                    <div class="d-inline-flex align-items-center gap-2">
                                        <button class="btn btn-qty-minus shadow-sm" type="button" aria-label="- <?= e($piece['nom']) ?>">&minus;</button>
                                        <input type="number"
                                               class="form-control text-center fw-bold flavor-qty-input shadow-none"
                                               name="pieces[<?= $pId ?>]"
                                               value="<?= $prefilledQty ?>"
                                               min="0"
                                               max="<?= (int)$box['capacite'] ?>"
                                               step="1"
                                               style="width: 52px; padding: 0.25rem; font-size: 1.15rem; background-color: var(--zouza-cream);"
                                               aria-label="<?= e(__('common.quantity') . ' ' . $piece['nom']) ?>"
                                               readonly>
                                        <button class="btn btn-qty-plus shadow-sm" type="button" aria-label="+ <?= e($piece['nom']) ?>">+</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Colonne droite : Panneau récapitulatif flottant -->
            <div class="col-lg-4">
                <div class="card card-zouza p-4 bg-white sticky-top" style="top: 20px;">
                    <h3 class="h5 fw-bold text-dark mb-3"><?= e(__('cfg.summary_title')) ?></h3>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span><?= e(__('cfg.fill_label')) ?></span>
                            <span class="fw-bold text-dark"><span id="summaryPieces" aria-live="polite">0</span> / <?= (int)$box['capacite'] ?> <?= e(__('common.pieces')) ?></span>
                        </div>
                        <div class="progress progress-zouza">
                            <div class="progress-bar progress-bar-zouza" id="capacityProgressBar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="<?= (int)$box['capacite'] ?>"></div>
                        </div>
                    </div>

                    <div id="statusAlertBox" role="status" aria-live="polite" class="alert alert-warning py-2 px-3 small rounded-3 mb-3">
                        <?= e(__('cfg.remaining_prefix')) ?> <strong id="remainingPieces"><?= (int)$box['capacite'] ?></strong> <?= e(__('cfg.remaining_suffix')) ?>
                    </div>

                    <div class="mb-3 border-top border-bottom py-2" id="selectedFlavorsList" style="max-height: 200px; overflow-y: auto;">
                        <p class="text-muted small text-center mb-0 py-2" id="emptySelectionMsg">
                            <?= e(__('cfg.empty_selection')) ?>
                        </p>
                    </div>

                    <div class="small mb-3">
                        <div class="d-flex justify-content-between text-muted mb-1">
                            <span><?= e(__('cfg.pieces_subtotal')) ?></span>
                            <span id="livePiecesTotal" class="fw-medium text-dark">0.000 DT</span>
                        </div>
                        <div class="d-flex justify-content-between text-muted pb-2 border-bottom">
                            <span><?= e($box['nom']) ?> :</span>
                            <span id="liveBoxPrice" class="fw-medium text-dark"><?= Money::format((string)($box['prix'] ?? '0.000')) ?></span>
                        </div>
                    </div>
                    <div class="d-flex align-items-baseline justify-content-between mb-4">
                        <span class="text-muted fw-semibold"><?= e(__('cfg.total_price')) ?></span>
                        <div class="text-end">
                            <span class="h3 fw-bold price-tag mb-0" id="liveTotalPrice" aria-live="polite"><?= Money::format((string)($box['prix'] ?? '0.000')) ?></span>
                            <small class="text-muted d-block" style="font-size: 0.75rem;"><?= e(__('cfg.pieces_box_included')) ?></small>
                        </div>
                    </div>

                    <button type="submit" formaction="<?= e(Lang::url('/cart/add-box')) ?>" class="btn btn-zouza w-100 py-3 fw-bold shadow-sm mb-2" id="btnAddToCartDirect" disabled>
                        <?= !empty($editBoxKey) ? ('&#10003; ' . e(__('cfg.update_cart_box'))) : ('&#128722; ' . e(__('cfg.add_direct'))) ?>
                    </button>
                    <button type="submit" class="btn btn-outline-secondary w-100 py-2 btn-sm" id="btnSubmitComposition" disabled>
                        <?= e(__('cfg.save_composition')) ?>
                    </button>
                    <div class="form-text text-center text-muted small mt-2">
                        <?= e(__('cfg.must_be_complete')) ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barre récapitulative sticky sur mobile/tablette -->
        <div id="mobileStickyBar" class="sticky-summary-mobile d-lg-none">
            <div class="container px-0 d-flex align-items-center justify-content-between gap-2">
                <div>
                    <div class="small text-muted" style="line-height: 1.2;">
                        <strong class="text-dark" id="mobileSummaryPieces">0 / <?= (int)$box['capacite'] ?></strong> <?= e(__('common.pieces')) ?>
                    </div>
                    <div class="fw-bold price-tag" id="mobileLiveTotalPrice"><?= Money::format((string)($box['prix'] ?? '0.000')) ?></div>
                </div>
                <button type="submit" formaction="<?= e(Lang::url('/cart/add-box')) ?>" class="btn btn-zouza btn-sm px-3 py-2 fw-bold" id="btnMobileSubmitComposition" disabled>
                    <?= !empty($editBoxKey) ? e(__('common.update')) : e(__('common.add_to_cart')) ?>
                </button>
            </div>
        </div>
    </form>
</div>

<script src="<?= BASE_URL ?>/assets/js/box-configurator.js?v=<?= file_exists(dirname(__DIR__, 3) . '/assets/js/box-configurator.js') ? filemtime(dirname(__DIR__, 3) . '/assets/js/box-configurator.js') : '20261213' ?>"></script>
