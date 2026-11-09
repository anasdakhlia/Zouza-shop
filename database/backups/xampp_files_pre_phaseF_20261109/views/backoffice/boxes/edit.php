<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h1 class="h3 mb-0 text-dark">Modifier le Format de Boîte</h1>
                <p class="text-muted small mb-0"><?= e($box['nom']) ?> (#<?= (int)$box['box_id'] ?>)</p>
            </div>
            <a href="<?= BASE_URL ?>/admin/boxes" class="btn btn-outline-secondary btn-sm">
                &larr; Retour à la liste
            </a>
        </div>

        <div class="card admin-card shadow-sm">
            <div class="card-body p-4">
                <form method="POST" action="<?= BASE_URL ?>/admin/boxes/edit" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int)$box['box_id'] ?>">

                    <!-- Nom de la Boîte -->
                    <div class="mb-3">
                        <label for="nom" class="form-label fw-semibold">Nom du coffret <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nom" name="nom" required maxlength="120" value="<?= e($box['nom']) ?>">
                        <div class="form-text text-muted">Astuce : Si le libellé mentionne le nombre de pièces (ex: <em>"Coffret 12 pièces"</em>), pensez à actualiser le nom si vous modifiez la capacité ci-dessous.</div>
                    </div>

                    <!-- Capacité (strictement dynamique) -->
                    <div class="mb-3">
                        <label for="capacite" class="form-label fw-semibold">Capacité en pièces <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="capacite" name="capacite" required min="1" step="1" value="<?= (int)$box['capacite'] ?>">
                        <div class="form-text text-primary">
                            <strong>Note d'intégrité :</strong> Si un client a actuellement cette boîte dans son panier et que la capacité change, le panier lui demandera de la réajuster avant de valider. Les commandes passées conservent fidèlement la capacité historique enregistrée lors de l'achat.
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Description / Présentation</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?= e($box['description'] ?? '') ?></textarea>
                    </div>

                    <!-- Image / Visuel existant -->
                    <?php if (!empty($box['image'])): ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold d-block">Visuel actuel</label>
                            <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($box['image']) ?>" alt="<?= e($box['nom']) ?>" class="rounded border p-1" style="max-height: 120px; object-fit: cover;">
                        </div>
                    <?php endif; ?>

                    <!-- Remplacement de l'image -->
                    <div class="mb-3">
                        <label for="image" class="form-label fw-semibold"><?= !empty($box['image']) ? 'Remplacer le visuel' : 'Ajouter un visuel' ?></label>
                        <input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
                        <div class="form-text">Laissez vide pour conserver l'image existante. Formats : JPG, PNG, WEBP (max 2 Mo).</div>
                    </div>

                    <!-- Statut d'activation -->
                    <div class="mb-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="actif" name="actif" value="1" <?= (int)$box['actif'] === 1 ? 'checked' : '' ?>>
                            <label class="form-check-label fw-semibold" for="actif">Format actif (disponible pour les clients)</label>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                        <a href="<?= BASE_URL ?>/admin/boxes" class="btn btn-outline-secondary">Annuler</a>
                        <button type="submit" class="btn btn-zouza px-4">Enregistrer les modifications</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

