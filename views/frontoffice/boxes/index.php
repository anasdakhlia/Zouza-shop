<?php
$predefinedBoxes = $predefinedBoxes ?? [];
$boxes = $boxes ?? [];
$preselectPiece = $preselectPiece ?? null;
?>
<div class="container py-2">
    <!-- En-tête de la page -->
    <div class="text-center mb-5">
        <span class="badge badge-caramel px-3 py-2 rounded-pill small mb-2 d-inline-block">
            &#127856; <?= e(__('boxes.hero_badge')) ?>
        </span>
        <h1 class="display-5 fw-bold text-dark mb-3"><?= e(__('boxes.title')) ?></h1>
        <p class="lead text-muted mx-auto" style="max-width: 720px;">
            <?= e(__('boxes.subtitle')) ?>
        </p>

        <!-- Sélecteur rapide de section -->
        <div class="d-inline-flex flex-wrap justify-content-center gap-2 p-2 bg-white rounded-pill shadow-sm border border-zouza mt-2">
            <a href="#predefined-boxes" class="btn btn-sm btn-zouza px-3 py-2 rounded-pill">
                <?= e(__('boxes.tab_predefined', ['count' => count($predefinedBoxes)])) ?>
            </a>
            <a href="#custom-boxes" class="btn btn-sm btn-outline-secondary px-3 py-2 rounded-pill">
                <?= e(__('boxes.tab_custom', ['count' => count($boxes)])) ?>
            </a>
        </div>
    </div>

    <!-- 1. SECTION : COFFRETS PRÉDÉFINIS -->
    <section id="predefined-boxes" class="mb-5 pt-3">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2 border-bottom pb-3">
            <div>
                <span class="badge badge-gold px-3 py-1 rounded-pill small mb-1 d-inline-block">
                    <?= e(__('boxes.chef_badge')) ?>
                </span>
                <h2 class="h3 fw-bold text-dark mb-1"><?= e(__('boxes.predefined_heading')) ?></h2>
                <p class="text-muted small mb-0"><?= e(__('boxes.predefined_sub')) ?></p>
            </div>
            <a href="<?= e(Lang::url('/predefined-boxes')) ?>" class="text-decoration-none small fw-semibold text-zouza">
                <?= e(__('boxes.see_all_collection')) ?> &rarr;
            </a>
        </div>

        <?php if (empty($predefinedBoxes)): ?>
            <div class="row justify-content-center">
                <div class="col-md-9 text-center py-4">
                    <div class="card shadow-sm border-0 p-5 rounded-4 bg-white card-zouza">
                        <span class="fs-1 d-block mb-3" aria-hidden="true">&#127873;</span>
                        <h3 class="h4 text-dark fw-bold mb-2"><?= e(__('boxes.empty_predefined_title')) ?></h3>
                        <p class="text-muted mb-4 mx-auto" style="max-width: 520px;">
                            <?= e(__('boxes.empty_predefined_desc')) ?>
                        </p>
                        <div>
                            <a href="#custom-boxes" class="btn btn-zouza px-4 py-2">
                                &#127852; <?= e(__('boxes.compose_custom_btn')) ?> &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4 justify-content-center">
                <?php foreach ($predefinedBoxes as $pb): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 card-zouza card-hover overflow-hidden d-flex flex-column bg-white">
                            <?php
                            $carouselId = 'pb-index-carousel-' . (int)$pb['predefined_box_id'];
                            $carouselImages = !empty($pb['all_images'])
                                ? $pb['all_images']
                                : array_values(array_filter([$pb['image'] ?? null, $pb['box_image'] ?? null, $pb['box_image_2'] ?? null]));
                            $carouselAlt = !empty($pb['alt_text']) ? $pb['alt_text'] : $pb['nom'];
                            $carouselTitle = $pb['nom'] . ' (' . (int)$pb['box_capacite'] . ' ' . __('common.pieces') . ')';
                            $carouselFallbackIcon = '&#127873;';
                            $carouselFallbackLabel = __('common.signature_selection');
                            $carouselBadgeHtml = '<span class="position-absolute top-0 end-0 m-3 badge badge-zouza fs-6 px-3 py-2 rounded-pill shadow-sm" style="z-index: 3;">' . (int)$pb['box_capacite'] . ' ' . e(__('common.pieces')) . '</span>';
                            $carouselHeight = '220px';
                            include __DIR__ . '/_box_carousel.php';
                            ?>

                            <div class="card-body p-4 d-flex flex-column">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="badge bg-light text-muted border small">
                                        <?= e(__('boxes.format_prefix')) ?> <?= e($pb['box_nom']) ?> (+<?= Money::format((string)($pb['box_prix'] ?? '0.000')) ?>)
                                    </span>
                                </div>

                                <h3 class="h5 fw-bold text-dark mb-2"><?= e($pb['nom']) ?></h3>

                                <?php if (!empty($pb['description'])): ?>
                                    <p class="text-muted small mb-3">
                                        <?= e(mb_strimwidth($pb['description'], 0, 110, '...')) ?>
                                    </p>
                                <?php endif; ?>

                                <div class="p-3 bg-light rounded-3 border mb-3 flex-grow-1">
                                    <div class="small fw-bold text-dark mb-2 d-flex align-items-center gap-1">
                                        <span>&#129367;</span> <?= e(__('boxes.assortment_included')) ?>
                                    </div>
                                    <?php if (!empty($pb['items'])): ?>
                                        <ul class="list-unstyled mb-0 small">
                                            <?php foreach ($pb['items'] as $item): ?>
                                                <li class="d-flex align-items-center justify-content-between py-1 border-bottom border-light-subtle">
                                                    <span class="text-dark">
                                                        <span class="badge bg-secondary rounded-pill me-1"><?= (int)$item['quantite'] ?>x</span>
                                                        <?= e($item['product_nom']) ?>
                                                    </span>
                                                    <span class="text-muted text-xs">
                                                        <?= Money::format((string)$item['product_prix']) ?> <?= e(__('common.per_piece_short')) ?>
                                                    </span>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </div>

                                <div class="pt-3 border-top mt-auto">
                                    <div class="d-flex align-items-baseline justify-content-between mb-2">
                                        <span class="text-muted small"><?= e(__('boxes.total_box_price')) ?></span>
                                        <span class="h4 fw-bold price-tag mb-0">
                                            <?= Money::format((string)$pb['prix_total']) ?>
                                        </span>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between text-muted text-xs" style="font-size: 0.78rem;">
                                        <span class="text-success">&#10003; <?= e(__('boxes.ready_to_taste')) ?></span>
                                        <span><?= e(__('boxes.box_included')) ?> <?= Money::format((string)($pb['box_prix'] ?? '0.000')) ?></span>
                                    </div>

                                    <form method="POST" action="<?= e(Lang::url('/cart/add-predefined-box')) ?>" class="mt-3">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="predefined_box_id" value="<?= (int)$pb['predefined_box_id'] ?>">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="input-group input-group-sm" style="width: 80px;">
                                                <label class="visually-hidden" for="pb_qty_<?= (int)$pb['predefined_box_id'] ?>"><?= e(__('common.quantity')) ?></label>
                                                <input type="number"
                                                       id="pb_qty_<?= (int)$pb['predefined_box_id'] ?>"
                                                       name="quantity"
                                                       value="1"
                                                       min="1"
                                                       max="99"
                                                       class="form-control text-center rounded-start"
                                                       required>
                                            </div>
                                            <button type="submit" class="btn btn-zouza btn-sm flex-grow-1 d-flex align-items-center justify-content-center gap-2 py-2">
                                                <span>&#128722;</span> <?= e(__('common.add_to_cart')) ?>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- 2. SECTION : COFFRETS PERSONNALISABLES -->
    <section id="custom-boxes" class="pt-4">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2 border-bottom pb-3">
            <div>
                <span class="badge badge-caramel px-3 py-1 rounded-pill small mb-1 d-inline-block">
                    &#127852; <?= e(__('home.card2_badge')) ?>
                </span>
                <h2 class="h3 fw-bold text-dark mb-1"><?= e(__('boxes.custom_heading')) ?></h2>
                <p class="text-muted small mb-0"><?= e(__('boxes.custom_sub')) ?></p>
            </div>
        </div>

        <?php if (!empty($preselectPiece)): ?>
            <div class="alert alert-info border-0 shadow-sm rounded-4 mb-4 p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="fs-4">&#127852;</span>
                    <div>
                        <strong class="text-dark"><?= e(__('boxes.preselected_piece', ['name' => $preselectPiece['nom'], 'price' => Money::format((string)$preselectPiece['prix'])])) ?></strong>
                        <div class="small text-muted"><?= e(__('boxes.preselected_piece_sub')) ?></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Étapes du parcours de personnalisation -->
        <div class="row g-3 justify-content-center mb-4 text-start">
            <div class="col-md-4">
                <div class="card border-0 bg-white border border-zouza rounded-4 p-3 h-100 shadow-sm">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-zouza rounded-circle px-2 py-1">1</span>
                        <strong class="text-dark small"><?= e(__('boxes.step1_title')) ?></strong>
                    </div>
                    <?php
                    $capList = array_map(static fn(array $bx): int => (int)$bx['capacite'], $boxes);
                    $capSummaryText = !empty($capList)
                        ? implode(', ', $capList) . ' ' . __('common.pieces')
                        : '10 - 49 ' . __('common.pieces');
                    ?>
                    <p class="text-muted text-xs mb-0" style="font-size: 0.8rem;"><?= e(__('boxes.step1_desc', ['caps' => $capSummaryText])) ?></p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 bg-white border border-zouza rounded-4 p-3 h-100 shadow-sm">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-zouza rounded-circle px-2 py-1">2</span>
                        <strong class="text-dark small"><?= e(__('boxes.step2_title')) ?></strong>
                    </div>
                    <p class="text-muted text-xs mb-0" style="font-size: 0.8rem;"><?= e(__('boxes.step2_desc')) ?></p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 bg-white border border-zouza rounded-4 p-3 h-100 shadow-sm">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-zouza rounded-circle px-2 py-1">3</span>
                        <strong class="text-dark small"><?= e(__('boxes.step3_title')) ?></strong>
                    </div>
                    <p class="text-muted text-xs mb-0" style="font-size: 0.8rem;"><?= e(__('boxes.step3_desc')) ?></p>
                </div>
            </div>
        </div>

        <?php if (empty($boxes)): ?>
            <div class="row justify-content-center">
                <div class="col-md-8 text-center py-5">
                    <div class="card shadow-sm border-0 p-5 rounded-4 bg-white">
                        <span class="fs-1 d-block mb-3" aria-hidden="true">&#128230;</span>
                        <h3 class="h4 text-dark fw-bold mb-2"><?= e(__('boxes.empty_boxes_title')) ?></h3>
                        <p class="text-muted mb-4"><?= e(__('boxes.empty_boxes_desc')) ?></p>
                        <div>
                            <a href="<?= e(Lang::url('/products')) ?>" class="btn btn-zouza px-4 py-2">
                                <?= e(__('boxes.browse_zouzzas')) ?> &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4 justify-content-center">
                <?php foreach ($boxes as $box): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 card-zouza card-hover overflow-hidden d-flex flex-column bg-white">
                            <?php
                            $carouselId = 'box-index-carousel-' . (int)$box['box_id'];
                            $carouselImages = array_values(array_filter([$box['image'] ?? null, $box['image_2'] ?? null]));
                            $carouselAlt = !empty($box['alt_text']) ? $box['alt_text'] : ($box['nom'] . ' (' . (int)$box['capacite'] . ' ' . __('common.pieces') . ')');
                            $carouselTitle = $box['nom'] . ' (' . (int)$box['capacite'] . ' ' . __('common.pieces') . ')';
                            $carouselFallbackIcon = '&#127852;';
                            $carouselFallbackLabel = __('common.artisanal_box');
                            $carouselBadgeHtml = '<span class="position-absolute top-0 end-0 m-3 badge badge-zouza fs-6 px-3 py-2 rounded-pill shadow-sm" style="z-index: 3;">&#127852; ' . (int)$box['capacite'] . ' ' . e(__('common.pieces')) . '</span>';
                            $carouselHeight = '220px';
                            include __DIR__ . '/_box_carousel.php';
                            ?>

                            <div class="card-body p-4 d-flex flex-column">
                                <h3 class="h5 fw-bold text-dark mb-2"><?= e($box['nom']) ?></h3>
                                <p class="text-muted small mb-4 flex-grow-1">
                                    <?= !empty($box['description']) ? e($box['description']) : e(__('boxes.custom_sub')) ?>
                                </p>

                                <div class="pt-3 border-top mt-auto">
                                    <div class="d-flex align-items-center justify-content-between mb-3 small">
                                        <span class="text-muted">&#10003; <?= e(__('boxes.free_flavor_choice')) ?></span>
                                        <span class="fw-bold price-tag"><?= e(__('boxes.box_price_label')) ?> <?= Money::format((string)($box['prix'] ?? '0.000')) ?></span>
                                    </div>
                                    <?php
                                    $configurePath = '/boxes/configure?id=' . (int)$box['box_id'];
                                    if (!empty($preselectPiece['product_id'])) {
                                        $configurePath .= '&preselect_piece=' . (int)$preselectPiece['product_id'];
                                    }
                                    $configureUrl = Lang::url($configurePath);
                                    ?>
                                    <a href="<?= e($configureUrl) ?>" class="btn btn-zouza w-100 py-2 fw-semibold shadow-sm" aria-label="<?= e(__('boxes.customize_btn') . ' ' . $box['nom']) ?>">
                                        <?= e(__('boxes.customize_btn')) ?> &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
