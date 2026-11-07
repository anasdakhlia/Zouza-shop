<div class="row justify-content-center">
    <div class="col-lg-8 text-center">
        <div class="card shadow-sm border-0 p-4 p-md-5 rounded-4 bg-white card-zouza mb-4">
            <span class="badge bg-light text-muted border rounded-pill px-3 py-2 d-inline-block mb-3 small">
                &#127856; Pâtisserie Artisanale Tunisienne
            </span>
            <h1 class="display-6 fw-bold text-dark mb-3">
                <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>
            </h1>
            <p class="lead text-muted mb-4 px-lg-4">
                <?= htmlspecialchars($tagline, ENT_QUOTES, 'UTF-8') ?>
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-3 mb-4">
                <a href="<?= BASE_URL ?>/products" class="btn btn-zouza px-4 py-2 fs-6 shadow-sm">
                    &#129367; Découvrir nos Zouzas &rarr;
                </a>
                <a href="<?= BASE_URL ?>/boxes" class="btn btn-outline-dark px-4 py-2 fs-6 shadow-sm">
                    &#127852; Composer un coffret sur-mesure &rarr;
                </a>
            </div>
            <div class="d-inline-flex align-items-center justify-content-center gap-2 text-success small bg-success-subtle px-3 py-2 rounded-pill">
                <span>&#10003;</span> Confection fraîche &bull; Ingrédients 100% naturels &bull; Livraison rapide
            </div>
        </div>

        <!-- Section mise en avant des Coffrets Personnalisables -->
        <div class="card shadow-sm border-0 p-4 rounded-4 bg-white card-zouza text-start">
            <div class="row align-items-center g-3">
                <div class="col-md-8">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 rounded-pill small">
                            &#127852; Nouveauté
                        </span>
                        <strong class="text-dark">Créez votre assortiment idéal</strong>
                    </div>
                    <h2 class="h5 fw-bold text-dark mb-2">Composez votre boîte de Zouza sur-mesure</h2>
                    <p class="text-muted small mb-0">
                        Choisissez votre format (6, 12 pièces ou plus) et sélectionnez exactement le nombre de pièces pour chaque saveur : Chocolat, Citron, Pistache, Noisette...
                    </p>
                </div>
                <div class="col-md-4 text-md-end text-center">
                    <a href="<?= BASE_URL ?>/boxes" class="btn btn-zouza px-3 py-2 fw-semibold shadow-sm w-100 w-md-auto">
                        Personnaliser mon coffret &rarr;
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
