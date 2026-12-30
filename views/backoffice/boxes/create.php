<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-0 text-dark">Ajouter un Format de Boîte</h1>
                <p class="text-muted small mb-0">Créez un nouveau format de boîte personnalisable pour vos clients</p>
            </div>
            <a href="<?= BASE_URL ?>/admin/boxes" class="btn btn-outline-secondary btn-sm">
                &larr; Retour à la liste
            </a>
        </div>

        <div class="card admin-card shadow-sm">
            <div class="card-body p-4">
                <form method="POST" action="<?= BASE_URL ?>/admin/boxes/create" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <!-- Nom de la Boîte -->
                    <div class="mb-3">
                        <label for="nom" class="form-label fw-semibold">Nom du coffret <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nom" name="nom" required maxlength="120" placeholder="Ex: Coffret 10 pièces, Coffret 16 pièces, Coffret 25 pièces">
                        <div class="form-text">Libellé clair et valorisant affiché dans la boutique et sur la facture.</div>
                    </div>

                    <!-- Capacité (strictement dynamique) -->
                    <div class="mb-3">
                        <label for="capacite" class="form-label fw-semibold">Capacité en pièces <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="capacite" name="capacite" required min="1" step="1" placeholder="Ex: 10, 16, 20, 25, 30, 35, 40, 49">
                        <div class="form-text text-primary">
                            <strong>Règle d'or :</strong> Le client devra choisir <em>exactement</em> ce nombre de pièces de Zouza pour composer sa boîte.
                        </div>
                    </div>

                    <!-- Prix du format de coffret -->
                    <div class="mb-3">
                        <label for="prix" class="form-label fw-semibold">Prix du coffret (DT) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="prix" name="prix" required min="0" step="0.001" placeholder="Ex: 3.500 ou 5.000" value="0.000">
                        <div class="form-text">Tarif du contenant appliqué automatiquement au panier et figé dans chaque commande.</div>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Description / Présentation</label>
                        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Présentation du packaging, dimensions, ruban élégant..."></textarea>
                    </div>

                    <!-- Photos du format de boîte (jusqu'à 2 photos) -->
                    <div class="mb-3">
                        <span class="form-label fw-semibold d-block">Photos du format de coffret (jusqu'à 2 photos)</span>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded border h-100">
                                    <label for="image" class="form-label small fw-bold text-dark">Photo 1 (Principale)</label>
                                    <input type="file" class="form-control form-control-sm" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" data-preview-target="#boxImagePreview1">
                                    <div class="form-text small">Ex : boîte fermée / vue d'ensemble.</div>
                                    <div id="boxImagePreview1" class="d-flex flex-wrap gap-2 mt-2"></div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded border h-100">
                                    <label for="image_2" class="form-label small fw-bold text-dark">Photo 2 (Complémentaire)</label>
                                    <input type="file" class="form-control form-control-sm" id="image_2" name="image_2" accept=".jpg,.jpeg,.png,.webp" data-preview-target="#boxImagePreview2">
                                    <div class="form-text small">Ex : boîte ouverte / autre angle.</div>
                                    <div id="boxImagePreview2" class="d-flex flex-wrap gap-2 mt-2"></div>
                                </div>
                            </div>
                        </div>
                        <div class="form-text mt-2">Formats acceptés : JPG, JPEG, PNG, WEBP. Taille maximale : 5 Mo par photo (recommandé : 800×600 px ou 1200×900 px).</div>
                    </div>

                    <!-- Statut d'activation -->
                    <div class="mb-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="actif" name="actif" value="1" checked>
                            <label class="form-check-label fw-semibold" for="actif">Format actif (immédiatement disponible pour les clients)</label>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/admin/boxes" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-zouza px-4">Enregistrer le format</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

