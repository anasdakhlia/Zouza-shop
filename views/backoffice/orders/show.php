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
                <span class="badge badge-caramel px-2 py-1 rounded-pill small">
                    &#127852; Commande Mixte
                </span>
            <?php elseif ($hasPredefinedBox && !$hasCustomBox): ?>
                <span class="badge badge-gold px-2 py-1 rounded-pill small">
                    &#127873; Coffrets Prédéfinis
                </span>
            <?php elseif ($hasAnyBox): ?>
                <span class="badge badge-caramel px-2 py-1 rounded-pill small">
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
                    <?php
                    $rootDir = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3);
                    $adminThumbSafe = static function (?string $filename, string $folder) use ($rootDir): ?string {
                        $clean = trim((string)$filename);
                        if ($clean === '') return null;
                        return file_exists($rootDir . '/uploads/' . $folder . '/' . $clean)
                            ? (BASE_URL . '/uploads/' . $folder . '/' . rawurlencode($clean))
                            : null;
                    };
                    ?>
                    <tbody>
                        <?php foreach ($order['items'] as $item): ?>
                            <?php $itemType = $item['item_type'] ?? 'product'; ?>
                            <?php if ($itemType === 'predefined_box'): ?>
                                <?php
                                    $pbShowThumb = $adminThumbSafe($item['predefined_box_image'] ?? null, 'boxes')
                                                ?? $adminThumbSafe($item['box_image'] ?? null, 'boxes')
                                                ?? $adminThumbSafe($item['box_image_2'] ?? null, 'boxes');
                                ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="d-flex align-items-start gap-3">
                                            <?php if ($pbShowThumb !== null): ?>
                                                <img src="<?= e($pbShowThumb) ?>"
                                                     alt="<?= e($item['predefined_box_nom'] ?? $item['box_nom']) ?>"
                                                     class="admin-thumb"
                                                     onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder\' aria-hidden=\'true\'>&#127873;</div>';">
                                            <?php else: ?>
                                                <div class="admin-thumb-placeholder" aria-hidden="true" style="font-size: 1.3rem;">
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
                                                    <?php if (Money::decimalToMillimes((string)($item['box_prix'] ?? '0.000')) > 0): ?>
                                                        <span class="badge bg-light text-dark border small">
                                                            Boîte : <?= Money::format((string)$item['box_prix']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>

                                                <?php if (!empty($item['flavors'])): ?>
                                                    <div class="mt-2 flavor-breakdown-box">
                                                        <div class="text-muted fw-semibold mb-1" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px;">Composition détaillée (figée) :</div>
                                                        <div class="d-flex flex-wrap gap-1">
                                                            <?php foreach ($item['flavors'] as $f): ?>
                                                                <span class="flavor-item-tag">
                                                                    <strong><?= (int)$f['quantite'] ?>&times;</strong> <?= e($f['nom_saveur']) ?>
                                                                    <span class="text-success small ms-1">(<?= Money::format((string)($f['prix_unitaire'] ?? '0.000')) ?>/pce &bull; <?= Money::format((string)($f['sous_total'] ?? '0.000')) ?>)</span>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center fw-medium">
                                        <?= Money::format((string)($item['prix_unitaire'] ?? '0.000')) ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-dark border px-3 py-2">
                                            &times; <?= (int)$item['quantite'] ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <span class="price-highlight">
                                            <?= Money::format((string)($item['sous_total'] ?? '0.000')) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php elseif ($itemType === 'custom_box'): ?>
                                <?php
                                    $cbShowThumb = $adminThumbSafe($item['box_image'] ?? null, 'boxes')
                                                ?? $adminThumbSafe($item['box_image_2'] ?? null, 'boxes');
                                ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="d-flex align-items-start gap-3">
                                            <?php if ($cbShowThumb !== null): ?>
                                                <img src="<?= e($cbShowThumb) ?>"
                                                     alt="<?= e($item['box_nom']) ?>"
                                                     class="admin-thumb"
                                                     onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder\' aria-hidden=\'true\'>&#127852;</div>';">
                                            <?php else: ?>
                                                <div class="admin-thumb-placeholder" aria-hidden="true" style="font-size: 1.3rem;">
                                                    &#127852;
                                                </div>
                                            <?php endif; ?>
                                            <div class="flex-grow-1">
                                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                                    <span class="fw-semibold text-dark small mb-0">
                                                        <?= e($item['box_nom'] ?? 'Coffret personnalisé') ?>
                                                    </span>
                                                    <span class="badge badge-caramel rounded-pill small">
                                                        Coffret <?= (int)$item['box_capacite'] ?> pièces (Sur-mesure)
                                                    </span>
                                                    <?php if (Money::decimalToMillimes((string)($item['box_prix'] ?? '0.000')) > 0): ?>
                                                        <span class="badge bg-light text-dark border small">
                                                            Boîte : <?= Money::format((string)$item['box_prix']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>

                                                <?php if (!empty($item['flavors'])): ?>
                                                    <div class="mt-2 flavor-breakdown-box">
                                                        <div class="text-muted fw-semibold mb-1" style="font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px;">Composition détaillée :</div>
                                                        <div class="d-flex flex-wrap gap-1">
                                                            <?php foreach ($item['flavors'] as $f): ?>
                                                                <span class="flavor-item-tag">
                                                                    <strong><?= (int)$f['quantite'] ?>&times;</strong> <?= e($f['nom_saveur']) ?>
                                                                    <span class="text-success small ms-1">(<?= Money::format((string)($f['prix_unitaire'] ?? '0.000')) ?>/pce &bull; <?= Money::format((string)($f['sous_total'] ?? '0.000')) ?>)</span>
                                                                </span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center fw-medium">
                                        <?= Money::format((string)($item['prix_unitaire'] ?? '0.000')) ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-dark border px-3 py-2">
                                            &times; <?= (int)$item['quantite'] ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <span class="price-highlight">
                                            <?= Money::format((string)($item['sous_total'] ?? '0.000')) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php
                                    $prodShowThumb = $adminThumbSafe($item['product_image'] ?? null, 'products')
                                                  ?? $adminThumbSafe($item['product_image_2'] ?? null, 'products');
                                ?>
                                <tr>
                                    <td class="ps-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <?php if ($prodShowThumb !== null): ?>
                                                <img src="<?= e($prodShowThumb) ?>"
                                                     alt="<?= e($item['product_nom']) ?>"
                                                     class="admin-thumb"
                                                     onerror="this.onerror=null; this.outerHTML='<div class=\'admin-thumb-placeholder\' aria-hidden=\'true\'>&#129367;</div>';">
                                            <?php else: ?>
                                                <div class="admin-thumb-placeholder" aria-hidden="true" style="font-size: 1.3rem;">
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
                                        <?= Money::format((string)($item['prix_unitaire'] ?? '0.000')) ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill bg-light text-dark border px-3 py-2">
                                            &times; <?= (int)$item['quantite'] ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <span class="price-highlight">
                                            <?= Money::format((string)($item['sous_total'] ?? '0.000')) ?>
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
                            <td colspan="3" class="text-end text-muted py-2">Frais service :</td>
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
                    $st = (string)$order['statut'];
                    $stLabel = $statusLabels[$st] ?? Order::STATUS_LABELS[$st] ?? ucfirst($st);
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
        <div class="card admin-card p-4 mb-4">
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

        <!-- Consentement & Notifications WhatsApp (Phase C) -->
        <div class="card admin-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                <h2 class="h6 fw-bold text-dark mb-0">&#128172; Notifications WhatsApp</h2>
                <a href="<?= BASE_URL ?>/admin/settings/whatsapp" class="small text-decoration-none">Configurer &rarr;</a>
            </div>

            <div class="mb-3">
                <span class="text-muted small d-block mb-1">Consentement client (opt-in) :</span>
                <?php if (!array_key_exists('whatsapp_opt_in', $order)): ?>
                    <span class="badge bg-light text-muted border">En attente migration SQL Phase C</span>
                <?php elseif ((int)$order['whatsapp_opt_in'] === 1): ?>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                        &#10003; Accepté
                        <?php if (!empty($order['whatsapp_opt_in_at'])): ?>
                            (<?= date('d/m/Y H:i', strtotime((string)$order['whatsapp_opt_in_at'])) ?>)
                        <?php endif; ?>
                    </span>
                <?php else: ?>
                    <span class="badge bg-secondary-subtle text-secondary border">Non accordé</span>
                <?php endif; ?>
            </div>

            <?php if (empty($whatsappNotifications)): ?>
                <p class="small text-muted mb-0">Aucune notification enregistrée pour cette commande.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($whatsappNotifications as $wn): ?>
                        <?php
                            $nSt   = (string)$wn['status'];
                            $nLbl  = WhatsAppNotification::STATUS_LABELS[$nSt] ?? $nSt;
                            $badge = match ($nSt) {
                                'sent'      => 'bg-success-subtle text-success border border-success-subtle',
                                'failed'    => 'bg-danger-subtle text-danger border border-danger-subtle',
                                'pending'   => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                'simulated' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                                default     => 'bg-secondary-subtle text-secondary border',
                            };
                        ?>
                        <div class="p-2 rounded-3 border bg-light small">
                            <div class="d-flex justify-content-between align-items-center gap-1 mb-1">
                                <strong><?= e($statusLabels[$wn['event_status']] ?? $wn['event_status']) ?></strong>
                                <span class="badge <?= $badge ?>"><?= e($nLbl) ?></span>
                            </div>
                            <div class="text-muted" style="font-size: 0.74rem;">
                                Modèle : <code><?= e($wn['template_name']) ?></code> &bull; Tentatives : <?= (int)$wn['attempts'] ?>/<?= (int)$wn['max_attempts'] ?>
                            </div>
                            <?php if (!empty($wn['meta_message_id'])): ?>
                                <div class="text-truncate text-success" style="font-size: 0.72rem;" title="<?= e($wn['meta_message_id']) ?>">
                                    ID Meta : <code><?= e($wn['meta_message_id']) ?></code>
                                    <?php if (!empty($wn['delivery_status'])): ?>
                                        (<?= e($wn['delivery_status']) ?>)
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($wn['error_message'])): ?>
                                <div class="text-muted mt-1" style="font-size: 0.72rem;"><?= e($wn['error_message']) ?></div>
                            <?php endif; ?>
                            <?php if ($nSt === 'failed'): ?>
                                <form method="POST" action="<?= BASE_URL ?>/admin/settings/whatsapp/retry" class="mt-2">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="notification_id" value="<?= (int)$wn['notification_id'] ?>">
                                    <input type="hidden" name="return_to" value="order">
                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size: 0.72rem;">
                                        &#8635; Relancer
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
