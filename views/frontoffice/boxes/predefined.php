<div class="container py-2">
    <!-- En-tête de la page -->
    <div class="text-center mb-5">
        <span class="badge badge-caramel px-3 py-2 rounded-pill small mb-2 d-inline-block">
            <?= e(__('boxes.predefined_page_badge')) ?>
        </span>
        <h1 class="display-5 fw-bold text-dark mb-3"><?= e(__('boxes.predefined_page_title')) ?></h1>
        <p class="lead text-muted mx-auto" style="max-width: 680px;">
            <?= e(__('boxes.predefined_page_sub')) ?>
        </p>

        <!-- Navigation d'accès rapide -->
        <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
            <span class="btn btn-sm btn-zouza px-3 py-2 rounded-pill">
                <?= e(__('boxes.tab_ready_short')) ?>
            </span>
            <a href="<?= e(Lang::url('/boxes')) ?>" class="btn btn-sm btn-outline-secondary px-3 py-2 rounded-pill">
                <?= e(__('boxes.tab_custom_short')) ?> &rarr;
            </a>
        </div>
    </div>

    <!-- Catalogue des coffrets prédéfinis -->
    <?php if (empty($predefinedBoxes)): ?>
        <div class="row justify-content-center">
            <div class="col-md-8 text-center py-5">
                <div class="card shadow-sm border-0 p-5 rounded-4 bg-white card-zouza">
                    <span class="fs-1 d-block mb-3" aria-hidden="true">&#127873;</span>
                    <h2 class="h4 text-dark fw-bold mb-2"><?= e(__('boxes.empty_predefined_title')) ?></h2>
                    <p class="text-muted mb-4 mx-auto" style="max-width: 520px;">
                        <?= e(__('boxes.empty_predefined_desc')) ?>
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="<?= e(Lang::url('/boxes')) ?>" class="btn btn-zouza px-4 py-2">
                            <?= e(__('home.card2_btn')) ?> &rarr;
                        </a>
                        <a href="<?= e(Lang::url('/products')) ?>" class="btn btn-zouza-outline px-4 py-2">
                            <?= e(__('home.cta_catalog')) ?>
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
                        $carouselId = 'pb-page-carousel-' . (int)$pb['predefined_box_id'];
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

                            <h2 class="h5 fw-bold text-dark mb-2"><?= e($pb['nom']) ?></h2>

                            <?php if (!empty($pb['description'])): ?>
                                <p class="text-muted small mb-3">
                                    <?= e($pb['description']) ?>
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
                                    <span class="text-success">&#10003; <?= e(__('boxes.ready_to_gift')) ?></span>
                                    <span><?= e(__('boxes.box_included')) ?> <?= Money::format((string)($pb['box_prix'] ?? '0.000')) ?></span>
                                </div>

                                <form method="POST" action="<?= e(Lang::url('/cart/add-predefined-box')) ?>" class="mt-3">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="predefined_box_id" value="<?= (int)$pb['predefined_box_id'] ?>">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="input-group input-group-sm" style="width: 80px;">
                                            <label class="visually-hidden" for="pb_page_qty_<?= (int)$pb['predefined_box_id'] ?>"><?= e(__('common.quantity')) ?></label>
                                            <input type="number"
                                                   id="pb_page_qty_<?= (int)$pb['predefined_box_id'] ?>"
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

    <!-- Bannière d'invitation à l'Atelier Sur-Mesure -->
    <div class="card card-zouza p-4 p-md-5 text-start shadow-sm mt-5">
        <div class="row align-items-center g-4">
            <div class="col-md-8">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge badge-gold px-3 py-1 rounded-pill small">
                        <span aria-hidden="true">&#127852;</span> <?= e(__('home.card2_badge')) ?>
                    </span>
                    <strong class="text-caramel small text-uppercase" style="letter-spacing: 0.05em;">
                        <?= e(__('boxes.banner_unique')) ?>
                    </strong>
                </div>
                <h3 class="h4 fw-bold text-dark mb-2"><?= e(__('boxes.banner_title')) ?></h3>
                <p class="text-muted small mb-0" style="line-height: 1.6;">
                    <?= e(__('boxes.banner_desc')) ?>
                </p>
            </div>
            <div class="col-md-4 text-md-end text-center">
                <a href="<?= e(Lang::url('/boxes')) ?>" class="btn btn-zouza px-4 py-3 fw-semibold shadow-sm w-100 w-md-auto">
                    <?= e(__('home.card2_btn')) ?> &rarr;
                </a>
            </div>
        </div>
    </div>
</div>
