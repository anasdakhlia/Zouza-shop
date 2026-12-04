<?php
$featuredPredefined = $featuredPredefined ?? [];
$featuredBoxes      = $featuredBoxes ?? [];
$featuredProducts   = $featuredProducts ?? [];
$heroShowcaseImage  = $heroShowcaseImage ?? null;
?>
<div class="row justify-content-center">
    <div class="col-lg-11">
        <!-- ========================================================
             1. HERO ARTISANAL SWEET ZOUZZA — BY CYRINE
             ======================================================== -->
        <section class="hero-signature-wrapper mb-5" aria-labelledby="homeHeroTitle">
            <div class="watermark-signature" aria-hidden="true">Sweet Zouzza</div>

            <div class="hero-content row align-items-center g-4 py-2">
                <div class="<?= $heroShowcaseImage ? 'col-lg-7 text-center text-lg-start' : 'col-12 text-center' ?>">
                    <div class="mb-3">
                        <span class="badge badge-caramel px-3 py-2 rounded-pill small d-inline-block">
                            <span aria-hidden="true">&#127856;</span> Haute Pâtisserie Artisanale &bull; Confection Tunisienne
                        </span>
                    </div>

                    <div class="d-flex <?= $heroShowcaseImage ? 'justify-content-center justify-content-lg-start' : 'justify-content-center' ?> mb-1">
                        <div class="brand-hero-title-group position-relative d-inline-block">
                            <h1 id="homeHeroTitle" class="brand-hero-title mb-0">Sweet Zouzza</h1>
                            <span class="brand-hero-signature">by Cyrine</span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="brand-hero-subtitle mb-0">since 2008</div>
                    </div>

                    <p class="lead text-muted mb-4 <?= $heroShowcaseImage ? '' : 'mx-auto' ?>" style="max-width: 600px; font-size: 1.04rem;">
                        L'alliance subtile d'une pâte sablée croustillante aux formes de noix, garnie d'amandes torréfiées, pistaches fraîches et chocolat fondant d'exception.
                    </p>

                    <div class="d-flex flex-wrap <?= $heroShowcaseImage ? 'justify-content-center justify-content-lg-start' : 'justify-content-center' ?> gap-2 gap-sm-3 mb-4">
                        <a href="<?= BASE_URL ?>/products" class="btn btn-zouza px-4 py-2 shadow-sm">
                            Découvrir nos Zouzzas &rarr;
                        </a>
                        <a href="<?= BASE_URL ?>/predefined-boxes" class="btn btn-zouza-caramel px-4 py-2 shadow-sm">
                            Coffrets Prédéfinis &rarr;
                        </a>
                        <a href="<?= BASE_URL ?>/boxes" class="btn btn-zouza-outline px-4 py-2">
                            Sur-Mesure &rarr;
                        </a>
                    </div>

                    <div class="d-flex flex-wrap <?= $heroShowcaseImage ? 'justify-content-center justify-content-lg-start' : 'justify-content-center' ?> gap-2">
                        <span class="home-trust-chip">
                            <span class="text-success" aria-hidden="true">&#10003;</span> Ingrédients 100% naturels
                        </span>
                        <span class="home-trust-chip">
                            <span class="text-success" aria-hidden="true">&#10003;</span> Retrait atelier gratuit (0.000 DT)
                        </span>
                        <span class="home-trust-chip">
                            <span class="text-success" aria-hidden="true">&#10003;</span> Confection fraîche du jour
                        </span>
                    </div>
                </div>

                <?php if ($heroShowcaseImage): ?>
                    <div class="col-lg-5">
                        <div class="home-visual-frame" style="aspect-ratio: 4 / 3;">
                            <img src="<?= e($heroShowcaseImage['url']) ?>"
                                 alt="<?= e($heroShowcaseImage['alt']) ?>"
                                 loading="eager">
                            <div class="position-absolute bottom-0 start-0 end-0 p-3" style="background: linear-gradient(transparent, rgba(43, 30, 22, 0.78));">
                                <span class="badge badge-gold rounded-pill px-3 py-1 small mb-1">Atelier Tunisien</span>
                                <div class="text-white fw-semibold small">Confection artisanale prête à offrir ou sur-mesure</div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- ========================================================
             2. LES 3 EXPÉRIENCES GOURMANDES SWEET ZOUZZA
             ======================================================== -->
        <section class="mb-5" aria-label="Nos univers de commande">
            <div class="row g-4 text-start">
                <div class="col-md-4">
                    <div class="card card-zouza card-hover h-100 p-4 d-flex flex-column bg-white">
                        <div class="mb-2">
                            <span class="badge badge-gold px-3 py-1 rounded-pill small">
                                Prêts à Offrir
                            </span>
                        </div>
                        <h2 class="h5 fw-bold text-dark mb-2">Coffrets Prédéfinis Signatures</h2>
                        <p class="text-muted small mb-4 flex-grow-1">
                            Des assortiments équilibrés imaginés par notre atelier artisanal, prêts à être commandés en un clic sans supplément de boîte.
                        </p>
                        <a href="<?= BASE_URL ?>/predefined-boxes" class="btn btn-zouza-caramel btn-sm w-100 py-2">
                            Voir les coffrets signatures &rarr;
                        </a>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card card-zouza card-hover h-100 p-4 d-flex flex-column bg-white">
                        <div class="mb-2">
                            <span class="badge badge-caramel px-3 py-1 rounded-pill small">
                                Atelier Sur-Mesure
                            </span>
                        </div>
                        <h2 class="h5 fw-bold text-dark mb-2">Composez votre Coffret</h2>
                        <p class="text-muted small mb-4 flex-grow-1">
                            Choisissez votre format (6, 12 pièces ou plus) et garnissez votre boîte pièce par pièce avec vos parfums préférés.
                        </p>
                        <a href="<?= BASE_URL ?>/boxes" class="btn btn-zouza btn-sm w-100 py-2">
                            Personnaliser mon coffret &rarr;
                        </a>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card card-zouza card-hover h-100 p-4 d-flex flex-column bg-white">
                        <div class="mb-2">
                            <span class="badge badge-zouza px-3 py-1 rounded-pill small">
                                Catalogue & Pièces
                            </span>
                        </div>
                        <h2 class="h5 fw-bold text-dark mb-2">Nos Délices & Pièces</h2>
                        <p class="text-muted small mb-4 flex-grow-1">
                            Explorez nos créations artisanales aux amandes, pistaches, noisettes et chocolat, ainsi que nos pièces individuelles.
                        </p>
                        <a href="<?= BASE_URL ?>/products" class="btn btn-zouza-outline btn-sm w-100 py-2">
                            Parcourir le catalogue &rarr;
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- ========================================================
             3. COFFRETS SIGNATURES À DÉCOUVRIR
             ======================================================== -->
        <?php if (!empty($featuredPredefined)): ?>
            <section class="mb-5" aria-labelledby="homeSignaturesHeading">
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4 border-bottom pb-3">
                    <div>
                        <span class="badge badge-gold px-3 py-1 rounded-pill small mb-1 d-inline-block">Sélections de l'Atelier</span>
                        <h2 id="homeSignaturesHeading" class="h3 fw-bold text-dark mb-0">Nos Coffrets Signatures</h2>
                    </div>
                    <a href="<?= BASE_URL ?>/predefined-boxes" class="text-decoration-none fw-semibold small text-zouza">
                        Voir tous les coffrets &rarr;
                    </a>
                </div>

                <div class="row g-4">
                    <?php foreach ($featuredPredefined as $pb): ?>
                        <?php
                        $pbImgUrl = null;
                        $candidates = !empty($pb['all_images'])
                            ? $pb['all_images']
                            : array_filter([$pb['image'] ?? null, $pb['box_image'] ?? null, $pb['box_image_2'] ?? null]);
                        foreach ($candidates as $cImg) {
                            if (!empty($cImg) && file_exists(ROOT_PATH . '/uploads/boxes/' . $cImg)) {
                                $pbImgUrl = BASE_URL . '/uploads/boxes/' . rawurlencode($cImg);
                                break;
                            }
                        }
                        ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card card-zouza card-hover h-100 overflow-hidden d-flex flex-column bg-white">
                                <div class="product-image-container" style="height: 200px;">
                                    <?php if ($pbImgUrl !== null): ?>
                                        <img src="<?= e($pbImgUrl) ?>" alt="<?= e($pb['nom']) ?>" class="w-100 h-100" loading="lazy" style="object-fit: cover;">
                                    <?php else: ?>
                                        <div class="zouza-img-fallback">
                                            <div class="zouza-img-fallback-monogram" aria-hidden="true">&#127873;</div>
                                            <span class="small fw-semibold">Coffret Signature</span>
                                        </div>
                                    <?php endif; ?>
                                    <span class="position-absolute top-0 end-0 m-3 badge badge-zouza px-3 py-2 rounded-pill shadow-sm">
                                        <?= (int)$pb['box_capacite'] ?> pièces
                                    </span>
                                </div>
                                <div class="card-body p-4 d-flex flex-column">
                                    <h3 class="h5 fw-bold text-dark mb-2"><?= e($pb['nom']) ?></h3>
                                    <?php if (!empty($pb['description'])): ?>
                                        <p class="text-muted small mb-3 flex-grow-1"><?= e(mb_strimwidth($pb['description'], 0, 100, '...')) ?></p>
                                    <?php else: ?>
                                        <p class="text-muted small mb-3 flex-grow-1">Assortiment signature prêt à déguster, sans supplément d'emballage.</p>
                                    <?php endif; ?>
                                    <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-auto">
                                        <span class="fs-5 price-tag"><?= Money::format((string)$pb['prix_total']) ?></span>
                                        <a href="<?= BASE_URL ?>/predefined-boxes" class="btn btn-zouza btn-sm">Commander &rarr;</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- ========================================================
             4. SÉLECTION DU CATALOGUE
             ======================================================== -->
        <?php if (!empty($featuredProducts)): ?>
            <section class="mb-5" aria-labelledby="homeProductsHeading">
                <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-4 border-bottom pb-3">
                    <div>
                        <span class="badge badge-caramel px-3 py-1 rounded-pill small mb-1 d-inline-block">Fait Maison</span>
                        <h2 id="homeProductsHeading" class="h3 fw-bold text-dark mb-0">Nos Douceurs du Moment</h2>
                    </div>
                    <a href="<?= BASE_URL ?>/products" class="text-decoration-none fw-semibold small text-zouza">
                        Explorer tout le catalogue &rarr;
                    </a>
                </div>

                <div class="row g-4">
                    <?php foreach ($featuredProducts as $prod): ?>
                        <?php
                        $prodDetailUrl = !empty($prod['slug'])
                            ? BASE_URL . '/products/detail?slug=' . urlencode($prod['slug'])
                            : BASE_URL . '/products/detail?id=' . (int)$prod['product_id'];
                        $img1 = trim((string)($prod['image'] ?? ''));
                        $img2 = trim((string)($prod['image_2'] ?? ''));
                        $displayImg = ($img1 !== '' && file_exists(ROOT_PATH . '/uploads/products/' . $img1))
                            ? $img1
                            : (($img2 !== '' && file_exists(ROOT_PATH . '/uploads/products/' . $img2)) ? $img2 : '');
                        $hasImg = ($displayImg !== '');
                        ?>
                        <div class="col-md-6 col-lg-4">
                            <div class="card card-zouza card-hover h-100 overflow-hidden d-flex flex-column bg-white">
                                <div class="product-image-container" style="height: 200px;">
                                    <?php if ($hasImg): ?>
                                        <img src="<?= BASE_URL ?>/uploads/products/<?= e(rawurlencode($displayImg)) ?>" alt="<?= e($prod['nom']) ?>" class="w-100 h-100" loading="lazy" style="object-fit: cover;">
                                    <?php else: ?>
                                        <div class="zouza-img-fallback">
                                            <div class="zouza-img-fallback-monogram" aria-hidden="true">
                                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3c4.5 0 8 3.6 8 8.5 0 4.8-3.6 9.5-8 9.5s-8-4.7-8-9.5C4 6.6 7.5 3 12 3Z"/><path d="M12 3v18"/></svg>
                                            </div>
                                            <span class="small fw-semibold">Zouzza Artisanale</span>
                                        </div>
                                    <?php endif; ?>
                                    <span class="position-absolute top-0 start-0 m-3 badge bg-white text-dark shadow-sm rounded-pill px-3 py-1 border">
                                        <?= e($prod['category_name']) ?>
                                    </span>
                                </div>
                                <div class="card-body p-4 d-flex flex-column">
                                    <h3 class="h5 fw-bold text-dark mb-2">
                                        <a href="<?= $prodDetailUrl ?>" class="text-decoration-none text-dark"><?= e($prod['nom']) ?></a>
                                    </h3>
                                    <p class="text-muted small mb-3 flex-grow-1">
                                        <?= !empty($prod['description']) ? e(mb_strimwidth($prod['description'], 0, 95, '...')) : 'Pâtisserie artisanale faite maison avec des ingrédients sélectionnés.' ?>
                                    </p>
                                    <div class="d-flex justify-content-between align-items-center pt-3 border-top mt-auto gap-2">
                                        <div>
                                            <span class="small text-muted d-block"><?= (int)($prod['is_piece'] ?? 0) === 1 ? 'Par pièce' : 'Prix' ?></span>
                                            <span class="fs-5 price-tag"><?= Money::format((string)$prod['prix']) ?></span>
                                        </div>
                                        <?php if ((int)($prod['is_piece'] ?? 0) === 1): ?>
                                            <a href="<?= BASE_URL ?>/boxes/configure?preselect_piece=<?= (int)$prod['product_id'] ?>" class="btn btn-zouza btn-sm">En coffret &rarr;</a>
                                        <?php else: ?>
                                            <a href="<?= $prodDetailUrl ?>" class="btn btn-zouza-outline btn-sm">Découvrir &rarr;</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- ========================================================
             5. ENGAGEMENTS ATELIER & SUIVI COMMANDE
             ======================================================== -->
        <section class="card card-zouza p-4 p-md-5 bg-white" aria-label="Nos engagements atelier">
            <div class="row g-4 align-items-center text-start">
                <div class="col-md-4">
                    <div class="d-flex align-items-start gap-3">
                        <div class="zouza-img-fallback-monogram flex-shrink-0" style="width: 48px; height: 48px;" aria-hidden="true">&#127978;</div>
                        <div>
                            <h3 class="h6 fw-bold text-dark mb-1">Retrait gratuit à l'atelier</h3>
                            <p class="small text-muted mb-0">Retirez votre coffret directement sans frais de livraison (0.000 DT) ou optez pour la livraison (7.000 DT).</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-flex align-items-start gap-3">
                        <div class="zouza-img-fallback-monogram flex-shrink-0" style="width: 48px; height: 48px;" aria-hidden="true">&#128279;</div>
                        <div>
                            <h3 class="h6 fw-bold text-dark mb-1">Suivi de commande sans compte</h3>
                            <p class="small text-muted mb-0">Consultez l'avancement de votre préparation à tout moment grâce à votre lien sécurisé personnel.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="d-flex align-items-start gap-3">
                        <div class="zouza-img-fallback-monogram flex-shrink-0" style="width: 48px; height: 48px;" aria-hidden="true">&#128172;</div>
                        <div>
                            <h3 class="h6 fw-bold text-dark mb-1">Contact direct WhatsApp</h3>
                            <p class="small text-muted mb-0">Une demande particulière pour un événement ou un cadeau ? Échangez directement avec l'atelier.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
