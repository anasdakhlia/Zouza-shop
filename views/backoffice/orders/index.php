<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Gestion des Commandes</h1>
        <p class="text-muted small mb-0">Suivez, traitez et mettez à jour les commandes passées par vos clients.</p>
    </div>
</div>

<!-- Filtres par statut -->
<div class="card admin-card p-3 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <!-- Onglets / Badges de filtre par statut -->
        <div class="d-flex flex-wrap gap-2">
            <?php
                $allUrl = BASE_URL . '/admin/orders' . (!empty($search) ? '?search=' . urlencode($search) : '');
            ?>
            <a href="<?= $allUrl ?>"
               class="order-filter-pill <?= empty($currentStatus) ? 'active' : '' ?>">
                Toutes <span class="badge <?= empty($currentStatus) ? 'bg-light text-dark' : 'bg-secondary-subtle text-secondary' ?>"><?= (int)($statusCounts['all'] ?? 0) ?></span>
            </a>

            <?php foreach ($allowedStatuses as $st): ?>
                <?php
                    $isActive = ($currentStatus === $st);
                    $url = BASE_URL . '/admin/orders?status=' . urlencode($st) . (!empty($search) ? '&search=' . urlencode($search) : '');
                    $count = (int)($statusCounts[$st] ?? 0);
                    $label = $statusLabels[$st] ?? $st;
                ?>
                <a href="<?= $url ?>" class="order-filter-pill <?= $isActive ? 'active' : '' ?>">
                    <?= e($label) ?> <span class="badge <?= $isActive ? 'bg-light text-dark' : 'bg-secondary-subtle text-secondary' ?>"><?= $count ?></span>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Formulaire de recherche textuelle -->
        <form method="GET" action="<?= BASE_URL ?>/admin/orders" class="d-flex gap-2 flex-grow-1 flex-lg-grow-0 w-100 w-lg-auto">
            <?php if (!empty($currentStatus)): ?>
                <input type="hidden" name="status" value="<?= e($currentStatus) ?>">
            <?php endif; ?>
            <div class="input-group input-group-sm flex-grow-1" style="min-width: 220px;">
                <input type="text"
                       name="search"
                       class="form-control"
                       placeholder="Réf, nom, email, tél..."
                       value="<?= e($search) ?>">
                <button class="btn btn-outline-secondary" type="submit">&#128269; Filtrer</button>
            </div>
            <?php if (!empty($search) || !empty($currentStatus)): ?>
                <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center" title="Réinitialiser les filtres">
                    &times;
                </a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Tableau des commandes -->
<div class="card admin-card overflow-hidden">
    <?php if (empty($orders)): ?>
        <div class="text-center py-5">
            <div class="display-4 text-muted mb-3">&#128220;</div>
            <h5 class="text-dark">Aucune commande trouvée</h5>
            <p class="text-muted small mb-3">
                <?php if (!empty($search) || !empty($currentStatus)): ?>
                    Aucune commande ne correspond aux filtres appliqués.
                <?php else: ?>
                    Aucune commande n'a encore été enregistrée dans la boutique.
                <?php endif; ?>
            </p>
            <?php if (!empty($search) || !empty($currentStatus)): ?>
                <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-sm btn-outline-dark">
                    Effacer les filtres
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-admin table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Référence</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Mode</th>
                        <th class="text-center">Articles</th>
                        <th>Total</th>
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

                            $deliveryBadge = ($ord['type_livraison'] === 'a_emporter')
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
                                    <a href="<?= BASE_URL ?>/admin/orders/detail?id=<?= (int)$ord['order_id'] ?>" class="fw-bold text-dark text-decoration-none">
                                        <?= e($ord['reference']) ?>
                                    </a>
                                    <?php if ($totalBoxesCount > 0 && $productsCount > 0): ?>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;" title="Commande mixte : produits classiques et coffrets">
                                            &#127852; Mixte
                                        </span>
                                    <?php elseif ($predefinedBoxesCount > 0 && $customBoxesCount === 0): ?>
                                        <span class="badge badge-gold rounded-pill" style="font-size: 0.68rem;" title="Contient des coffrets prédéfinis">
                                            &#127873; Prédéfini
                                        </span>
                                    <?php elseif ($totalBoxesCount > 0): ?>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;" title="Contient des coffrets sur-mesure">
                                            &#127852; Coffret
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark small">
                                    <?= e($ord['prenom_client'] . ' ' . $ord['nom_client']) ?>
                                </div>
                                <div class="text-muted small">
                                    <?= e($ord['telephone']) ?> &bull; <?= e($ord['email']) ?>
                                </div>
                            </td>
                            <td>
                                <span class="small text-muted">
                                    <?= date('d/m/Y à H:i', strtotime($ord['date_commande'])) ?>
                                </span>
                            </td>
                            <td>
                                <?= $deliveryBadge ?>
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
                                <span class="price-highlight fs-6 d-block">
                                    <?= Money::format($ord['total']) ?>
                                </span>
                                <?php if (isset($ord['sous_total'])): ?>
                                    <small class="text-muted d-block" style="font-size: 0.70rem;">
                                        Sous-total : <?= Money::format($ord['sous_total']) ?> | Service : <?= Money::format($ord['frais_service'] ?? '0.000') ?> | Livraison : <?= Money::format($ord['frais_livraison'] ?? '0.000') ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?= $statusBadge ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="<?= BASE_URL ?>/admin/orders/detail?id=<?= (int)$ord['order_id'] ?>" class="btn btn-sm btn-outline-dark">
                                    Consulter &rarr;
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center small text-muted">
            <span>Affichage de <strong><?= count($orders) ?></strong> commande(s)</span>
            <span>Tri chronologique décroissant</span>
        </div>
    <?php endif; ?>
</div>
