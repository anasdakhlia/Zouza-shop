<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/" class="text-decoration-none text-zouza">Accueil</a></li>
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/cart" class="text-decoration-none text-zouza">Mon Panier</a></li>
        <li class="breadcrumb-item active" aria-current="page">Validation de commande</li>
    </ol>
</nav>

<div class="mb-4">
    <h1 class="h3 fw-bold text-dark mb-1">Finaliser ma commande</h1>
    <p class="text-muted small mb-0">Renseignez vos coordonnées pour la préparation et la livraison de vos Zouzzas artisanales.</p>
</div>

<?php
$valPrenom        = $old['prenom'] ?? ($userData['prenom'] ?? '');
$valNom           = $old['nom'] ?? ($userData['nom'] ?? '');
$valEmail         = $old['email'] ?? ($userData['email'] ?? '');
$valTelephone     = $old['telephone'] ?? ($userData['telephone'] ?? '');
$valTypeLivraison = $old['type_livraison'] ?? 'livraison';
$valAdresse       = $old['adresse'] ?? '';
$valVille         = $old['ville'] ?? 'Tunis';
$valNotes         = $old['notes'] ?? '';

$calcSubtotal = $subtotal ?? ($summary['subtotal_decimal'] ?? null);
if ($calcSubtotal === null) {
    $subMillimes = 0;
    foreach (($items ?? []) as $it) {
        $subMillimes += Money::decimalToMillimes((string)($it['subtotal_decimal'] ?? $it['subtotal'] ?? '0.000'));
    }
    $calcSummary = Cart::calculateOrderTotals(Money::millimesToDecimal($subMillimes));
} else {
    $calcSummary = $summary ?? Cart::calculateOrderTotals($calcSubtotal);
}
$subtotalDisplay    = $calcSummary['subtotal_decimal'];
$serviceFeeDisplay  = $calcSummary['service_fee_decimal'];
$deliveryFeeDisplay = $calcSummary['delivery_fee_decimal'];
$totalDisplay       = $calcSummary['total_decimal'];
?>

<div class="row g-4">
    <!-- Formulaire de commande (Gauche) -->
    <div class="col-lg-7">
        <form method="POST" action="<?= BASE_URL ?>/checkout" novalidate>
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
                    <div class="form-check p-3 border rounded-3 mb-2 <?= $valTypeLivraison === 'livraison' ? 'border-warning bg-light' : '' ?>">
                        <input class="form-check-input"
                               type="radio"
                               name="type_livraison"
                               id="type_livraison_home"
                               value="livraison"
                               <?= $valTypeLivraison === 'livraison' ? 'checked' : '' ?>
                               onchange="toggleDeliveryFields()">
                        <label class="form-check-label fw-semibold text-dark w-100" for="type_livraison_home">
                            &#128666; Livraison à domicile
                            <span class="d-block small fw-normal text-muted">Livraison soignée et sécurisée à l'adresse de votre choix</span>
                        </label>
                    </div>

                    <div class="form-check p-3 border rounded-3 <?= $valTypeLivraison === 'a_emporter' ? 'border-warning bg-light' : '' ?>">
                        <input class="form-check-input"
                               type="radio"
                               name="type_livraison"
                               id="type_livraison_pickup"
                               value="a_emporter"
                               <?= $valTypeLivraison === 'a_emporter' ? 'checked' : '' ?>
                               onchange="toggleDeliveryFields()">
                        <label class="form-check-label fw-semibold text-dark w-100" for="type_livraison_pickup">
                            &#127978; Retrait en atelier (À emporter)
                            <span class="d-block small fw-normal text-muted">Retrait gratuit à notre atelier artisanal</span>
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

            <!-- Bouton de confirmation -->
            <div class="d-grid mb-4">
                <button type="submit" class="btn btn-zouza btn-lg fw-bold py-3 rounded-3 shadow-sm">
                    &#10004; Confirmer et enregistrer ma commande (<?= Money::format($totalDisplay) ?>)
                </button>
            </div>
        </form>
    </div>

    <!-- Récapitulatif du panier (Droite) -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 p-4 bg-white sticky-top card-zouza" style="top: 2rem;">
            <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                <h3 class="h5 fw-bold text-dark mb-0">Récapitulatif de la commande</h3>
                <a href="<?= BASE_URL ?>/cart" class="btn btn-sm btn-outline-secondary">Modifier</a>
            </div>

            <div class="checkout-items-scroll mb-3" style="max-height: 290px; overflow-y: auto; overflow-x: hidden; padding-right: 4px;">
                <div class="list-group list-group-flush">
                    <?php foreach ($items as $item): ?>
                        <?php $itemType = $item['type'] ?? $item['item_type'] ?? 'product'; ?>
                        <?php if ($itemType === 'predefined_box'): ?>
                            <?php $pb = $item['predefined_box'] ?? []; ?>
                            <div class="list-group-item px-0 py-3 d-flex align-items-start gap-3">
                                <div class="checkout-thumb" style="width: 48px; height: 48px; min-width: 48px; max-width: 48px; min-height: 48px; max-height: 48px; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 10px;">
                                    <?php $pbThumb = $item['image'] ?? $pb['all_images'][0] ?? $pb['image'] ?? $pb['box_image'] ?? $pb['box_image_2'] ?? null; ?>
                                    <?php if (!empty($pbThumb)): ?>
                                        <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($pbThumb) ?>"
                                             alt="<?= e($item['predefined_box_nom']) ?>"
                                             style="width: 100%; height: 100%; object-fit: cover; display: block;">
                                    <?php else: ?>
                                        <span style="font-size: 1.25rem;">&#127873;</span>
                                    <?php endif; ?>
                                </div>

                                <div class="flex-grow-1" style="min-width: 0;">
                                    <div class="d-flex align-items-center flex-wrap gap-1 mb-1">
                                        <span class="fw-semibold text-dark small mb-0"><?= e($item['predefined_box_nom']) ?></span>
                                        <span class="badge badge-gold rounded-pill" style="font-size: 0.65rem;">
                                            Prédéfini
                                        </span>
                                        <span class="badge bg-light text-muted border" style="font-size: 0.65rem;">
                                            <?= e($item['box_nom']) ?> (<?= (int)$item['box_capacite'] ?> pcs)
                                        </span>
                                    </div>
                                    <div class="small text-muted mb-1">
                                        <?php foreach (($item['items'] ?? []) as $piece): ?>
                                            <span class="badge bg-light text-dark border me-1 mb-1" style="font-size: 0.70rem;">
                                                <strong><?= (int)$piece['quantite'] ?>&times;</strong> <?= e($piece['nom']) ?>
                                                <span class="text-success ms-1"><?= Money::format($piece['prix_unitaire']) ?></span>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                    <span class="text-muted small">
                                        <?= (int)$item['quantity'] ?> &times; <?= Money::format($item['unit_price']) ?>
                                    </span>
                                </div>

                                <div class="text-end fw-bold flex-shrink-0" style="color: #b86b35;">
                                    <?= Money::format($item['subtotal_decimal'] ?? $item['subtotal']) ?>
                                </div>
                            </div>
                        <?php elseif ($itemType === 'custom_box'): ?>
                            <div class="list-group-item px-0 py-3 d-flex align-items-start gap-3">
                                <div class="checkout-thumb" style="width: 48px; height: 48px; min-width: 48px; max-width: 48px; min-height: 48px; max-height: 48px; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 10px;">
                                    <?php $cbThumb = !empty($item['box']['image']) ? $item['box']['image'] : ($item['box']['image_2'] ?? null); ?>
                                    <?php if (!empty($cbThumb)): ?>
                                        <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($cbThumb) ?>"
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
                                        <?php foreach (($item['pieces'] ?? $item['flavors'] ?? []) as $f): ?>
                                            <span class="badge bg-light text-dark border me-1 mb-1" style="font-size: 0.70rem;">
                                                <strong><?= (int)$f['quantite'] ?>&times;</strong> <?= e($f['nom']) ?>
                                                <span class="text-success ms-1"><?= Money::format($f['prix_unitaire']) ?></span>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                    <span class="text-muted small">
                                        <?= (int)$item['quantity'] ?> &times; <?= Money::format($item['unit_price']) ?>
                                    </span>
                                </div>

                                <div class="text-end fw-bold flex-shrink-0" style="color: #b86b35;">
                                    <?= Money::format($item['subtotal_decimal'] ?? $item['subtotal']) ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <?php $prod = $item['product']; ?>
                            <div class="list-group-item px-0 py-3 d-flex align-items-center gap-3">
                                <div class="checkout-thumb" style="width: 48px; height: 48px; min-width: 48px; max-width: 48px; min-height: 48px; max-height: 48px; overflow: hidden; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 10px;">
                                    <?php if (!empty($prod['image'])): ?>
                                        <img src="<?= BASE_URL ?>/uploads/products/<?= e($prod['image']) ?>"
                                             alt="<?= e($prod['nom']) ?>"
                                             style="width: 100%; height: 100%; object-fit: cover; display: block;">
                                    <?php else: ?>
                                        <span style="font-size: 1.25rem;">&#129367;</span>
                                    <?php endif; ?>
                                </div>

                                <div class="flex-grow-1" style="min-width: 0;">
                                    <div class="fw-semibold text-dark small mb-0"><?= e($prod['nom']) ?></div>
                                    <span class="text-muted small">
                                        <?= (int)$item['quantity'] ?> &times; <?= formatPrice($prod['prix']) ?>
                                    </span>
                                </div>

                                <div class="text-end fw-bold flex-shrink-0" style="color: #b86b35;">
                                    <?= formatPrice($item['subtotal']) ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="border-top pt-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Sous-total articles :</span>
                    <span class="fw-semibold"><?= Money::format($subtotalDisplay) ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted">Frais d'utilisation du site :</span>
                    <span class="fw-semibold"><?= Money::format($serviceFeeDisplay) ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="text-muted">Frais de livraison :</span>
                    <span class="fw-semibold"><?= Money::format($deliveryFeeDisplay) ?></span>
                </div>
                <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                    <span class="fs-5 fw-bold text-dark">Total à payer :</span>
                    <span class="fs-4 fw-bold" style="color: #b86b35;">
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
    const adresseInput = document.getElementById('adresse');
    const villeInput = document.getElementById('ville');

    if (isPickup) {
        fieldsGroup.style.display = 'none';
        adresseInput.removeAttribute('required');
        villeInput.removeAttribute('required');
    } else {
        fieldsGroup.style.display = 'block';
        adresseInput.setAttribute('required', 'required');
        villeInput.setAttribute('required', 'required');
    }
}
document.addEventListener('DOMContentLoaded', toggleDeliveryFields);
</script>
