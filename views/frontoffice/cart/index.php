<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/" class="text-decoration-none text-zouza">Accueil</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/products" class="text-decoration-none text-zouza">Nos Zouzzas</a></li>
        <li class="breadcrumb-item active" aria-current="page">Mon Panier</li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Mon Panier Gourmand</h1>
        <p class="text-muted small mb-0">Vérifiez vos délices sélectionnés avant de passer commande</p>
    </div>
    <?php if (!empty($items)): ?>
        <form method="POST" action="<?= BASE_URL ?>/cart/clear" onsubmit="return confirm('Êtes-vous sûr de vouloir vider tout votre panier ?');">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <button type="submit" class="btn btn-sm btn-outline-danger">
                &#128465; Vider le panier
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($items)): ?>
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center my-4 bg-white card-zouza">
        <div class="py-4">
            <div class="display-3 mb-3 text-muted">&#128722;</div>
            <h2 class="h4 text-dark mb-2">Votre panier est actuellement vide</h2>
            <p class="text-muted mb-4">Découvrez nos coffrets prédéfinis prêts à offrir, composez votre boîte sur-mesure ou parcourez nos délices artisanaux.</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="<?= BASE_URL ?>/products" class="btn btn-zouza px-4 py-2 fs-6">
                    Découvrir nos créations &rarr;
                </a>
                <a href="<?= BASE_URL ?>/predefined-boxes" class="btn btn-zouza-caramel px-4 py-2 fs-6">
                    Coffrets Prédéfinis
                </a>
                <a href="<?= BASE_URL ?>/boxes" class="btn btn-zouza-outline px-4 py-2 fs-6">
                    Composer un coffret
                </a>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <!-- Tableau des articles -->
        <div class="col-lg-8">
            <div class="card card-zouza overflow-hidden bg-white">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4" style="min-width: 220px;">Délice</th>
                                <th class="text-center" style="width: 130px;">Prix unit.</th>
                                <th class="text-center" style="width: 170px;">Quantité</th>
                                <th class="text-end" style="width: 130px;">Sous-total</th>
                                <th class="text-center pe-4" style="width: 80px;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <?php if (($item['type'] ?? 'product') === 'predefined_box'): ?>
                                    <!-- Ligne Coffret Prédéfini Signature -->
                                    <tr class="align-middle">
                                        <td class="ps-4">
                                            <div class="d-flex align-items-start gap-3">
                                                <?php if (!empty($item['image'])): ?>
                                                    <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($item['image']) ?>"
                                                         alt="<?= e($item['nom']) ?>"
                                                         class="rounded-3 border"
                                                         style="width: 58px; height: 58px; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center text-muted"
                                                         style="width: 58px; height: 58px; font-size: 1.6rem;">
                                                        &#127873;
                                                    </div>
                                                <?php endif; ?>
                                                <div class="flex-grow-1">
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        <span class="fw-bold text-dark fs-6"><?= e($item['nom']) ?></span>
                                                        <span class="badge badge-zouza small px-2 py-1 rounded-pill">
                                                            <?= (int)$item['box_capacite'] ?> pièces
                                                        </span>
                                                        <span class="badge bg-secondary-subtle text-secondary border small px-2 py-1 rounded-pill">
                                                            Signature (Format : <?= e($item['box_nom']) ?>)
                                                        </span>
                                                    </div>
                                                    <!-- Détail des pièces composant ce coffret prédéfini -->
                                                    <div class="mt-2 p-2 bg-light rounded-3 small">
                                                        <div class="text-muted fw-semibold mb-1" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px;">Composition incluse :</div>
                                                        <div class="d-flex flex-wrap gap-1">
                                                            <?php foreach ($item['items'] as $piece): ?>
                                                                <span class="badge bg-white text-dark border px-2 py-1">
                                                                    <strong><?= (int)$piece['quantite'] ?>&times;</strong> <?= e($piece['nom']) ?>
                                                                    <span class="text-success small ms-1">(<?= Money::format($piece['prix_unitaire']) ?>/pce)</span>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Prix unitaire du coffret -->
                                        <td class="text-center fw-medium text-dark">
                                            <?= Money::format($item['unit_price']) ?>
                                        </td>

                                        <!-- Formulaire de modification de quantité -->
                                        <td class="text-center">
                                            <form method="POST" action="<?= BASE_URL ?>/cart/update" class="d-inline-flex align-items-center justify-content-center gap-1">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="box_key" value="<?= e($item['item_key']) ?>">
                                                <input type="number"
                                                       name="quantity"
                                                       value="<?= (int)$item['quantity'] ?>"
                                                       min="1"
                                                       max="99"
                                                       class="form-control form-control-sm text-center"
                                                       style="width: 65px;"
                                                       required>
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Mettre à jour la quantité">
                                                    &#10003;
                                                </button>
                                            </form>
                                        </td>

                                        <!-- Sous-total -->
                                        <td class="text-end fw-bold" style="color: #b86b35;">
                                            <?= Money::format($item['subtotal_decimal'] ?? $item['subtotal']) ?>
                                        </td>

                                        <!-- Bouton de suppression -->
                                        <td class="text-center pe-4">
                                            <form method="POST" action="<?= BASE_URL ?>/cart/remove" onsubmit="return confirm('Retirer ce coffret prédéfini du panier ?');" style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="box_key" value="<?= e($item['item_key']) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer ce coffret">
                                                    &times;
                                                </button>
                                            </form>
                                        </td>
                                    </tr>

                                <?php elseif (($item['type'] ?? 'product') === 'custom_box'): ?>
                                    <!-- Ligne Coffret Personnalisé -->
                                    <tr class="align-middle">
                                        <td class="ps-4">
                                            <div class="d-flex align-items-start gap-3">
                                                <?php $customBoxImg = !empty($item['box']['image']) ? $item['box']['image'] : ($item['box']['image_2'] ?? null); ?>
                                                <?php if (!empty($customBoxImg)): ?>
                                                    <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($customBoxImg) ?>"
                                                         alt="<?= e($item['box_nom']) ?>"
                                                         class="rounded-3 border"
                                                         style="width: 58px; height: 58px; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center text-muted"
                                                         style="width: 58px; height: 58px; font-size: 1.6rem;">
                                                        &#127852;
                                                    </div>
                                                <?php endif; ?>
                                                <div class="flex-grow-1">
                                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                                        <span class="fw-bold text-dark fs-6"><?= e($item['box_nom']) ?></span>
                                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle small px-2 py-1 rounded-pill">
                                                            <?= (int)$item['box_capacite'] ?> pièces (Sur-mesure)
                                                        </span>
                                                    </div>
                                                    <!-- Détail des pièces composant ce coffret -->
                                                    <div class="mt-2 p-2 bg-light rounded-3 small">
                                                        <div class="text-muted fw-semibold mb-1" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px;">Composition du coffret :</div>
                                                        <div class="d-flex flex-wrap gap-1 mb-2">
                                                            <?php foreach (($item['pieces'] ?? $item['flavors'] ?? []) as $f): ?>
                                                                <span class="badge bg-white text-dark border px-2 py-1">
                                                                    <strong><?= (int)$f['quantite'] ?>&times;</strong> <?= e($f['nom']) ?>
                                                                    <span class="text-success small ms-1">(<?= Money::format($f['prix_unitaire']) ?>/pce)</span>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                        <a href="<?= BASE_URL ?>/boxes/configure?id=<?= (int)$item['box_id'] ?>&edit=<?= urlencode($item['box_key']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-1" style="font-size: 0.75rem;" title="Modifier les pièces de ce coffret">
                                                            &#9998; Modifier la composition
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Prix unitaire du coffret composé -->
                                        <td class="text-center fw-medium text-dark">
                                            <?= Money::format($item['unit_price']) ?>
                                        </td>

                                        <!-- Formulaire de modification de quantité du coffret -->
                                        <td class="text-center">
                                            <form method="POST" action="<?= BASE_URL ?>/cart/update" class="d-inline-flex align-items-center justify-content-center gap-1">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="box_key" value="<?= e($item['box_key']) ?>">
                                                <input type="number"
                                                       name="quantity"
                                                       value="<?= (int)$item['quantity'] ?>"
                                                       min="1"
                                                       max="99"
                                                       class="form-control form-control-sm text-center"
                                                       style="width: 65px;"
                                                       required>
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Mettre à jour la quantité">
                                                    &#10003;
                                                </button>
                                            </form>
                                        </td>

                                        <!-- Sous-total -->
                                        <td class="text-end fw-bold" style="color: #b86b35;">
                                            <?= Money::format($item['subtotal_decimal'] ?? $item['subtotal']) ?>
                                        </td>

                                        <!-- Bouton de suppression -->
                                        <td class="text-center pe-4">
                                            <form method="POST" action="<?= BASE_URL ?>/cart/remove" onsubmit="return confirm('Retirer ce coffret personnalisé du panier ?');" style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="box_key" value="<?= e($item['box_key']) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer ce coffret">
                                                    &times;
                                                </button>
                                            </form>
                                        </td>
                                    </tr>

                                <?php else: ?>
                                    <!-- Ligne Produit Classique du Catalogue -->
                                    <?php $prod = $item['product']; ?>
                                    <tr>
                                        <!-- Photo + Nom -->
                                        <td class="ps-4">
                                            <div class="d-flex align-items-center gap-3">
                                                <?php if (!empty($prod['image'])): ?>
                                                    <img src="<?= BASE_URL ?>/uploads/products/<?= e($prod['image']) ?>"
                                                         alt="<?= e($prod['nom']) ?>"
                                                         class="rounded-3 border"
                                                         style="width: 54px; height: 54px; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center text-muted"
                                                         style="width: 54px; height: 54px; font-size: 1.5rem;">
                                                        &#129367;
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <a href="<?= BASE_URL ?>/products/detail?id=<?= (int)$prod['product_id'] ?>" class="fw-semibold text-dark text-decoration-none d-block">
                                                        <?= e($prod['nom']) ?>
                                                    </a>
                                                    <span class="badge bg-light text-muted border small">
                                                        <?= e($prod['category_name']) ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Prix unitaire -->
                                        <td class="text-center fw-medium">
                                            <?= formatPrice($prod['prix']) ?>
                                        </td>

                                        <!-- Formulaire de modification de quantité -->
                                        <td class="text-center">
                                            <form method="POST" action="<?= BASE_URL ?>/cart/update" class="d-inline-flex align-items-center justify-content-center gap-1">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                                                <input type="number"
                                                       name="quantity"
                                                       value="<?= (int)$item['quantity'] ?>"
                                                       min="1"
                                                       max="99"
                                                       class="form-control form-control-sm text-center"
                                                       style="width: 65px;"
                                                       required>
                                                <button type="submit" class="btn btn-sm btn-outline-secondary" title="Mettre à jour la quantité">
                                                    &#10003;
                                                </button>
                                            </form>
                                        </td>

                                        <!-- Sous-total -->
                                        <td class="text-end fw-bold price-tag">
                                            <?= formatPrice($item['subtotal']) ?>
                                        </td>

                                        <!-- Bouton de suppression -->
                                        <td class="text-center pe-4">
                                            <form method="POST" action="<?= BASE_URL ?>/cart/remove" onsubmit="return confirm('Retirer ce produit du panier ?');" style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer cet article">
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

                <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center">
                    <a href="<?= BASE_URL ?>/products" class="btn btn-sm btn-outline-secondary">
                        &larr; Continuer mes achats
                    </a>
                    <span class="text-muted small">
                        <?= count($items) ?> variété(s) de douceurs sélectionnée(s)
                    </span>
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
            $subtotalDisplay    = $calcSummary['subtotal_decimal'];
            $serviceFeeDisplay  = $calcSummary['service_fee_decimal'];
            $deliveryFeeDisplay = $calcSummary['delivery_fee_decimal'];
            $totalDisplay       = $calcSummary['total_decimal'];
        ?>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white card-zouza">
                <h4 class="h5 fw-bold text-dark mb-3">Récapitulatif</h4>

                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <span class="text-muted">Sous-total articles :</span>
                    <span class="fw-semibold"><?= Money::format($subtotalDisplay) ?></span>
                </div>

                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <span class="text-muted">Frais d'utilisation du site :</span>
                    <span class="fw-semibold"><?= Money::format($serviceFeeDisplay) ?></span>
                </div>

                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <span class="text-muted">Frais de livraison :</span>
                    <span class="fw-semibold"><?= Money::format($deliveryFeeDisplay) ?></span>
                </div>

                <div class="d-flex justify-content-between align-items-center pt-3 mb-4">
                    <span class="fs-5 fw-bold text-dark">Total à payer :</span>
                    <span class="fs-4 fw-bold text-zouza">
                        <?= Money::format($totalDisplay) ?>
                    </span>
                </div>

                <a href="<?= BASE_URL ?>/checkout" class="btn btn-zouza w-100 py-3 fw-bold mb-2 shadow-sm rounded-3">
                    Passer la commande &rarr;
                </a>

                <a href="<?= BASE_URL ?>/products" class="btn btn-outline-secondary w-100 py-2">
                    Ajouter d'autres pâtisseries
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>
