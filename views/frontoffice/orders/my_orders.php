<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/" class="text-decoration-none text-zouza">Accueil</a></li>
        <li class="breadcrumb-item active" aria-current="page">Mes Commandes</li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Mon Historique de Commandes</h1>
        <p class="text-muted small mb-0">Retrouvez toutes vos commandes de Zouzas et suivez leur statut.</p>
    </div>
    <a href="<?= BASE_URL ?>/products" class="btn btn-sm btn-outline-secondary">
        Nouvelle commande &rarr;
    </a>
</div>

<?php if (empty($orders)): ?>
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center my-4 bg-white card-zouza">
        <div class="py-4">
            <div class="display-3 mb-3 text-muted">&#128220;</div>
            <h2 class="h4 text-dark mb-2">Aucune commande enregistrée</h2>
            <p class="text-muted mb-4">Vous n'avez pas encore passé de commande avec votre compte client.</p>
            <a href="<?= BASE_URL ?>/products" class="btn btn-zouza px-4 py-2">
                Découvrir nos Zouzas artisanales &rarr;
            </a>
        </div>
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white card-zouza">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Référence</th>
                        <th>Date de commande</th>
                        <th>Mode</th>
                        <th class="text-center">Articles</th>
                        <th>Montant total</th>
                        <th class="text-center">Statut</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $ord): ?>
                        <?php
                            $st = $ord['statut'];
                            $stLabel = match($st) {
                                'pending'   => 'En attente',
                                'confirmed' => 'Confirmée',
                                'preparing' => 'En préparation',
                                'ready'     => 'Prête',
                                'delivered' => 'Livrée',
                                'cancelled' => 'Annulée',
                                default     => ucfirst($st),
                            };
                            $statusBadge = '<span class="status-badge status-' . e($st) . '">' . e($stLabel) . '</span>';

                            $deliveryLabel = ($ord['type_livraison'] === 'a_emporter')
                                ? '<span class="badge bg-light text-dark border">&#127978; Retrait</span>'
                                : '<span class="badge bg-light text-dark border">&#128666; Livraison</span>';
                        ?>
                        <?php
                            $customBoxesCount = (int)($ord['custom_boxes_count'] ?? 0);
                            $predefinedBoxesCount = (int)($ord['predefined_boxes_count'] ?? 0);
                            $totalBoxesCount = $customBoxesCount + $predefinedBoxesCount;
                            $productsCount = (int)($ord['products_count'] ?? 0);
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-2">
                                    <strong class="text-dark"><?= e($ord['reference']) ?></strong>
                                    <?php if ($totalBoxesCount > 0 && $productsCount > 0): ?>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">
                                            &#127852; Mixte
                                        </span>
                                    <?php elseif ($predefinedBoxesCount > 0 && $customBoxesCount === 0): ?>
                                        <span class="badge badge-gold rounded-pill" style="font-size: 0.68rem;">
                                            &#127873; Coffret Prédéfini
                                        </span>
                                    <?php elseif ($totalBoxesCount > 0): ?>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">
                                            &#127852; Coffret
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?= date('d/m/Y à H:i', strtotime($ord['date_commande'])) ?>
                            </td>
                            <td>
                                <?= $deliveryLabel ?>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill bg-light text-dark border">
                                    <?= (int)$ord['items_count'] ?> ligne(s)
                                </span>
                                <?php if ($totalBoxesCount > 0): ?>
                                    <small class="d-block text-muted" style="font-size: 0.70rem;">
                                        dont <?= $totalBoxesCount ?> coffret(s)
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="price-highlight d-block">
                                    <?= Money::format($ord['total']) ?>
                                </span>
                                <?php if (isset($ord['sous_total'])): ?>
                                    <small class="text-muted d-block" style="font-size: 0.72rem;">
                                        Articles : <?= Money::format($ord['sous_total']) ?> &bull; Service : <?= Money::format($ord['frais_service'] ?? '0.000') ?> &bull; Livraison : <?= Money::format($ord['frais_livraison'] ?? '0.000') ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?= $statusBadge ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="<?= BASE_URL ?>/orders/detail?id=<?= (int)$ord['order_id'] ?>" class="btn btn-sm btn-outline-dark">
                                    Détails &rarr;
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
