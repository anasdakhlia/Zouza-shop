<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <div>
                <h1 class="h3 mb-0 text-dark">Modifier le Produit #<?= (int)$product['product_id'] ?></h1>
                <p class="text-muted small mb-0"><?= e($product['nom']) ?></p>
            </div>
            <a href="<?= BASE_URL ?>/admin/products" class="btn btn-sm btn-outline-secondary">
                &larr; Retour aux produits
            </a>
        </div>

        <div class="card admin-card p-4">
            <form method="POST" action="<?= BASE_URL ?>/admin/products/edit" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int)$product['product_id'] ?>">

                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label for="nom" class="form-label fw-semibold">
                            Nom du produit <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               class="form-control"
                               id="nom"
                               name="nom"
                               value="<?= e($product['nom']) ?>"
                               maxlength="150"
                               required
                               autofocus>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="category_id" class="form-label fw-semibold">
                            Catégorie <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['category_id'] ?>" <?= ((int)$cat['category_id'] === (int)$product['category_id']) ? 'selected' : '' ?>>
                                    <?= e($cat['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="slug_readonly" class="form-label fw-semibold text-muted">Slug actuel</label>
                    <input type="text" id="slug_readonly" class="form-control bg-light" value="<?= e($product['slug']) ?>" readonly>
                </div>

                <div class="mb-3">
                    <label for="prix" class="form-label fw-semibold">
                        Prix (en <?= defined('APP_CURRENCY_SYMBOL') ? APP_CURRENCY_SYMBOL : 'DT' ?>) <span class="text-danger">*</span>
                    </label>
                    <div class="input-group" style="max-width: 340px;">
                        <input type="number"
                               step="0.001"
                               min="0"
                               class="form-control"
                               id="prix"
                               name="prix"
                               value="<?= (float)$product['prix'] ?>"
                               required>
                        <span class="input-group-text"><?= defined('APP_CURRENCY_SYMBOL') ? APP_CURRENCY_SYMBOL : 'DT' ?></span>
                    </div>
                </div>

                <!-- Photos du produit (jusqu'à 2 photos) -->
                <?php $rootDir = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3); ?>
                <div class="mb-4">
                    <span class="form-label fw-semibold d-block">Photos du produit (jusqu'à 2 photos)</span>
                    <div class="row g-3">
                        <!-- Photo 1 -->
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded border h-100 d-flex flex-column">
                                <label for="image" class="form-label small fw-bold text-dark">Photo 1 (Principale)</label>
                                <?php if (!empty($product['image'])): ?>
                                    <?php $hasPImg1 = file_exists($rootDir . '/uploads/products/' . $product['image']); ?>
                                    <div class="mb-2 d-flex align-items-center gap-3 bg-white p-2 rounded border">
                                        <?php if ($hasPImg1): ?>
                                            <img src="<?= BASE_URL ?>/uploads/products/<?= e(rawurlencode($product['image'])) ?>" alt="<?= e($product['nom']) ?> - Photo 1" class="admin-thumb" style="width: 68px; height: 68px;" onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder\' style=\'width:68px;height:68px;\' aria-hidden=\'true\'>&#129367;</div>';">
                                        <?php else: ?>
                                            <div class="admin-thumb-placeholder" style="width: 68px; height: 68px;" aria-hidden="true">&#129367;</div>
                                        <?php endif; ?>
                                        <div class="small" style="min-width: 0;">
                                            <div class="text-muted text-truncate" style="max-width: 150px;" title="<?= e($product['image']) ?>"><?= e($product['image']) ?></div>
                                            <?php if (!$hasPImg1): ?>
                                                <span class="badge bg-warning-subtle text-dark border mt-1">Fichier absent du disque</span>
                                            <?php endif; ?>
                                            <div class="form-check mt-1">
                                                <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
                                                <label class="form-check-label text-danger small" for="remove_image">Supprimer cette photo</label>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <input type="file" class="form-control form-control-sm mt-auto" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" data-preview-target="#productEditPreview1">
                                <div id="productEditPreview1" class="d-flex flex-wrap gap-2 mt-2"></div>
                                <div class="form-text small"><?= !empty($product['image']) ? 'Choisissez un fichier pour remplacer la photo 1.' : 'Photo principale affichée dans le catalogue et en vitrine.' ?></div>
                            </div>
                        </div>

                        <!-- Photo 2 -->
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded border h-100 d-flex flex-column">
                                <label for="image_2" class="form-label small fw-bold text-dark">Photo 2 (Complémentaire)</label>
                                <?php if (!empty($product['image_2'])): ?>
                                    <?php $hasPImg2 = file_exists($rootDir . '/uploads/products/' . $product['image_2']); ?>
                                    <div class="mb-2 d-flex align-items-center gap-3 bg-white p-2 rounded border">
                                        <?php if ($hasPImg2): ?>
                                            <img src="<?= BASE_URL ?>/uploads/products/<?= e(rawurlencode($product['image_2'])) ?>" alt="<?= e($product['nom']) ?> - Photo 2" class="admin-thumb" style="width: 68px; height: 68px;" onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder\' style=\'width:68px;height:68px;\' aria-hidden=\'true\'>&#129367;</div>';">
                                        <?php else: ?>
                                            <div class="admin-thumb-placeholder" style="width: 68px; height: 68px;" aria-hidden="true">&#129367;</div>
                                        <?php endif; ?>
                                        <div class="small" style="min-width: 0;">
                                            <div class="text-muted text-truncate" style="max-width: 150px;" title="<?= e($product['image_2']) ?>"><?= e($product['image_2']) ?></div>
                                            <?php if (!$hasPImg2): ?>
                                                <span class="badge bg-warning-subtle text-dark border mt-1">Fichier absent du disque</span>
                                            <?php endif; ?>
                                            <div class="form-check mt-1">
                                                <input class="form-check-input" type="checkbox" id="remove_image_2" name="remove_image_2" value="1">
                                                <label class="form-check-label text-danger small" for="remove_image_2">Supprimer cette photo</label>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <input type="file" class="form-control form-control-sm mt-auto" id="image_2" name="image_2" accept=".jpg,.jpeg,.png,.webp" data-preview-target="#productEditPreview2">
                                <div id="productEditPreview2" class="d-flex flex-wrap gap-2 mt-2"></div>
                                <div class="form-text small"><?= !empty($product['image_2']) ? 'Choisissez un fichier pour remplacer la photo 2.' : 'Ex : vue coupée / détail du fourrage (fiche produit).' ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="form-text mt-2">Laissez vide pour conserver les photos existantes. Formats : JPG, JPEG, PNG, WEBP (max 5 Mo par photo).</div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label fw-semibold">Description</label>
                    <textarea class="form-control"
                              id="description"
                              name="description"
                              rows="4"><?= e($product['description'] ?? '') ?></textarea>
                </div>

                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input"
                               type="checkbox"
                               role="switch"
                               id="disponible"
                               name="disponible"
                               value="1"
                               <?= ((int)$product['disponible'] === 1) ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="disponible">
                            Produit disponible à la vente (affiché dans le catalogue)
                        </label>
                    </div>
                </div>

                <div class="mb-4 p-3 bg-light rounded border">
                    <div class="form-check form-switch">
                        <input class="form-check-input"
                               type="checkbox"
                               role="switch"
                               id="is_piece"
                               name="is_piece"
                               value="1"
                               <?= ((int)($product['is_piece'] ?? 0) === 1) ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold text-dark" for="is_piece">
                            &#129367; Qualifier comme véritable pièce individuelle pour coffrets
                        </label>
                        <div class="form-text text-muted small mt-1">
                            Lorsque activé, ce produit représente une pièce de Zouza à l'unité. Il est éligible dans le configurateur de coffrets sur-mesure et les coffrets prédéfinis, et ne peut pas être acheté isolément hors coffret.
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="<?= BASE_URL ?>/admin/products" class="btn btn-outline-secondary">Annuler</a>
                    <button type="submit" class="btn btn-zouza px-4">Mettre à jour le produit</button>
                </div>
            </form>
        </div>
    </div>
</div>
