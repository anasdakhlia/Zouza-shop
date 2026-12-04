<div class="container-fluid px-0">
    <!-- En-tête de bienvenue et actions rapides -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold text-dark mb-1">Tableau de Bord</h1>
            <p class="text-muted mb-0 small">
                Bienvenue, <strong><?= e($currentUser['prenom'] . ' ' . $currentUser['nom']) ?></strong> &bull; Console de gestion en temps réel de <strong><?= APP_NAME ?></strong>
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill small">
                &#9679; Boutique active
            </span>
            <a href="<?= BASE_URL ?>/admin/products/create" class="btn btn-sm btn-zouza shadow-sm">
                + Nouveau Produit
            </a>
            <a href="<?= BASE_URL ?>/admin/boxes" class="btn btn-sm btn-outline-secondary shadow-sm">
                &#127852; Coffrets
            </a>
            <a href="<?= BASE_URL ?>/admin/predefined-boxes" class="btn btn-sm btn-outline-secondary shadow-sm">
                &#127873; Prédéfinis
            </a>
            <a href="<?= BASE_URL ?>/admin/flavors" class="btn btn-sm btn-outline-secondary shadow-sm">
                &#127851; Saveurs
            </a>
            <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-sm btn-outline-secondary shadow-sm">
                &#128220; Commandes
            </a>
            <a href="<?= BASE_URL ?>/admin/settings/whatsapp" class="btn btn-sm btn-outline-success shadow-sm">
                &#128172; WhatsApp
            </a>
        </div>
    </div>

    <!-- Indicateurs clés de performance (KPI Cards Modernes SaaS) -->
    <div class="row g-3 mb-4">
        <!-- Chiffre d'Affaires -->
        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-title">Chiffre d'Affaires</div>
                    <div class="kpi-value price-highlight"><?= Money::format((string)$totalRevenue) ?></div>
                    <small class="text-muted text-xs">Hors commandes annulées</small>
                </div>
                <div class="kpi-icon-bubble bubble-green" aria-hidden="true">
                    &#128176;
                </div>
            </div>
        </div>

        <!-- Total Commandes -->
        <div class="col-sm-6 col-xl-3">
            <div class="kpi-card">
                <div>
                    <div class="kpi-title">Commandes</div>
                    <div class="kpi-value text-primary"><?= (int)$totalOrders ?></div>
                    <small class="text-muted text-xs">
                        <?= (int)($statusCounts['pending'] ?? 0) ?> à valider &bull; <?= (int)($statusCounts['preparing'] ?? 0) ?> en cuisine
                    </small>
                </div>
                <div class="kpi-icon-bubble bubble-blue" aria-hidden="true">
                    &#128220;
                </div>
            </div>
        </div>

        <!-- Total Clients -->
        <div class="col-sm-6 col-xl-2">
            <div class="kpi-card">
                <div>
                    <div class="kpi-title">Clients</div>
                    <div class="kpi-value"><?= (int)$totalCustomers ?></div>
                    <small class="text-muted text-xs">Comptes enregistrés</small>
                </div>
                <div class="kpi-icon-bubble bubble-purple" aria-hidden="true">
                    &#128101;
                </div>
            </div>
        </div>

        <!-- Total Produits -->
        <div class="col-sm-6 col-xl-2">
            <div class="kpi-card">
                <div>
                    <div class="kpi-title">Produits</div>
                    <div class="kpi-value"><?= (int)$totalProducts ?></div>
                    <small class="text-muted text-xs"><?= (int)$totalAvailableProducts ?> disponibles</small>
                </div>
                <div class="kpi-icon-bubble bubble-amber" aria-hidden="true">
                    &#129367;
                </div>
            </div>
        </div>

        <!-- Total Catégories -->
        <div class="col-sm-6 col-xl-2">
            <div class="kpi-card">
                <div>
                    <div class="kpi-title">Catégories</div>
                    <div class="kpi-value"><?= (int)$totalCategories ?></div>
                    <small class="text-muted text-xs">Gammes actives</small>
                </div>
                <div class="kpi-icon-bubble bubble-slate" aria-hidden="true">
                    &#128193;
                </div>
            </div>
        </div>
    </div>

    <!-- État d'avancement des commandes (Pipeline de statuts) -->
    <div class="card admin-card p-4 mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h5 fw-bold text-dark mb-0">Répartition des Commandes par Statut</h2>
                <small class="text-muted">Cliquez sur un statut pour filtrer les commandes correspondantes</small>
            </div>
            <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-sm btn-outline-secondary">
                Voir toutes les commandes (<?= (int)($statusCounts['all'] ?? 0) ?>) &rarr;
            </a>
        </div>

        <div class="row g-2">
            <?php
            $statusBadgesConfig = [
                'pending'   => ['class' => 'status-pending', 'label' => 'En attente', 'desc' => 'À valider'],
                'confirmed' => ['class' => 'status-confirmed', 'label' => 'Confirmées', 'desc' => 'Validées'],
                'preparing' => ['class' => 'status-preparing', 'label' => 'En préparation', 'desc' => 'En cuisine'],
                'ready'     => ['class' => 'status-ready', 'label' => 'Prêtes', 'desc' => 'Prêtes à livrer'],
                'delivered' => ['class' => 'status-delivered', 'label' => 'Livrées', 'desc' => 'Clôturées'],
                'cancelled' => ['class' => 'status-cancelled', 'label' => 'Annulées', 'desc' => 'Rejetées'],
            ];
            ?>
            <?php foreach ($allowedStatuses as $st): ?>
                <?php
                $cfg = $statusBadgesConfig[$st] ?? ['class' => '', 'label' => ucfirst($st), 'desc' => ''];
                $count = (int)($statusCounts[$st] ?? 0);
                ?>
                <div class="col-6 col-md-4 col-lg-2">
                    <a href="<?= BASE_URL ?>/admin/orders?status=<?= urlencode($st) ?>" class="text-decoration-none">
                        <div class="p-3 rounded-3 text-center border bg-light h-100 transition-hover">
                            <span class="status-badge <?= $cfg['class'] ?> fs-5 px-3 py-1 mb-1 d-inline-block">
                                <?= $count ?>
                            </span>
                            <div class="fw-semibold text-dark small"><?= e($cfg['label']) ?></div>
                            <small class="text-muted text-xs"><?= e($cfg['desc']) ?></small>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Synthèse Opérationnelle : Dernières Commandes et Meilleures Ventes -->
    <div class="row g-4 mb-4">
        <!-- Dernières Commandes -->
        <div class="col-lg-7">
            <div class="card admin-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h2 class="h5 fw-bold text-dark mb-0"><span aria-hidden="true">&#128220;</span> Dernières Commandes Reçues</h2>
                        <small class="text-muted">Les 5 dernières commandes enregistrées en ligne</small>
                    </div>
                    <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-sm btn-outline-secondary">
                        Gérer &rarr;
                    </a>
                </div>

                <?php if (empty($recentOrders)): ?>
                    <div class="alert alert-light text-center py-4 text-muted my-auto">
                        <span class="fs-1 d-block mb-2">&#128230;</span>
                        Aucune commande enregistrée pour le moment.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-admin align-middle mb-0 small">
                            <thead>
                                <tr>
                                    <th>Référence</th>
                                    <th>Client</th>
                                    <th>Articles</th>
                                    <th>Total</th>
                                    <th>Statut</th>
                                    <th>Date</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $order): ?>
                                    <?php
                                    $st = $order['statut'];
                                    $stClass = 'status-' . $st;
                                    $stLabel = $statusLabels[$st] ?? ucfirst($st);
                                    $customBoxesCount = (int)($order['custom_boxes_count'] ?? 0);
                                    $predefinedBoxesCount = (int)($order['predefined_boxes_count'] ?? 0);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                                <a href="<?= BASE_URL ?>/admin/orders/detail?id=<?= (int)$order['order_id'] ?>" class="fw-bold text-decoration-none text-dark">
                                                    <?= e($order['reference']) ?>
                                                </a>
                                                <?php if ($predefinedBoxesCount > 0): ?>
                                                    <span class="badge badge-gold rounded-pill" style="font-size: 0.65rem;" title="Contient des coffrets prédéfinis">
                                                        &#127873;
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($customBoxesCount > 0): ?>
                                                    <span class="badge badge-caramel rounded-pill" style="font-size: 0.65rem;" title="Contient des coffrets personnalisés">
                                                        &#127852;
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= e($order['prenom_client'] . ' ' . $order['nom_client']) ?></div>
                                            <div class="text-muted text-xs"><?= e($order['telephone']) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <?= (int)$order['items_count'] ?> article(s)
                                            </span>
                                        </td>
                                        <td class="price-highlight text-nowrap">
                                            <?= Money::format((string)$order['total']) ?>
                                        </td>
                                        <td>
                                            <span class="status-badge <?= $stClass ?>">
                                                <?= e($stLabel) ?>
                                            </span>
                                        </td>
                                        <td class="text-muted text-xs">
                                            <?= date('d/m/Y H:i', strtotime($order['date_commande'])) ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= BASE_URL ?>/admin/orders/detail?id=<?= (int)$order['order_id'] ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Consulter la commande">
                                                Voir &rarr;
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Meilleures Ventes / Recettes Populaires -->
        <div class="col-lg-5">
            <div class="card admin-card p-4 h-100">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h2 class="h5 fw-bold text-dark mb-0"><span aria-hidden="true">&#129367;</span> Recettes les Plus Vendues</h2>
                        <small class="text-muted">Top 5 selon les quantités commandées</small>
                    </div>
                    <a href="<?= BASE_URL ?>/admin/products" class="btn btn-sm btn-outline-secondary">
                        Catalogue &rarr;
                    </a>
                </div>

                <?php if (empty($bestSellers)): ?>
                    <div class="alert alert-light text-center py-4 text-muted my-auto">
                        <span class="fs-1 d-block mb-2">&#127856;</span>
                        Aucune vente enregistrée pour le moment.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-admin align-middle mb-0 small">
                            <thead>
                                <tr>
                                    <th>Produit</th>
                                    <th class="text-center">Qté vendue</th>
                                    <th class="text-end">Chiffre d'Affaires</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($bestSellers as $idx => $item): ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="badge bg-light text-muted border rounded-circle" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">
                                                    #<?= $idx + 1 ?>
                                                </span>
                                                <div>
                                                    <a href="<?= BASE_URL ?>/admin/products/edit?id=<?= (int)$item['product_id'] ?>" class="fw-bold text-decoration-none text-dark d-block">
                                                        <?= e($item['nom']) ?>
                                                    </a>
                                                    <?php if (!empty($item['category_name'])): ?>
                                                        <span class="text-muted text-xs"><?= e($item['category_name']) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center fw-semibold">
                                            <?= (int)($item['total_sold'] ?? $item['total_quantity_sold'] ?? 0) ?>
                                        </td>
                                        <td class="text-end price-highlight text-nowrap">
                                            <?= Money::format((string)($item['total_revenue'] ?? $item['total_revenue_millimes'] ?? '0.000')) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
