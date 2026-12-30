<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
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
                        <div class="form-text text-muted">Astuce : Si le libellé mentionne le nombre de pièces (ex: <em>"Coffret 16 pièces"</em>), pensez à actualiser le nom si vous modifiez la capacité ci-dessous.</div>
                    </div>

                    <!-- Capacité (strictement dynamique) -->
                    <div class="mb-3">
                        <label for="capacite" class="form-label fw-semibold">Capacité en pièces <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="capacite" name="capacite" required min="1" step="1" value="<?= (int)$box['capacite'] ?>">
                        <div class="form-text text-primary">
                            <strong>Note d'intégrité :</strong> Si un client a actuellement cette boîte dans son panier et que la capacité change, le panier lui demandera de la réajuster avant de valider. Les commandes passées conservent fidèlement la capacité historique enregistrée lors de l'achat.
                        </div>
                    </div>

                    <!-- Prix du format de coffret -->
                    <div class="mb-3">
                        <label for="prix" class="form-label fw-semibold">Prix du coffret (DT) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="prix" name="prix" required min="0" step="0.001" value="<?= e((string)($box['prix'] ?? '0.000')) ?>">
                        <div class="form-text">Modifier ce tarif n'affecte jamais les commandes historiques déjà enregistrées.</div>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Description / Présentation</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?= e($box['description'] ?? '') ?></textarea>
                    </div>

                    <!-- Photos du format de boîte (jusqu'à 2 photos) -->
                    <?php $rootDir = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3); ?>
                    <div class="mb-4">
                        <span class="form-label fw-semibold d-block">Photos du format de coffret (jusqu'à 2 photos)</span>
                        <div class="row g-3">
                            <!-- Photo 1 -->
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded border h-100 d-flex flex-column">
                                    <label for="image" class="form-label small fw-bold text-dark">Photo 1 (Principale)</label>
                                    <?php if (!empty($box['image'])): ?>
                                        <?php $hasBImg1 = file_exists($rootDir . '/uploads/boxes/' . $box['image']); ?>
                                        <div class="mb-2 d-flex align-items-center gap-3 bg-white p-2 rounded border">
                                            <?php if ($hasBImg1): ?>
                                                <img src="<?= BASE_URL ?>/uploads/boxes/<?= e(rawurlencode($box['image'])) ?>" alt="<?= e($box['nom']) ?> - Photo 1" class="admin-thumb" style="width: 68px; height: 68px;" onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder\' style=\'width:68px;height:68px;\' aria-hidden=\'true\'>&#127852;</div>';">
                                            <?php else: ?>
                                                <div class="admin-thumb-placeholder" style="width: 68px; height: 68px;" aria-hidden="true">&#127852;</div>
                                            <?php endif; ?>
                                            <div class="small" style="min-width: 0;">
                                                <div class="text-muted text-truncate" style="max-width: 150px;" title="<?= e($box['image']) ?>"><?= e($box['image']) ?></div>
                                                <div class="form-check mt-1">
                                                    <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
                                                    <label class="form-check-label text-danger small" for="remove_image">Supprimer cette photo</label>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" class="form-control form-control-sm mt-auto" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" data-preview-target="#boxEditPreview1">
                                    <div id="boxEditPreview1" class="d-flex flex-wrap gap-2 mt-2"></div>
                                    <div class="form-text small"><?= !empty($box['image']) ? 'Choisissez un fichier pour remplacer la photo 1.' : 'Ex : boîte fermée / vue d\'ensemble.' ?></div>
                                </div>
                            </div>

                            <!-- Photo 2 -->
                            <div class="col-md-6">
                                <div class="p-3 bg-light rounded border h-100 d-flex flex-column">
                                    <label for="image_2" class="form-label small fw-bold text-dark">Photo 2 (Complémentaire)</label>
                                    <?php if (!empty($box['image_2'])): ?>
                                        <?php $hasBImg2 = file_exists($rootDir . '/uploads/boxes/' . $box['image_2']); ?>
                                        <div class="mb-2 d-flex align-items-center gap-3 bg-white p-2 rounded border">
                                            <?php if ($hasBImg2): ?>
                                                <img src="<?= BASE_URL ?>/uploads/boxes/<?= e(rawurlencode($box['image_2'])) ?>" alt="<?= e($box['nom']) ?> - Photo 2" class="admin-thumb" style="width: 68px; height: 68px;" onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder\' style=\'width:68px;height:68px;\' aria-hidden=\'true\'>&#127852;</div>';">
                                            <?php else: ?>
                                                <div class="admin-thumb-placeholder" style="width: 68px; height: 68px;" aria-hidden="true">&#127852;</div>
                                            <?php endif; ?>
                                            <div class="small" style="min-width: 0;">
                                                <div class="text-muted text-truncate" style="max-width: 150px;" title="<?= e($box['image_2']) ?>"><?= e($box['image_2']) ?></div>
                                                <div class="form-check mt-1">
                                                    <input class="form-check-input" type="checkbox" id="remove_image_2" name="remove_image_2" value="1">
                                                    <label class="form-check-label text-danger small" for="remove_image_2">Supprimer cette photo</label>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" class="form-control form-control-sm mt-auto" id="image_2" name="image_2" accept=".jpg,.jpeg,.png,.webp" data-preview-target="#boxEditPreview2">
                                    <div id="boxEditPreview2" class="d-flex flex-wrap gap-2 mt-2"></div>
                                    <div class="form-text small"><?= !empty($box['image_2']) ? 'Choisissez un fichier pour remplacer la photo 2.' : 'Ex : boîte ouverte / autre angle.' ?></div>
                                </div>
                            </div>
                        </div>
                        <div class="form-text mt-2">Laissez vide pour conserver les photos existantes. Formats : JPG, JPEG, PNG, WEBP (max 5 Mo par photo).</div>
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

