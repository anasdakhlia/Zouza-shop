<?php
$atelierName      = trim((string)($atelier['nom_atelier'] ?? 'Sweet Zouzza — By Cyrine'));
$atelierSlogan    = trim((string)($atelier['slogan'] ?? 'Le goût qui fait la différence'));
$atelierHistory   = trim((string)($atelier['histoire'] ?? ''));
$atelierAddress   = trim((string)($atelier['adresse'] ?? 'Menzel Bouzelfa'));
$atelierCity      = trim((string)($atelier['ville'] ?? 'Nabeul, Tunisie'));
$atelierHours     = trim((string)($atelier['horaires'] ?? 'Tous les jours sauf le lundi'));
$atelierPhone     = trim((string)($atelier['telephone'] ?? '99324295'));
$waAboutConfig    = $whatsappConfig ?? $atelier;
$waAboutUrl       = class_exists('WhatsApp') ? WhatsApp::buildFloatingContactUrl($waAboutConfig) : '';
$waAboutDisplay   = class_exists('WhatsApp')
    ? WhatsApp::formatDisplayNumber((string)($waAboutConfig['whatsapp'] ?? ''))
    : '';
if ($waAboutDisplay === '') {
    $waAboutDisplay = $atelierPhone;
}
$atelierEmail     = trim((string)($atelier['email'] ?? 'sweetzouzza@gmail.com'));
$atelierMaps      = trim((string)($atelier['google_maps_url'] ?? ''));
$atelierPickup    = trim((string)($atelier['instructions_retrait'] ?? ''));
$atelierInstagram = trim((string)($atelier['instagram_url'] ?? ''));
$atelierFacebook  = trim((string)($atelier['facebook_url'] ?? ''));
$atelierImage     = trim((string)($atelier['image'] ?? ''));
$rootDir          = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
$hasAtelierImage  = $atelierImage !== '' && file_exists($rootDir . '/uploads/atelier/' . $atelierImage);
?>
<nav aria-label="breadcrumb" class="mb-4">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= BASE_URL ?>/" class="text-decoration-none text-zouza">Accueil</a></li>
        <li class="breadcrumb-item active" aria-current="page">À propos &amp; Atelier</li>
    </ol>
</nav>

<!-- En-tête de présentation de l'atelier -->
<div class="card card-zouza p-4 p-md-5 mb-4 bg-white">
    <div class="row g-4 align-items-center">
        <div class="col-md-5 text-center">
            <?php if ($hasAtelierImage): ?>
                <img src="<?= BASE_URL ?>/uploads/atelier/<?= e(rawurlencode($atelierImage)) ?>"
                     alt="<?= e($atelierName) ?>"
                     class="img-fluid rounded-4 shadow-sm border"
                     style="max-height: 320px; width: 100%; object-fit: cover;">
            <?php else: ?>
                <div class="p-4 rounded-4 bg-light border d-inline-flex flex-column align-items-center justify-content-center w-100" style="min-height: 240px;">
                    <img src="<?= BASE_URL ?>/assets/img/logo.webp"
                         alt="<?= e($atelierName) ?>"
                         class="rounded-3 shadow-sm mb-3"
                         style="max-height: 150px; width: auto;">
                    <div class="brand-navbar-title" style="font-size: 2.3rem;">Sweet Zouzza</div>
                    <div class="brand-navbar-subtitle">By Cyrine</div>
                </div>
            <?php endif; ?>
        </div>

        <div class="col-md-7">
            <span class="badge badge-caramel px-3 py-2 rounded-pill small mb-2 d-inline-block">
                &#127978; Notre Atelier Artisanal
            </span>
            <h1 class="h2 fw-bold text-dark mb-2"><?= e($atelierName) ?></h1>
            <p class="fw-semibold text-zouza mb-3 fs-5">&laquo; <?= e($atelierSlogan) ?> &raquo;</p>
            <div class="text-muted mb-4" style="line-height: 1.75;">
                <?= nl2br(e($atelierHistory)) ?>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="<?= BASE_URL ?>/predefined-boxes" class="btn btn-zouza px-4 py-2">
                    Coffrets Prédéfinis &rarr;
                </a>
                <a href="<?= BASE_URL ?>/boxes" class="btn btn-zouza-outline px-4 py-2">
                    Composer un coffret sur-mesure
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Informations pratiques : Adresse, Horaires, Contact & Retrait -->
<div class="row g-4 mb-4">
    <!-- Localisation & Horaires -->
    <div class="col-lg-6">
        <div class="card card-zouza p-4 h-100 bg-white">
            <h2 class="h4 fw-bold text-dark mb-3 border-bottom pb-2">
                &#128205; Localisation &amp; Horaires
            </h2>

            <div class="mb-3">
                <span class="small text-muted d-block">Adresse de l'atelier :</span>
                <strong class="text-dark fs-6">
                    <?= e($atelierAddress) ?><?= $atelierCity !== '' ? ', ' . e($atelierCity) : '' ?>
                </strong>
            </div>

            <div class="mb-3">
                <span class="small text-muted d-block">Horaires d'ouverture et de retrait :</span>
                <div class="p-3 bg-light rounded-3 border text-dark fw-medium mt-1">
                    &#128338; <?= nl2br(e($atelierHours)) ?>
                </div>
            </div>

            <?php if ($atelierMaps !== ''): ?>
                <div class="mt-auto pt-2">
                    <a href="<?= e($atelierMaps) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-zouza-caramel btn-sm">
                        &#128205; Ouvrir dans Google Maps &rarr;
                    </a>
                </div>
            <?php else: ?>
                <div class="alert alert-light border rounded-3 mb-0 small text-muted mt-auto">
                    &#128172; <strong>Localisation Google Maps :</strong> le lien exact de notre atelier vous est envoyé directement sur WhatsApp après la validation de votre commande.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Coordonnées & Réseaux Sociaux -->
    <div class="col-lg-6">
        <div class="card card-zouza p-4 h-100 bg-white">
            <h2 class="h4 fw-bold text-dark mb-3 border-bottom pb-2">
                &#128222; Contact &amp; Réseaux Sociaux
            </h2>

            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <span class="small text-muted d-block">Téléphone :</span>
                    <a href="tel:<?= e(preg_replace('/\s+/', '', $atelierPhone)) ?>" class="fw-bold text-decoration-none text-zouza fs-5">
                        <?= e($atelierPhone) ?>
                    </a>
                </div>
                <div class="col-sm-6">
                    <span class="small text-muted d-block">Email :</span>
                    <a href="mailto:<?= e($atelierEmail) ?>" class="fw-semibold text-decoration-none text-dark">
                        <?= e($atelierEmail) ?>
                    </a>
                </div>
            </div>

            <?php if ($waAboutUrl !== ''): ?>
                <div class="mb-3">
                    <a href="<?= e($waAboutUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp-zouza btn-sm px-3 py-2 rounded-pill">
                        <?= class_exists('WhatsApp') ? WhatsApp::iconSvg(16) : '&#128172;' ?>
                        <span>Écrire sur WhatsApp (<?= e($waAboutDisplay) ?>)</span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if ($atelierInstagram !== '' || $atelierFacebook !== ''): ?>
                <div class="border-top pt-3 mt-auto">
                    <span class="small text-muted d-block mb-2">Suivez nos créations gourmandes :</span>
                    <div class="d-flex flex-wrap gap-2">
                        <?php if ($atelierInstagram !== ''): ?>
                            <a href="<?= e($atelierInstagram) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                                Instagram &rarr;
                            </a>
                        <?php endif; ?>
                        <?php if ($atelierFacebook !== ''): ?>
                            <a href="<?= e($atelierFacebook) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                Facebook &rarr;
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Retrait en atelier vs Livraison -->
<div class="card card-zouza p-4 bg-white">
    <div class="row g-4 align-items-center">
        <div class="col-lg-8">
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 small mb-2">
                &#127978; Retrait gratuit en atelier
            </span>
            <h2 class="h4 fw-bold text-dark mb-2">Commander en ligne &amp; retirer sans frais de livraison</h2>
            <p class="text-muted mb-0" style="line-height: 1.65;">
                <?= $atelierPickup !== ''
                    ? nl2br(e($atelierPickup))
                    : 'Sélectionnez « Retrait en atelier (À emporter) » lors de la validation de votre commande pour bénéficier de 0.000 DT de frais de livraison.' ?>
            </p>
        </div>
        <div class="col-lg-4 text-lg-end">
            <a href="<?= BASE_URL ?>/products" class="btn btn-zouza px-4 py-3 fw-semibold w-100 w-lg-auto">
                Découvrir nos Zouzzas &rarr;
            </a>
        </div>
    </div>
</div>

<?php
$suggestionReturnTo = '/about';
$suggestionInputId  = 'aboutSuggestionInput';
require __DIR__ . '/_suggestion_box.php';
?>
