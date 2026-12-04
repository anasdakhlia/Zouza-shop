<?php
$old = $old ?? [];
$selectedBoxId = isset($old['box_id']) ? (int)$old['box_id'] : (int)$box['box_id'];
$boxNom = $old['nom'] ?? $box['nom'];
$boxDescription = $old['description'] ?? ($box['description'] ?? '');
$isActif = !empty($old) ? (!empty($old['actif'])) : ((int)$box['actif'] === 1);
?>
<div class="row justify-content-center">
    <div class="col-xl-10">
        <!-- En-tête -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 mb-0 text-dark">Modifier le Coffret Prédéfini</h1>
                <p class="text-muted small mb-0">Éditez les informations commerciales ou réajustez la composition fixe de ce coffret</p>
            </div>
            <a href="<?= BASE_URL ?>/admin/predefined-boxes" class="btn btn-outline-secondary btn-sm">
                &larr; Retour à la liste
            </a>
        </div>

        <form method="POST" action="<?= BASE_URL ?>/admin/predefined-boxes/edit" enctype="multipart/form-data" id="predefinedBoxForm">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= (int)$box['predefined_box_id'] ?>">

            <div class="row g-4">
                <!-- Colonne Gauche : Informations Générales & Format -->
                <div class="col-lg-5">
                    <div class="card admin-card mb-4 shadow-sm">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h2 class="h6 mb-0 fw-bold text-dark">1. Informations Générales</h2>
                        </div>
                        <div class="card-body p-4">
                            <!-- Nom -->
                            <div class="mb-3">
                                <label for="nom" class="form-label fw-semibold">Nom du coffret <span class="text-danger">*</span></label>
                                <input type="text"
                                       class="form-control"
                                       id="nom"
                                       name="nom"
                                       required
                                       maxlength="150"
                                       value="<?= e($boxNom) ?>"
                                       placeholder="Ex: Coffret Signature Gourmand">
                                <div class="form-text">Slug actuel : <code class="text-secondary"><?= e($box['slug']) ?></code></div>
                            </div>

                            <!-- Choix du Format de Boîte -->
                            <div class="mb-3">
                                <label for="box_id" class="form-label fw-semibold">Format de boîte associé <span class="text-danger">*</span></label>
                                <select class="form-select" id="box_id" name="box_id" required>
                                    <?php foreach ($boxFormats as $bf): ?>
                                        <option value="<?= (int)$bf['box_id'] ?>"
                                                data-capacity="<?= (int)$bf['capacite'] ?>"
                                                <?= ((int)$bf['box_id'] === $selectedBoxId) ? 'selected' : '' ?>>
                                            <?= e($bf['nom']) ?> (Capacité : <?= (int)$bf['capacite'] ?> pièces)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text text-primary">
                                    <strong>Règle de composition :</strong> La somme exacte des pièces choisies devra correspondre à la capacité de ce format.
                                </div>
                            </div>

                            <!-- Description -->
                            <div class="mb-3">
                                <label for="description" class="form-label fw-semibold">Description commerciale</label>
                                <textarea class="form-control" id="description" name="description" rows="3" placeholder="Présentation du coffret, recommandations..."><?= e($boxDescription) ?></textarea>
                            </div>

                            <!-- Image illustrative principale -->
                            <?php $rootDirEdit = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3); ?>
                            <div class="mb-3">
                                <label for="image" class="form-label fw-semibold">Photo principale (couverture)</label>
                                <?php if (!empty($box['image'])): ?>
                                    <?php $hasCoverFile = file_exists($rootDirEdit . '/uploads/boxes/' . $box['image']); ?>
                                    <div class="d-flex align-items-center gap-3 mb-2 p-2 bg-light rounded border">
                                        <?php if ($hasCoverFile): ?>
                                            <img src="<?= BASE_URL ?>/uploads/boxes/<?= e(rawurlencode($box['image'])) ?>" alt="<?= e($box['nom']) ?>" class="admin-thumb" style="width: 56px; height: 56px;" onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder\' style=\'width:56px;height:56px;\' aria-hidden=\'true\'>&#127873;</div>';">
                                        <?php else: ?>
                                            <div class="admin-thumb-placeholder" style="width: 56px; height: 56px;" aria-hidden="true">&#127873;</div>
                                        <?php endif; ?>
                                        <div class="small text-muted flex-grow-1" style="min-width: 0;">
                                            <div class="text-truncate" style="max-width: 180px;" title="<?= e($box['image']) ?>"><strong><?= e($box['image']) ?></strong></div>
                                            <div class="form-check mt-1">
                                                <input class="form-check-input" type="checkbox" id="remove_cover_image" name="remove_cover_image" value="1">
                                                <label class="form-check-label text-danger small" for="remove_cover_image">Supprimer la photo principale</label>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp" data-preview-target="#coverEditPreview">
                                <div class="form-text">JPG, JPEG, PNG ou WEBP (max 5 Mo). Laissez vide pour conserver la couverture actuelle.</div>
                                <div id="coverEditPreview" class="d-flex flex-wrap gap-2 mt-2"></div>
                            </div>

                            <!-- Galerie de photos existantes et ajout multiple -->
                            <div class="mb-3">
                                <label for="gallery_images" class="form-label fw-semibold">Galerie photos supplémentaires</label>
                                <?php if (!empty($box['gallery_images'])): ?>
                                    <div class="p-2 bg-light rounded border mb-2">
                                        <div class="small text-muted fw-semibold mb-2">Photos actuelles de la galerie (cochez pour supprimer) :</div>
                                        <div class="row g-2">
                                            <?php foreach ($box['gallery_images'] as $gImg): ?>
                                                <?php
                                                    $gId = (int)$gImg['predefined_box_image_id'];
                                                    $hasGalFile = !empty($gImg['image']) && file_exists($rootDirEdit . '/uploads/boxes/' . $gImg['image']);
                                                ?>
                                                <div class="col-4">
                                                    <label for="del_gallery_<?= $gId ?>" class="d-block border rounded bg-white p-1 text-center mb-0" style="cursor: pointer;">
                                                        <?php if ($hasGalFile): ?>
                                                            <img src="<?= BASE_URL ?>/uploads/boxes/<?= e(rawurlencode($gImg['image'])) ?>" alt="Galerie coffret" class="w-100 rounded mb-1" style="height: 64px; object-fit: cover;" onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder w-100 mb-1\' style=\'height:64px;\' aria-hidden=\'true\'>&#127873;</div>';">
                                                        <?php else: ?>
                                                            <div class="admin-thumb-placeholder w-100 mb-1" style="height: 64px;" aria-hidden="true">&#127873;</div>
                                                        <?php endif; ?>
                                                        <span class="d-flex align-items-center justify-content-center gap-1 small text-danger">
                                                            <input type="checkbox" class="form-check-input mt-0" id="del_gallery_<?= $gId ?>" name="delete_gallery_images[]" value="<?= $gId ?>">
                                                            <span style="font-size: 0.72rem;">Suppr.</span>
                                                        </span>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <input type="file" class="form-control" id="gallery_images" name="gallery_images[]" accept=".jpg,.jpeg,.png,.webp" multiple data-preview-target="#galleryPreviewContainer">
                                <div class="form-text">
                                    Ajoutez une ou plusieurs nouvelles photos (maintenez <kbd>Ctrl</kbd>). Formats : JPG, PNG, WEBP (max 5 Mo/photo).
                                </div>
                                <div id="galleryPreviewContainer" class="d-flex flex-wrap gap-2 mt-2"></div>
                            </div>

                            <!-- Statut Actif -->
                            <div class="mb-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="actif" name="actif" value="1" <?= $isActif ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-semibold" for="actif">Coffret actif (visible dans la boutique)</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Panneau Récapitulatif & Jauge Dynamique -->
                    <div class="card admin-card shadow-sm sticky-top" style="top: 90px; z-index: 10; border-color: #E5A853;">
                        <div class="card-header border-bottom py-3" style="background-color: #FFF7ED; border-color: #FDE68A !important;">
                            <h2 class="h6 mb-0 fw-bold" style="color: #963E20;"><span aria-hidden="true">&#9878;</span> Jauge de Composition</h2>
                        </div>
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted small">Capacité cible :</span>
                                <span class="fw-bold fs-6 text-dark" id="displayTargetCapacity">0 pièce</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted small">Pièces sélectionnées :</span>
                                <span class="fw-bold fs-6" id="displaySelectedCount">0 pièce</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-muted small">Différence / Restantes :</span>
                                <span class="fw-bold fs-6" id="displayRemainingCount">0 pièce</span>
                            </div>

                            <!-- Barre de progression -->
                            <div class="progress mb-3" style="height: 12px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated bg-secondary" id="compositionProgressBar" role="progressbar" style="width: 0%;"></div>
                            </div>

                            <!-- Message d'état dynamique -->
                            <div class="alert alert-warning py-2 px-3 small mb-3" id="compositionStatusAlert">
                                Calcul de la composition en cours...
                            </div>

                            <!-- Prix total calculé -->
                            <div class="p-3 bg-light rounded border text-center mb-3">
                                <div class="text-muted small mb-1">Prix total calculé</div>
                                <div class="h4 price-highlight mb-0" id="displayTotalPrice">0.000 DT</div>
                                <small class="text-muted text-xs">Somme exacte des pièces au millime près</small>
                            </div>

                            <button type="submit" class="btn btn-zouza w-100 py-2 fw-semibold" id="submitBtn" disabled>
                                Enregistrer les modifications
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Colonne Droite : Sélection des Pièces de Zouza -->
                <div class="col-lg-7">
                    <div class="card admin-card shadow-sm">
                        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                            <div>
                                <h2 class="h6 mb-0 fw-bold text-dark">2. Composition du Coffret</h2>
                                <small class="text-muted">Ajustez les quantités de chaque recette de Zouza</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="resetCompositionBtn">
                                Vider la sélection
                            </button>
                        </div>
                        <div class="card-body p-3">
                            <?php if (empty($pieces)): ?>
                                <div class="alert alert-warning mb-0">
                                    Aucune pièce de Zouza active dans le catalogue.
                                </div>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php $rootDir = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3); ?>
                                    <?php foreach ($pieces as $p): ?>
                                        <?php
                                            $pid = (int)$p['product_id'];
                                            $currentQty = (int)($currentQuantities[$pid] ?? 0);
                                            $priceMillimes = Money::decimalToMillimes($p['prix']);
                                            $hasPieceFile = !empty($p['image']) && file_exists($rootDir . '/uploads/products/' . $p['image']);
                                        ?>
                                        <div class="list-group-item px-3 py-3 d-flex flex-wrap align-items-center justify-content-between gap-3 piece-item-row <?= $currentQty > 0 ? 'is-selected' : '' ?>"
                                             data-product-id="<?= $pid ?>"
                                             data-price-millimes="<?= $priceMillimes ?>">
                                            <!-- Visuel et Nom -->
                                            <div class="d-flex align-items-center gap-3" style="min-width: 220px;">
                                                <?php if ($hasPieceFile): ?>
                                                    <img src="<?= BASE_URL ?>/uploads/products/<?= e(rawurlencode($p['image'])) ?>" alt="<?= e($p['nom']) ?>" class="admin-thumb" style="width: 44px; height: 44px;" onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder\' style=\'width:44px;height:44px;\' aria-hidden=\'true\'>&#129367;</div>';">
                                                <?php else: ?>
                                                    <div class="admin-thumb-placeholder" style="width: 44px; height: 44px; font-size: 1.2rem;" aria-hidden="true">
                                                        &#129367;
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <div class="fw-semibold text-dark"><?= e($p['nom']) ?></div>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="badge bg-light text-muted border small"><?= e($p['category_name']) ?></span>
                                                        <span class="price-highlight small"><?= Money::format((string)$p['prix']) ?> / pièce</span>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Contrôle de Quantité -->
                                            <div class="d-flex align-items-center gap-2">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-qty-minus px-2" aria-label="Diminuer la quantité de <?= e($p['nom']) ?>">
                                                    &minus;
                                                </button>
                                                <input type="number"
                                                       class="form-control form-control-sm text-center piece-qty-input fw-bold"
                                                       style="width: 65px;"
                                                       name="items[<?= $pid ?>]"
                                                       value="<?= $currentQty ?>"
                                                       min="0"
                                                       step="1"
                                                       aria-label="Quantité de <?= e($p['nom']) ?>">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-qty-plus px-2" aria-label="Augmenter la quantité de <?= e($p['nom']) ?>">
                                                    +
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Pied de carte adapté pour mobile -->
                        <div class="card-footer bg-white p-3 border-top d-flex justify-content-between align-items-center d-lg-none">
                            <div>
                                <span class="text-muted small d-block">Total pièces : <strong id="mobileDisplaySelected" class="text-dark">0 pièce</strong></span>
                                <span class="price-highlight small" id="mobileDisplayTotal">0.000 DT</span>
                            </div>
                            <button type="submit" class="btn btn-sm btn-zouza px-3" id="mobileSubmitBtn" disabled>
                                Enregistrer
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/admin-predefined-box.js?v=<?= file_exists(dirname(__DIR__, 3) . '/assets/js/admin-predefined-box.js') ? filemtime(dirname(__DIR__, 3) . '/assets/js/admin-predefined-box.js') : '20261202' ?>"></script>
