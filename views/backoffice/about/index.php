<?php
$valNomAtelier   = $old['nom_atelier'] ?? ($atelier['nom_atelier'] ?? 'Sweet Zouzza — By Cyrine');
$valSlogan       = $old['slogan'] ?? ($atelier['slogan'] ?? 'Le goût qui fait la différence');
$valHistoire     = $old['histoire'] ?? ($atelier['histoire'] ?? '');
$valAdresse      = $old['adresse'] ?? ($atelier['adresse'] ?? '');
$valVille        = $old['ville'] ?? ($atelier['ville'] ?? '');
$valHoraires     = $old['horaires'] ?? ($atelier['horaires'] ?? '');
$valTelephone    = $old['telephone'] ?? ($atelier['telephone'] ?? '');
$valWhatsapp     = $old['whatsapp'] ?? ($atelier['whatsapp'] ?? '');
$valEmail        = $old['email'] ?? ($atelier['email'] ?? '');
$valGoogleMaps   = $old['google_maps_url'] ?? ($atelier['google_maps_url'] ?? '');
$valInstructions = $old['instructions_retrait'] ?? ($atelier['instructions_retrait'] ?? '');
$valInstagram    = $old['instagram_url'] ?? ($atelier['instagram_url'] ?? '');
$valFacebook     = $old['facebook_url'] ?? ($atelier['facebook_url'] ?? '');
$currentImage    = $atelier['image'] ?? null;
?>
<div class="row justify-content-center">
    <div class="col-xl-10">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <div>
                <h1 class="h3 fw-bold text-dark mb-1">Gestion À propos & Atelier</h1>
                <p class="text-muted small mb-0">
                    Centralisez les informations de l'atelier affichées aux clients sur la page « À propos » et lors du retrait sur place.
                </p>
            </div>
            <a href="<?= BASE_URL ?>/about" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
                &#128065; Voir la page publique &rarr;
            </a>
        </div>

        <form method="POST" action="<?= BASE_URL ?>/admin/about" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <!-- 1. Identité & Histoire -->
            <div class="card admin-card p-4 mb-4">
                <h2 class="h5 fw-bold text-dark mb-3 border-bottom pb-2">Identité & Présentation du Projet</h2>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="nom_atelier" class="form-label fw-semibold">Nom de l'atelier <span class="text-danger">*</span></label>
                        <input type="text"
                               id="nom_atelier"
                               name="nom_atelier"
                               class="form-control <?= !empty($errors['nom_atelier']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valNomAtelier) ?>"
                               required
                               maxlength="150">
                        <?php if (!empty($errors['nom_atelier'])): ?>
                            <div class="invalid-feedback"><?= e($errors['nom_atelier']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label for="slogan" class="form-label fw-semibold">Slogan <span class="text-danger">*</span></label>
                        <input type="text"
                               id="slogan"
                               name="slogan"
                               class="form-control <?= !empty($errors['slogan']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valSlogan) ?>"
                               required
                               maxlength="200">
                        <?php if (!empty($errors['slogan'])): ?>
                            <div class="invalid-feedback"><?= e($errors['slogan']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <label for="histoire" class="form-label fw-semibold">Histoire & Savoir-faire <span class="text-danger">*</span></label>
                        <textarea id="histoire"
                                  name="histoire"
                                  rows="4"
                                  class="form-control <?= !empty($errors['histoire']) ? 'is-invalid' : '' ?>"
                                  required
                                  maxlength="5000"><?= e($valHistoire) ?></textarea>
                        <?php if (!empty($errors['histoire'])): ?>
                            <div class="invalid-feedback"><?= e($errors['histoire']) ?></div>
                        <?php endif; ?>
                        <div class="form-text">Ce texte présente votre atelier, vos valeurs et la fabrication artisanale aux clients.</div>
                    </div>
                </div>
            </div>

            <!-- 2. Localisation, Horaires & Coordonnées -->
            <div class="card admin-card p-4 mb-4">
                <h2 class="h5 fw-bold text-dark mb-3 border-bottom pb-2">Lieu, Horaires & Contact Client</h2>

                <div class="row g-3">
                    <div class="col-md-7">
                        <label for="adresse" class="form-label fw-semibold">Adresse de l'atelier <span class="text-danger">*</span></label>
                        <input type="text"
                               id="adresse"
                               name="adresse"
                               class="form-control <?= !empty($errors['adresse']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valAdresse) ?>"
                               required
                               maxlength="255">
                        <?php if (!empty($errors['adresse'])): ?>
                            <div class="invalid-feedback"><?= e($errors['adresse']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-5">
                        <label for="ville" class="form-label fw-semibold">Ville / Gouvernorat <span class="text-danger">*</span></label>
                        <input type="text"
                               id="ville"
                               name="ville"
                               class="form-control <?= !empty($errors['ville']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valVille) ?>"
                               required
                               maxlength="100">
                        <?php if (!empty($errors['ville'])): ?>
                            <div class="invalid-feedback"><?= e($errors['ville']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-4">
                        <label for="telephone" class="form-label fw-semibold">Téléphone <span class="text-danger">*</span></label>
                        <input type="text"
                               id="telephone"
                               name="telephone"
                               class="form-control <?= !empty($errors['telephone']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valTelephone) ?>"
                               required
                               maxlength="30">
                        <?php if (!empty($errors['telephone'])): ?>
                            <div class="invalid-feedback"><?= e($errors['telephone']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-4">
                        <label for="whatsapp" class="form-label fw-semibold">WhatsApp</label>
                        <input type="text"
                               id="whatsapp"
                               name="whatsapp"
                               class="form-control <?= !empty($errors['whatsapp']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valWhatsapp) ?>"
                               placeholder="21699324295"
                               maxlength="30">
                        <?php if (!empty($errors['whatsapp'])): ?>
                            <div class="invalid-feedback"><?= e($errors['whatsapp']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-4">
                        <label for="email" class="form-label fw-semibold">Email de contact <span class="text-danger">*</span></label>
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
                    </div>

                    <div class="col-md-6">
                        <label for="horaires" class="form-label fw-semibold">Horaires d'ouverture & retrait <span class="text-danger">*</span></label>
                        <textarea id="horaires"
                                  name="horaires"
                                  rows="3"
                                  class="form-control <?= !empty($errors['horaires']) ? 'is-invalid' : '' ?>"
                                  required
                                  maxlength="1000"><?= e($valHoraires) ?></textarea>
                        <?php if (!empty($errors['horaires'])): ?>
                            <div class="invalid-feedback"><?= e($errors['horaires']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label for="instructions_retrait" class="form-label fw-semibold">Instructions de retrait en atelier</label>
                        <textarea id="instructions_retrait"
                                  name="instructions_retrait"
                                  rows="3"
                                  class="form-control <?= !empty($errors['instructions_retrait']) ? 'is-invalid' : '' ?>"
                                  maxlength="2000"><?= e($valInstructions) ?></textarea>
                        <?php if (!empty($errors['instructions_retrait'])): ?>
                            <div class="invalid-feedback"><?= e($errors['instructions_retrait']) ?></div>
                        <?php endif; ?>
                        <div class="form-text">Affichées au client lorsqu'il choisit « Retrait en atelier » au checkout.</div>
                    </div>

                    <div class="col-12">
                        <label for="google_maps_url" class="form-label fw-semibold">Lien Google Maps (optionnel)</label>
                        <input type="url"
                               id="google_maps_url"
                               name="google_maps_url"
                               class="form-control <?= !empty($errors['google_maps_url']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valGoogleMaps) ?>"
                               placeholder="https://maps.google.com/?q=..."
                               maxlength="500">
                        <?php if (!empty($errors['google_maps_url'])): ?>
                            <div class="invalid-feedback"><?= e($errors['google_maps_url']) ?></div>
                        <?php endif; ?>
                        <div class="form-text">Laissez vide si la localisation exacte est envoyée manuellement via WhatsApp après validation de la commande.</div>
                    </div>
                </div>
            </div>

            <!-- 3. Photo de l'atelier & Réseaux Sociaux -->
            <div class="card admin-card p-4 mb-4">
                <h2 class="h5 fw-bold text-dark mb-3 border-bottom pb-2">Photo de l'atelier & Réseaux Sociaux</h2>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="instagram_url" class="form-label fw-semibold">Lien Instagram</label>
                        <input type="url"
                               id="instagram_url"
                               name="instagram_url"
                               class="form-control <?= !empty($errors['instagram_url']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valInstagram) ?>"
                               placeholder="https://www.instagram.com/..."
                               maxlength="255">
                        <?php if (!empty($errors['instagram_url'])): ?>
                            <div class="invalid-feedback"><?= e($errors['instagram_url']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label for="facebook_url" class="form-label fw-semibold">Lien Facebook</label>
                        <input type="url"
                               id="facebook_url"
                               name="facebook_url"
                               class="form-control <?= !empty($errors['facebook_url']) ? 'is-invalid' : '' ?>"
                               value="<?= e($valFacebook) ?>"
                               placeholder="https://www.facebook.com/..."
                               maxlength="255">
                        <?php if (!empty($errors['facebook_url'])): ?>
                            <div class="invalid-feedback"><?= e($errors['facebook_url']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <label for="image" class="form-label fw-semibold">Photo de l'atelier / vitrine</label>
                        <input type="file"
                               id="image"
                               name="image"
                               class="form-control"
                               accept=".jpg,.jpeg,.png,.webp"
                               data-preview-target="#atelierImagePreview">
                        <div class="form-text">Formats acceptés : JPG, JPEG, PNG, WEBP (max 5 Mo).</div>

                        <div id="atelierImagePreview" class="d-flex gap-2 mt-2"></div>

                        <?php if (!empty($currentImage)): ?>
                            <div class="mt-3 p-3 bg-light rounded border d-flex flex-wrap align-items-center gap-3">
                                <img src="<?= BASE_URL ?>/uploads/atelier/<?= e($currentImage) ?>"
                                     alt="<?= e($valNomAtelier) ?>"
                                     class="rounded border"
                                     style="width: 96px; height: 96px; object-fit: cover;">
                                <div>
                                    <div class="small fw-semibold text-dark mb-1">Photo actuelle enregistrée</div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="remove_image" name="remove_image" value="1">
                                        <label class="form-check-label small text-danger" for="remove_image">
                                            Supprimer cette photo (revenir au logo par défaut)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="<?= BASE_URL ?>/admin" class="btn btn-outline-secondary">Annuler</a>
                <button type="submit" class="btn btn-zouza px-4 fw-semibold">
                    &#10004; Enregistrer les informations
                </button>
            </div>
        </form>
    </div>
</div>
