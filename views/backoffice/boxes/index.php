<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-0 text-dark">Gestion des Formats de Boîtes</h1>
        <p class="text-muted small mb-0">Définissez dynamiquement les capacités de vos coffrets de Zouza personnalisables</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/boxes/create" class="btn btn-zouza">
        + Nouveau Format de Boîte
    </a>
</div>

<div class="card admin-card">
    <div class="card-body p-0">
        <?php if (empty($boxes)): ?>
            <div class="text-center py-5 text-muted">
                <p class="mb-3 fs-5">Aucun format de boîte configuré pour le moment.</p>
                <a href="<?= BASE_URL ?>/admin/boxes/create" class="btn btn-sm btn-zouza">Créer le premier format</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-admin align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width: 80px;">Visuel</th>
                            <th>Nom du Coffret</th>
                            <th>Capacité</th>
                            <th class="text-end">Prix boîte</th>
                            <th>Slug</th>
                            <th class="text-center" style="width: 120px;">Statut</th>
                            <th class="text-center" style="width: 120px;">Commandes</th>
                            <th class="text-end pe-4 text-nowrap" style="width: 220px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rootDir = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3); ?>
                        <?php foreach ($boxes as $b): ?>
                            <tr>
                                <td class="ps-4">
                                    <?php
                                    $existingBoxPhotos = [];
                                    foreach ([$b['image'] ?? '', $b['image_2'] ?? ''] as $candBoxImg) {
                                        $cleanBoxCand = trim((string)$candBoxImg);
                                        if ($cleanBoxCand !== '' && file_exists($rootDir . '/uploads/boxes/' . $cleanBoxCand)) {
                                            $existingBoxPhotos[] = $cleanBoxCand;
                                        }
                                    }
                                    $primaryBoxThumb = $existingBoxPhotos[0] ?? '';
                                    $boxPhotoCount   = count($existingBoxPhotos);
                                    $hasBoxThumb     = ($primaryBoxThumb !== '');
                                    ?>
                                    <?php if ($hasBoxThumb): ?>
                                        <div class="position-relative d-inline-block">
                                            <img src="<?= BASE_URL ?>/uploads/boxes/<?= e(rawurlencode($primaryBoxThumb)) ?>"
                                                 alt="<?= e($b['nom']) ?>"
                                                 class="admin-thumb"
                                                 onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder\' aria-hidden=\'true\'>&#127852;</div>';">
                                            <?php if ($boxPhotoCount > 1): ?>
                                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-white" style="background-color: #B8532F; font-size: 0.65rem;" title="2 photos enregistrées">
                                                    2
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="admin-thumb-placeholder" aria-hidden="true" style="font-size: 1.2rem;">
                                            &#127852;
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($b['nom']) ?></div>
                                    <small class="text-muted"><?= !empty($b['description']) ? e(mb_strimwidth($b['description'], 0, 50, '...')) : '<em>Sans description</em>' ?></small>
                                </td>
                                <td>
                                    <span class="badge badge-caramel fs-6 px-3 py-2 rounded-pill">
                                        <?= (int)$b['capacite'] ?> pièces
                                    </span>
                                </td>
                                <td class="text-end fw-semibold text-nowrap price-highlight">
                                    <?= Money::format((string)($b['prix'] ?? '0.000')) ?>
                                </td>
                                <td><code class="text-secondary"><?= e($b['slug']) ?></code></td>
                                <td class="text-center">
                                    <?php if ((int)$b['actif'] === 1): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">Actif</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-2 rounded-pill">Inactif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border rounded-pill px-3">
                                        <?= (int)($b['total_orders_count'] ?? 0) ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <!-- Bascule Actif / Inactif -->
                                        <form method="POST" action="<?= BASE_URL ?>/admin/boxes/toggle" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$b['box_id'] ?>">
                                            <button type="submit" class="btn btn-sm <?= (int)$b['actif'] === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?>" title="<?= (int)$b['actif'] === 1 ? 'Désactiver' : 'Activer' ?>">
                                                <?= (int)$b['actif'] === 1 ? 'Désactiver' : 'Activer' ?>
                                            </button>
                                        </form>

                                        <!-- Modification -->
                                        <a href="<?= BASE_URL ?>/admin/boxes/edit?id=<?= (int)$b['box_id'] ?>" class="btn btn-sm btn-outline-primary" title="Modifier">
                                            Modifier
                                        </a>

                                        <!-- Suppression -->
                                        <?php $boxHasOrders = ((int)($b['total_orders_count'] ?? 0) > 0); ?>
                                        <form method="POST"
                                              action="<?= BASE_URL ?>/admin/boxes/delete"
                                              data-confirm-title="Supprimer le format"
                                              data-confirm-message="Confirmez-vous la suppression de ce format de boîte ?"
                                              data-confirm-label="Supprimer"
                                              style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$b['box_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" <?= $boxHasOrders ? 'disabled title="Impossible de supprimer : utilisé dans des commandes existantes"' : 'title="Supprimer ce format"' ?>>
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

