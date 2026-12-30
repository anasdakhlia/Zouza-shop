<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(Lang::url('/')) ?>" class="text-decoration-none text-zouza"><?= e(__('nav.home')) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= e(Lang::url('/products')) ?>" class="text-decoration-none text-zouza"><?= e(__('nav.products')) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e(__('nav.cart')) ?></li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1"><?= e(__('cart.title')) ?></h1>
        <p class="text-muted small mb-0"><?= e(__('cart.subtitle')) ?></p>
    </div>
    <?php if (!empty($items)): ?>
        <form method="POST"
              action="<?= e(Lang::url('/cart/clear')) ?>"
              data-confirm-title="<?= e(__('cart.clear_btn')) ?>"
              data-confirm-message="<?= e(__('cart.clear_confirm')) ?>"
              data-confirm-label="<?= e(__('cart.clear_action')) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                <span aria-hidden="true">&#128465;</span> <?= e(__('cart.clear_btn')) ?>
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($items)): ?>
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center my-4 bg-white card-zouza">
        <div class="py-4">
            <div class="display-3 mb-3 text-muted" aria-hidden="true">&#128722;</div>
            <h2 class="h4 text-dark mb-2"><?= e(__('cart.empty_title')) ?></h2>
            <p class="text-muted mb-4"><?= e(__('cart.empty_desc')) ?></p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="<?= e(Lang::url('/products')) ?>" class="btn btn-zouza px-4 py-2 fs-6">
                    <?= e(__('cart.discover_creations')) ?> &rarr;
                </a>
                <a href="<?= e(Lang::url('/predefined-boxes')) ?>" class="btn btn-zouza-caramel px-4 py-2 fs-6">
                    <?= e(__('nav.predefined')) ?>
                </a>
                <a href="<?= e(Lang::url('/boxes')) ?>" class="btn btn-zouza-outline px-4 py-2 fs-6">
                    <?= e(__('products.custom_banner_btn')) ?>
                </a>
            </div>
        </div>
    </div>
<?php else: ?>
    <?php
    $rootDir = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3);
    $cartThumbSafe = static function (?string $filename, string $folder) use ($rootDir): ?string {
        $clean = trim((string)$filename);
        if ($clean === '') return null;
        return file_exists($rootDir . '/uploads/' . $folder . '/' . $clean)
            ? (BASE_URL . '/uploads/' . $folder . '/' . rawurlencode($clean))
            : null;
    };
    ?>
    <div class="row g-4">
        <!-- Tableau des articles -->
        <div class="col-lg-8">
            <div class="card card-zouza overflow-hidden bg-white">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 cart-table-responsive">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4" style="min-width: 220px;"><?= e(__('cart.col_item')) ?></th>
                                <th class="text-center" style="width: 130px;"><?= e(__('cart.col_unit_price')) ?></th>
                                <th class="text-center" style="width: 170px;"><?= e(__('cart.col_qty')) ?></th>
                                <th class="text-end" style="width: 130px;"><?= e(__('cart.col_subtotal')) ?></th>
                                <th class="text-center pe-4" style="width: 80px;"><?= e(__('cart.col_action')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <?php if (($item['type'] ?? 'product') === 'predefined_box'): ?>
                                    <?php
                                        $pbThumbUrl = $cartThumbSafe($item['image'] ?? null, 'boxes');
                                        if ($pbThumbUrl === null) {
                                            $pbCands = array_merge(
                                                $item['predefined_box']['all_images'] ?? [],
                                                [$item['predefined_box']['box_image'] ?? null, $item['predefined_box']['box_image_2'] ?? null]
                                            );
                                            foreach ($pbCands as $pbCand) {
                                                $pbThumbUrl = $cartThumbSafe($pbCand, 'boxes');
                                                if ($pbThumbUrl !== null) break;
                                            }
                                        }
                                    ?>
                                    <tr class="align-middle">
                                        <td class="ps-4" data-label="<?= e(__('cart.col_item')) ?>">
                                            <div class="d-flex align-items-start gap-3">
                                                <div class="checkout-thumb" style="width: 58px; height: 58px; min-width: 58px; max-width: 58px; min-height: 58px; max-height: 58px;">
                                                    <?php if ($pbThumbUrl !== null): ?>
                                                        <img src="<?= e($pbThumbUrl) ?>"
                                                             alt="<?= e($item['nom']) ?>"
                                                             onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'zouza-thumb-fallback\' aria-hidden=\'true\'>&#127873;</div>';">
                                                    <?php else: ?>
                                                        <div class="zouza-thumb-fallback" aria-hidden="true" style="font-size: 1.5rem;">&#127873;</div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="flex-grow-1" style="min-width: 0;">
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        <span class="fw-bold text-dark fs-6"><?= e($item['nom']) ?></span>
                                                        <span class="badge badge-zouza small px-2 py-1 rounded-pill">
                                                            <?= (int)$item['box_capacite'] ?> <?= e(__('common.pieces')) ?>
                                                        </span>
                                                        <span class="badge badge-gold small px-2 py-1 rounded-pill">
                                                            <?= e($item['box_nom']) ?>
                                                        </span>
                                                    </div>
                                                    <div class="mt-2 p-2 bg-light rounded-3 small">
                                                        <div class="text-muted fw-semibold mb-1" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px;"><?= e(__('cart.included_composition')) ?></div>
                                                        <div class="d-flex flex-wrap gap-1">
                                                            <?php foreach ($item['items'] as $piece): ?>
                                                                <span class="badge bg-white text-dark border px-2 py-1 text-wrap text-start">
                                                                    <strong><?= (int)$piece['quantite'] ?>&times;</strong> <?= e($piece['nom']) ?>
                                                                    <span class="text-success small ms-1">(<?= Money::format($piece['prix_unitaire']) ?><?= e(__('common.per_piece_short')) ?>)</span>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                        <div class="mt-2 pt-2 border-top small text-muted d-flex justify-content-between">
                                                            <span><?= e(__('cart.box_format_price', ['name' => $item['box_nom']])) ?></span>
                                                            <strong class="text-dark"><?= Money::format((string)($item['box_prix'] ?? '0.000')) ?></strong>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="text-center fw-medium text-dark" data-label="<?= e(__('cart.col_unit_price')) ?>">
                                            <?= Money::format($item['unit_price']) ?>
                                        </td>

                                        <td class="text-center" data-label="<?= e(__('cart.col_qty')) ?>">
                                            <form method="POST" action="<?= e(Lang::url('/cart/update')) ?>" class="d-inline-flex align-items-center justify-content-center gap-1 cart-qty-form">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="box_key" value="<?= e($item['item_key']) ?>">
                                                <input type="number"
                                                       name="quantity"
                                                       value="<?= (int)$item['quantity'] ?>"
                                                       min="1"
                                                       max="99"
                                                       class="form-control form-control-sm text-center"
                                                       style="width: 68px;"
                                                       aria-label="<?= e(__('common.quantity') . ' ' . $item['nom']) ?>"
                                                       required>
                                                <button type="submit" class="btn btn-sm btn-outline-secondary btn-touch-sm" title="<?= e(__('common.update')) ?>" aria-label="<?= e(__('common.update')) ?>">
                                                    &#10003;
                                                </button>
                                            </form>
                                        </td>

                                        <td class="text-end price-tag" data-label="<?= e(__('cart.col_subtotal')) ?>">
                                            <?= Money::format($item['subtotal_decimal'] ?? $item['subtotal']) ?>
                                        </td>

                                        <td class="text-center pe-4" data-label="<?= e(__('cart.col_action')) ?>">
                                            <form method="POST"
                                                  action="<?= e(Lang::url('/cart/remove')) ?>"
                                                  data-confirm-title="<?= e(__('cart.remove_item_title')) ?>"
                                                  data-confirm-message="<?= e(__('cart.remove_item_confirm')) ?>"
                                                  data-confirm-label="<?= e(__('common.remove')) ?>"
                                                  style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="box_key" value="<?= e($item['item_key']) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger btn-touch-sm" title="<?= e(__('common.remove')) ?>" aria-label="<?= e(__('common.remove') . ' ' . $item['nom']) ?>">
                                                    &times;
                                                </button>
                                            </form>
                                        </td>
                                    </tr>

                                <?php elseif (($item['type'] ?? 'product') === 'custom_box'): ?>
                                    <?php
                                        $cbThumbUrl = $cartThumbSafe($item['box']['image'] ?? null, 'boxes')
                                            ?? $cartThumbSafe($item['box']['image_2'] ?? null, 'boxes');
                                    ?>
                                    <tr class="align-middle">
                                        <td class="ps-4" data-label="<?= e(__('cart.col_item')) ?>">
                                            <div class="d-flex align-items-start gap-3">
                                                <div class="checkout-thumb" style="width: 58px; height: 58px; min-width: 58px; max-width: 58px; min-height: 58px; max-height: 58px;">
                                                    <?php if ($cbThumbUrl !== null): ?>
                                                        <img src="<?= e($cbThumbUrl) ?>"
                                                             alt="<?= e($item['box_nom']) ?>"
                                                             onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'zouza-thumb-fallback\' aria-hidden=\'true\'>&#127852;</div>';">
                                                    <?php else: ?>
                                                        <div class="zouza-thumb-fallback" aria-hidden="true" style="font-size: 1.5rem;">&#127852;</div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="flex-grow-1" style="min-width: 0;">
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        <span class="fw-bold text-dark fs-6"><?= e($item['box_nom']) ?></span>
                                                        <span class="badge badge-caramel small px-2 py-1 rounded-pill">
                                                            <?= (int)$item['box_capacite'] ?> <?= e(__('common.pieces')) ?>
                                                        </span>
                                                    </div>
                                                    <div class="mt-2 p-2 bg-light rounded-3 small">
                                                        <div class="text-muted fw-semibold mb-1" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px;"><?= e(__('cart.custom_composition')) ?></div>
                                                        <div class="d-flex flex-wrap gap-1 mb-2">
                                                            <?php foreach (($item['pieces'] ?? $item['flavors'] ?? []) as $f): ?>
                                                                <span class="badge bg-white text-dark border px-2 py-1 text-wrap text-start">
                                                                    <strong><?= (int)$f['quantite'] ?>&times;</strong> <?= e($f['nom']) ?>
                                                                    <span class="text-success small ms-1">(<?= Money::format($f['prix_unitaire']) ?><?= e(__('common.per_piece_short')) ?>)</span>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                        <div class="mb-2 pt-2 border-top small text-muted d-flex justify-content-between">
                                                            <span><?= e(__('cart.box_format_price', ['name' => $item['box_nom']])) ?></span>
                                                            <strong class="text-dark"><?= Money::format((string)($item['box_prix'] ?? '0.000')) ?></strong>
                                                        </div>
                                                        <a href="<?= e(Lang::url('/boxes/configure?id=' . (int)$item['box_id'] . '&edit=' . urlencode($item['box_key']))) ?>" class="btn btn-sm btn-zouza-outline rounded-pill px-3 py-1" style="font-size: 0.78rem;" title="<?= e(__('cart.edit_composition')) ?>">
                                                            <span aria-hidden="true">&#9998;</span> <?= e(__('cart.edit_composition')) ?>
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="text-center fw-medium text-dark" data-label="<?= e(__('cart.col_unit_price')) ?>">
                                            <?= Money::format($item['unit_price']) ?>
                                        </td>

                                        <td class="text-center" data-label="<?= e(__('cart.col_qty')) ?>">
                                            <form method="POST" action="<?= e(Lang::url('/cart/update')) ?>" class="d-inline-flex align-items-center justify-content-center gap-1 cart-qty-form">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="box_key" value="<?= e($item['box_key']) ?>">
                                                <input type="number"
                                                       name="quantity"
                                                       value="<?= (int)$item['quantity'] ?>"
                                                       min="1"
                                                       max="99"
                                                       class="form-control form-control-sm text-center"
                                                       style="width: 68px;"
                                                       aria-label="<?= e(__('common.quantity') . ' ' . $item['box_nom']) ?>"
                                                       required>
                                                <button type="submit" class="btn btn-sm btn-outline-secondary btn-touch-sm" title="<?= e(__('common.update')) ?>" aria-label="<?= e(__('common.update')) ?>">
                                                    &#10003;
                                                </button>
                                            </form>
                                        </td>

                                        <td class="text-end price-tag" data-label="<?= e(__('cart.col_subtotal')) ?>">
                                            <?= Money::format($item['subtotal_decimal'] ?? $item['subtotal']) ?>
                                        </td>

                                        <td class="text-center pe-4" data-label="<?= e(__('cart.col_action')) ?>">
                                            <form method="POST"
                                                  action="<?= e(Lang::url('/cart/remove')) ?>"
                                                  data-confirm-title="<?= e(__('cart.remove_item_title')) ?>"
                                                  data-confirm-message="<?= e(__('cart.remove_item_confirm')) ?>"
                                                  data-confirm-label="<?= e(__('common.remove')) ?>"
                                                  style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="box_key" value="<?= e($item['box_key']) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger btn-touch-sm" title="<?= e(__('common.remove')) ?>" aria-label="<?= e(__('common.remove') . ' ' . $item['box_nom']) ?>">
                                                    &times;
                                                </button>
                                            </form>
                                        </td>
                                    </tr>

                                <?php else: ?>
                                    <?php
                                        $prod = $item['product'];
                                        $prodThumbUrl = $cartThumbSafe($prod['image'] ?? null, 'products')
                                            ?? $cartThumbSafe($prod['image_2'] ?? null, 'products');
                                        $prodCartUrl = !empty($prod['slug'])
                                            ? Lang::url('/products/detail?slug=' . urlencode($prod['slug']))
                                            : Lang::url('/products/detail?id=' . (int)$prod['product_id']);
                                    ?>
                                    <tr>
                                        <td class="ps-4" data-label="<?= e(__('cart.col_item')) ?>">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="checkout-thumb" style="width: 54px; height: 54px; min-width: 54px; max-width: 54px; min-height: 54px; max-height: 54px;">
                                                    <?php if ($prodThumbUrl !== null): ?>
                                                        <img src="<?= e($prodThumbUrl) ?>"
                                                             alt="<?= e($prod['nom']) ?>"
                                                             onerror="this.onerror=null; this.parentElement.innerHTML='<div class=\'zouza-thumb-fallback\' aria-hidden=\'true\'>&#129367;</div>';">
                                                    <?php else: ?>
                                                        <div class="zouza-thumb-fallback" aria-hidden="true" style="font-size: 1.4rem;">&#129367;</div>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <a href="<?= e($prodCartUrl) ?>" class="fw-semibold text-dark text-decoration-none d-block">
                                                        <?= e($prod['nom']) ?>
                                                    </a>
                                                    <span class="badge bg-light text-muted border small">
                                                        <?= e($prod['category_name']) ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </td>

                                        <td class="text-center fw-medium" data-label="<?= e(__('cart.col_unit_price')) ?>">
                                            <?= Money::format((string)$prod['prix']) ?>
                                        </td>

                                        <td class="text-center" data-label="<?= e(__('cart.col_qty')) ?>">
                                            <form method="POST" action="<?= e(Lang::url('/cart/update')) ?>" class="d-inline-flex align-items-center justify-content-center gap-1 cart-qty-form">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                                                <input type="number"
                                                       name="quantity"
                                                       value="<?= (int)$item['quantity'] ?>"
                                                       min="1"
                                                       max="99"
                                                       class="form-control form-control-sm text-center"
                                                       style="width: 68px;"
                                                       aria-label="<?= e(__('common.quantity') . ' ' . $prod['nom']) ?>"
                                                       required>
                                                <button type="submit" class="btn btn-sm btn-outline-secondary btn-touch-sm" title="<?= e(__('common.update')) ?>" aria-label="<?= e(__('common.update')) ?>">
                                                    &#10003;
                                                </button>
                                            </form>
                                        </td>

                                        <td class="text-end fw-bold price-tag" data-label="<?= e(__('cart.col_subtotal')) ?>">
                                            <?= Money::format((string)($item['subtotal_decimal'] ?? $item['subtotal'])) ?>
                                        </td>

                                        <td class="text-center pe-4" data-label="<?= e(__('cart.col_action')) ?>">
                                            <form method="POST"
                                                  action="<?= e(Lang::url('/cart/remove')) ?>"
                                                  data-confirm-title="<?= e(__('cart.remove_item_title')) ?>"
                                                  data-confirm-message="<?= e(__('cart.remove_item_confirm')) ?>"
                                                  data-confirm-label="<?= e(__('common.remove')) ?>"
                                                  style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger btn-touch-sm" title="<?= e(__('common.remove')) ?>" aria-label="<?= e(__('common.remove') . ' ' . $prod['nom']) ?>">
                                                    &times;
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="p-3 bg-light border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <a href="<?= e(Lang::url('/products')) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        &larr; <?= e(__('cart.continue_shopping')) ?>
                    </a>
                </div>
            </div>
        </div>

        <!-- Récapitulatif de commande -->
        <?php
            $calcSubtotal = $subtotal ?? ($summary['subtotal_decimal'] ?? null);
            if ($calcSubtotal === null) {
                $subMillimes = 0;
                foreach ($items as $it) {
                    $subMillimes += Money::decimalToMillimes((string)($it['subtotal_decimal'] ?? $it['subtotal'] ?? '0.000'));
                }
                $calcSummary = Cart::calculateOrderTotals(Money::millimesToDecimal($subMillimes));
            } else {
                $calcSummary = $summary ?? Cart::calculateOrderTotals($calcSubtotal);
            }
            $subtotalDisplay = $calcSummary['subtotal_decimal'];
        ?>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white card-zouza">
                <h4 class="h5 fw-bold text-dark mb-3"><?= e(__('cart.summary_title')) ?></h4>

                <div class="d-flex justify-content-between align-items-center py-3 border-top border-bottom mb-3">
                    <span class="fs-6 fw-bold text-dark"><?= e(__('cart.items_subtotal')) ?> :</span>
                    <span class="fs-4 fw-bold text-zouza">
                        <?= Money::format($subtotalDisplay) ?>
                    </span>
                </div>

                <p class="small text-muted mb-4">
                    <?= e(__('cart.choice_note')) ?>
                </p>

                <a href="<?= e(Lang::url('/checkout')) ?>" class="btn btn-zouza w-100 py-3 fw-bold mb-2 shadow-sm rounded-3">
                    <?= e(__('cart.checkout_btn')) ?> &rarr;
                </a>

                <a href="<?= e(Lang::url('/products')) ?>" class="btn btn-outline-secondary w-100 py-2">
                    <?= e(__('cart.continue_shopping')) ?>
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>
