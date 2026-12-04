<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <div>
                <h1 class="h3 mb-0 text-dark">Ajouter un nouveau Produit</h1>
                <p class="text-muted small mb-0">Ajoutez une nouvelle création de pâtisserie au catalogue</p>
            </div>
            <a href="<?= BASE_URL ?>/admin/products" class="btn btn-sm btn-outline-secondary">
                &larr; Retour aux produits
            </a>
        </div>

        <div class="card admin-card p-4">
            <form method="POST" action="<?= BASE_URL ?>/admin/products/create" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="row">
                    <div class="col-md-8 mb-3">
                        <label for="nom" class="form-label fw-semibold">
                            Nom du produit <span class="text-danger">*</span>
                        </label>
                        <input type="text"
                               class="form-control"
                               id="nom"
                               name="nom"
                               placeholder="Ex: Zouza Classique Caramel (500g)"
                               maxlength="150"
                               required
                               autofocus>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="category_id" class="form-label fw-semibold">
                            Catégorie <span class="text-danger">*</span>
                        </label>
                        <select class="form-select" id="category_id" name="category_id" required>
                            <option value="">-- Choisir une catégorie --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['category_id'] ?>">
                                    <?= e($cat['nom']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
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
                               placeholder="Ex: 18.500"
                               required>
                        <span class="input-group-text"><?= defined('APP_CURRENCY_SYMBOL') ? APP_CURRENCY_SYMBOL : 'DT' ?></span>
                    </div>
                    <div class="form-text">Dinar tunisien avec 3 chiffres après la virgule.</div>
                </div>

                <!-- Photos du produit (jusqu'à 2 photos) -->
                <div class="mb-3">
                    <span class="form-label fw-semibold d-block">Photos du produit (jusqu'à 2 photos)</span>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded border h-100">
                                <label for="image" class="form-label small fw-bold text-dark">Photo 1 (Principale)</label>
                                <input type="file"
                                       class="form-control form-control-sm"
                                       id="image"
                                       name="image"
                                       accept=".jpg,.jpeg,.png,.webp"
                                       data-preview-target="#productImagePreview1">
                                <div class="form-text small">Photo principale affichée dans le catalogue et en vitrine.</div>
                                <div id="productImagePreview1" class="d-flex flex-wrap gap-2 mt-2"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 bg-light rounded border h-100">
                                <label for="image_2" class="form-label small fw-bold text-dark">Photo 2 (Complémentaire)</label>
                                <input type="file"
                                       class="form-control form-control-sm"
                                       id="image_2"
                                       name="image_2"
                                       accept=".jpg,.jpeg,.png,.webp"
                                       data-preview-target="#productImagePreview2">
                                <div class="form-text small">Ex : vue coupée / détail du fourrage (fiche produit).</div>
                                <div id="productImagePreview2" class="d-flex flex-wrap gap-2 mt-2"></div>
                            </div>
                        </div>
                    </div>
                    <div class="form-text mt-2">Formats acceptés : JPG, JPEG, PNG, WEBP (Max 5 Mo par photo).</div>
                </div>

                <div class="mb-3">
                    <label for="description" class="form-label fw-semibold">Description détaillée</label>
                    <textarea class="form-control"
                              id="description"
                              name="description"
                              rows="4"
                              placeholder="Composition gourmande, poids, ingrédients..."></textarea>
                </div>

                <div class="mb-3">
                    <div class="form-check form-switch">
                        <input class="form-check-input"
                               type="checkbox"
                               role="switch"
                               id="disponible"
                               name="disponible"
                               value="1"
                               checked>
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
                               checked>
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
                    <button type="submit" class="btn btn-zouza px-4">Enregistrer le produit</button>
                </div>
            </form>
        </div>
    </div>
</div>
