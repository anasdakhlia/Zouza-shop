<div class="container py-2">
    <!-- En-tête de la page -->
    <div class="text-center mb-5">
        <span class="badge badge-caramel px-3 py-2 rounded-pill small mb-2 d-inline-block">
            &#127873; Sélections Gourmandes
        </span>
        <h1 class="display-5 fw-bold text-dark mb-3">Nos Coffrets Prédéfinis</h1>
        <p class="lead text-muted mx-auto" style="max-width: 680px;">
            Découvrez nos compositions signatures équilibrées, confectionnées avec passion par nos maîtres pâtissiers. Des assortiments prêts à déguster ou à offrir pour toutes les occasions.
        </p>

        <!-- Navigation d'accès rapide -->
        <div class="d-flex justify-content-center gap-2 mt-3">
            <span class="btn btn-sm btn-zouza px-3 py-2 rounded-pill disabled" style="opacity: 1;">
                &#127873; Coffrets Prêts à Offrir
            </span>
            <a href="<?= BASE_URL ?>/boxes" class="btn btn-sm btn-outline-secondary px-3 py-2 rounded-pill">
                &#127852; Atelier Sur-Mesure (Personnalisation) &rarr;
            </a>
        </div>
    </div>

    <!-- Catalogue des coffrets prédéfinis -->
    <?php if (empty($predefinedBoxes)): ?>
        <div class="row justify-content-center">
            <div class="col-md-8 text-center py-5">
                <div class="card shadow-sm border-0 p-5 rounded-4 bg-white card-zouza">
                    <span class="fs-1 d-block mb-3" aria-hidden="true">&#127873;</span>
                    <h2 class="h4 text-dark fw-bold mb-2">Nos coffrets signatures sont en cours de confection</h2>
                    <p class="text-muted mb-4 mx-auto" style="max-width: 520px;">
                        Nos maîtres pâtissiers préparent actuellement de nouveaux assortiments d'exception. En attendant, composez votre propre boîte parfum par parfum dans notre atelier sur-mesure !
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-3">
                        <a href="<?= BASE_URL ?>/boxes" class="btn btn-zouza px-4 py-2">
                            &#127852; Composer mon coffret sur-mesure &rarr;
                        </a>
                        <a href="<?= BASE_URL ?>/products" class="btn btn-zouza-outline px-4 py-2">
                            &#129367; Découvrir nos Zouzas
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4 justify-content-center">
            <?php foreach ($predefinedBoxes as $pb): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 card-zouza card-hover overflow-hidden d-flex flex-column bg-white">
                        <!-- Visuel du coffret -->
                        <div class="position-relative product-image-container text-center" style="height: 220px; overflow: hidden;">
                            <?php if (!empty($pb['image'])): ?>
                                <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($pb['image']) ?>"
                                     alt="Coffret prédéfini <?= e($pb['nom']) ?>"
                                     class="w-100 h-100"
                                     style="object-fit: cover;">
                            <?php elseif (!empty($pb['box_image'])): ?>
                                <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($pb['box_image']) ?>"
                                     alt="Coffret prédéfini <?= e($pb['nom']) ?>"
                                     class="w-100 h-100"
                                     style="object-fit: cover;">
                            <?php else: ?>
                                <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-muted" role="img" aria-label="Coffret prédéfini <?= e($pb['nom']) ?>">
                                    <span style="font-size: 3.5rem;" aria-hidden="true">&#127873;</span>
                                    <small class="text-secondary mt-1">Sélection Signature</small>
                                </div>
                            <?php endif; ?>

                            <!-- Badge Capacité dynamique -->
                            <span class="position-absolute top-0 end-0 m-3 badge badge-zouza fs-6 px-3 py-2 rounded-pill shadow-sm">
                                &#127873; <?= (int)$pb['box_capacite'] ?> pièces
                            </span>
                        </div>

                        <!-- Corps de la carte -->
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-light text-muted border small">
                                    Format : <?= e($pb['box_nom']) ?>
                                </span>
                            </div>

                            <h2 class="h5 fw-bold text-dark mb-2"><?= e($pb['nom']) ?></h2>

                            <?php if (!empty($pb['description'])): ?>
                                <p class="text-muted small mb-3">
                                    <?= e($pb['description']) ?>
                                </p>
                            <?php endif; ?>

                            <!-- Composition détaillée des pièces -->
                            <div class="p-3 bg-light rounded-3 border mb-3 flex-grow-1">
                                <div class="small fw-bold text-dark mb-2 d-flex align-items-center gap-1">
                                    <span>&#129367;</span> Assortiment inclus :
                                </div>
                                <?php if (!empty($pb['items'])): ?>
                                    <ul class="list-unstyled mb-0 small">
                                        <?php foreach ($pb['items'] as $item): ?>
                                            <li class="d-flex align-items-center justify-content-between py-1 border-bottom border-light-subtle">
                                                <span class="text-dark">
                                                    <span class="badge bg-secondary rounded-pill me-1"><?= (int)$item['quantite'] ?>x</span>
                                                    <?= e($item['product_nom']) ?>
                                                </span>
                                                <span class="text-muted text-xs">
                                                    <?= formatPrice($item['product_prix']) ?> / pc
                                                </span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>

                            <!-- Prix & Informations -->
                            <div class="pt-3 border-top mt-auto">
                                <div class="d-flex align-items-baseline justify-content-between mb-2">
                                    <span class="text-muted small">Prix total du coffret :</span>
                                    <span class="h4 fw-bold price-tag mb-0">
                                        <?= formatPrice($pb['prix_total']) ?>
                                    </span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between text-muted text-xs" style="font-size: 0.78rem;">
                                    <span class="text-success">&#10003; Prêt à offrir</span>
                                    <span>Zéro supplément boîte</span>
                                </div>

                                <!-- Formulaire d'ajout au panier -->
                                <form method="POST" action="<?= BASE_URL ?>/cart/add-predefined-box" class="mt-3">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="predefined_box_id" value="<?= (int)$pb['predefined_box_id'] ?>">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="input-group input-group-sm" style="width: 80px;">
                                            <label class="visually-hidden" for="pb_page_qty_<?= (int)$pb['predefined_box_id'] ?>">Quantité</label>
                                            <input type="number"
                                                   id="pb_page_qty_<?= (int)$pb['predefined_box_id'] ?>"
                                                   name="quantity"
                                                   value="1"
                                                   min="1"
                                                   max="99"
                                                   class="form-control text-center rounded-start"
                                                   required>
                                        </div>
                                        <button type="submit" class="btn btn-zouza btn-sm flex-grow-1 d-flex align-items-center justify-content-center gap-2 py-2">
                                            <span>&#128722;</span> Ajouter au panier
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Bannière d'invitation à l'Atelier Sur-Mesure -->
    <div class="card card-zouza p-4 p-md-5 text-start shadow-sm mt-5">
        <div class="row align-items-center g-4">
            <div class="col-md-8">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge badge-gold px-3 py-1 rounded-pill small">
                        &#127852; Atelier Sur-Mesure
                    </span>
                    <strong class="text-dark small text-uppercase" style="letter-spacing: 0.05em; color: var(--zouza-caramel) !important;">
                        Envie d'une composition unique ?
                    </strong>
                </div>
                <h3 class="h4 fw-bold text-dark mb-2">Créez votre propre coffret personnalisé</h3>
                <p class="text-muted small mb-0" style="line-height: 1.6;">
                    Sélectionnez votre boîte (6, 12, 18 pièces ou plus) et répartissez librement vos saveurs préférées à la pièce près dans notre configurateur interactif.
                </p>
            </div>
            <div class="col-md-4 text-md-end text-center">
                <a href="<?= BASE_URL ?>/boxes" class="btn btn-zouza px-4 py-3 fw-semibold shadow-sm w-100 w-md-auto">
                    Personnaliser mon coffret &rarr;
                </a>
            </div>
        </div>
    </div>
</div>

