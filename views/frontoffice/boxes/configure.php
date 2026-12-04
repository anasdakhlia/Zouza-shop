<?php
$pieces = $pieces ?? $flavors ?? [];
$allBoxes = $allBoxes ?? [];
$preselectPiece = $preselectPiece ?? null;
?>
<div class="container py-2" id="boxConfiguratorApp" data-box-id="<?= (int)$box['box_id'] ?>" data-capacity="<?= (int)$box['capacite'] ?>">
    <!-- Fil d'Ariane & Sélecteur rapide de format -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <a href="<?= BASE_URL ?>/boxes#custom-boxes" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
            &larr; Tous nos coffrets
        </a>
        <?php if (count($allBoxes) > 1 && empty($editBoxKey)): ?>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="small text-muted fw-medium">Format de boîte :</span>
                <?php foreach ($allBoxes as $bOpt): ?>
                    <?php
                    $isCurrentBox = ((int)$bOpt['box_id'] === (int)$box['box_id']);
                    $switchUrl = BASE_URL . '/boxes/configure?id=' . (int)$bOpt['box_id'];
                    if (!empty($preselectPiece['product_id'])) {
                        $switchUrl .= '&preselect_piece=' . (int)$preselectPiece['product_id'];
                    }
                    ?>
                    <a href="<?= $switchUrl ?>"
                       class="btn btn-sm rounded-pill px-3 <?= $isCurrentBox ? 'btn-zouza fw-semibold' : 'btn-outline-secondary' ?>">
                        <?= e($bOpt['nom']) ?> (<?= (int)$bOpt['capacite'] ?> pcs)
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
                $carouselAlt = $box['nom'];
                $carouselTitle = $box['nom'] . ' (' . (int)$box['capacite'] . ' pièces)';
                $carouselFallbackIcon = '&#127852;';
                $carouselFallbackLabel = 'Coffret Artisanal';
                $carouselBadgeHtml = '';
                $carouselHeight = '185px';
                include __DIR__ . '/_box_carousel.php';
                ?>
            </div>
            <div class="col-md-8 p-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                    <h1 class="h3 fw-bold text-dark mb-0"><?= e($box['nom']) ?></h1>
                    <span class="badge badge-zouza fs-6 px-3 py-2 rounded-pill">
                        Capacité : <span id="boxCapacityBadge"><?= (int)$box['capacite'] ?></span> pièces
                    </span>
                </div>
                <p class="text-muted small mb-0">
                    <?= !empty($box['description']) ? e($box['description']) : 'Garnissez ce coffret selon vos préférences en répartissant exactement les pièces parmi nos saveurs de Zouzza artisanales.' ?>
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
                    <strong class="text-dark">Modification de votre composition du panier</strong>
                    <div class="small text-muted">Ajustez les quantités de chaque parfum ci-dessous puis validez la mise à jour de votre coffret.</div>
                </div>
            </div>
            <a href="<?= BASE_URL ?>/cart" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                &larr; Annuler et revenir au panier
            </a>
        </div>
    <?php elseif (!empty($currentComposition)): ?>
        <!-- Récapitulatif si une composition a déjà été validée en session -->
        <div class="alert alert-success border-0 shadow-sm rounded-4 mb-4 p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="fs-5 text-success">&#10003;</span>
                    <strong class="text-dark">Composition actuellement enregistrée pour ce coffret :</strong>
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
                    Total : <strong class="text-success fs-6"><?= e($currentComposition['prix_formatte'] ?? Money::format($currentComposition['prix_total'] ?? '0')) ?></strong> &bull;
                    Validé le <?= date('d/m/Y à H:i', strtotime($currentComposition['validated_at'] ?? 'now')) ?>
                </div>
            </div>
            <div>
                <form method="POST" action="<?= BASE_URL ?>/cart/add-box">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="btn btn-zouza px-4 py-2 fw-semibold shadow-sm">
                        &#128722; Ajouter ce coffret au panier &rarr;
                    </button>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <!-- Formulaire principal du configurateur -->
    <form method="POST" action="<?= BASE_URL ?>/boxes/configure" id="configuratorForm">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="box_id" value="<?= (int)$box['box_id'] ?>">
        <?php if (!empty($editBoxKey)): ?>
            <input type="hidden" name="edit_box_key" value="<?= e($editBoxKey) ?>">
        <?php endif; ?>

        <div class="row g-4">
            <!-- Colonne gauche : Grille des pièces individuelles sélectionnables -->
            <div class="col-lg-8">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h2 class="h5 fw-bold text-dark mb-0">&#127851; Choisissez vos pièces de Zouzza</h2>
                    <small class="text-muted"><?= count($pieces) ?> pièce(s) disponible(s)</small>
                </div>

                <?php if (!empty($preselectPiece) && empty($currentComposition)): ?>
                    <div class="alert alert-info border-0 shadow-sm rounded-4 mb-3 py-2 px-3 small d-flex align-items-center gap-2">
                        <span>&#127852;</span>
                        <span>La pièce <strong><?= e($preselectPiece['nom']) ?></strong> a été présélectionnée dans votre coffret. Complétez les pièces restantes selon vos envies !</span>
                    </div>
                <?php endif; ?>

                <div class="row g-3" id="flavorsGrid">
                    <?php foreach ($pieces as $piece): ?>
                        <?php
                        $pId = (int)($piece['product_id'] ?? $piece['flavor_id'] ?? 0);
                        $unitPrice = (string)($piece['prix'] ?? $piece['prix_unitaire'] ?? '0.000');

                        // Pré-remplissage éventuel depuis la session, le panier ou la présélection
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
                                    <!-- Visuel miniature -->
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
                                                 alt="Pièce Zouzza <?= e($piece['nom']) ?>"
                                                 class="w-100 h-100"
                                                 style="object-fit: cover;"
                                                 onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'zouza-thumb-fallback\' aria-hidden=\'true\'><svg width=\'24\' height=\'24\' viewBox=\'0 0 24 24\' fill=\'none\' stroke=\'currentColor\' stroke-width=\'1.75\'><path d=\'M12 3c4.5 0 8 3.6 8 8.5 0 4.8-3.6 9.5-8 9.5s-8-4.7-8-9.5C4 6.6 7.5 3 12 3Z\'/><path d=\'M12 3v18\'/></svg></div>';">
                                        <?php else: ?>
                                            <div class="zouza-thumb-fallback" aria-hidden="true">
                                                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3c4.5 0 8 3.6 8 8.5 0 4.8-3.6 9.5-8 9.5s-8-4.7-8-9.5C4 6.6 7.5 3 12 3Z"/><path d="M12 3v18"/></svg>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Infos pièce individuelle -->
                                    <div class="flex-grow-1" style="min-width: 0;">
                                        <?php if (!empty($piece['category_name'])): ?>
                                            <span class="badge badge-caramel rounded-pill px-2 py-1 mb-1" style="font-size: 0.68rem;">
                                                <?= e($piece['category_name']) ?>
                                            </span>
                                        <?php endif; ?>
                                        <h3 class="h6 fw-bold text-dark mb-1"><?= e($piece['nom']) ?></h3>
                                        <div class="price-tag small mb-1">
                                            <?= Money::format($unitPrice) ?> <span class="text-muted fw-normal">/ pièce</span>
                                        </div>
                                        <?php if (!empty($piece['description'])): ?>
                                            <p class="text-muted small mb-0 text-truncate" title="<?= e($piece['description']) ?>">
                                                <?= e($piece['description']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Sélecteur numérique incrémental (+ / -) -->
                                <div class="mt-3 pt-3 border-top d-flex align-items-center justify-content-between">
                                    <span class="small text-muted fw-medium">Quantité :</span>
                                    <div class="d-inline-flex align-items-center gap-2">
                                        <button class="btn btn-qty-minus shadow-sm" type="button" aria-label="Diminuer la quantité de <?= e($piece['nom']) ?>">&minus;</button>
                                        <input type="number"
                                               class="form-control text-center fw-bold flavor-qty-input shadow-none"
                                               name="pieces[<?= $pId ?>]"
                                               value="<?= $prefilledQty ?>"
                                               min="0"
                                               max="<?= (int)$box['capacite'] ?>"
                                               step="1"
                                               style="width: 52px; padding: 0.25rem; font-size: 1.15rem; background-color: var(--zouza-cream);"
                                               aria-label="Quantité de Zouzza <?= e($piece['nom']) ?>"
                                               readonly>
                                        <button class="btn btn-qty-plus shadow-sm" type="button" aria-label="Augmenter la quantité de <?= e($piece['nom']) ?>">+</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Colonne droite : Panneau récapitulatif flottant (Sticky) -->
            <div class="col-lg-4">
                <div class="card card-zouza p-4 bg-white sticky-top" style="top: 20px;">
                    <h3 class="h5 fw-bold text-dark mb-3">Récapitulatif du Coffret</h3>

                    <!-- Jauge de progression visuelle -->
                    <div class="mb-3">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Remplissage</span>
                            <span class="fw-bold text-dark"><span id="summaryPieces" aria-live="polite">0</span> / <?= (int)$box['capacite'] ?> pièces</span>
                        </div>
                        <div class="progress progress-zouza">
                            <div class="progress-bar progress-bar-zouza" id="capacityProgressBar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="<?= (int)$box['capacite'] ?>"></div>
                        </div>
                    </div>

                    <!-- Message d'état dynamique -->
                    <div id="statusAlertBox" role="status" aria-live="polite" class="alert alert-warning py-2 px-3 small rounded-3 mb-3">
                        Il vous reste <strong id="remainingPieces"><?= (int)$box['capacite'] ?></strong> pièce(s) à choisir.
                    </div>

                    <!-- Liste détaillée des pièces sélectionnées -->
                    <div class="mb-3 border-top border-bottom py-2" id="selectedFlavorsList" style="max-height: 200px; overflow-y: auto;">
                        <p class="text-muted small text-center mb-0 py-2" id="emptySelectionMsg">
                            Aucune pièce sélectionnée pour le moment.
                        </p>
                    </div>

                    <!-- Prix total calculé en direct -->
                    <div class="d-flex align-items-baseline justify-content-between mb-4">
                        <span class="text-muted fw-semibold">Prix total :</span>
                        <div class="text-end">
                            <span class="h3 fw-bold price-tag mb-0" id="liveTotalPrice" aria-live="polite">0.000 DT</span>
                            <small class="text-muted d-block" style="font-size: 0.75rem;">(Sans frais de packaging)</small>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <button type="submit" formaction="<?= BASE_URL ?>/cart/add-box" class="btn btn-zouza w-100 py-3 fw-bold shadow-sm mb-2" id="btnAddToCartDirect" disabled>
                        <?= !empty($editBoxKey) ? '&#10003; Mettre à jour mon coffret dans le panier' : '&#128722; Ajouter directement au panier' ?>
                    </button>
                    <button type="submit" class="btn btn-outline-secondary w-100 py-2 btn-sm" id="btnSubmitComposition" disabled>
                        Enregistrer ma composition
                    </button>
                    <div class="form-text text-center text-muted small mt-2">
                        Le coffret doit être rigoureusement complet pour valider.
                    </div>
                </div>
            </div>
        </div>

        <!-- Barre récapitulative sticky sur mobile/tablette (< 992px) -->
        <div id="mobileStickyBar" class="sticky-summary-mobile d-lg-none">
            <div class="container px-0 d-flex align-items-center justify-content-between gap-2">
                <div>
                    <div class="small text-muted" style="line-height: 1.2;">
                        <strong class="text-dark" id="mobileSummaryPieces">0 / <?= (int)$box['capacite'] ?></strong> pièces
                    </div>
                    <div class="fw-bold price-tag" id="mobileLiveTotalPrice">0.000 DT</div>
                </div>
                <button type="submit" formaction="<?= BASE_URL ?>/cart/add-box" class="btn btn-zouza btn-sm px-3 py-2 fw-bold" id="btnMobileSubmitComposition" disabled>
                    <?= !empty($editBoxKey) ? 'Mettre à jour' : 'Ajouter au panier' ?>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Inclusion du script interactif du configurateur -->
<script src="<?= BASE_URL ?>/assets/js/box-configurator.js?v=<?= file_exists(dirname(__DIR__, 3) . '/assets/js/box-configurator.js') ? filemtime(dirname(__DIR__, 3) . '/assets/js/box-configurator.js') : '20261202' ?>"></script>

