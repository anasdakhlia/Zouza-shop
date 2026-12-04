<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-0 text-dark">Gestion des Saveurs de Zouza</h1>
        <p class="text-muted small mb-0">Administrez les parfums disponibles et leurs prix unitaires à la pièce</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/flavors/create" class="btn btn-zouza">
        + Nouvelle Saveur
    </a>
</div>

<div class="card admin-card">
    <div class="card-body p-0">
        <?php if (empty($flavors)): ?>
            <div class="text-center py-5 text-muted">
                <p class="mb-3 fs-5">Aucune saveur configurée pour le moment.</p>
                <a href="<?= BASE_URL ?>/admin/flavors/create" class="btn btn-sm btn-zouza">Créer la première saveur</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-admin align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width: 80px;">Visuel</th>
                            <th>Saveur / Parfum</th>
                            <th>Prix unitaire (pièce)</th>
                            <th>Slug</th>
                            <th class="text-center" style="width: 140px;">Disponibilité</th>
                            <th class="text-center" style="width: 120px;">Commandes</th>
                            <th class="text-end pe-4 text-nowrap" style="width: 220px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rootDir = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3); ?>
                        <?php foreach ($flavors as $f): ?>
                            <?php
                            $flImg = trim((string)($f['image'] ?? ''));
                            $hasFlImg = $flImg !== '' && file_exists($rootDir . '/uploads/flavors/' . $flImg);
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <?php if ($hasFlImg): ?>
                                        <img src="<?= BASE_URL ?>/uploads/flavors/<?= e(rawurlencode($flImg)) ?>"
                                             alt="<?= e($f['nom']) ?>"
                                             class="admin-thumb"
                                             onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder\' aria-hidden=\'true\'>&#127851;</div>';">
                                    <?php else: ?>
                                        <div class="admin-thumb-placeholder" aria-hidden="true" style="font-size: 1.2rem;">
                                            &#127851;
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($f['nom']) ?></div>
                                    <small class="text-muted"><?= !empty($f['description']) ? e(mb_strimwidth($f['description'], 0, 50, '...')) : '<em>Sans description</em>' ?></small>
                                </td>
                                <td>
                                    <span class="price-highlight fs-6 text-nowrap">
                                        <?= Money::format((string)$f['prix_unitaire']) ?>
                                    </span>
                                </td>
                                <td><code class="text-secondary"><?= e($f['slug']) ?></code></td>
                                <td class="text-center">
                                    <?php if ((int)$f['disponible'] === 1): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">Disponible</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2 rounded-pill">Épuisé</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border rounded-pill px-3">
                                        <?= (int)($f['total_orders_count'] ?? 0) ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <!-- Bascule Disponible / Épuisé -->
                                        <form method="POST" action="<?= BASE_URL ?>/admin/flavors/toggle" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$f['flavor_id'] ?>">
                                            <button type="submit" class="btn btn-sm <?= (int)$f['disponible'] === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?>" title="<?= (int)$f['disponible'] === 1 ? 'Marquer Épuisé' : 'Marquer Disponible' ?>">
                                                <?= (int)$f['disponible'] === 1 ? 'Épuiser' : 'Rendre Dispo' ?>
                                            </button>
                                        </form>

                                        <!-- Modification -->
                                        <a href="<?= BASE_URL ?>/admin/flavors/edit?id=<?= (int)$f['flavor_id'] ?>" class="btn btn-sm btn-outline-primary" title="Modifier">
                                            Modifier
                                        </a>

                                        <!-- Suppression -->
                                        <?php $flavorHasOrders = ((int)($f['total_orders_count'] ?? 0) > 0); ?>
                                        <form method="POST"
                                              action="<?= BASE_URL ?>/admin/flavors/delete"
                                              data-confirm-title="Supprimer la saveur"
                                              data-confirm-message="Confirmez-vous la suppression de cette saveur ?"
                                              data-confirm-label="Supprimer"
                                              style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$f['flavor_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" <?= $flavorHasOrders ? 'disabled title="Impossible de supprimer : utilisé dans des commandes existantes"' : 'title="Supprimer cette saveur"' ?>>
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

