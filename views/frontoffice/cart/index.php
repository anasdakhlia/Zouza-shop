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
        <form method="POST"
              action="<?= BASE_URL ?>/cart/clear"
              data-confirm-title="Vider le panier"
              data-confirm-message="Êtes-vous sûr de vouloir vider tout votre panier ?"
              data-confirm-label="Vider">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                <span aria-hidden="true">&#128465;</span> Vider le panier
            </button>
        </form>
    <?php endif; ?>
</div>

<?php if (empty($items)): ?>
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center my-4 bg-white card-zouza">
        <div class="py-4">
            <div class="display-3 mb-3 text-muted" aria-hidden="true">&#128722;</div>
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
                                    <!-- Ligne Coffret Prédéfini Signature -->
                                    <tr class="align-middle">
                                        <td class="ps-4" data-label="Article">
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
                                                            <?= (int)$item['box_capacite'] ?> pièces
                                                        </span>
                                                        <span class="badge badge-gold small px-2 py-1 rounded-pill">
                                                            Signature (Format : <?= e($item['box_nom']) ?>)
                                                        </span>
                                                    </div>
                                                    <!-- Détail des pièces composant ce coffret prédéfini -->
                                                    <div class="mt-2 p-2 bg-light rounded-3 small">
                                                        <div class="text-muted fw-semibold mb-1" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px;">Composition incluse :</div>
                                                        <div class="d-flex flex-wrap gap-1">
                                                            <?php foreach ($item['items'] as $piece): ?>
                                                                <span class="badge bg-white text-dark border px-2 py-1 text-wrap text-start">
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
                                        <td class="text-center fw-medium text-dark" data-label="Prix unitaire">
                                            <?= Money::format($item['unit_price']) ?>
                                        </td>

                                        <!-- Formulaire de modification de quantité -->
                                        <td class="text-center" data-label="Quantité">
                                            <form method="POST" action="<?= BASE_URL ?>/cart/update" class="d-inline-flex align-items-center justify-content-center gap-1 cart-qty-form">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="box_key" value="<?= e($item['item_key']) ?>">
                                                <input type="number"
                                                       name="quantity"
                                                       value="<?= (int)$item['quantity'] ?>"
                                                       min="1"
                                                       max="99"
                                                       class="form-control form-control-sm text-center"
                                                       style="width: 68px;"
                                                       aria-label="Quantité de <?= e($item['nom']) ?>"
                                                       required>
                                                <button type="submit" class="btn btn-sm btn-outline-secondary btn-touch-sm" title="Mettre à jour la quantité" aria-label="Mettre à jour la quantité de <?= e($item['nom']) ?>">
                                                    &#10003;
                                                </button>
                                            </form>
                                        </td>

                                        <!-- Sous-total -->
                                        <td class="text-end price-tag" data-label="Sous-total">
                                            <?= Money::format($item['subtotal_decimal'] ?? $item['subtotal']) ?>
                                        </td>

                                        <!-- Bouton de suppression -->
                                        <td class="text-center pe-4" data-label="Action">
                                            <form method="POST"
                                                  action="<?= BASE_URL ?>/cart/remove"
                                                  data-confirm-title="Retirer du panier"
                                                  data-confirm-message="Retirer ce coffret prédéfini du panier ?"
                                                  data-confirm-label="Retirer"
                                                  style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="box_key" value="<?= e($item['item_key']) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger btn-touch-sm" title="Supprimer ce coffret" aria-label="Supprimer <?= e($item['nom']) ?>">
                                                    &times;
                                                </button>
                                            </form>
                                        </td>
                                    </tr>

                                <?php elseif (($item['type'] ?? 'product') === 'custom_box'): ?>
                                    <!-- Ligne Coffret Personnalisé -->
                                    <?php
                                        $cbThumbUrl = $cartThumbSafe($item['box']['image'] ?? null, 'boxes')
                                            ?? $cartThumbSafe($item['box']['image_2'] ?? null, 'boxes');
                                    ?>
                                    <tr class="align-middle">
                                        <td class="ps-4" data-label="Article">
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
                                                            <?= (int)$item['box_capacite'] ?> pièces (Sur-mesure)
                                                        </span>
                                                    </div>
                                                    <!-- Détail des pièces composant ce coffret -->
                                                    <div class="mt-2 p-2 bg-light rounded-3 small">
                                                        <div class="text-muted fw-semibold mb-1" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px;">Composition du coffret :</div>
                                                        <div class="d-flex flex-wrap gap-1 mb-2">
                                                            <?php foreach (($item['pieces'] ?? $item['flavors'] ?? []) as $f): ?>
                                                                <span class="badge bg-white text-dark border px-2 py-1 text-wrap text-start">
                                                                    <strong><?= (int)$f['quantite'] ?>&times;</strong> <?= e($f['nom']) ?>
                                                                    <span class="text-success small ms-1">(<?= Money::format($f['prix_unitaire']) ?>/pce)</span>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                        <a href="<?= BASE_URL ?>/boxes/configure?id=<?= (int)$item['box_id'] ?>&edit=<?= urlencode($item['box_key']) ?>" class="btn btn-sm btn-zouza-outline rounded-pill px-3 py-1" style="font-size: 0.78rem;" title="Modifier les pièces de ce coffret">
                                                            <span aria-hidden="true">&#9998;</span> Modifier la composition
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Prix unitaire du coffret composé -->
                                        <td class="text-center fw-medium text-dark" data-label="Prix unitaire">
                                            <?= Money::format($item['unit_price']) ?>
                                        </td>

                                        <!-- Formulaire de modification de quantité du coffret -->
                                        <td class="text-center" data-label="Quantité">
                                            <form method="POST" action="<?= BASE_URL ?>/cart/update" class="d-inline-flex align-items-center justify-content-center gap-1 cart-qty-form">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="box_key" value="<?= e($item['box_key']) ?>">
                                                <input type="number"
                                                       name="quantity"
                                                       value="<?= (int)$item['quantity'] ?>"
                                                       min="1"
                                                       max="99"
                                                       class="form-control form-control-sm text-center"
                                                       style="width: 68px;"
                                                       aria-label="Quantité de <?= e($item['box_nom']) ?>"
                                                       required>
                                                <button type="submit" class="btn btn-sm btn-outline-secondary btn-touch-sm" title="Mettre à jour la quantité" aria-label="Mettre à jour la quantité de <?= e($item['box_nom']) ?>">
                                                    &#10003;
                                                </button>
                                            </form>
                                        </td>

                                        <!-- Sous-total -->
                                        <td class="text-end price-tag" data-label="Sous-total">
                                            <?= Money::format($item['subtotal_decimal'] ?? $item['subtotal']) ?>
                                        </td>

                                        <!-- Bouton de suppression -->
                                        <td class="text-center pe-4" data-label="Action">
                                            <form method="POST"
                                                  action="<?= BASE_URL ?>/cart/remove"
                                                  data-confirm-title="Retirer du panier"
                                                  data-confirm-message="Retirer ce coffret personnalisé du panier ?"
                                                  data-confirm-label="Retirer"
                                                  style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="box_key" value="<?= e($item['box_key']) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger btn-touch-sm" title="Supprimer ce coffret" aria-label="Supprimer <?= e($item['box_nom']) ?>">
                                                    &times;
                                                </button>
                                            </form>
                                        </td>
                                    </tr>

                                <?php else: ?>
                                    <!-- Ligne Produit Classique du Catalogue -->
                                    <?php
                                        $prod = $item['product'];
                                        $prodThumbUrl = $cartThumbSafe($prod['image'] ?? null, 'products')
                                            ?? $cartThumbSafe($prod['image_2'] ?? null, 'products');
                                    ?>
                                    <tr>
                                        <!-- Photo + Nom -->
                                        <td class="ps-4" data-label="Article">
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
                                        <td class="text-center fw-medium" data-label="Prix unitaire">
                                            <?= Money::format((string)$prod['prix']) ?>
                                        </td>

                                        <!-- Formulaire de modification de quantité -->
                                        <td class="text-center" data-label="Quantité">
                                            <form method="POST" action="<?= BASE_URL ?>/cart/update" class="d-inline-flex align-items-center justify-content-center gap-1 cart-qty-form">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                                                <input type="number"
                                                       name="quantity"
                                                       value="<?= (int)$item['quantity'] ?>"
                                                       min="1"
                                                       max="99"
                                                       class="form-control form-control-sm text-center"
                                                       style="width: 68px;"
                                                       aria-label="Quantité de <?= e($prod['nom']) ?>"
                                                       required>
                                                <button type="submit" class="btn btn-sm btn-outline-secondary btn-touch-sm" title="Mettre à jour la quantité" aria-label="Mettre à jour la quantité de <?= e($prod['nom']) ?>">
                                                    &#10003;
                                                </button>
                                            </form>
                                        </td>

                                        <!-- Sous-total -->
                                        <td class="text-end fw-bold price-tag" data-label="Sous-total">
                                            <?= Money::format((string)($item['subtotal_decimal'] ?? $item['subtotal'])) ?>
                                        </td>

                                        <!-- Bouton de suppression -->
                                        <td class="text-center pe-4" data-label="Action">
                                            <form method="POST"
                                                  action="<?= BASE_URL ?>/cart/remove"
                                                  data-confirm-title="Retirer du panier"
                                                  data-confirm-message="Retirer ce produit du panier ?"
                                                  data-confirm-label="Retirer"
                                                  style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <input type="hidden" name="product_id" value="<?= (int)$prod['product_id'] ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger btn-touch-sm" title="Supprimer cet article" aria-label="Supprimer <?= e($prod['nom']) ?>">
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
                    <a href="<?= BASE_URL ?>/products" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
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
            $subtotalDisplay = $calcSummary['subtotal_decimal'];
        ?>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white card-zouza">
                <h4 class="h5 fw-bold text-dark mb-3">Récapitulatif</h4>

                <div class="d-flex justify-content-between align-items-center py-3 border-top border-bottom mb-3">
                    <span class="fs-6 fw-bold text-dark">Total commande :</span>
                    <span class="fs-4 fw-bold text-zouza">
                        <?= Money::format($subtotalDisplay) ?>
                    </span>
                </div>

                <p class="small text-muted mb-4">
                    Les frais service et les frais de livraison éventuels seront calculés et affichés à l'étape de validation (retrait en atelier gratuit).
                </p>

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
