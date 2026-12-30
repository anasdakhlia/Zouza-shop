<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 mb-0 text-dark">Coffrets Prédéfinis</h1>
        <p class="text-muted small mb-0">Créez et gérez les coffrets prêts à offrir composés d'un assortiment précis de pièces de Zouza</p>
    </div>
    <a href="<?= BASE_URL ?>/admin/predefined-boxes/create" class="btn btn-zouza shadow-sm">
        + Nouveau Coffret Prédéfini
    </a>
</div>

<div class="card admin-card">
    <div class="card-body p-0">
        <?php if (empty($boxes)): ?>
            <div class="text-center py-5 text-muted">
                <div class="display-6 mb-3">&#127873;</div>
                <p class="mb-3 fs-5">Aucun coffret prédéfini n'a encore été créé.</p>
                <p class="small text-muted mb-4">Proposez à vos clients des coffrets signatures prêts à être commandés en 1 clic.</p>
                <a href="<?= BASE_URL ?>/admin/predefined-boxes/create" class="btn btn-sm btn-zouza">
                    Créer le premier coffret prédéfini
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-admin align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width: 70px;">Visuel</th>
                            <th>Nom & Format</th>
                            <th>Composition des Pièces</th>
                            <th class="text-end" style="width: 140px;">Prix Calculé</th>
                            <th class="text-center" style="width: 110px;">Statut</th>
                            <th class="text-center" style="width: 90px;">Commandes</th>
                            <th class="text-end pe-4 text-nowrap" style="width: 200px;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $rootDir = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3); ?>
                        <?php foreach ($boxes as $b): ?>
                            <?php $hasOrders = ((int)($b['total_orders_count'] ?? 0) > 0); ?>
                            <tr>
                                <!-- Visuel -->
                                <td class="ps-4">
                                    <?php
                                    $ownPhotosCount = (!empty($b['image']) ? 1 : 0) + count($b['gallery_images'] ?? []);
                                    $thumbImage = '';
                                    $thumbCandidates = !empty($b['all_images'])
                                        ? $b['all_images']
                                        : array_filter([$b['image'] ?? '', $b['box_image'] ?? '']);
                                    foreach ($thumbCandidates as $cand) {
                                        if ($cand !== '' && file_exists($rootDir . '/uploads/boxes/' . $cand)) {
                                            $thumbImage = $cand;
                                            break;
                                        }
                                    }
                                    ?>
                                    <?php if ($thumbImage !== ''): ?>
                                        <div class="position-relative d-inline-block">
                                            <img src="<?= BASE_URL ?>/uploads/boxes/<?= e(rawurlencode($thumbImage)) ?>"
                                                 alt="<?= e($b['nom']) ?>"
                                                 class="admin-thumb shadow-sm"
                                                 onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder\' aria-hidden=\'true\'>&#127873;</div>';">
                                            <?php if ($ownPhotosCount > 1): ?>
                                                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-white" style="background-color: #B8532F; font-size: 0.65rem;" title="<?= $ownPhotosCount ?> photos configurées">
                                                    <?= $ownPhotosCount ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="admin-thumb-placeholder" aria-hidden="true" style="font-size: 1.3rem;">
                                            &#127873;
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Nom & Format -->
                                <td>
                                    <div class="fw-bold text-dark"><?= e($b['nom']) ?></div>
                                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                        <span class="badge badge-caramel rounded-pill small">
                                            <?= e($b['box_nom']) ?> &bull; <?= (int)$b['box_capacite'] ?> pièces
                                        </span>
                                        <code class="text-secondary small"><?= e($b['slug']) ?></code>
                                    </div>
                                    <?php if (!empty($b['description'])): ?>
                                        <small class="text-muted d-block mt-1"><?= e(mb_strimwidth($b['description'], 0, 75, '...')) ?></small>
                                    <?php endif; ?>
                                </td>

                                <!-- Composition -->
                                <td>
                                    <?php if (!empty($b['items'])): ?>
                                        <ul class="list-unstyled mb-0 small">
                                            <?php foreach ($b['items'] as $item): ?>
                                                <li class="d-flex align-items-center gap-1 mb-1">
                                                    <span class="badge bg-secondary rounded-pill px-2"><?= (int)$item['quantite'] ?>x</span>
                                                    <span class="text-dark"><?= e($item['product_nom']) ?></span>
                                                    <?php if ((int)$item['product_disponible'] !== 1): ?>
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill ms-1" title="Cette pièce est actuellement en rupture">Rupture</span>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic small">Composition vide</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Prix calculé via Money -->
                                <td class="text-end">
                                    <div class="price-highlight fs-6 text-nowrap">
                                        <?= Money::format((string)$b['prix_total']) ?>
                                    </div>
                                    <small class="text-muted text-nowrap">dont boîte <?= Money::format((string)($b['box_prix'] ?? '0.000')) ?></small>
                                </td>

                                <!-- Statut -->
                                <td class="text-center">
                                    <?php if ((int)$b['actif'] === 1): ?>
                                        <?php if ($b['is_available']): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill">
                                                Actif
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-1 rounded-pill" title="Une pièce incluse est indisponible">
                                                Pièce en rupture
                                            </span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-2 py-1 rounded-pill">
                                            Inactif
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- Commandes -->
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border rounded-pill px-2">
                                        <?= (int)($b['total_orders_count'] ?? 0) ?>
                                    </span>
                                </td>

                                <!-- Actions -->
                                <td class="text-end pe-4 text-nowrap">
                                    <div class="d-inline-flex gap-1">
                                        <!-- Bascule Actif / Inactif -->
                                        <form method="POST" action="<?= BASE_URL ?>/admin/predefined-boxes/toggle" style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$b['predefined_box_id'] ?>">
                                            <button type="submit" class="btn btn-sm <?= (int)$b['actif'] === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?>" title="<?= (int)$b['actif'] === 1 ? 'Désactiver le coffret' : 'Activer le coffret' ?>">
                                                <?= (int)$b['actif'] === 1 ? 'Désactiver' : 'Activer' ?>
                                            </button>
                                        </form>

                                        <!-- Modification -->
                                        <a href="<?= BASE_URL ?>/admin/predefined-boxes/edit?id=<?= (int)$b['predefined_box_id'] ?>" class="btn btn-sm btn-outline-primary" title="Modifier la composition">
                                            Modifier
                                        </a>

                                        <!-- Suppression sécurisée (désactivée si commandée) -->
                                        <form method="POST"
                                              action="<?= BASE_URL ?>/admin/predefined-boxes/delete"
                                              data-confirm-title="Supprimer le coffret prédéfini"
                                              data-confirm-message="Confirmez-vous la suppression définitive de ce coffret prédéfini ?"
                                              data-confirm-label="Supprimer"
                                              style="display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id" value="<?= (int)$b['predefined_box_id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" <?= $hasOrders ? 'disabled title="Impossible de supprimer : ce coffret a déjà été commandé. Désactivez-le pour le retirer de la vente."' : 'title="Supprimer définitivement ce coffret"' ?>>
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

