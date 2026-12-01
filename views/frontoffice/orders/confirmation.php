<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/" class="text-decoration-none text-zouza">Accueil</a></li>
        <li class="breadcrumb-item active" aria-current="page">Confirmation de commande</li>
    </ol>
</nav>

<div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white text-center mb-4 card-zouza">
    <div class="mb-3">
        <div class="display-3 text-success">&#10004;</div>
    </div>
    <h1 class="h3 fw-bold text-dark mb-2">Merci pour votre commande !</h1>
    <p class="text-muted mx-auto" style="max-width: 650px;">
        Votre commande a été enregistrée avec succès. Notre atelier artisanal prépare vos Zouzzas avec le plus grand soin.
    </p>

    <div class="d-inline-flex flex-wrap align-items-center justify-content-center gap-2 p-3 bg-light rounded-3 border mx-auto mt-2">
        <span class="text-muted">Référence de commande :</span>
        <strong class="fs-5 text-dark"><?= e($order['reference']) ?></strong>
    </div>
</div>

<div class="row g-4">
    <!-- Détails de la commande et du client -->
    <div class="col-lg-7">
        <div class="card card-zouza p-4 bg-white mb-4">
            <h2 class="h5 fw-bold text-dark mb-3 border-bottom pb-2">Informations de livraison</h2>

            <div class="row g-3">
                <div class="col-sm-6">
                    <span class="text-muted small d-block">Destinataire :</span>
                    <strong class="text-dark"><?= e($order['prenom_client'] . ' ' . $order['nom_client']) ?></strong>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted small d-block">Téléphone :</span>
                    <strong class="text-dark"><?= e($order['telephone']) ?></strong>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted small d-block">Email de confirmation :</span>
                    <span class="text-dark"><?= e($order['email']) ?></span>
                </div>
                <div class="col-sm-6">
                    <span class="text-muted small d-block">Mode de réception :</span>
                    <span class="badge bg-secondary">
                        <?= $order['type_livraison'] === 'a_emporter' ? '&#127978; Retrait en boutique' : '&#128666; Livraison à domicile' ?>
                    </span>
                </div>

                <?php if ($order['type_livraison'] === 'livraison'): ?>
                    <div class="col-12">
                        <span class="text-muted small d-block">Adresse de livraison :</span>
                        <div class="p-3 bg-light rounded-3 border">
                            <?= e($order['adresse']) ?><br>
                            <strong><?= e($order['ville']) ?></strong>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (!empty($order['notes'])): ?>
                    <div class="col-12">
                        <span class="text-muted small d-block">Instructions particulières :</span>
                        <div class="p-3 bg-light rounded-3 border fst-italic text-secondary">
                            <?= nl2br(e($order['notes'])) ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
            <h2 class="h5 fw-bold text-dark mb-3 border-bottom pb-2">Prochaines étapes</h2>
            <ol class="text-muted mb-0 ps-3">
                <li class="mb-2"><strong>Confirmation téléphonique :</strong> Notre équipe vous contactera brièvement au <strong><?= e($order['telephone']) ?></strong> pour valider l'heure de livraison ou de retrait.</li>
                <li class="mb-2"><strong>Préparation artisanale :</strong> Vos délices sont confectionnés à la commande pour une fraîcheur optimale.</li>
                <li><strong>Règlement :</strong> Le paiement de <strong><?= formatPrice($order['total']) ?></strong> sera effectué en espèces à la réception.</li>
            </ol>
        </div>
    </div>

    <!-- Récapitulatif des articles commandés -->
    <div class="col-lg-5">
        <div class="card card-zouza p-4 bg-white">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h2 class="h5 fw-bold text-dark mb-0">Articles commandés</h2>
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
                ?>
                <span class="status-badge status-<?= e($st) ?>"><?= e($stLabel) ?></span>
            </div>

            <div class="checkout-items-scroll mb-3" style="max-height: 290px; overflow-y: auto; overflow-x: hidden; padding-right: 4px;">
                <div class="list-group list-group-flush">
                    <?php foreach ($order['items'] as $item): ?>
                        <?php $itemType = $item['item_type'] ?? 'product'; ?>
                        <?php if ($itemType === 'predefined_box'): ?>
                            <div class="list-group-item px-0 py-3 d-flex align-items-start gap-3">
                                <div class="checkout-thumb" style="width: 48px; height: 48px; min-width: 48px; max-width: 48px; min-height: 48px; max-height: 48px; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 10px;">
                                    <?php if (!empty($item['predefined_box_image'])): ?>
                                        <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($item['predefined_box_image']) ?>"
                                             alt="<?= e($item['predefined_box_nom'] ?? $item['box_nom']) ?>"
                                             style="width: 100%; height: 100%; object-fit: cover; display: block;">
                                    <?php elseif (!empty($item['box_image'])): ?>
                                        <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($item['box_image']) ?>"
                                             alt="<?= e($item['predefined_box_nom'] ?? $item['box_nom']) ?>"
                                             style="width: 100%; height: 100%; object-fit: cover; display: block;">
                                    <?php else: ?>
                                        <span style="font-size: 1.25rem;">&#127873;</span>
                                    <?php endif; ?>
                                </div>

                                <div class="flex-grow-1" style="min-width: 0;">
                                    <div class="d-flex align-items-center flex-wrap gap-1 mb-1">
                                        <span class="fw-semibold text-dark small mb-0"><?= e($item['predefined_box_nom'] ?? $item['box_nom']) ?></span>
                                        <span class="badge badge-gold rounded-pill" style="font-size: 0.65rem;">
                                            Prédéfini
                                        </span>
                                        <span class="badge bg-light text-muted border" style="font-size: 0.65rem;">
                                            Format : <?= e($item['box_nom']) ?> (<?= (int)$item['box_capacite'] ?> pcs)
                                        </span>
                                    </div>
                                    <div class="small text-muted mb-1">
                                        <?php foreach (($item['flavors'] ?? []) as $f): ?>
                                            <span class="badge bg-light text-dark border me-1 mb-1" style="font-size: 0.70rem;">
                                                <strong><?= (int)$f['quantite'] ?>&times;</strong> <?= e($f['nom_saveur']) ?>
                                                <span class="text-success ms-1"><?= formatPrice($f['prix_unitaire']) ?></span>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                    <span class="text-muted small">
                                        <?= (int)$item['quantite'] ?> &times; <?= formatPrice($item['prix_unitaire']) ?>
                                    </span>
                                </div>

                                <div class="text-end fw-bold flex-shrink-0" style="color: #b86b35;">
                                    <?= formatPrice($item['sous_total']) ?>
                                </div>
                            </div>
                        <?php elseif ($itemType === 'custom_box'): ?>
                            <div class="list-group-item px-0 py-3 d-flex align-items-start gap-3">
                                <div class="checkout-thumb" style="width: 48px; height: 48px; min-width: 48px; max-width: 48px; min-height: 48px; max-height: 48px; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 10px;">
                                    <?php if (!empty($item['box_image'])): ?>
                                        <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($item['box_image']) ?>"
                                             alt="<?= e($item['box_nom']) ?>"
                                             style="width: 100%; height: 100%; object-fit: cover; display: block;">
                                    <?php else: ?>
                                        <span style="font-size: 1.25rem;">&#127852;</span>
                                    <?php endif; ?>
                                </div>

                                <div class="flex-grow-1" style="min-width: 0;">
                                    <div class="d-flex align-items-center gap-1 mb-1">
                                        <span class="fw-semibold text-dark small mb-0"><?= e($item['box_nom']) ?></span>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">
                                            <?= (int)$item['box_capacite'] ?> pcs (Sur-mesure)
                                        </span>
                                    </div>
                                    <div class="small text-muted mb-1">
                                        <?php foreach ($item['flavors'] as $f): ?>
                                            <span class="badge bg-light text-dark border me-1 mb-1" style="font-size: 0.70rem;">
                                                <strong><?= (int)$f['quantite'] ?>&times;</strong> <?= e($f['nom_saveur']) ?>
                                                <span class="text-success ms-1"><?= formatPrice($f['prix_unitaire']) ?></span>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                    <span class="text-muted small">
                                        <?= (int)$item['quantite'] ?> &times; <?= formatPrice($item['prix_unitaire']) ?>
                                    </span>
                                </div>

                                <div class="text-end fw-bold flex-shrink-0" style="color: #b86b35;">
                                    <?= formatPrice($item['sous_total']) ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="list-group-item px-0 py-3 d-flex align-items-center gap-3">
                                <div class="checkout-thumb" style="width: 48px; height: 48px; min-width: 48px; max-width: 48px; min-height: 48px; max-height: 48px; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 10px;">
                                    <?php if (!empty($item['product_image'])): ?>
                                        <img src="<?= BASE_URL ?>/uploads/products/<?= e($item['product_image']) ?>"
                                             alt="<?= e($item['product_nom']) ?>"
                                             style="width: 100%; height: 100%; object-fit: cover; display: block;">
                                    <?php else: ?>
                                        <span style="font-size: 1.25rem;">&#129367;</span>
                                    <?php endif; ?>
                                </div>

                                <div class="flex-grow-1" style="min-width: 0;">
                                    <div class="fw-semibold text-dark small mb-0"><?= e($item['product_nom']) ?></div>
                                    <span class="text-muted small">
                                        <?= (int)$item['quantite'] ?> &times; <?= formatPrice($item['prix_unitaire']) ?>
                                    </span>
                                </div>

                                <div class="text-end flex-shrink-0">
                                    <span class="price-highlight">
                                        <?= formatPrice($item['sous_total']) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php $orderBreakdown = Order::formatOrderBreakdown($order); ?>
            <div class="border-top pt-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Date :</span>
                    <span class="small text-dark"><?= date('d/m/Y à H:i', strtotime($order['date_commande'])) ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Sous-total articles :</span>
                    <span class="fw-semibold text-dark"><?= Money::format($orderBreakdown['sous_total']) ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Frais d'utilisation du site :</span>
                    <span class="fw-semibold text-dark"><?= Money::format($orderBreakdown['frais_service']) ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Frais de livraison :</span>
                    <span class="fw-semibold text-dark"><?= Money::format($orderBreakdown['frais_livraison']) ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                    <span class="fs-5 fw-bold text-dark">Total à payer :</span>
                    <span class="fs-4 price-highlight">
                        <?= Money::format($orderBreakdown['total']) ?>
                    </span>
                </div>
            </div>

            <div class="d-grid gap-2 mt-4">
                <a href="<?= BASE_URL ?>/orders/detail?ref=<?= urlencode((string)$order['reference']) ?><?= !empty($_GET['token']) ? '&token=' . urlencode((string)$_GET['token']) : '' ?>" class="btn btn-zouza py-2">
                    Consulter le détail de ma commande
                </a>
                <a href="<?= BASE_URL ?>/products" class="btn btn-outline-secondary py-2">
                    &larr; Découvrir d'autres délices
                </a>
            </div>
        </div>
    </div>
</div>
