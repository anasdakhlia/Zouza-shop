<?php
$predefinedBoxes = $predefinedBoxes ?? [];
$boxes = $boxes ?? [];
$preselectPiece = $preselectPiece ?? null;
?>
<div class="container py-2">
    <!-- En-tête de la page -->
    <div class="text-center mb-5">
        <span class="badge badge-caramel px-3 py-2 rounded-pill small mb-2 d-inline-block">
            &#127856; Haute Pâtisserie Tunisienne &bull; Sweet Zouzza By Sirine
        </span>
        <h1 class="display-5 fw-bold text-dark mb-3">Nos Coffrets de Zouza</h1>
        <p class="lead text-muted mx-auto" style="max-width: 720px;">
            Dégustez nos assortiments signatures prêts à offrir imaginés par nos maîtres pâtissiers, ou composez votre boîte sur-mesure pièce par pièce dans notre atelier de confection.
        </p>

        <!-- Sélecteur rapide de section -->
        <div class="d-inline-flex flex-wrap justify-content-center gap-2 p-2 bg-white rounded-pill shadow-sm border border-zouza mt-2">
            <a href="#predefined-boxes" class="btn btn-sm btn-zouza px-3 py-2 rounded-pill">
                &#127873; Coffrets Prêts à Offrir (<?= count($predefinedBoxes) ?>)
            </a>
            <a href="#custom-boxes" class="btn btn-sm btn-outline-secondary px-3 py-2 rounded-pill">
                &#127852; Atelier Sur-Mesure (<?= count($boxes) ?> formats)
            </a>
        </div>
    </div>

    <!-- ========================================================
         1. SECTION : COFFRETS PRÉDÉFINIS (PRÊTS À OFFRIR)
         ======================================================== -->
    <section id="predefined-boxes" class="mb-5 pt-3">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2 border-bottom pb-3">
            <div>
                <span class="badge badge-gold px-3 py-1 rounded-pill small mb-1 d-inline-block">
                    &#127873; Sélections du Chef
                </span>
                <h2 class="h3 fw-bold text-dark mb-1">Nos Coffrets Signatures Prédéfinis</h2>
                <p class="text-muted small mb-0">Des recettes équilibrées confectionnées avec soin, prêtes à être commandées et savourées.</p>
            </div>
            <a href="<?= BASE_URL ?>/predefined-boxes" class="text-decoration-none small fw-semibold text-zouza">
                Voir toute la collection &rarr;
            </a>
        </div>

        <?php if (empty($predefinedBoxes)): ?>
            <!-- État vide élégant -->
            <div class="row justify-content-center">
                <div class="col-md-9 text-center py-4">
                    <div class="card shadow-sm border-0 p-5 rounded-4 bg-white card-zouza">
                        <span class="fs-1 d-block mb-3" aria-hidden="true">&#127873;</span>
                        <h3 class="h4 text-dark fw-bold mb-2">Nos coffrets signatures sont en cours de confection</h3>
                        <p class="text-muted mb-4 mx-auto" style="max-width: 520px;">
                            Nos maîtres pâtissiers préparent actuellement de nouveaux assortiments d'exception. En attendant, composez votre propre boîte avec vos parfums préférés dans notre atelier sur-mesure !
                        </p>
                        <div>
                            <a href="#custom-boxes" class="btn btn-zouza px-4 py-2">
                                &#127852; Composer un coffret sur-mesure &rarr;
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

                                <h3 class="h5 fw-bold text-dark mb-2"><?= e($pb['nom']) ?></h3>

                                <?php if (!empty($pb['description'])): ?>
                                    <p class="text-muted small mb-3">
                                        <?= e(mb_strimwidth($pb['description'], 0, 110, '...')) ?>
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
                                        <span class="text-success">&#10003; Prêt à déguster</span>
                                        <span>Sans supplément packaging</span>
                                    </div>

                                    <!-- Formulaire d'ajout au panier -->
                                    <form method="POST" action="<?= BASE_URL ?>/cart/add-predefined-box" class="mt-3">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="predefined_box_id" value="<?= (int)$pb['predefined_box_id'] ?>">
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="input-group input-group-sm" style="width: 80px;">
                                                <label class="visually-hidden" for="pb_qty_<?= (int)$pb['predefined_box_id'] ?>">Quantité</label>
                                                <input type="number"
                                                       id="pb_qty_<?= (int)$pb['predefined_box_id'] ?>"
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
    </section>

    <!-- ========================================================
         2. SECTION : COFFRETS PERSONNALISABLES (ATELIER SUR-MESURE)
         ======================================================== -->
    <section id="custom-boxes" class="pt-4">
        <div class="d-flex flex-wrap justify-content-between align-items-end mb-4 gap-2 border-bottom pb-3">
            <div>
                <span class="badge badge-caramel px-3 py-1 rounded-pill small mb-1 d-inline-block">
                    &#127852; Atelier Sur-Mesure
                </span>
                <h2 class="h3 fw-bold text-dark mb-1">Nos Formats de Boîtes à Personnaliser</h2>
                <p class="text-muted small mb-0">Choisissez un gabarit de boîte et garnissez chaque pièce selon vos goûts parfum par parfum.</p>
            </div>
        </div>

        <?php if (!empty($preselectPiece)): ?>
            <div class="alert alert-info border-0 shadow-sm rounded-4 mb-4 p-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="fs-4">&#127852;</span>
                    <div>
                        <strong class="text-dark">Pièce présélectionnée : <?= e($preselectPiece['nom']) ?> (<?= formatPrice($preselectPiece['prix']) ?> / pièce)</strong>
                        <div class="small text-muted">Choisissez un format de boîte ci-dessous pour démarrer votre composition avec cette pièce.</div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Étapes du parcours de personnalisation -->
        <div class="row g-3 justify-content-center mb-4 text-start">
            <div class="col-md-4">
                <div class="card border-0 bg-light rounded-4 p-3 h-100 shadow-none">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-primary rounded-circle px-2 py-1">1</span>
                        <strong class="text-dark small">Choisissez le format</strong>
                    </div>
                    <p class="text-muted text-xs mb-0" style="font-size: 0.8rem;">Sélectionnez la boîte adaptée à votre gourmandise (6, 12 pièces ou plus).</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 bg-light rounded-4 p-3 h-100 shadow-none">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-primary rounded-circle px-2 py-1">2</span>
                        <strong class="text-dark small">Garnissez vos parfums</strong>
                    </div>
                    <p class="text-muted text-xs mb-0" style="font-size: 0.8rem;">Répartissez librement vos saveurs préférées à la pièce près.</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card border-0 bg-light rounded-4 p-3 h-100 shadow-none">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-primary rounded-circle px-2 py-1">3</span>
                        <strong class="text-dark small">Dégustez la fraîcheur</strong>
                    </div>
                    <p class="text-muted text-xs mb-0" style="font-size: 0.8rem;">Votre coffret est préparé artisanalement à la commande.</p>
                </div>
            </div>
        </div>

        <?php if (empty($boxes)): ?>
            <div class="row justify-content-center">
                <div class="col-md-8 text-center py-5">
                    <div class="card shadow-sm border-0 p-5 rounded-4 bg-white">
                        <span class="fs-1 d-block mb-3" aria-hidden="true">&#128230;</span>
                        <h3 class="h4 text-dark fw-bold mb-2">Aucun format de boîte disponible pour le moment</h3>
                        <p class="text-muted mb-4">Nos maîtres pâtissiers préparent de nouveaux formats. En attendant, découvrez notre catalogue de délices prêts à déguster.</p>
                        <div>
                            <a href="<?= BASE_URL ?>/products" class="btn btn-zouza px-4 py-2">
                                &#129367; Parcourir nos Zouzas &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4 justify-content-center">
                <?php foreach ($boxes as $box): ?>
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 card-zouza card-hover overflow-hidden d-flex flex-column bg-white">
                            <!-- Visuel du coffret -->
                            <div class="position-relative product-image-container text-center" style="height: 220px; overflow: hidden;">
                                <?php if (!empty($box['image'])): ?>
                                    <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($box['image']) ?>"
                                         alt="Format de coffret <?= e($box['nom']) ?> (<?= (int)$box['capacite'] ?> pièces)"
                                         class="w-100 h-100"
                                         style="object-fit: cover;">
                                <?php else: ?>
                                    <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-muted" role="img" aria-label="Format de coffret <?= e($box['nom']) ?> (<?= (int)$box['capacite'] ?> pièces)">
                                        <span style="font-size: 3.5rem;" aria-hidden="true">&#127852;</span>
                                        <small class="text-secondary mt-1">Coffret Artisanal</small>
                                    </div>
                                <?php endif; ?>
                                <!-- Badge Capacité dynamique -->
                                <span class="position-absolute top-0 end-0 m-3 badge badge-zouza fs-6 px-3 py-2 rounded-pill shadow-sm">
                                    &#127852; <?= (int)$box['capacite'] ?> pièces
                                </span>
                            </div>

                            <!-- Corps de la carte -->
                            <div class="card-body p-4 d-flex flex-column">
                                <h3 class="h5 fw-bold text-dark mb-2"><?= e($box['nom']) ?></h3>
                                <p class="text-muted small mb-4 flex-grow-1">
                                    <?= !empty($box['description']) ? e($box['description']) : 'Garnissez ce coffret avec l\'assortiment de vos parfums de Zouza favoris.' ?>
                                </p>

                                <!-- Caractéristiques & CTA -->
                                <div class="pt-3 border-top mt-auto">
                                    <div class="d-flex align-items-center justify-content-between mb-3 text-muted small">
                                        <span>&#10003; Choix libre des saveurs</span>
                                        <span class="text-success fw-semibold">Zéro supplément boîte</span>
                                    </div>
                                    <?php
                                    $configureUrl = BASE_URL . '/boxes/configure?id=' . (int)$box['box_id'];
                                    if (!empty($preselectPiece['product_id'])) {
                                        $configureUrl .= '&preselect_piece=' . (int)$preselectPiece['product_id'];
                                    }
                                    ?>
                                    <a href="<?= $configureUrl ?>" class="btn btn-zouza w-100 py-2 fw-semibold shadow-sm" aria-label="Personnaliser le coffret <?= e($box['nom']) ?>">
                                        Personnaliser ce coffret &rarr;
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
