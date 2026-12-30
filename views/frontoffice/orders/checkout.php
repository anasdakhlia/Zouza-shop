<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(Lang::url('/')) ?>" class="text-decoration-none text-zouza"><?= e(__('nav.home')) ?></a></li>
        <li class="breadcrumb-item"><a href="<?= e(Lang::url('/cart')) ?>" class="text-decoration-none text-zouza"><?= e(__('nav.cart')) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e(__('checkout.title')) ?></li>
    </ol>
</nav>

<div class="mb-4">
    <h1 class="h3 fw-bold text-dark mb-1"><?= e(__('checkout.title')) ?></h1>
    <p class="text-muted small mb-0"><?= e(__('checkout.subtitle')) ?></p>
</div>

<?php
$valPrenom        = $old['prenom'] ?? ($userData['prenom'] ?? '');
$valNom           = $old['nom'] ?? ($userData['nom'] ?? '');
$valEmail         = $old['email'] ?? ($userData['email'] ?? '');
$valTelephone     = $old['telephone'] ?? ($userData['telephone'] ?? '');
$valTypeLivraison = (($old['type_livraison'] ?? 'livraison') === 'a_emporter') ? 'a_emporter' : 'livraison';
$valAdresse       = $old['adresse'] ?? '';
$valVille         = $old['ville'] ?? 'Tunis';
$valNotes         = $old['notes'] ?? '';
$valWhatsappOptIn = !empty($old['whatsapp_opt_in']) ? '1' : '';

$calcSubtotal = $subtotal ?? ($summary['subtotal_decimal'] ?? null);
if ($calcSubtotal === null) {
    $subMillimes = 0;
    foreach (($items ?? []) as $it) {
        $subMillimes += Money::decimalToMillimes((string)($it['subtotal_decimal'] ?? $it['subtotal'] ?? '0.000'));
    }
    $calcSubtotal = Money::millimesToDecimal($subMillimes);
}
$calcDeliverySummary = $summaryDelivery ?? Cart::calculateOrderTotals((string)$calcSubtotal, 'livraison');
$calcPickupSummary   = $summaryPickup ?? Cart::calculateOrderTotals((string)$calcSubtotal, 'a_emporter');
$calcSummary         = ($valTypeLivraison === 'a_emporter')
    ? ($summary['is_pickup'] ?? false ? $summary : $calcPickupSummary)
    : ($summary ?? $calcDeliverySummary);

$subtotalDisplay    = $calcSummary['subtotal_decimal'];
$serviceFeeDisplay  = $calcSummary['service_fee_decimal'];
$deliveryFeeDisplay = $calcSummary['delivery_fee_decimal'];
$totalDisplay       = $calcSummary['total_decimal'];
?>

<div class="row g-4">
    <!-- Formulaire de commande (Gauche) -->
    <div class="col-lg-7">
        <form method="POST" action="<?= e(Lang::url('/checkout')) ?>" id="checkoutForm" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <!-- Bloc 1: Coordonnées du destinataire -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4 card-zouza">
                <h2 class="h5 fw-bold text-dark mb-3 d-flex align-items-center gap-2">
                    <span class="badge rounded-circle p-2 bg-zouza text-white">1</span>
                    Vos coordonnées
                </h2>

                <div class="row g-3">
                    <div class="col-sm-6">
                        <label for="prenom" class="form-label small fw-semibold">Prénom <span class="text-danger">*</span></label>
                        <input type="text"
                               id="prenom"
                               name="prenom"
                               class="form-control <?= !empty($errors['prenom']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valPrenom) ?>"
                               required
                               maxlength="100">
                        <?php if (!empty($errors['prenom'])): ?>
                            <div class="invalid-feedback"><?= e($errors['prenom']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-sm-6">
                        <label for="nom" class="form-label small fw-semibold">Nom <span class="text-danger">*</span></label>
                        <input type="text"
                               id="nom"
                               name="nom"
                               class="form-control <?= !empty($errors['nom']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valNom) ?>"
                               required
                               maxlength="100">
                        <?php if (!empty($errors['nom'])): ?>
                            <div class="invalid-feedback"><?= e($errors['nom']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-sm-6">
                        <label for="email" class="form-label small fw-semibold">Adresse email <span class="text-danger">*</span></label>
                        <input type="email"
                               id="email"
                               name="email"
                               class="form-control <?= !empty($errors['email']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valEmail) ?>"
                               required
                               maxlength="191">
                        <?php if (!empty($errors['email'])): ?>
                            <div class="invalid-feedback"><?= e($errors['email']) ?></div>
                        <?php endif; ?>
                        <div class="form-text small">Votre reçu de commande sera envoyé à cette adresse.</div>
                    </div>

                    <div class="col-sm-6">
                        <label for="telephone" class="form-label small fw-semibold">Numéro de téléphone <span class="text-danger">*</span></label>
                        <input type="tel"
                               id="telephone"
                               name="telephone"
                               class="form-control <?= !empty($errors['telephone']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valTelephone) ?>"
                               placeholder="+216 20 000 000"
                               required
                               maxlength="30">
                        <?php if (!empty($errors['telephone'])): ?>
                            <div class="invalid-feedback"><?= e($errors['telephone']) ?></div>
                        <?php endif; ?>
                        <div class="form-text small">Indispensable pour confirmer la livraison par téléphone.</div>
                    </div>
                </div>
            </div>

            <!-- Bloc 2: Mode de livraison et adresse -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4 card-zouza">
                <h2 class="h5 fw-bold text-dark mb-3 d-flex align-items-center gap-2">
                    <span class="badge rounded-circle p-2 bg-zouza text-white">2</span>
                    Mode de réception
                </h2>

                <div class="mb-3">
                    <div id="deliveryOptionCard" class="form-check p-3 border rounded-3 mb-2 <?= $valTypeLivraison === 'livraison' ? 'border-warning bg-light' : '' ?>">
                        <input class="form-check-input"
                               type="radio"
                               name="type_livraison"
                               id="type_livraison_home"
                               value="livraison"
                               <?= $valTypeLivraison === 'livraison' ? 'checked' : '' ?>
                               onchange="toggleDeliveryFields()">
                        <label class="form-check-label fw-semibold text-dark w-100" for="type_livraison_home" style="cursor: pointer;">
                            <span aria-hidden="true">&#128666;</span> Livraison à domicile
                            <span class="d-block small fw-normal text-muted">Livraison soignée et sécurisée à l'adresse de votre choix (<?= e($calcDeliverySummary['delivery_fee_format'] ?? Money::format(Cart::DELIVERY_FEE_DECIMAL)) ?>)</span>
                        </label>
                    </div>

                    <div id="pickupOptionCard" class="form-check p-3 border rounded-3 <?= $valTypeLivraison === 'a_emporter' ? 'border-warning bg-light' : '' ?>">
                        <input class="form-check-input"
                               type="radio"
                               name="type_livraison"
                               id="type_livraison_pickup"
                               value="a_emporter"
                               <?= $valTypeLivraison === 'a_emporter' ? 'checked' : '' ?>
                               onchange="toggleDeliveryFields()">
                        <label class="form-check-label fw-semibold text-dark w-100" for="type_livraison_pickup" style="cursor: pointer;">
                            <span aria-hidden="true">&#127978;</span> Retrait en atelier (À emporter)
                            <span class="d-block small fw-normal text-success">Retrait gratuit à notre atelier artisanal (0.000 DT)</span>
                        </label>
                    </div>
                    <?php if (!empty($errors['type_livraison'])): ?>
                        <div class="text-danger small mt-1"><?= e($errors['type_livraison']) ?></div>
                    <?php endif; ?>
                </div>

                <!-- Champs d'adresse conditionnels -->
                <div id="deliveryFieldsGroup">
                    <div class="row g-3">
                        <div class="col-sm-8">
                            <label for="adresse" class="form-label small fw-semibold">Adresse de livraison <span class="text-danger">*</span></label>
                            <input type="text"
                                   id="adresse"
                                   name="adresse"
                                   class="form-control <?= !empty($errors['adresse']) ? 'is-invalid' : '' ?>"
                                   value="<?= e($valAdresse) ?>"
                                   placeholder="Rue, numéro, bâtiment, appartement...">
                            <?php if (!empty($errors['adresse'])): ?>
                                <div class="invalid-feedback"><?= e($errors['adresse']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-sm-4">
                            <label for="ville" class="form-label small fw-semibold">Ville <span class="text-danger">*</span></label>
                            <input type="text"
                                   id="ville"
                                   name="ville"
                                   class="form-control <?= !empty($errors['ville']) ? 'is-invalid' : '' ?>"
                                   value="<?= e($valVille) ?>"
                                   placeholder="Tunis, Ariana, La Marsa...">
                            <?php if (!empty($errors['ville'])): ?>
                                <div class="invalid-feedback"><?= e($errors['ville']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bloc 3: Remarques éventuelles -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4 card-zouza">
                <h2 class="h5 fw-bold text-dark mb-3 d-flex align-items-center gap-2">
                    <span class="badge rounded-circle p-2 bg-zouza text-white">3</span>
                    Instructions particulières
                </h2>

                <div>
                    <label for="notes" class="form-label small fw-semibold">Remarques ou précisions (optionnel)</label>
                    <textarea id="notes"
                              name="notes"
                              rows="3"
                              class="form-control <?= !empty($errors['notes']) ? 'is-invalid' : '' ?>"
                              placeholder="Créneau horaire préféré, digicode, consigne pour l'emballage..."
                              maxlength="1000"><?= e($valNotes) ?></textarea>
                    <?php if (!empty($errors['notes'])): ?>
                        <div class="invalid-feedback"><?= e($errors['notes']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Bloc 4: Consentement explicite notifications WhatsApp (facultatif) -->
            <div class="card border-0 shadow-sm rounded-4 p-4 bg-white mb-4 card-zouza">
                <div class="form-check d-flex align-items-start gap-2 mb-0">
                    <input class="form-check-input mt-1 flex-shrink-0"
                           type="checkbox"
                           id="whatsapp_opt_in"
                           name="whatsapp_opt_in"
                           value="1"
                           <?= $valWhatsappOptIn === '1' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="whatsapp_opt_in">
                        <span class="fw-semibold text-dark d-block">
                            &#128172; Recevoir le suivi automatique de ma commande sur WhatsApp (facultatif)
                        </span>
                        <span class="d-block small text-muted mt-1">
                            En cochant cette case, vous acceptez de recevoir sur votre numéro de téléphone des notifications de statut
                            (confirmation, préparation, commande prête, livraison/retrait ou annulation) envoyées par
                            <strong>Sweet Zouzza — By Cyrine</strong> via WhatsApp Business Platform.
                            Aucun message publicitaire n'est envoyé et vous pouvez passer commande sans cocher cette option.
                        </span>
                    </label>
                </div>
            </div>

            <!-- Bouton de confirmation -->
            <div class="d-grid mb-4">
                <button type="submit" id="checkoutSubmitBtn" class="btn btn-zouza btn-lg fw-bold py-3 rounded-3 shadow-sm">
                    &#10004; Confirmer et enregistrer ma commande (<span id="checkoutSubmitTotal"><?= Money::format($totalDisplay) ?></span>)
                </button>
            </div>
        </form>
    </div>

    <!-- Récapitulatif du panier (Droite) -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white sticky-top card-zouza" style="top: 2rem;">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h3 class="h5 fw-bold text-dark mb-0">Récapitulatif de la commande</h3>
                <a href="<?= e(Lang::url('/cart')) ?>" class="btn btn-sm btn-outline-secondary"><?= e(__('checkout.back_cart')) ?></a>
            </div>

            <div class="checkout-items-scroll mb-3">
                <?php
                $rootDir = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3);
                $checkoutThumbSafe = static function (?string $filename, string $folder) use ($rootDir): ?string {
                    $clean = trim((string)$filename);
                    if ($clean === '') return null;
                    return file_exists($rootDir . '/uploads/' . $folder . '/' . $clean)
                        ? (BASE_URL . '/uploads/' . $folder . '/' . rawurlencode($clean))
                        : null;
                };
                ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($items as $item): ?>
                        <?php $itemType = $item['type'] ?? $item['item_type'] ?? 'product'; ?>
                        <?php if ($itemType === 'predefined_box'): ?>
                            <?php
                                $pb         = $item['predefined_box'] ?? [];
                                $pbName     = $item['nom'] ?? $item['predefined_box_nom'] ?? $pb['nom'] ?? $item['box_nom'] ?? 'Coffret prédéfini';
                                $pbBoxNom   = $item['box_nom'] ?? $pb['box_nom'] ?? '';
                                $pbBoxCap   = (int)($item['box_capacite'] ?? $pb['box_capacite'] ?? 0);
                                $pbPieces   = $item['items'] ?? $item['composition'] ?? [];
                                $pbThumbUrl = null;
                                $pbImgCands = array_merge(
                                    [$item['image'] ?? null],
                                    $pb['all_images'] ?? [],
                                    [$pb['image'] ?? null, $pb['box_image'] ?? null, $pb['box_image_2'] ?? null]
                                );
                                foreach ($pbImgCands as $pbImgCand) {
                                    $pbThumbUrl = $checkoutThumbSafe($pbImgCand, 'boxes');
                                    if ($pbThumbUrl !== null) break;
                                }
                            ?>
                            <div class="list-group-item px-0 py-3 d-flex align-items-start gap-3">
                                <div class="checkout-thumb">
                                    <?php if ($pbThumbUrl !== null): ?>
                                        <img src="<?= e($pbThumbUrl) ?>"
                                             alt="<?= e($pbName) ?>"
                                             onerror="this.onerror=null; this.parentElement.innerHTML='<span aria-hidden=\'true\' style=\'font-size:1.25rem;\'>&#127873;</span>';">
                                    <?php else: ?>
                                        <span aria-hidden="true" style="font-size: 1.25rem;">&#127873;</span>
                                    <?php endif; ?>
                                </div>

                                <div class="flex-grow-1" style="min-width: 0;">
                                    <div class="d-flex align-items-center flex-wrap gap-1 mb-1">
                                        <span class="fw-semibold text-dark small mb-0"><?= e($pbName) ?></span>
                                        <span class="badge badge-gold rounded-pill" style="font-size: 0.65rem;">
                                            Prédéfini
                                        </span>
                                        <?php if ($pbBoxNom !== '' || $pbBoxCap > 0): ?>
                                            <span class="badge bg-light text-muted border" style="font-size: 0.65rem;">
                                                <?= e($pbBoxNom) ?><?= $pbBoxCap > 0 ? ' (' . $pbBoxCap . ' pcs)' : '' ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-muted mb-1">
                                        <?php foreach ($pbPieces as $piece): ?>
                                            <span class="badge bg-light text-dark border me-1 mb-1 text-wrap text-start" style="font-size: 0.70rem;">
                                                <strong><?= (int)($piece['quantite'] ?? 0) ?>&times;</strong> <?= e($piece['nom'] ?? $piece['nom_saveur'] ?? $piece['product_nom'] ?? '') ?>
                                                <span class="text-success ms-1"><?= Money::format((string)($piece['prix_unitaire'] ?? '0.000')) ?></span>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                    <span class="text-muted small d-block">
                                        Format / boîte : <?= Money::format((string)($item['box_prix'] ?? '0.000')) ?>
                                    </span>
                                    <span class="text-muted small">
                                        <?= (int)($item['quantity'] ?? 1) ?> &times; <?= Money::format((string)($item['unit_price'] ?? '0.000')) ?>
                                    </span>
                                </div>

                                <div class="text-end price-highlight flex-shrink-0">
                                    <?= Money::format((string)($item['subtotal_decimal'] ?? $item['subtotal'] ?? '0.000')) ?>
                                </div>
                            </div>
                        <?php elseif ($itemType === 'custom_box'): ?>
                            <div class="list-group-item px-0 py-3 d-flex align-items-start gap-3">
                                <div class="checkout-thumb">
                                    <?php
                                        $cbThumbUrl = $checkoutThumbSafe($item['box']['image'] ?? null, 'boxes')
                                            ?? $checkoutThumbSafe($item['box']['image_2'] ?? null, 'boxes');
                                    ?>
                                    <?php if ($cbThumbUrl !== null): ?>
                                        <img src="<?= e($cbThumbUrl) ?>"
                                             alt="<?= e($item['box_nom']) ?>"
                                             onerror="this.onerror=null; this.parentElement.innerHTML='<span aria-hidden=\'true\' style=\'font-size:1.25rem;\'>&#127852;</span>';">
                                    <?php else: ?>
                                        <span aria-hidden="true" style="font-size: 1.25rem;">&#127852;</span>
                                    <?php endif; ?>
                                </div>

                                <div class="flex-grow-1" style="min-width: 0;">
                                    <div class="d-flex align-items-center flex-wrap gap-1 mb-1">
                                        <span class="fw-semibold text-dark small mb-0"><?= e($item['box_nom']) ?></span>
                                        <span class="badge badge-caramel rounded-pill" style="font-size: 0.68rem;">
                                            <?= (int)$item['box_capacite'] ?> pcs (Sur-mesure)
                                        </span>
                                    </div>
                                    <div class="small text-muted mb-1">
                                        <?php foreach (($item['pieces'] ?? $item['flavors'] ?? []) as $f): ?>
                                            <span class="badge bg-light text-dark border me-1 mb-1 text-wrap text-start" style="font-size: 0.70rem;">
                                                <strong><?= (int)$f['quantite'] ?>&times;</strong> <?= e($f['nom']) ?>
                                                <span class="text-success ms-1"><?= Money::format($f['prix_unitaire']) ?></span>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                    <span class="text-muted small d-block">
                                        Format / boîte : <?= Money::format((string)($item['box_prix'] ?? '0.000')) ?>
                                    </span>
                                    <span class="text-muted small">
                                        <?= (int)$item['quantity'] ?> &times; <?= Money::format($item['unit_price']) ?>
                                    </span>
                                </div>

                                <div class="text-end price-highlight flex-shrink-0">
                                    <?= Money::format($item['subtotal_decimal'] ?? $item['subtotal']) ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php
                                $prod         = $item['product'];
                                $prodThumbUrl = $checkoutThumbSafe($prod['image'] ?? null, 'products')
                                    ?? $checkoutThumbSafe($prod['image_2'] ?? null, 'products');
                            ?>
                            <div class="list-group-item px-0 py-3 d-flex align-items-center gap-3">
                                <div class="checkout-thumb">
                                    <?php if ($prodThumbUrl !== null): ?>
                                        <img src="<?= e($prodThumbUrl) ?>"
                                             alt="<?= e($prod['nom']) ?>"
                                             onerror="this.onerror=null; this.parentElement.innerHTML='<span aria-hidden=\'true\' style=\'font-size:1.25rem;\'>&#129367;</span>';">
                                    <?php else: ?>
                                        <span aria-hidden="true" style="font-size: 1.25rem;">&#129367;</span>
                                    <?php endif; ?>
                                </div>

                                <div class="flex-grow-1" style="min-width: 0;">
                                    <div class="fw-semibold text-dark small mb-0"><?= e($prod['nom']) ?></div>
                                    <span class="text-muted small">
                                        <?= (int)$item['quantity'] ?> &times; <?= Money::format((string)($prod['prix'] ?? '0.000')) ?>
                                    </span>
                                </div>

                                <div class="text-end price-highlight flex-shrink-0">
                                    <?= Money::format((string)($item['subtotal_decimal'] ?? $item['subtotal'] ?? '0.000')) ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="border-top pt-3"
                 id="checkoutPricingBox"
                 data-delivery-fee="<?= e(Money::format($calcDeliverySummary['delivery_fee_decimal'])) ?>"
                 data-delivery-total="<?= e(Money::format($calcDeliverySummary['total_decimal'])) ?>"
                 data-pickup-fee="Gratuit (0.000 DT)"
                 data-pickup-total="<?= e(Money::format($calcPickupSummary['total_decimal'])) ?>">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Sous-total articles :</span>
                    <span class="fw-semibold"><?= Money::format($subtotalDisplay) ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Frais service :</span>
                    <span class="fw-semibold"><?= Money::format($serviceFeeDisplay) ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted">Frais de livraison :</span>
                    <span class="fw-semibold <?= $valTypeLivraison === 'a_emporter' ? 'text-success' : '' ?>" id="checkoutDeliveryFeeDisplay">
                        <?= $valTypeLivraison === 'a_emporter' ? 'Gratuit (0.000 DT)' : Money::format($deliveryFeeDisplay) ?>
                    </span>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                    <span class="fs-5 fw-bold text-dark">Total à payer :</span>
                    <span class="fs-4 price-tag" id="checkoutTotalDisplay">
                        <?= Money::format($totalDisplay) ?>
                    </span>
                </div>
            </div>

            <div class="alert alert-light border rounded-3 mt-4 mb-0 small text-muted">
                <div class="d-flex gap-2">
                    <span>&#128176;</span>
                    <div>
                        <strong>Paiement à la livraison / au retrait</strong><br>
                        Le règlement s'effectue en espèces lors de la réception de votre commande.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleDeliveryFields() {
    const isPickup = document.getElementById('type_livraison_pickup').checked;
    const fieldsGroup = document.getElementById('deliveryFieldsGroup');
    const deliveryOptionCard = document.getElementById('deliveryOptionCard');
    const pickupOptionCard = document.getElementById('pickupOptionCard');
    const adresseInput = document.getElementById('adresse');
    const villeInput = document.getElementById('ville');

    const pricingBox = document.getElementById('checkoutPricingBox');
    const deliveryFeeEl = document.getElementById('checkoutDeliveryFeeDisplay');
    const totalEl = document.getElementById('checkoutTotalDisplay');
    const submitTotalEl = document.getElementById('checkoutSubmitTotal');

    if (isPickup) {
        fieldsGroup.style.display = 'none';
        if (deliveryOptionCard) deliveryOptionCard.classList.remove('border-warning', 'bg-light');
        if (pickupOptionCard) pickupOptionCard.classList.add('border-warning', 'bg-light');
        adresseInput.removeAttribute('required');
        villeInput.removeAttribute('required');

        if (pricingBox) {
            if (deliveryFeeEl) {
                deliveryFeeEl.textContent = pricingBox.dataset.pickupFee;
                deliveryFeeEl.classList.add('text-success');
            }
            if (totalEl) totalEl.textContent = pricingBox.dataset.pickupTotal;
            if (submitTotalEl) submitTotalEl.textContent = pricingBox.dataset.pickupTotal;
        }
    } else {
        fieldsGroup.style.display = 'block';
        if (deliveryOptionCard) deliveryOptionCard.classList.add('border-warning', 'bg-light');
        if (pickupOptionCard) pickupOptionCard.classList.remove('border-warning', 'bg-light');
        adresseInput.setAttribute('required', 'required');
        villeInput.setAttribute('required', 'required');

        if (pricingBox) {
            if (deliveryFeeEl) {
                deliveryFeeEl.textContent = pricingBox.dataset.deliveryFee;
                deliveryFeeEl.classList.remove('text-success');
            }
            if (totalEl) totalEl.textContent = pricingBox.dataset.deliveryTotal;
            if (submitTotalEl) submitTotalEl.textContent = pricingBox.dataset.deliveryTotal;
        }
    }
}

document.addEventListener('DOMContentLoaded', function () {
    toggleDeliveryFields();

    const checkoutForm = document.getElementById('checkoutForm');
    const submitBtn = document.getElementById('checkoutSubmitBtn');
    if (checkoutForm && submitBtn) {
        checkoutForm.addEventListener('submit', function (event) {
            if (checkoutForm.dataset.submitting === '1') {
                event.preventDefault();
                return;
            }
            checkoutForm.dataset.submitting = '1';
            submitBtn.disabled = true;
            submitBtn.textContent = 'Enregistrement de votre commande en cours...';
        });
    }
    if (window.ZouzaTracking) {
        window.ZouzaTracking.track('InitiateCheckout', {
            value: <?= json_encode((float)($totalWithDelivery ?? $subtotal ?? 0)) ?>,
            currency: 'TND'
        });
    }
});
</script>
