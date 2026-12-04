<?php
$lookupOld  = $lookupOld ?? [];
$lookupMode = $lookupMode ?? 'reference';
$orders     = $orders ?? [];
?>
<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/" class="text-decoration-none text-zouza">Accueil</a></li>
        <li class="breadcrumb-item active" aria-current="page">Mes Commandes &amp; Suivi</li>
    </ol>
</nav>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold text-dark mb-1">Suivi &amp; Historique de mes Commandes</h1>
        <p class="text-muted small mb-0">
            Retrouvez vos commandes précédentes ou consultez le suivi détaillé en temps réel, même sans compte client.
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if (Session::isAdmin()): ?>
            <a href="<?= BASE_URL ?>/admin/orders" class="btn btn-sm btn-zouza-caramel">
                Gestion Admin &rarr;
            </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/products" class="btn btn-sm btn-outline-secondary">
            Nouvelle commande &rarr;
        </a>
    </div>
</div>

<!-- 1. Formulaire sécurisé de recherche pour retrouver ses commandes sans compte -->
<div class="card card-zouza p-4 bg-white mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3 pb-2 border-bottom">
        <div>
            <h2 class="h5 fw-bold text-dark mb-1">&#128269; Retrouver une ou plusieurs commandes</h2>
            <p class="text-muted small mb-0">
                Vérification sécurisée avec les coordonnées utilisées lors du passage de commande.
            </p>
        </div>

        <ul class="nav nav-pills nav-pills-zouza flex-wrap gap-1" id="orderLookupTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $lookupMode !== 'history' ? 'active' : '' ?>"
                        id="tab-lookup-ref"
                        data-bs-toggle="pill"
                        data-bs-target="#pane-lookup-ref"
                        type="button"
                        role="tab"
                        aria-controls="pane-lookup-ref"
                        aria-selected="<?= $lookupMode !== 'history' ? 'true' : 'false' ?>">
                    Par référence
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $lookupMode === 'history' ? 'active' : '' ?>"
                        id="tab-lookup-history"
                        data-bs-toggle="pill"
                        data-bs-target="#pane-lookup-history"
                        type="button"
                        role="tab"
                        aria-controls="pane-lookup-history"
                        aria-selected="<?= $lookupMode === 'history' ? 'true' : 'false' ?>">
                    Toutes mes commandes
                </button>
            </li>
        </ul>
    </div>

    <div class="tab-content" id="orderLookupTabContent">
        <!-- Onglet 1 : Référence + Email ou Téléphone -->
        <div class="tab-pane fade <?= $lookupMode !== 'history' ? 'show active' : '' ?>"
             id="pane-lookup-ref"
             role="tabpanel"
             aria-labelledby="tab-lookup-ref">
            <form method="POST" action="<?= BASE_URL ?>/orders/lookup" class="row g-3 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="lookup_type" value="reference">

                <div class="col-md-4">
                    <label for="lookup_reference" class="form-label small fw-semibold">Référence de commande <span class="text-danger">*</span></label>
                    <input type="text"
                           id="lookup_reference"
                           name="reference"
                           class="form-control"
                           placeholder="Ex: ZS-20261114-6069"
                           value="<?= e($lookupOld['reference'] ?? '') ?>"
                           maxlength="40"
                           required>
                </div>

                <div class="col-md-5">
                    <label for="lookup_contact" class="form-label small fw-semibold">Email ou numéro de téléphone <span class="text-danger">*</span></label>
                    <input type="text"
                           id="lookup_contact"
                           name="contact"
                           class="form-control"
                           placeholder="Ex: nom@exemple.com ou 20 000 000"
                           value="<?= e($lookupOld['contact'] ?? '') ?>"
                           maxlength="191"
                           required>
                </div>

                <div class="col-md-3 d-grid">
                    <button type="submit" class="btn btn-zouza">
                        Consulter cette commande &rarr;
                    </button>
                </div>
            </form>
        </div>

        <!-- Onglet 2 : Retrouver tout l'historique par Email + Téléphone -->
        <div class="tab-pane fade <?= $lookupMode === 'history' ? 'show active' : '' ?>"
             id="pane-lookup-history"
             role="tabpanel"
             aria-labelledby="tab-lookup-history">
            <form method="POST" action="<?= BASE_URL ?>/orders/lookup" class="row g-3 align-items-end">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="lookup_type" value="history">

                <div class="col-md-5">
                    <label for="lookup_email" class="form-label small fw-semibold">Adresse email de commande <span class="text-danger">*</span></label>
                    <input type="email"
                           id="lookup_email"
                           name="email"
                           class="form-control"
                           placeholder="nom@exemple.com"
                           value="<?= e($lookupOld['email'] ?? '') ?>"
                           maxlength="191"
                           required>
                </div>

                <div class="col-md-4">
                    <label for="lookup_telephone" class="form-label small fw-semibold">Numéro de téléphone <span class="text-danger">*</span></label>
                    <input type="tel"
                           id="lookup_telephone"
                           name="telephone"
                           class="form-control"
                           placeholder="+216 20 000 000"
                           value="<?= e($lookupOld['telephone'] ?? '') ?>"
                           maxlength="30"
                           required>
                </div>

                <div class="col-md-3 d-grid">
                    <button type="submit" class="btn btn-zouza-caramel">
                        Retrouver mon historique &rarr;
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 2. Liste des commandes retrouvées / mémorisées sur cet appareil -->
<?php if (empty($orders)): ?>
    <div class="card card-zouza p-4 p-md-5 text-center my-4 bg-white">
        <div class="py-3">
            <div class="display-4 mb-3 text-muted">&#128220;</div>
            <h2 class="h4 text-dark mb-2">Aucune commande mémorisée sur cet appareil</h2>
            <p class="text-muted mb-4 mx-auto" style="max-width: 560px;">
                Vos commandes passées depuis ce navigateur apparaîtront automatiquement ici.
                Si vous avez commandé depuis un autre appareil ou effacé vos cookies, utilisez le formulaire ci-dessus pour les retrouver en un instant.
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="<?= BASE_URL ?>/products" class="btn btn-zouza px-4 py-2">
                    Découvrir nos Zouzzas artisanales &rarr;
                </a>
                <a href="<?= BASE_URL ?>/boxes" class="btn btn-zouza-outline px-4 py-2">
                    Composer un coffret
                </a>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="card card-zouza overflow-hidden bg-white">
        <div class="p-3 px-4 border-bottom bg-light d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="fw-bold text-dark">
                Mes commandes enregistrées (<?= count($orders) ?>)
            </div>
            <?php if (!Session::isAdmin()): ?>
                <form method="POST"
                      action="<?= BASE_URL ?>/orders/forget"
                      data-confirm-title="Effacer l'historique local"
                      data-confirm-message="Effacer la liste mémorisée sur cet appareil ? Vos commandes resteront enregistrées chez Sweet Zouzza et accessibles via recherche."
                      data-confirm-label="Effacer">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        Effacer cet historique local
                    </button>
                </form>
            <?php endif; ?>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Référence</th>
                        <th>Date de commande</th>
                        <th>Mode</th>
                        <th class="text-center">Articles</th>
                        <th>Montant total</th>
                        <th class="text-center">Statut</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $ord): ?>
                        <?php
                            $st = (string)$ord['statut'];
                            $stLabel = Order::STATUS_LABELS[$st] ?? ucfirst($st);
                            $statusBadge = '<span class="status-badge status-' . e($st) . '">' . e($stLabel) . '</span>';

                            $deliveryLabel = (($ord['type_livraison'] ?? 'livraison') === 'a_emporter')
                                ? '<span class="badge bg-light text-dark border">&#127978; Retrait</span>'
                                : '<span class="badge bg-light text-dark border">&#128666; Livraison</span>';

                            $customBoxesCount     = (int)($ord['custom_boxes_count'] ?? 0);
                            $predefinedBoxesCount = (int)($ord['predefined_boxes_count'] ?? 0);
                            $totalBoxesCount      = $customBoxesCount + $predefinedBoxesCount;
                            $productsCount        = (int)($ord['products_count'] ?? 0);

                            $ordToken  = trim((string)($ord['resolved_token'] ?? $ord['tracking_token'] ?? ''));
                            $detailUrl = BASE_URL . '/orders/detail?ref=' . urlencode((string)$ord['reference']);
                            if ($ordToken !== '') {
                                $detailUrl .= '&token=' . urlencode($ordToken);
                            }
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    <a href="<?= e($detailUrl) ?>" class="fw-bold text-dark text-decoration-none">
                                        <?= e($ord['reference']) ?>
                                    </a>
                                    <?php if ($totalBoxesCount > 0 && $productsCount > 0): ?>
                                        <span class="badge badge-caramel rounded-pill" style="font-size: 0.68rem;">
                                            <span aria-hidden="true">&#127852;</span> Mixte
                                        </span>
                                    <?php elseif ($predefinedBoxesCount > 0 && $customBoxesCount === 0): ?>
                                        <span class="badge badge-gold rounded-pill" style="font-size: 0.68rem;">
                                            Coffret Prédéfini
                                        </span>
                                    <?php elseif ($totalBoxesCount > 0): ?>
                                        <span class="badge badge-caramel rounded-pill" style="font-size: 0.68rem;">
                                            Coffret
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="small text-dark"><?= date('d/m/Y à H:i', strtotime((string)$ord['date_commande'])) ?></span>
                            </td>
                            <td>
                                <?= $deliveryLabel ?>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill bg-light text-dark border">
                                    <?= (int)$ord['items_count'] ?> ligne(s)
                                </span>
                                <?php if ($totalBoxesCount > 0): ?>
                                    <small class="d-block text-muted" style="font-size: 0.70rem;">
                                        dont <?= $totalBoxesCount ?> coffret(s)
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="price-highlight d-block">
                                    <?= Money::format((string)$ord['total']) ?>
                                </span>
                                <?php if (isset($ord['sous_total'])): ?>
                                    <small class="text-muted d-block" style="font-size: 0.72rem;">
                                        Articles : <?= Money::format((string)$ord['sous_total']) ?> &bull; Service : <?= Money::format((string)($ord['frais_service'] ?? '0.000')) ?> &bull; Livraison : <?= Money::format((string)($ord['frais_livraison'] ?? '0.000')) ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?= $statusBadge ?>
                            </td>
                            <td class="text-end pe-4">
                                <a href="<?= e($detailUrl) ?>" class="btn btn-sm btn-zouza-outline">
                                    Suivre / Détails &rarr;
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
