<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-0 text-dark">Gestion des Produits</h1>
        <p class="text-muted small mb-0">Consultez, modifiez ou ajoutez vos créations de pâtisserie</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/products/create" class="btn btn-zouza">
        + Nouveau Produit
    </a>
</div>

<div class="card admin-card">
    <div class="card-body p-0">
        <?php if (empty($products)): ?>
            <div class="text-center py-5 text-muted">
                <p class="mb-3 fs-5">Aucun produit dans le catalogue.</p>
                <a href="<?= BASE_URL ?>/admin/products/create" class="btn btn-sm btn-zouza">Ajouter le premier produit</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-admin align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width: 70px;">Visuel</th>
                            <th>Nom du produit</th>
                            <th>Catégorie</th>
                            <th>Nature</th>
                            <th>Prix</th>
                            <th class="text-center">Statut</th>
                            <th class="text-end pe-4" style="width: 170px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rootDir = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3); ?>
                        <?php foreach ($products as $prod): ?>
                            <?php
                            $existingProdPhotos = [];
                            foreach ([$prod['image'] ?? '', $prod['image_2'] ?? ''] as $candImg) {
                                $cleanCand = trim((string)$candImg);
                                if ($cleanCand !== '' && file_exists($rootDir . '/uploads/products/' . $cleanCand)) {
                                    $existingProdPhotos[] = $cleanCand;
                                }
                            }
                            $primaryProdThumb = $existingProdPhotos[0] ?? '';
                            $prodPhotoCount   = count($existingProdPhotos);
                            $hasProdImg       = ($primaryProdThumb !== '');
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <?php if ($hasProdImg): ?>
                                        <div class="position-relative d-inline-block">
                                            <img src="<?= BASE_URL ?>/uploads/products/<?= e(rawurlencode($primaryProdThumb)) ?>"
                                                 alt="<?= e($prod['nom']) ?>"
                                                 class="admin-thumb"
                                                 onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder\' aria-hidden=\'true\'>&#129367;</div>';">
                                            <?php if ($prodPhotoCount > 1): ?>
                                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-white" style="background-color: #B8532F; font-size: 0.65rem;" title="2 photos enregistrées">
                                                    2
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="admin-thumb-placeholder" aria-hidden="true">
                                            &#129367;
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($prod['nom']) ?></div>
                                    <small class="text-muted"><code><?= e($prod['slug']) ?></code></small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        <?= e($prod['category_name']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ((int)($prod['is_piece'] ?? 0) === 1): ?>
                                        <span class="badge bg-warning-subtle text-dark border border-warning-subtle">
                                            &#129367; Pièce individuelle
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-secondary border">
                                            Offre / Pack standard
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="price-highlight text-nowrap">
                                    <?= Money::format((string)$prod['prix']) ?>
                                </td>
                                <td class="text-center">
                                    <?php if ((int)$prod['disponible'] === 1): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">Disponible</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-2 rounded-pill">Indisponible</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-1">
                                        <a href="<?= BASE_URL ?>/admin/products/edit?id=<?= (int)$prod['product_id'] ?>" class="btn btn-sm btn-outline-primary" title="Modifier">
                                            Modifier
                                        </a>
                                        <form method="POST"
                                              action="<?= BASE_URL ?>/admin/products/delete"
                                              data-confirm-title="Supprimer le produit"
                                              data-confirm-message="Confirmez-vous la suppression de ce produit ?"
                                              data-confirm-label="Supprimer"
                                              style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$prod['product_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                                                Supprimer
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
