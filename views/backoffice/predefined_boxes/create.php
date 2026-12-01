<?php
$old = $old ?? [];
$selectedBoxId = (int)($old['box_id'] ?? 0);
$isActif = !empty($old) ? (!empty($old['actif'])) : true;
?>
<div class="row justify-content-center">
    <div class="col-xl-10">
        <!-- En-tête -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h1 class="h3 mb-0 text-dark">Créer un Coffret Prédéfini</h1>
                <p class="text-muted small mb-0">Composez une formule prête à l'achat avec un format de boîte et un assortiment fixe de pièces de Zouza</p>
            </div>
            <a href="<?= BASE_URL ?>/admin/predefined-boxes" class="btn btn-outline-secondary btn-sm">
                &larr; Retour à la liste
            </a>
        </div>

        <form method="POST" action="<?= BASE_URL ?>/admin/predefined-boxes/create" enctype="multipart/form-data" id="predefinedBoxForm">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="row g-4">
                <!-- Colonne Gauche : Informations Générales & Format -->
                <div class="col-lg-5">
                    <div class="card admin-card mb-4 shadow-sm">
                        <div class="card-header bg-white py-3 border-bottom">
                            <h2 class="h6 mb-0 fw-bold text-dark">1. Informations Générales</h2>
                        </div>
                        <div class="card-body p-4">
                            <!-- Nom -->
                            <div class="mb-3">
                                <label for="nom" class="form-label fw-semibold">Nom du coffret <span class="text-danger">*</span></label>
                                <input type="text"
                                       class="form-control"
                                       id="nom"
                                       name="nom"
                                       required
                                       maxlength="150"
                                       value="<?= e($old['nom'] ?? '') ?>"
                                       placeholder="Ex: Coffret Signature Gourmand, Coffret Découverte 8 saveurs">
                                <div class="form-text">Libellé commercial affiché aux clients.</div>
                            </div>

                            <!-- Choix du Format de Boîte -->
                            <div class="mb-3">
                                <label for="box_id" class="form-label fw-semibold">Format de boîte associé <span class="text-danger">*</span></label>
                                <select class="form-select" id="box_id" name="box_id" required>
                                    <option value="" disabled <?= $selectedBoxId <= 0 ? 'selected' : '' ?>>-- Sélectionnez un format --</option>
                                    <?php foreach ($boxFormats as $bf): ?>
                                        <option value="<?= (int)$bf['box_id'] ?>"
                                                data-capacity="<?= (int)$bf['capacite'] ?>"
                                                <?= ((int)$bf['box_id'] === $selectedBoxId) ? 'selected' : '' ?>>
                                            <?= e($bf['nom']) ?> (Capacité : <?= (int)$bf['capacite'] ?> pièces)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text text-primary">
                                    <strong>Règle de composition :</strong> La somme exacte des pièces choisies devra correspondre à la capacité de ce format.
                                </div>
                            </div>

                            <!-- Description -->
                            <div class="mb-3">
                                <label for="description" class="form-label fw-semibold">Description commerciale</label>
                                <textarea class="form-control" id="description" name="description" rows="3" placeholder="Présentation du coffret, recommandations de dégustation..."><?= e($old['description'] ?? '') ?></textarea>
                            </div>

                            <!-- Image illustrative principale -->
                            <div class="mb-3">
                                <label for="image" class="form-label fw-semibold">Photo principale (couverture)</label>
                                <input type="file" class="form-control" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
                                <div class="form-text">JPG, JPEG, PNG ou WEBP (max 5 Mo). Si non fournie, l'image du format de boîte sera utilisée.</div>
                            </div>

                            <!-- Galerie de photos supplémentaires -->
                            <div class="mb-3">
                                <label for="gallery_images" class="form-label fw-semibold">Photos supplémentaires (galerie client)</label>
                                <input type="file" class="form-control" id="gallery_images" name="gallery_images[]" accept=".jpg,.jpeg,.png,.webp" multiple data-preview-target="#galleryPreviewContainer">
                                <div class="form-text">
                                    Maintenez <kbd>Ctrl</kbd> pour sélectionner plusieurs photos (boîte ouverte, vue de dessus, détail des pièces...). JPG, PNG, WEBP — max 5 Mo par photo.
                                </div>
                                <div id="galleryPreviewContainer" class="d-flex flex-wrap gap-2 mt-2"></div>
                            </div>

                            <!-- Statut Actif -->
                            <div class="mb-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" role="switch" id="actif" name="actif" value="1" <?= $isActif ? 'checked' : '' ?>>
                                    <label class="form-check-label fw-semibold" for="actif">Coffret immédiatement actif</label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Panneau Récapitulatif & Jauge Dynamique -->
                    <div class="card admin-card shadow-sm border-primary sticky-top" style="top: 90px; z-index: 10;">
                        <div class="card-header bg-primary-subtle border-bottom border-primary-subtle py-3">
                            <h2 class="h6 mb-0 fw-bold text-primary">&#9878; Jauge de Composition</h2>
                        </div>
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted small">Capacité cible :</span>
                                <span class="fw-bold fs-6 text-dark" id="displayTargetCapacity">0 pièce</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="text-muted small">Pièces sélectionnées :</span>
                                <span class="fw-bold fs-6" id="displaySelectedCount">0 pièce</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="text-muted small">Différence / Restantes :</span>
                                <span class="fw-bold fs-6" id="displayRemainingCount">0 pièce</span>
                            </div>

                            <!-- Barre de progression -->
                            <div class="progress mb-3" style="height: 12px;">
                                <div class="progress-bar progress-bar-striped progress-bar-animated bg-secondary" id="compositionProgressBar" role="progressbar" style="width: 0%;"></div>
                            </div>

                            <!-- Message d'état dynamique -->
                            <div class="alert alert-warning py-2 px-3 small mb-3" id="compositionStatusAlert">
                                Veuillez sélectionner un format de boîte pour commencer.
                            </div>

                            <!-- Prix total calculé -->
                            <div class="p-3 bg-light rounded border text-center mb-3">
                                <div class="text-muted small mb-1">Prix total calculé</div>
                                <div class="h4 fw-bold text-dark mb-0" id="displayTotalPrice">0.000 DT</div>
                                <small class="text-muted text-xs">Somme exacte des pièces au millime près</small>
                            </div>

                            <button type="submit" class="btn btn-zouza w-100 py-2 fw-semibold" id="submitBtn" disabled>
                                Enregistrer le coffret prédéfini
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Colonne Droite : Sélection des Pièces de Zouza -->
                <div class="col-lg-7">
                    <div class="card admin-card shadow-sm">
                        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                            <div>
                                <h2 class="h6 mb-0 fw-bold text-dark">2. Composition du Coffret</h2>
                                <small class="text-muted">Ajustez les quantités de chaque recette de Zouza</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="resetCompositionBtn">
                                Réinitialiser
                            </button>
                        </div>
                        <div class="card-body p-3">
                            <?php if (empty($pieces)): ?>
                                <div class="alert alert-warning mb-0">
                                    Aucune pièce de Zouza active dans le catalogue. Veuillez d'abord ajouter ou activer des produits.
                                </div>
                            <?php else: ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($pieces as $p): ?>
                                        <?php
                                            $pid = (int)$p['product_id'];
                                            $priceMillimes = Money::decimalToMillimes($p['prix']);
                                            $oldQty = isset($old['items'][$pid]) ? (int)$old['items'][$pid] : 0;
                                        ?>
                                        <div class="list-group-item px-3 py-3 d-flex flex-wrap align-items-center justify-content-between gap-3 piece-item-row <?= $oldQty > 0 ? 'bg-primary-subtle' : '' ?>"
                                             data-product-id="<?= $pid ?>"
                                             data-price-millimes="<?= $priceMillimes ?>">
                                            <!-- Visuel et Nom -->
                                            <div class="d-flex align-items-center gap-3" style="min-width: 220px;">
                                                <?php if (!empty($p['image'])): ?>
                                                    <img src="<?= BASE_URL ?>/uploads/products/<?= e($p['image']) ?>" alt="<?= e($p['nom']) ?>" class="rounded" style="width: 44px; height: 44px; object-fit: cover;">
                                                <?php else: ?>
                                                    <div class="bg-light rounded d-flex align-items-center justify-content-center text-muted" style="width: 44px; height: 44px; font-size: 1.2rem;">
                                                        &#129367;
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <div class="fw-semibold text-dark"><?= e($p['nom']) ?></div>
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="badge bg-light text-muted border small"><?= e($p['category_name']) ?></span>
                                                        <span class="text-muted small"><?= formatPrice($p['prix']) ?> / pièce</span>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Contrôle de Quantité -->
                                            <div class="d-flex align-items-center gap-2">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-qty-minus px-2" aria-label="Diminuer">
                                                    &minus;
                                                </button>
                                                <input type="number"
                                                       class="form-control form-control-sm text-center piece-qty-input fw-bold"
                                                       style="width: 65px;"
                                                       name="items[<?= $pid ?>]"
                                                       value="<?= $oldQty ?>"
                                                       min="0"
                                                       step="1">
                                                <button type="button" class="btn btn-sm btn-outline-secondary btn-qty-plus px-2" aria-label="Augmenter">
                                                    +
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Pied de carte adapté pour mobile (accès rapide sans remonter) -->
                        <div class="card-footer bg-white p-3 border-top d-flex justify-content-between align-items-center d-lg-none">
                            <div>
                                <span class="text-muted small">Total pièces : </span>
                                <strong id="mobileDisplaySelected" class="text-dark">0 pièce</strong>
                            </div>
                            <button type="submit" class="btn btn-sm btn-zouza px-3" id="mobileSubmitBtn" disabled>
                                Enregistrer
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Script interactif de validation et calcul en direct -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const boxSelect = document.getElementById('box_id');
    const displayTarget = document.getElementById('displayTargetCapacity');
    const displaySelected = document.getElementById('displaySelectedCount');
    const displayRemaining = document.getElementById('displayRemainingCount');
    const mobileDisplaySelected = document.getElementById('mobileDisplaySelected');
    const progressBar = document.getElementById('compositionProgressBar');
    const statusAlert = document.getElementById('compositionStatusAlert');
    const displayPrice = document.getElementById('displayTotalPrice');
    const submitBtn = document.getElementById('submitBtn');
    const mobileSubmitBtn = document.getElementById('mobileSubmitBtn');
    const resetBtn = document.getElementById('resetCompositionBtn');
    const qtyInputs = document.querySelectorAll('.piece-qty-input');
    const rows = document.querySelectorAll('.piece-item-row');
    const form = document.getElementById('predefinedBoxForm');

    function updateCalculations() {
        const selectedOption = boxSelect.options[boxSelect.selectedIndex];
        const targetCapacity = selectedOption && selectedOption.dataset.capacity ? parseInt(selectedOption.dataset.capacity, 10) : 0;

        let totalSelected = 0;
        let totalMillimes = 0;

        rows.forEach(function(row) {
            const input = row.querySelector('.piece-qty-input');
            const qty = parseInt(input.value, 10) || 0;
            const priceMillimes = parseInt(row.dataset.priceMillimes, 10) || 0;

            if (qty > 0) {
                totalSelected += qty;
                totalMillimes += (priceMillimes * qty);
                row.classList.add('bg-primary-subtle');
            } else {
                row.classList.remove('bg-primary-subtle');
            }
        });

        // 1. Mise à jour de l'affichage des capacités
        displayTarget.textContent = targetCapacity > 0 ? targetCapacity + ' pièce(s)' : 'Non défini';
        displaySelected.textContent = totalSelected + ' pièce(s)';
        if (mobileDisplaySelected) {
            mobileDisplaySelected.textContent = totalSelected + ' / ' + (targetCapacity > 0 ? targetCapacity : 0);
        }

        const remaining = targetCapacity - totalSelected;
        if (targetCapacity === 0) {
            displayRemaining.textContent = '-';
            displayRemaining.className = 'fw-bold fs-6 text-muted';
        } else if (remaining === 0) {
            displayRemaining.textContent = 'Parfait ! (0)';
            displayRemaining.className = 'fw-bold fs-6 text-success';
        } else if (remaining > 0) {
            displayRemaining.textContent = 'Manque ' + remaining + ' pièce(s)';
            displayRemaining.className = 'fw-bold fs-6 text-warning';
        } else {
            displayRemaining.textContent = 'Trop de pièces (' + Math.abs(remaining) + ' en trop)';
            displayRemaining.className = 'fw-bold fs-6 text-danger';
        }

        // 2. Mise à jour de la barre de progression
        if (targetCapacity > 0) {
            const percent = Math.min(100, Math.round((totalSelected / targetCapacity) * 100));
            progressBar.style.width = percent + '%';

            if (totalSelected === targetCapacity) {
                progressBar.className = 'progress-bar bg-success';
                statusAlert.className = 'alert alert-success py-2 px-3 small mb-3';
                statusAlert.innerHTML = '&#10004; Composition parfaite ! La boîte est exactement remplie.';
                submitBtn.disabled = false;
                if (mobileSubmitBtn) mobileSubmitBtn.disabled = false;
            } else if (totalSelected < targetCapacity) {
                progressBar.className = 'progress-bar bg-warning';
                statusAlert.className = 'alert alert-warning py-2 px-3 small mb-3';
                statusAlert.textContent = 'Il manque encore ' + remaining + ' pièce(s) pour atteindre la capacité requise.';
                submitBtn.disabled = true;
                if (mobileSubmitBtn) mobileSubmitBtn.disabled = true;
            } else {
                progressBar.className = 'progress-bar bg-danger';
                statusAlert.className = 'alert alert-danger py-2 px-3 small mb-3';
                statusAlert.textContent = 'Capacité dépassée de ' + Math.abs(remaining) + ' pièce(s). Veuillez ajuster les quantités.';
                submitBtn.disabled = true;
                if (mobileSubmitBtn) mobileSubmitBtn.disabled = true;
            }
        } else {
            progressBar.style.width = '0%';
            progressBar.className = 'progress-bar bg-secondary';
            statusAlert.className = 'alert alert-warning py-2 px-3 small mb-3';
            statusAlert.textContent = 'Veuillez sélectionner un format de boîte pour commencer.';
            submitBtn.disabled = true;
            if (mobileSubmitBtn) mobileSubmitBtn.disabled = true;
        }

        // 3. Calcul exact du prix en DT (sans float IEEE 754)
        const dinars = Math.floor(totalMillimes / 1000);
        const remainder = totalMillimes % 1000;
        const formattedMillimes = String(remainder).padStart(3, '0');
        displayPrice.textContent = dinars + '.' + formattedMillimes + ' DT';
    }

    // Écouteurs sur changement de format
    boxSelect.addEventListener('change', updateCalculations);

    // Écouteurs sur les entrées de quantité
    qtyInputs.forEach(function(input) {
        input.addEventListener('input', function() {
            if (parseInt(this.value, 10) < 0 || isNaN(parseInt(this.value, 10))) {
                this.value = 0;
            }
            updateCalculations();
        });
    });

    // Boutons + et -
    document.querySelectorAll('.btn-qty-plus').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const input = this.parentElement.querySelector('.piece-qty-input');
            const val = parseInt(input.value, 10) || 0;
            input.value = val + 1;
            updateCalculations();
        });
    });

    document.querySelectorAll('.btn-qty-minus').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const input = this.parentElement.querySelector('.piece-qty-input');
            const val = parseInt(input.value, 10) || 0;
            if (val > 0) {
                input.value = val - 1;
                updateCalculations();
            }
        });
    });

    // Bouton de réinitialisation
    if (resetBtn) {
        resetBtn.addEventListener('click', function() {
            qtyInputs.forEach(function(input) {
                input.value = 0;
            });
            updateCalculations();
        });
    }

    // Garde-fou anti-soumission si la composition ne correspond pas exactement à la capacité
    if (form) {
        form.addEventListener('submit', function(e) {
            const selectedOption = boxSelect.options[boxSelect.selectedIndex];
            const targetCapacity = selectedOption && selectedOption.dataset.capacity ? parseInt(selectedOption.dataset.capacity, 10) : 0;
            let total = 0;
            qtyInputs.forEach(function(input) {
                total += parseInt(input.value, 10) || 0;
            });
            if (targetCapacity <= 0 || total !== targetCapacity) {
                e.preventDefault();
                alert("Impossible d'enregistrer : la composition doit totaliser exactement " + targetCapacity + " pièce(s). (Actuel: " + total + ")");
                return false;
            }
        });
    }

    // Initialisation au chargement
    updateCalculations();
});
</script>
