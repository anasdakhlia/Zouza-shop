<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(Lang::url('/')) ?>" class="text-decoration-none text-zouza"><?= e(__('nav.home')) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= e(Lang::url('/products')) ?>" class="text-decoration-none text-zouza"><?= e(__('nav.products')) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= e(Lang::url('/products?category=' . urlencode($product['category_slug']))) ?>" class="text-decoration-none text-zouza"><?= e($product['category_name']) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($product['nom']) ?></li>
    </ol>
</nav>

<div class="card border-0 shadow-sm rounded-4 overflow-hidden p-4 p-md-5 bg-white card-zouza">
    <div class="row g-5 align-items-center">
        <!-- Photo(s) du produit (Photo 1 + Photo 2 sur la fiche détail) -->
        <div class="col-lg-6">
            <div class="rounded-4 overflow-hidden border shadow-sm">
                <?php
                $carouselId = 'product-detail-carousel-' . (int)$product['product_id'];
                $carouselFolder = 'products';
                $carouselImages = array_values(array_filter([$product['image'] ?? null, $product['image_2'] ?? null]));
                $carouselAlt = !empty($product['alt_text']) ? $product['alt_text'] : $product['nom'];
                $carouselTitle = $product['nom'];
                $carouselFallbackIcon = '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3c4.5 0 8 3.6 8 8.5 0 4.8-3.6 9.5-8 9.5s-8-4.7-8-9.5C4 6.6 7.5 3 12 3Z"/><path d="M12 3v18"/></svg>';
                $carouselFallbackLabel = __('common.artisanal_zouzza') . ' • Sweet Zouzza';
                $carouselFallbackSublabel = '';
                $carouselBadgeHtml = '';
                $carouselHeight = '380px';
                include dirname(__DIR__) . '/boxes/_box_carousel.php';
                ?>
            </div>
        </div>

        <!-- Informations détaillées -->
        <div class="col-lg-6">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge rounded-pill bg-light text-dark border px-3 py-2">
                    <?= e($product['category_name']) ?>
                </span>
                <?php if ((int)($product['is_piece'] ?? 0) === 1): ?>
                    <span class="badge rounded-pill badge-zouza px-3 py-2">
                        <?= e(__('products.piece_only_badge')) ?>
                    </span>
                <?php endif; ?>
            </div>

            <h1 class="display-6 fw-bold text-dark mb-3">
                <?= e($product['nom']) ?>
            </h1>

            <div class="mb-4">
                <span class="display-6 fw-bold price-tag">
                    <?= Money::format((string)$product['prix']) ?>
                </span>
                <span class="text-muted ms-2 small"><?= (int)($product['is_piece'] ?? 0) === 1 ? e(__('common.per_piece_ttc')) : e(__('common.ttc')) ?></span>
            </div>

            <div class="mb-4">
                <div class="d-flex align-items-center gap-2">
                    <span class="fw-semibold"><?= e(__('products.availability')) ?></span>
                    <?php if ((int)$product['disponible'] === 1): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1"><?= e(__('products.in_stock')) ?></span>
                    <?php else: ?>
                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-1"><?= e(__('products.out_of_stock')) ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Action d'achat selon la nature du produit -->
            <?php if ((int)$product['disponible'] === 1): ?>
                <?php if ((int)($product['is_piece'] ?? 0) === 1): ?>
                    <div class="card p-4 border bg-light rounded-4 mb-4">
                        <div class="d-flex align-items-start gap-2 mb-2">
                            <span class="fs-5">&#127852;</span>
                            <div>
                                <strong class="text-dark d-block"><?= e(__('products.piece_only_title')) ?></strong>
                                <span class="text-muted small">
                                    <?= e(__('products.piece_only_desc')) ?>
                                </span>
                            </div>
                        </div>
                        <div class="d-grid gap-2 mt-2">
                            <a href="<?= e(Lang::url('/boxes/configure?preselect_piece=' . (int)$product['product_id'])) ?>" class="btn btn-zouza py-2 fw-semibold shadow-sm">
                                &#127852; <?= e(__('products.compose_with_piece')) ?> &rarr;
                            </a>
                            <a href="<?= e(Lang::url('/boxes?preselect_piece=' . (int)$product['product_id'] . '#custom-boxes')) ?>" class="btn btn-sm btn-outline-secondary">
                                <?= e(__('products.choose_box_first')) ?>
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <form method="POST" action="<?= e(Lang::url('/cart/add')) ?>" class="card p-3 border-0 bg-light rounded-4 mb-4">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
                        <div class="row align-items-end g-3">
                            <div class="col-sm-4">
                                <label for="quantity" class="form-label fw-semibold small text-dark mb-1"><?= e(__('common.quantity_colon')) ?></label>
                                <input type="number"
                                       id="quantity"
                                       name="quantity"
                                       value="1"
                                       min="1"
                                       max="99"
                                       class="form-control text-center fw-bold"
                                       required>
                            </div>
                            <div class="col-sm-8">
                                <button type="submit" class="btn btn-zouza w-100 py-2 fw-semibold">
                                    &#128722; <?= e(__('common.add_to_cart')) ?>
                                </button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <div class="alert alert-secondary small mb-4">
                    <?= e(__('products.temp_unavailable')) ?>
                </div>
            <?php endif; ?>

            <div class="mb-4">
                <h2 class="h5 fw-semibold text-dark mb-2"><?= e(__('products.description_heading')) ?></h2>
                <p class="text-muted leading-relaxed mb-0">
                    <?= !empty($product['description']) ? nl2br(e($product['description'])) : e(__('products.default_desc')) ?>
                </p>
            </div>

            <div class="d-flex flex-wrap gap-3">
                <a href="<?= e(Lang::url('/products')) ?>" class="btn btn-outline-secondary rounded-pill px-4 py-2">
                    &larr; <?= e(__('products.back_catalog')) ?>
                </a>
            </div>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.ZouzaTracking) {
        window.ZouzaTracking.track('ViewContent', {
            content_ids: [<?= (int)$product['product_id'] ?>],
            content_name: <?= json_encode((string)$product['nom'], JSON_UNESCAPED_UNICODE) ?>,
            content_type: 'product',
            value: <?= json_encode((float)$product['prix']) ?>,
            currency: 'TND'
        });
    }
});
</script>
