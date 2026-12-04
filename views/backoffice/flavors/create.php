<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-0 text-dark">Ajouter une Saveur de Zouza</h1>
                <p class="text-muted small mb-0">Définissez un parfum individuel et son prix unitaire à la pièce</p>
            </div>
            <a href="<?= BASE_URL ?>/admin/flavors" class="btn btn-outline-secondary btn-sm">
                &larr; Retour à la liste
            </a>
        </div>

        <div class="card admin-card shadow-sm">
            <div class="card-body p-4">
                <form method="POST" action="<?= BASE_URL ?>/admin/flavors/create" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <!-- Nom de la saveur -->
                    <div class="mb-3">
                        <label for="nom" class="form-label fw-semibold">Nom de la saveur <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nom" name="nom" required maxlength="100" placeholder="Ex: Chocolat Noir Praliné, Citron Meringué, Pistache Pure">
                    </div>

                    <!-- Prix unitaire par pièce (strictement 3 décimales) -->
                    <div class="mb-3">
                        <label for="prix_unitaire" class="form-label fw-semibold">Prix unitaire par pièce (en Dinars Tunisiens) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="prix_unitaire" name="prix_unitaire" required min="0" step="0.001" placeholder="Ex: 1.200 ou 1.500">
                            <span class="input-group-text fw-bold">DT</span>
                        </div>
                        <div class="form-text">Précision à 3 décimales (ex: 1.200 DT). Les calculs du coffret sommeront les pièces sélectionnées sans arrondi flottant.</div>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Description / Ingrédients nobles</label>
                        <textarea class="form-control" id="description" name="description" rows="3" placeholder="Notes de dégustation, origine des ingrédients (caramel beurre salé maison, amandes grillées...)..."></textarea>
                    </div>

                    <!-- Image / Visuel de la pièce -->
                    <div class="mb-3">
                        <label for="image" class="form-label fw-semibold">Visuel de la pièce de Zouza</label>
                        <input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" data-preview-target="#flavorCreatePreview">
                        <div class="form-text">Formats : JPG, JPEG, PNG, WEBP (max 5 Mo). Sera affiché dans la grille du configurateur.</div>
                        <div id="flavorCreatePreview" class="d-flex flex-wrap gap-2 mt-2"></div>
                    </div>

                    <!-- Disponibilité -->
                    <div class="mb-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="disponible" name="disponible" value="1" checked>
                            <label class="form-check-label fw-semibold" for="disponible">Saveur disponible (sélectionnable dans le configurateur)</label>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/admin/flavors" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-zouza px-4">Enregistrer la saveur</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

