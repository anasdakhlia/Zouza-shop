<div class="container py-2">
    <!-- En-tête de la page -->
    <div class="text-center mb-5">
        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 rounded-pill small mb-2 d-inline-block">
            &#127852; Confection Sur-Mesure
        </span>
        <h1 class="display-5 fw-bold text-dark mb-3">Nos Coffrets Personnalisables</h1>
        <p class="lead text-muted mx-auto" style="max-width: 680px;">
            Sélectionnez votre format de boîte et garnissez-le selon vos envies en choisissant le nombre exact de Zouzas pour chaque parfum d'exception.
        </p>

        <!-- Étapes du parcours de personnalisation -->
        <div class="row g-3 justify-content-center mt-3 text-start">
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
    </div>

    <?php if (empty($boxes)): ?>
        <div class="row justify-content-center">
            <div class="col-md-8 text-center py-5">
                <div class="card shadow-sm border-0 p-5 rounded-4 bg-white">
                    <span class="fs-1 d-block mb-3">&#128230;</span>
                    <h3 class="h4 text-dark fw-bold mb-2">Aucun coffret disponible pour le moment</h3>
                    <p class="text-muted mb-4">Nos maîtres pâtissiers préparent de nouveaux formats. En attendant, découvrez notre catalogue de délices prêts à déguster.</p>
                    <div>
                        <a href="<?= BASE_URL ?>/products" class="btn btn-zouza px-4 py-2">
                            &#129367; Parcourir nos Zouzas au détail &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4 justify-content-center">
            <?php foreach ($boxes as $box): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 shadow-sm border-0 rounded-4 overflow-hidden card-zouza d-flex flex-column bg-white">
                        <!-- Visuel du coffret -->
                        <div class="position-relative bg-light text-center" style="height: 220px; overflow: hidden;">
                            <?php if (!empty($box['image'])): ?>
                                <img src="<?= BASE_URL ?>/uploads/boxes/<?= e($box['image']) ?>" alt="Format de coffret <?= e($box['nom']) ?> (<?= (int)$box['capacite'] ?> pièces)" class="w-100 h-100" style="object-fit: cover;">
                            <?php else: ?>
                                <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-muted" role="img" aria-label="Format de coffret <?= e($box['nom']) ?> (<?= (int)$box['capacite'] ?> pièces)">
                                    <span style="font-size: 3.5rem;" aria-hidden="true">&#127852;</span>
                                    <small class="text-secondary mt-1">Coffret Artisanal</small>
                                </div>
                            <?php endif; ?>
                            <!-- Badge Capacité dynamique -->
                            <span class="position-absolute top-0 end-0 m-3 badge bg-primary fs-6 px-3 py-2 rounded-pill shadow-sm">
                                &#127852; <?= (int)$box['capacite'] ?> pièces
                            </span>
                        </div>

                        <!-- Corps de la carte -->
                        <div class="card-body p-4 d-flex flex-column">
                            <h2 class="h5 fw-bold text-dark mb-2"><?= e($box['nom']) ?></h2>
                            <p class="text-muted small mb-4 flex-grow-1">
                                <?= !empty($box['description']) ? e($box['description']) : 'Garnissez ce coffret avec l\'assortiment de vos parfums de Zouza favoris.' ?>
                            </p>

                            <!-- Caractéristiques & CTA -->
                            <div class="pt-3 border-top mt-auto">
                                <div class="d-flex align-items-center justify-content-between mb-3 text-muted small">
                                    <span>&#10003; Choix libre des saveurs</span>
                                    <span class="text-success fw-semibold">Zéro supplément boîte</span>
                                </div>
                                <a href="<?= BASE_URL ?>/boxes/configure?id=<?= (int)$box['box_id'] ?>" class="btn btn-zouza w-100 py-2 fw-semibold shadow-sm" aria-label="Personnaliser le coffret <?= e($box['nom']) ?>">
                                    Personnaliser ce coffret &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

