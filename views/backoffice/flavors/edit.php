<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-0 text-dark">Modifier la Saveur</h1>
                <p class="text-muted small mb-0"><?= e($flavor['nom']) ?> (#<?= (int)$flavor['flavor_id'] ?>)</p>
            </div>
            <a href="<?= BASE_URL ?>/admin/flavors" class="btn btn-outline-secondary btn-sm">
                &larr; Retour à la liste
            </a>
        </div>

        <div class="card admin-card shadow-sm">
            <div class="card-body p-4">
                <form method="POST" action="<?= BASE_URL ?>/admin/flavors/edit" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int)$flavor['flavor_id'] ?>">

                    <!-- Nom de la saveur -->
                    <div class="mb-3">
                        <label for="nom" class="form-label fw-semibold">Nom de la saveur <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nom" name="nom" required maxlength="100" value="<?= e($flavor['nom']) ?>">
                    </div>

                    <!-- Prix unitaire par pièce -->
                    <div class="mb-3">
                        <label for="prix_unitaire" class="form-label fw-semibold">Prix unitaire par pièce (en Dinars Tunisiens) <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" class="form-control" id="prix_unitaire" name="prix_unitaire" required min="0" step="0.001" value="<?= e($flavor['prix_unitaire']) ?>">
                            <span class="input-group-text fw-bold">DT</span>
                        </div>
                        <div class="form-text text-primary">
                            <strong>Note d'historisation :</strong> Si vous modifiez ce prix, les commandes déjà enregistrées conserveront fidèlement leur prix unitaire d'achat sans aucune rétroactivité.
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Description / Ingrédients nobles</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?= e($flavor['description'] ?? '') ?></textarea>
                    </div>

                    <!-- Visuel existant -->
                    <?php if (!empty($flavor['image'])): ?>
                        <?php
                        $rootDir = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3);
                        $hasFlFile = file_exists($rootDir . '/uploads/flavors/' . $flavor['image']);
                        ?>
                        <div class="mb-3">
                            <span class="form-label fw-semibold d-block">Visuel actuel</span>
                            <?php if ($hasFlFile): ?>
                                <img src="<?= BASE_URL ?>/uploads/flavors/<?= e(rawurlencode($flavor['image'])) ?>" alt="<?= e($flavor['nom']) ?>" class="rounded border p-1" style="max-height: 120px; object-fit: cover;" onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder\' style=\'width:80px;height:80px;\' aria-hidden=\'true\'>&#127851;</div>';">
                            <?php else: ?>
                                <div class="admin-thumb-placeholder" style="width: 80px; height: 80px;" aria-hidden="true">&#127851;</div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Remplacement de l'image -->
                    <div class="mb-3">
                        <label for="image" class="form-label fw-semibold"><?= !empty($flavor['image']) ? 'Remplacer le visuel' : 'Ajouter un visuel' ?></label>
                        <input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" data-preview-target="#flavorEditPreview">
                        <div class="form-text">Laissez vide pour conserver l'image existante. Formats : JPG, JPEG, PNG, WEBP (max 5 Mo).</div>
                        <div id="flavorEditPreview" class="d-flex flex-wrap gap-2 mt-2"></div>
                    </div>

                    <!-- Disponibilité -->
                    <div class="mb-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="disponible" name="disponible" value="1" <?= (int)$flavor['disponible'] === 1 ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="disponible">Saveur disponible à la sélection</label>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/admin/flavors" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-zouza px-4">Enregistrer les modifications</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

