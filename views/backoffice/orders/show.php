<?php
    $hasCustomBox = false;
    $hasPredefinedBox = false;
    $hasProduct = false;
    if (!empty($order['items'])) {
        foreach ($order['items'] as $it) {
            $t = $it['item_type'] ?? 'product';
            if ($t === 'custom_box') {
                $hasCustomBox = true;
            } elseif ($t === 'predefined_box') {
                $hasPredefinedBox = true;
            } else {
                $hasProduct = true;
            }
        }
    }
    $hasAnyBox = $hasCustomBox || $hasPredefinedBox;
?>
<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin" class="text-decoration-none">Tableau de bord</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/admin/orders" class="text-decoration-none">Commandes</a></li>
        <li class="breadcrumb-item active" aria-current="page">Commande #<?= e($order['reference']) ?></li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h1 class="h3 fw-bold text-dark mb-1">Commande #<?= e($order['reference']) ?></h1>
            <?php if ($hasAnyBox && $hasProduct): ?>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 rounded-pill small">
                    &#127852; Commande Mixte
                </span>
            <?php elseif ($hasPredefinedBox && !$hasCustomBox): ?>
                <span class="badge badge-gold px-2 py-1 rounded-pill small">
                    &#127873; Coffrets Prédéfinis
                </span>
            <?php elseif ($hasAnyBox): ?>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 rounded-pill small">
                    &#127852; Coffrets de Zouza
                </span>
            <?php else: ?>
                <span class="badge bg-light text-muted border px-2 py-1 rounded-pill small">
                    Commande Classique
                </span>
            <?php endif; ?>
        </div>
        <p class="text-muted small mb-0">
            Enregistrée le <strong><?= date('d/m/Y à H:i', strtotime($order['date_commande'])) ?></strong>
        </p>
    </div>
    <div>
        <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-outline-secondary btn-sm">
            &larr; Retour à la liste
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Colonne Principale (Gauche) : Articles et Détails de livraison -->
    <div class="col-lg-8">
        <!-- Carte Articles Commandés -->
        <div class="card admin-card p-4 mb-4">
            <h2 class="h5 fw-bold text-dark mb-3 border-bottom pb-2">Articles commandés</h2>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-3">Produit</th>
                            <th class="text-center">Prix unitaire (figé)</th>
                            <th class="text-center">Quantité</th>
                            <th class="text-end pe-3">Sous-total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order['items'] as $item): ?>
                            <?php $itemType = $item['item_type'] ?? 'product'; ?>
                            <?php if ($itemType === 'predefined_box'): ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="d-flex align-items-start gap-3">
                                            <?php if (!empty($item['predefined_box_image'])): ?>
                                                <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($item['predefined_box_image']) ?>"
                                                     alt="<?= e($item['predefined_box_nom'] ?? $item['box_nom']) ?>"
                                                     class="rounded-3 border"
                                                     style="width: 48px; height: 48px; object-fit: cover;">
                                            <?php elseif (!empty($item['box_image'])): ?>
                                                <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($item['box_image']) ?>"
                                                     alt="<?= e($item['predefined_box_nom'] ?? $item['box_nom']) ?>"
                                                     class="rounded-3 border"
                                                     style="width: 48px; height: 48px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center text-muted"
                                                     style="width: 48px; height: 48px; font-size: 1.3rem;">
                                                    &#127873;
                                                </div>
                                            <?php endif; ?>
                                            <div class="flex-grow-1">
                                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                                    <span class="fw-semibold text-dark small mb-0">
                                                        <?= e($item['predefined_box_nom'] ?? $item['box_nom'] ?? 'Coffret prédéfini') ?>
                                                    </span>
                                                    <span class="badge badge-gold rounded-pill small">
                                                        &#127873; Coffret Prédéfini
                                                    </span>
                                                    <span class="badge bg-light text-muted border small">
                                                        Format : <?= e($item['box_nom']) ?> (<?= (int)$item['box_capacite'] ?> pièces)
                                                    </span>
                                                </div>

                                                <?php if (!empty($item['flavors'])): ?>
                                                    <div class="mt-2 flavor-breakdown-box">
                                                        <div class="text-muted fw-semibold mb-1" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px;">Composition détaillée (figée) :</div>
                                                        <div class="d-flex flex-wrap gap-1">
                                                            <?php foreach ($item['flavors'] as $f): ?>
                                                                <span class="flavor-item-tag">
                                                                    <strong><?= (int)$f['quantite'] ?>&times;</strong> <?= e($f['nom_saveur']) ?>
                                                                    <span class="text-success small ms-1">(<?= formatPrice($f['prix_unitaire']) ?>/pce &bull; <?= formatPrice($f['sous_total']) ?>)</span>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center fw-medium">
                                        <?= formatPrice($item['prix_unitaire']) ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-dark border px-3 py-2">
                                            &times; <?= (int)$item['quantite'] ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <span class="price-highlight">
                                            <?= formatPrice($item['sous_total']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php elseif ($itemType === 'custom_box'): ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="d-flex align-items-start gap-3">
                                            <?php if (!empty($item['box_image'])): ?>
                                                <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($item['box_image']) ?>"
                                                     alt="<?= e($item['box_nom']) ?>"
                                                     class="rounded-3 border"
                                                     style="width: 48px; height: 48px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center text-muted"
                                                     style="width: 48px; height: 48px; font-size: 1.3rem;">
                                                    &#127852;
                                                </div>
                                            <?php endif; ?>
                                            <div class="flex-grow-1">
                                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                                    <span class="fw-semibold text-dark small mb-0">
                                                        <?= e($item['box_nom'] ?? 'Coffret personnalisé') ?>
                                                    </span>
                                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle small">
                                                        Coffret <?= (int)$item['box_capacite'] ?> pièces (Sur-mesure)
                                                    </span>
                                                </div>

                                                <?php if (!empty($item['flavors'])): ?>
                                                    <div class="mt-2 flavor-breakdown-box">
                                                        <div class="text-muted fw-semibold mb-1" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px;">Composition détaillée :</div>
                                                        <div class="d-flex flex-wrap gap-1">
                                                            <?php foreach ($item['flavors'] as $f): ?>
                                                                <span class="flavor-item-tag">
                                                                    <strong><?= (int)$f['quantite'] ?>&times;</strong> <?= e($f['nom_saveur']) ?>
                                                                    <span class="text-success small ms-1">(<?= formatPrice($f['prix_unitaire']) ?>/pce &bull; <?= formatPrice($f['sous_total']) ?>)</span>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center fw-medium">
                                        <?= formatPrice($item['prix_unitaire']) ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-dark border px-3 py-2">
                                            &times; <?= (int)$item['quantite'] ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <span class="price-highlight">
                                            <?= formatPrice($item['sous_total']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <?php if (!empty($item['product_image'])): ?>
                                                <img src="<?= BASE_URL ?>/uploads/products/<?= e($item['product_image']) ?>"
                                                     alt="<?= e($item['product_nom']) ?>"
                                                     class="rounded-3 border"
                                                     style="width: 48px; height: 48px; object-fit: cover;">
                                            <?php else: ?>
                                                <div class="rounded-3 bg-light border d-flex align-items-center justify-content-center text-muted"
                                                     style="width: 48px; height: 48px; font-size: 1.3rem;">
                                                    &#129367;
                                                </div>
                                            <?php endif; ?>
                                            <div>
                                                <div class="fw-semibold text-dark small mb-0">
                                                    <?= e($item['product_nom'] ?? 'Produit inconnu') ?>
                                                </div>
                                                <span class="badge bg-light text-muted border small">
                                                    <?= e($item['category_name'] ?? 'Catégorie') ?>
                                                </span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center fw-medium">
                                        <?= formatPrice($item['prix_unitaire']) ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-dark border px-3 py-2">
                                            &times; <?= (int)$item['quantite'] ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <span class="price-highlight">
                                            <?= formatPrice($item['sous_total']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                    <?php $orderBreakdown = Order::formatOrderBreakdown($order); ?>
                    <tfoot class="border-top">
                        <tr>
                            <td colspan="3" class="text-end text-muted py-2">Sous-total articles :</td>
                            <td class="text-end pe-3 fw-semibold py-2">
                                <?= Money::format($orderBreakdown['sous_total']) ?>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-end text-muted py-2">Frais d'utilisation du site :</td>
                            <td class="text-end pe-3 fw-semibold py-2">
                                <?= Money::format($orderBreakdown['frais_service']) ?>
                            </td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-end text-muted py-2">Frais de livraison :</td>
                            <td class="text-end pe-3 fw-semibold py-2">
                                <?= Money::format($orderBreakdown['frais_livraison']) ?>
                            </td>
                        </tr>
                        <tr class="border-top">
                            <td colspan="3" class="text-end fw-bold py-3">Total à payer :</td>
                            <td class="text-end pe-3 fs-5 py-3">
                                <span class="price-highlight">
                                    <?= Money::format($orderBreakdown['total']) ?>
                                </span>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Carte Informations de Réception / Livraison -->
        <div class="card admin-card p-4">
            <h2 class="h5 fw-bold text-dark mb-3 border-bottom pb-2">Informations de livraison / retrait</h2>

            <div class="row g-3">
                <div class="col-sm-6">
                    <span class="text-muted small d-block">Mode de réception :</span>
                    <strong class="text-dark">
                        <?= $order['type_livraison'] === 'a_emporter' ? '&#127978; Retrait en atelier' : '&#128666; Livraison à domicile' ?>
                    </strong>
                </div>

                <?php if ($order['type_livraison'] === 'livraison'): ?>
                    <div class="col-sm-6">
                        <span class="text-muted small d-block">Ville :</span>
                        <strong class="text-dark"><?= e($order['ville'] ?? 'Non précisée') ?></strong>
                    </div>
                    <div class="col-12">
                        <span class="text-muted small d-block">Adresse complète de livraison :</span>
                        <div class="p-3 bg-light rounded-3 border mt-1">
                            <?= nl2br(e($order['adresse'] ?? 'Non précisée')) ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($order['notes'])): ?>
                    <div class="col-12">
                        <span class="text-muted small d-block">Instructions spéciales du client :</span>
                        <div class="p-3 bg-light rounded-3 border fst-italic text-secondary mt-1">
                            <?= nl2br(e($order['notes'])) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Colonne Latérale (Droite) : Gestion du Statut et Infos Client -->
    <div class="col-lg-4">
        <!-- Formulaire de Modification du Statut -->
        <div class="card admin-card p-4 mb-4">
            <h2 class="h5 fw-bold text-dark mb-3">Statut de la commande</h2>

            <div class="mb-3">
                <span class="text-muted small d-block mb-1">Statut actuel :</span>
                <?php
                    $st = $order['statut'];
                    $stLabel = match($st) {
                        'pending'   => 'En attente',
                        'confirmed' => 'Confirmée',
                        'preparing' => 'En préparation',
                        'ready'     => 'Prête',
                        'delivered' => 'Livrée',
                        'cancelled' => 'Annulée',
                        default     => ucfirst($st),
                    };
                    echo '<span class="status-badge status-' . e($st) . ' fs-6 px-3 py-2">' . e($stLabel) . '</span>';
                ?>
            </div>

            <form method="POST" action="<?= BASE_URL ?>/admin/orders/status">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="order_id" value="<?= (int)$order['order_id'] ?>">

                <div class="mb-3">
                    <label for="statut" class="form-label small fw-semibold">Modifier le statut :</label>
                    <select id="statut" name="statut" class="form-select form-select-sm" required>
                        <?php foreach ($allowedStatuses as $st): ?>
                            <option value="<?= e($st) ?>" <?= $order['statut'] === $st ? 'selected' : '' ?>>
                                <?= e($statusLabels[$st] ?? $st) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-zouza btn-sm w-100 py-2 fw-semibold">
                    &#10003; Mettre à jour le statut
                </button>
            </form>
        </div>

        <!-- Coordonnées Client -->
        <div class="card admin-card p-4">
            <h2 class="h5 fw-bold text-dark mb-3 border-bottom pb-2">Client</h2>

            <div class="mb-3">
                <span class="text-muted small d-block">Nom et prénom :</span>
                <strong class="text-dark fs-6"><?= e($order['prenom_client'] . ' ' . $order['nom_client']) ?></strong>
            </div>

            <div class="mb-3">
                <span class="text-muted small d-block">Téléphone :</span>
                <a href="tel:<?= e($order['telephone']) ?>" class="fw-semibold text-decoration-none price-highlight">
                    &#128222; <?= e($order['telephone']) ?>
                </a>
            </div>

            <div class="mb-3">
                <span class="text-muted small d-block">Email :</span>
                <a href="mailto:<?= e($order['email']) ?>" class="text-muted small text-decoration-none">
                    &#9993; <?= e($order['email']) ?>
                </a>
            </div>

            <div class="border-top pt-3">
                <span class="text-muted small d-block">Compte utilisateur :</span>
                <?php if (!empty($order['user_id'])): ?>
                    <span class="badge bg-success">Client inscrit (ID #<?= (int)$order['user_id'] ?>)</span>
                <?php else: ?>
                    <span class="badge bg-secondary">Commande invité (Sans compte)</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
