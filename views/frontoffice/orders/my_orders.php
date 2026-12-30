<?php
$lookupOld  = $lookupOld ?? [];
$lookupMode = $lookupMode ?? 'reference';
$orders     = $orders ?? [];
?>
<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(Lang::url('/')) ?>" class="text-decoration-none text-zouza"><?= e(__('nav.home')) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e(__('orders.title')) ?></li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1"><?= e(__('orders.title')) ?></h1>
        <p class="text-muted small mb-0">
            <?= e(__('orders.subtitle')) ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (Session::isAdmin()): ?>
            <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-sm btn-zouza-caramel">
                <?= e(__('nav.admin')) ?> &rarr;
            </a>
        <?php endif; ?>
        <a href="<?= e(Lang::url('/products')) ?>" class="btn btn-sm btn-outline-secondary">
            <?= e(__('home.cta_catalog')) ?> &rarr;
        </a>
    </div>
</div>

<!-- 1. Formulaire sécurisé de recherche -->
<div class="card card-zouza p-4 bg-white mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-2 border-bottom">
        <div>
            <h2 class="h5 fw-bold text-dark mb-1">&#128269; <?= e(__('orders.lookup_title')) ?></h2>
        </div>

        <ul class="nav nav-pills nav-pills-zouza flex-wrap gap-1" id="orderLookupTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $lookupMode !== 'history' ? 'active' : '' ?>"
                        id="tab-lookup-ref"
                        data-bs-toggle="pill"
                        data-bs-target="#pane-lookup-ref"
                        type="button"
                        role="tab"
                        aria-controls="pane-lookup-ref"
                        aria-selected="<?= $lookupMode !== 'history' ? 'true' : 'false' ?>">
                    <?= e(__('orders.ref_label')) ?>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $lookupMode === 'history' ? 'active' : '' ?>"
                        id="tab-lookup-history"
                        data-bs-toggle="pill"
                        data-bs-target="#pane-lookup-history"
                        type="button"
                        role="tab"
                        aria-controls="pane-lookup-history"
                        aria-selected="<?= $lookupMode === 'history' ? 'true' : 'false' ?>">
                    <?= e(__('orders.all_orders_btn')) ?>
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content" id="orderLookupTabContent">
        <!-- Onglet 1 -->
        <div class="tab-pane fade <?= $lookupMode !== 'history' ? 'show active' : '' ?>"
             id="pane-lookup-ref"
             role="tabpanel"
             aria-labelledby="tab-lookup-ref">
            <form method="POST" action="<?= e(Lang::url('/orders/lookup')) ?>" class="row g-3 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="lookup_type" value="reference">

                <div class="col-md-4">
                    <label for="lookup_reference" class="form-label small fw-semibold"><?= e(__('orders.ref_label')) ?> <span class="text-danger">*</span></label>
                    <input type="text"
                           id="lookup_reference"
                           name="reference"
                           class="form-control"
                           placeholder="Ex: ZS-20261114-6069"
                           value="<?= e($lookupOld['reference'] ?? '') ?>"
                           maxlength="40"
                           required>
                </div>

                <div class="col-md-5">
                    <label for="lookup_contact" class="form-label small fw-semibold"><?= e(__('checkout.email')) ?> / <?= e(__('checkout.phone')) ?> <span class="text-danger">*</span></label>
                    <input type="text"
                           id="lookup_contact"
                           name="contact"
                           class="form-control"
                           placeholder="nom@exemple.com / 20 000 000"
                           value="<?= e($lookupOld['contact'] ?? '') ?>"
                           maxlength="191"
                           required>
                </div>

                <div class="col-md-3 d-grid">
                    <button type="submit" class="btn btn-zouza">
                        <?= e(__('orders.lookup_btn')) ?> &rarr;
                    </button>
                </div>
            </form>
        </div>

        <!-- Onglet 2 -->
        <div class="tab-pane fade <?= $lookupMode === 'history' ? 'show active' : '' ?>"
             id="pane-lookup-history"
             role="tabpanel"
             aria-labelledby="tab-lookup-history">
            <form method="POST" action="<?= e(Lang::url('/orders/lookup')) ?>" class="row g-3 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="lookup_type" value="history">

                <div class="col-md-5">
                    <label for="lookup_email" class="form-label small fw-semibold"><?= e(__('checkout.email')) ?> <span class="text-danger">*</span></label>
                    <input type="email"
                           id="lookup_email"
                           name="email"
                           class="form-control"
                           placeholder="nom@exemple.com"
                           value="<?= e($lookupOld['email'] ?? '') ?>"
                           maxlength="191"
                           required>
                </div>

                <div class="col-md-4">
                    <label for="lookup_telephone" class="form-label small fw-semibold"><?= e(__('orders.phone_label')) ?> <span class="text-danger">*</span></label>
                    <input type="tel"
                           id="lookup_telephone"
                           name="telephone"
                           class="form-control"
                           placeholder="+216 20 000 000"
                           value="<?= e($lookupOld['telephone'] ?? '') ?>"
                           maxlength="30"
                           required>
                </div>

                <div class="col-md-3 d-grid">
                    <button type="submit" class="btn btn-zouza-caramel">
                        <?= e(__('orders.lookup_btn')) ?> &rarr;
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. Liste des commandes -->
<?php if (empty($orders)): ?>
    <div class="card card-zouza p-4 p-md-5 text-center my-4 bg-white">
        <div class="py-3">
            <div class="display-4 mb-3 text-muted">&#128220;</div>
            <h2 class="h4 text-dark mb-3"><?= e(__('orders.empty_title')) ?></h2>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="<?= e(Lang::url('/products')) ?>" class="btn btn-zouza px-4 py-2">
                    <?= e(__('home.cta_catalog')) ?> &rarr;
                </a>
                <a href="<?= e(Lang::url('/boxes')) ?>" class="btn btn-zouza-outline px-4 py-2">
                    <?= e(__('products.custom_banner_btn')) ?>
                </a>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card card-zouza overflow-hidden bg-white">
        <div class="p-3 px-4 border-bottom bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="fw-bold text-dark">
                <?= e(__('orders.title')) ?> (<?= count($orders) ?>)
            </div>
            <?php if (!Session::isAdmin()): ?>
                <form method="POST"
                      action="<?= e(Lang::url('/orders/forget')) ?>"
                      data-confirm-title="<?= e(__('modal.confirm_title')) ?>"
                      data-confirm-message="<?= e(__('modal.confirm')) ?>?"
                      data-confirm-label="<?= e(__('common.remove')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        <?= e(__('common.remove')) ?>
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4"><?= e(__('orders.ref_label')) ?></th>
                        <th>Date</th>
                        <th><?= e(__('checkout.step_delivery')) ?></th>
                        <th class="text-center"><?= e(__('cart.col_item')) ?></th>
                        <th><?= e(__('common.total')) ?></th>
                        <th class="text-center">Statut</th>
                        <th class="text-end pe-4"><?= e(__('cart.col_action')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $ord): ?>
                        <?php
                            $st = (string)$ord['statut'];
                            $stLabel = __('orders.status_' . $st);
                            $statusBadge = '<span class="status-badge status-' . e($st) . '">' . e($stLabel) . '</span>';

                            $deliveryLabel = (($ord['type_livraison'] ?? 'livraison') === 'a_emporter')
                                ? '<span class="badge bg-light text-dark border">&#127978; ' . e(__('cart.pickup_fee')) . '</span>'
                                : '<span class="badge bg-light text-dark border">&#128666; ' . e(__('cart.delivery_fee')) . '</span>';

                            $customBoxesCount     = (int)($ord['custom_boxes_count'] ?? 0);
                            $predefinedBoxesCount = (int)($ord['predefined_boxes_count'] ?? 0);
                            $totalBoxesCount      = $customBoxesCount + $predefinedBoxesCount;
                            $productsCount        = (int)($ord['products_count'] ?? 0);

                            $ordToken  = trim((string)($ord['resolved_token'] ?? $ord['tracking_token'] ?? ''));
                            $detailPath = '/orders/detail?ref=' . urlencode((string)$ord['reference']);
                            if ($ordToken !== '') {
                                $detailPath .= '&token=' . urlencode($ordToken);
                            }
                            $detailUrl = Lang::url($detailPath);
                        ?>
                        <tr>
                            <td class="ps-4">
                                <a href="<?= e($detailUrl) ?>" class="fw-bold text-dark text-decoration-none">
                                    <?= e($ord['reference']) ?>
                                </a>
                            </td>
                            <td>
                                <span class="small text-dark"><?= date('d/m/Y H:i', strtotime((string)$ord['date_commande'])) ?></span>
                            </td>
                            <td><?= $deliveryLabel ?></td>
                            <td class="text-center">
                                <span class="badge rounded-pill bg-light text-dark border">
                                    <?= (int)$ord['items_count'] ?>
                                </span>
                            </td>
                            <td>
                                <span class="price-highlight d-block">
                                    <?= Money::format((string)$ord['total']) ?>
                                </span>
                            </td>
                            <td class="text-center"><?= $statusBadge ?></td>
                            <td class="text-end pe-4">
                                <a href="<?= e($detailUrl) ?>" class="btn btn-sm btn-zouza-outline">
                                    <?= e(__('orders.view_detail')) ?> &rarr;
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
