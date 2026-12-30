<?php
$activeLocale = class_exists('Lang') ? Lang::current() : 'fr';
$activeDir    = class_exists('Lang') ? Lang::dir() : 'ltr';
$isRtlLayout  = class_exists('Lang') ? Lang::isRtl() : false;
$seoTitle = !empty($pageTitle) ? (string)$pageTitle : APP_NAME;
$seoDesc = !empty($metaDescription) ? (string)$metaDescription : (function_exists('__') ? __('site.default_meta') : (APP_NAME . ' — Pâtisserie artisanale tunisienne.'));
if (!empty($canonicalUrl)) {
    $seoCanonical = (string)$canonicalUrl;
} else {
    $reqPathOnly = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';
    $basePathOnly = (string)(parse_url(BASE_URL, PHP_URL_PATH) ?: '');
    if ($basePathOnly !== '' && str_starts_with($reqPathOnly, $basePathOnly)) {
        $reqPathOnly = substr($reqPathOnly, strlen($basePathOnly)) ?: '/';
    }
    $reqPathOnly = '/' . ltrim($reqPathOnly, '/');
    $seoCanonical = rtrim(BASE_URL, '/') . $reqPathOnly;
}
$seoRobots = !empty($robotsMeta) ? (string)$robotsMeta : 'index, follow';
$seoOgType = !empty($ogType) ? (string)$ogType : 'website';
$seoOgLocale = class_exists('Lang') ? Lang::ogLocale() : 'fr_FR';
$seoOgImage = !empty($ogImage) ? (string)$ogImage : (rtrim(BASE_URL, '/') . '/assets/img/logo.webp');
$seoHreflangUrls = (!empty($hreflangUrls) && is_array($hreflangUrls)) ? $hreflangUrls : [];
$seoJsonLdList = [];
if (!empty($structuredData) && is_array($structuredData)) {
    $seoJsonLdList = array_is_list($structuredData) ? $structuredData : [$structuredData];
}
$isProdEnv = (defined('APP_ENV') && APP_ENV === 'production');
$ga4Id = ($isProdEnv && defined('GA4_MEASUREMENT_ID') && preg_match('/^G-[A-Z0-9]+$/i', GA4_MEASUREMENT_ID) === 1) ? GA4_MEASUREMENT_ID : '';
$metaPixelId = ($isProdEnv && defined('META_PIXEL_ID') && preg_match('/^\d{8,20}$/', META_PIXEL_ID) === 1) ? META_PIXEL_ID : '';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($activeLocale, ENT_QUOTES, 'UTF-8') ?>" dir="<?= htmlspecialchars($activeDir, ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="<?= htmlspecialchars($seoDesc, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="robots" content="<?= htmlspecialchars($seoRobots, ENT_QUOTES, 'UTF-8') ?>">
    <link rel="canonical" href="<?= htmlspecialchars($seoCanonical, ENT_QUOTES, 'UTF-8') ?>">
    <?php foreach ($seoHreflangUrls as $hlCode => $hlHref): ?>
    <link rel="alternate" hreflang="<?= htmlspecialchars((string)$hlCode, ENT_QUOTES, 'UTF-8') ?>" href="<?= htmlspecialchars((string)$hlHref, ENT_QUOTES, 'UTF-8') ?>">
    <?php endforeach; ?>

    <!-- Open Graph / Réseaux Sociaux -->
    <meta property="og:locale" content="<?= htmlspecialchars($seoOgLocale, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:type" content="<?= htmlspecialchars($seoOgType, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:site_name" content="<?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($seoDesc, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:url" content="<?= htmlspecialchars($seoCanonical, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:image" content="<?= htmlspecialchars($seoOgImage, ENT_QUOTES, 'UTF-8') ?>">

    <!-- Twitter Cards -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($seoTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($seoDesc, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($seoOgImage, ENT_QUOTES, 'UTF-8') ?>">

    <?php foreach ($seoJsonLdList as $schemaItem): ?>
        <?php $jsonLd = json_encode($schemaItem, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>
        <?php if ($jsonLd !== false): ?>
    <script type="application/ld+json"><?= $jsonLd ?></script>
        <?php endif; ?>
    <?php endforeach; ?>

    <!-- Polices Typographiques Gourmandes & Italiennes (+ Cairo si Arabe) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Italianno&family=Plus+Jakarta+Sans:wght@400;500;600;700<?= $isRtlLayout ? '&family=Cairo:wght@400;600;700' : '' ?>&display=swap" rel="stylesheet">

    <?php if ($isRtlLayout): ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <?php else: ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <?php endif; ?>
    <link href="<?= BASE_URL ?>/assets/css/front.css?v=<?= file_exists(dirname(__DIR__, 2) . '/assets/css/front.css') ? filemtime(dirname(__DIR__, 2) . '/assets/css/front.css') : '20261114' ?>" rel="stylesheet">
    <?php if ($isRtlLayout): ?>
    <style>body { font-family: 'Cairo', 'Plus Jakarta Sans', system-ui, sans-serif; }</style>
    <?php endif; ?>

    <?php if ($ga4Id !== ''): ?>
    <!-- Google Analytics 4 (actif uniquement en production si GA4_MEASUREMENT_ID est configure) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= htmlspecialchars($ga4Id, ENT_QUOTES, 'UTF-8') ?>"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', <?= json_encode($ga4Id, JSON_UNESCAPED_SLASHES) ?>);
    </script>
    <?php endif; ?>

    <?php if ($metaPixelId !== ''): ?>
    <!-- Meta Pixel (actif uniquement en production si META_PIXEL_ID est configure) -->
    <script>
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
        n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
        n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
        document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', <?= json_encode($metaPixelId, JSON_UNESCAPED_SLASHES) ?>);
        fbq('track', 'PageView');
    </script>
    <?php endif; ?>

    <script>
        window.ZouzaTracking = window.ZouzaTracking || {
            track: function (eventName, params) {
                var payload = params || {};
                if (typeof window.fbq === 'function') {
                    window.fbq('track', eventName, payload);
                }
                if (typeof window.gtag === 'function') {
                    var gaMap = {
                        ViewContent: 'view_item',
                        AddToCart: 'add_to_cart',
                        InitiateCheckout: 'begin_checkout',
                        Purchase: 'purchase'
                    };
                    window.gtag('event', gaMap[eventName] || eventName, payload);
                }
            }
        };
    </script>
</head>
<body>
    <a href="#main-content" class="skip-link"><?= htmlspecialchars(__('site.skip_to_content'), ENT_QUOTES, 'UTF-8') ?></a>
    <header>
        <nav class="navbar navbar-expand-xl navbar-zouza py-2">
            <div class="container-fluid container-zouza-nav px-3 px-xxl-4">
                <!-- Brand Logo : Sweet Zouzza — By Cyrine -->
                <a class="navbar-brand brand-navbar d-flex align-items-center me-2 flex-shrink-0" href="<?= htmlspecialchars(Lang::url('/'), ENT_QUOTES, 'UTF-8') ?>" title="Sweet Zouzza — By Cyrine | <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?>">
                    <img src="<?= BASE_URL ?>/assets/img/logo.webp" alt="Sweet Zouzza Logo" class="brand-logo-img me-2 me-sm-3">
                    <div class="d-flex flex-column justify-content-center">
                        <span class="brand-navbar-title">Sweet Zouzza</span>
                        <span class="brand-navbar-subtitle">By Cyrine</span>
                        <span class="visually-hidden"><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                </a>
                <span class="navbar-text navbar-slogan d-none d-xl-inline-flex align-items-center border-start ps-2 ms-1 me-2">
                    <?= htmlspecialchars(__('site.slogan'), ENT_QUOTES, 'UTF-8') ?>
                </span>

                <!-- Quick Action: Lang Switcher + Cart Badge + Mobile/Tablet Navbar Toggler -->
                <div class="d-flex align-items-center gap-2 order-xl-last flex-shrink-0 ms-auto ms-xl-2">
                    <?php
                        $switchQuery = !empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '';
                        $rawReqPath = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';
                        $baseP = (string)(parse_url(BASE_URL, PHP_URL_PATH) ?: '');
                        if ($baseP !== '' && str_starts_with($rawReqPath, $baseP)) {
                            $rawReqPath = substr($rawReqPath, strlen($baseP)) ?: '/';
                        }
                        $cleanInternalPath = class_exists('Lang') ? Lang::detectFromPath($rawReqPath) : $rawReqPath;
                        // Restore activeLocale since detectFromPath mutates static state
                        if (class_exists('Lang')) {
                            Lang::setCurrent($activeLocale);
                        }
                    ?>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Language switcher">
                        <?php foreach (['fr' => 'FR', 'en' => 'EN', 'ar' => 'AR'] as $lCode => $lLabel): ?>
                            <?php $switchHref = $seoHreflangUrls[$lCode] ?? Lang::url($cleanInternalPath . $switchQuery, $lCode, true); ?>
                            <a href="<?= htmlspecialchars($switchHref, ENT_QUOTES, 'UTF-8') ?>"
                               class="btn <?= $activeLocale === $lCode ? 'btn-zouza text-white' : 'btn-outline-secondary' ?> px-2 py-1"
                               hreflang="<?= htmlspecialchars($lCode, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($lLabel, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <?php $cartCount = class_exists('Cart') ? Cart::countItems() : 0; ?>
                    <a href="<?= htmlspecialchars(Lang::url('/cart'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-cart-nav position-relative" title="<?= htmlspecialchars(__('nav.view_cart'), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(__('nav.view_cart'), ENT_QUOTES, 'UTF-8') ?><?= $cartCount > 0 ? ' (' . $cartCount . ')' : '' ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="cart-icon" aria-hidden="true">
                            <circle cx="8" cy="21" r="1.5"></circle>
                            <circle cx="19" cy="21" r="1.5"></circle>
                            <path d="M2.5 2.5h3l2.4 12.2a2 2 0 0 0 2 1.6h9.6a2 2 0 0 0 2-1.6l1.5-7.7H6.5"></path>
                        </svg>
                        <?php if ($cartCount > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill cart-badge-zouza">
                                <?= $cartCount ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <button class="navbar-toggler border-0 p-2" type="button" data-bs-toggle="collapse" data-bs-target="#frontNav" aria-controls="frontNav" aria-expanded="false" aria-label="Menu de navigation">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                </div>

                <!-- Collapsible Navigation Menu -->
                <div class="collapse navbar-collapse" id="frontNav">
                    <?php
                        $requestPath = strtok($_SERVER['REQUEST_URI'] ?? '/', '?') ?: '/';
                        $basePath    = (string)(parse_url(BASE_URL, PHP_URL_PATH) ?: '');
                        $routePath   = $requestPath;
                        if ($basePath !== '' && str_starts_with($requestPath, $basePath)) {
                            $routePath = substr($requestPath, strlen($basePath)) ?: '/';
                        }
                        $routePath = '/' . ltrim($routePath, '/');
                        if (class_exists('Lang')) {
                            $routePath = Lang::detectFromPath($routePath);
                            Lang::setCurrent($activeLocale);
                        }
                        $isHomeActive       = ($routePath === '/' || $routePath === '/index.php');
                        $isPredefinedActive = str_starts_with($routePath, '/predefined-boxes');
                        $isBoxesActive      = str_starts_with($routePath, '/boxes') && !$isPredefinedActive;
                        $isProductsActive   = str_starts_with($routePath, '/products');
                        $isOrdersActive     = str_starts_with($routePath, '/orders') || str_starts_with($routePath, '/order/confirmation');
                        $isAboutActive      = str_starts_with($routePath, '/about');
                    ?>
                    <div class="d-xl-none small fst-italic text-muted pt-2 pb-2 mb-1 border-bottom">
                        <?= htmlspecialchars(__('site.slogan'), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <ul class="navbar-nav me-auto mb-2 mb-xl-0 py-1 py-xl-0 align-items-xl-center gap-xl-1">
                        <li class="nav-item">
                            <a href="<?= htmlspecialchars(Lang::url('/'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link <?= $isHomeActive ? 'active' : '' ?>" <?= $isHomeActive ? 'aria-current="page"' : '' ?>>
                                <?= htmlspecialchars(__('nav.home'), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?= htmlspecialchars(Lang::url('/products'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link <?= $isProductsActive ? 'active' : '' ?>" <?= $isProductsActive ? 'aria-current="page"' : '' ?>>
                                <?= htmlspecialchars(__('nav.products'), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?= htmlspecialchars(Lang::url('/predefined-boxes'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link <?= $isPredefinedActive ? 'active' : '' ?>" <?= $isPredefinedActive ? 'aria-current="page"' : '' ?>>
                                <?= htmlspecialchars(__('nav.predefined'), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?= htmlspecialchars(Lang::url('/boxes'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link <?= $isBoxesActive ? 'active' : '' ?>" <?= $isBoxesActive ? 'aria-current="page"' : '' ?>>
                                <?= htmlspecialchars(__('nav.boxes'), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?= htmlspecialchars(Lang::url('/orders'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link <?= $isOrdersActive ? 'active' : '' ?>" <?= $isOrdersActive ? 'aria-current="page"' : '' ?>>
                                <?= htmlspecialchars(__('nav.orders'), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="<?= htmlspecialchars(Lang::url('/about'), ENT_QUOTES, 'UTF-8') ?>" class="nav-link <?= $isAboutActive ? 'active' : '' ?>" <?= $isAboutActive ? 'aria-current="page"' : '' ?>>
                                <?= htmlspecialchars(__('nav.about'), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </li>
                    </ul>

                    <!-- Actions de session (Administration / Déconnexion selon la session) -->
                    <?php
                        $currentUser = $currentUser ?? Session::user();
                        $frontCsrfToken = $csrfToken ?? Session::getCsrfToken();
                    ?>
                    <?php if (!empty($currentUser)): ?>
                        <div class="d-flex flex-column flex-xl-row align-items-stretch align-items-xl-center gap-2 pt-2 pt-xl-0 border-top border-xl-0 ms-xl-2 flex-shrink-0 navbar-session-actions">
                            <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
                                <a href="<?= BASE_URL ?>/admin" class="btn btn-sm btn-zouza text-nowrap" title="Espace administration (<?= htmlspecialchars($currentUser['prenom'] ?? 'Admin', ENT_QUOTES, 'UTF-8') ?>)">
                                    Administration
                                </a>
                            <?php endif; ?>
                            <form method="POST" action="<?= BASE_URL ?>/logout" class="m-0 d-grid d-xl-inline-block">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($frontCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3 text-nowrap w-100">
                                    Déconnexion
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <main id="main-content" tabindex="-1" class="py-4 py-lg-5 flex-grow-1">
        <div class="container">
            <?php if (!empty($flashSuccess)): ?>
                <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm" role="alert">
                    <span class="fs-5" aria-hidden="true">&#10003;</span>
                    <div class="flex-grow-1"><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($flashError)): ?>
                <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm" role="alert">
                    <span class="fs-5" aria-hidden="true">&#9888;</span>
                    <div class="flex-grow-1"><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            <?php endif; ?>

            <?php if (!empty($flashInfo)): ?>
                <div class="alert alert-info alert-dismissible fade show d-flex align-items-center gap-2 shadow-sm" role="alert">
                    <span class="fs-5" aria-hidden="true">&#8505;</span>
                    <div class="flex-grow-1"><?= htmlspecialchars($flashInfo, ENT_QUOTES, 'UTF-8') ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            <?php endif; ?>

            <?= $content ?>
        </div>
    </main>

    <footer class="footer-zouza text-center mt-auto">
        <div class="container">
            <div class="mb-4 d-flex flex-column align-items-center">
                <a href="<?= htmlspecialchars(Lang::url('/'), ENT_QUOTES, 'UTF-8') ?>" class="d-inline-block text-decoration-none mb-3" title="Sweet Zouzza — By Cyrine">
                    <img src="<?= BASE_URL ?>/assets/img/logo.webp" alt="Sweet Zouzza Logo" class="footer-logo-img">
                </a>
                <div class="footer-brand-title">Sweet Zouzza</div>
                <div class="footer-brand-subtitle">By Cyrine</div>
            </div>
            <nav class="d-flex flex-wrap justify-content-center gap-3 mb-3 small" aria-label="Navigation pied de page">
                <a href="<?= htmlspecialchars(Lang::url('/'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(__('nav.home'), ENT_QUOTES, 'UTF-8') ?></a>
                <a href="<?= htmlspecialchars(Lang::url('/products'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(__('nav.products'), ENT_QUOTES, 'UTF-8') ?></a>
                <a href="<?= htmlspecialchars(Lang::url('/predefined-boxes'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(__('nav.predefined'), ENT_QUOTES, 'UTF-8') ?></a>
                <a href="<?= htmlspecialchars(Lang::url('/boxes'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(__('nav.boxes'), ENT_QUOTES, 'UTF-8') ?></a>
                <a href="<?= htmlspecialchars(Lang::url('/orders'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(__('nav.orders'), ENT_QUOTES, 'UTF-8') ?></a>
                <a href="<?= htmlspecialchars(Lang::url('/about'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(__('nav.about'), ENT_QUOTES, 'UTF-8') ?></a>
                <a href="<?= htmlspecialchars(Lang::url('/cart'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(__('nav.cart'), ENT_QUOTES, 'UTF-8') ?></a>
            </nav>
            <?php
                $waFloatConfig  = $whatsappConfig ?? [];
                $waFloatUrl     = class_exists('WhatsApp') ? WhatsApp::buildFloatingContactUrl($waFloatConfig) : '';
                $waDisplayPhone = class_exists('WhatsApp') ? WhatsApp::formatDisplayNumber((string)($waFloatConfig['whatsapp'] ?? '')) : '';
                $waShopTitle    = !empty($waFloatConfig['nom_atelier']) ? (string)$waFloatConfig['nom_atelier'] : 'Sweet Zouzza — By Cyrine';
                $instagramUrl   = class_exists('ShopSettings')
                    ? ShopSettings::sanitizeExternalUrl((string)($waFloatConfig['instagram_url'] ?? ''))
                    : '';
                $facebookUrl    = class_exists('ShopSettings')
                    ? ShopSettings::sanitizeExternalUrl((string)($waFloatConfig['facebook_url'] ?? ''))
                    : '';

                $footerSocialLinks = [];
                if ($instagramUrl !== '') {
                    $footerSocialLinks[] = [
                        'class' => 'footer-social-instagram',
                        'url'   => $instagramUrl,
                        'label' => 'Instagram ' . $waShopTitle,
                        'title' => 'Suivre ' . $waShopTitle . ' sur Instagram',
                        'svg'   => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"><rect x="2.5" y="2.5" width="19" height="19" rx="5.5" ry="5.5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.4" cy="6.6" r="1.1" fill="currentColor" stroke="none"/></svg>',
                    ];
                }
                if ($facebookUrl !== '') {
                    $footerSocialLinks[] = [
                        'class' => 'footer-social-facebook',
                        'url'   => $facebookUrl,
                        'label' => 'Facebook ' . $waShopTitle,
                        'title' => 'Suivre ' . $waShopTitle . ' sur Facebook',
                        'svg'   => '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"><path d="M13.8 21v-8.1h2.7l.4-3.2h-3.1V7.7c0-.9.3-1.6 1.6-1.6h1.7V3.2c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.5-4 4.2v2.4H8v3.2h2.7V21h3.1Z"/></svg>',
                    ];
                }
                if ($waFloatUrl !== '' && class_exists('WhatsApp')) {
                    $footerSocialLinks[] = [
                        'class' => 'footer-social-whatsapp',
                        'url'   => $waFloatUrl,
                        'label' => 'WhatsApp ' . $waShopTitle . ($waDisplayPhone !== '' ? ' (' . $waDisplayPhone . ')' : ''),
                        'title' => 'Contacter ' . $waShopTitle . ' sur WhatsApp' . ($waDisplayPhone !== '' ? ' (' . $waDisplayPhone . ')' : ''),
                        'svg'   => WhatsApp::iconSvg(20),
                    ];
                }
            ?>
            <?php if (!empty($footerSocialLinks)): ?>
                <div class="footer-social-links mb-3" role="group" aria-label="Réseaux sociaux et contact <?= htmlspecialchars($waShopTitle, ENT_QUOTES, 'UTF-8') ?>">
                    <?php foreach ($footerSocialLinks as $socialItem): ?>
                        <a href="<?= htmlspecialchars($socialItem['url'], ENT_QUOTES, 'UTF-8') ?>"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="footer-social-link <?= htmlspecialchars($socialItem['class'], ENT_QUOTES, 'UTF-8') ?>"
                           title="<?= htmlspecialchars($socialItem['title'], ENT_QUOTES, 'UTF-8') ?>"
                           aria-label="<?= htmlspecialchars($socialItem['label'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= $socialItem['svg'] ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($waFloatUrl !== '' && $waDisplayPhone !== ''): ?>
                <p class="mb-2 small">
                    <a href="<?= htmlspecialchars($waFloatUrl, ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="text-decoration-none"
                       style="color: #EADDD0;">
                        WhatsApp boutique : <strong class="text-white"><?= htmlspecialchars($waDisplayPhone, ENT_QUOTES, 'UTF-8') ?></strong>
                    </a>
                </p>
            <?php endif; ?>
            <p class="mb-0 small" style="color: #CFC0B2;">
                &copy; <?= date('Y') ?> Sweet Zouzza — By Cyrine (<?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?>). Tous droits réservés. Pâtisserie artisanale tunisienne.
            </p>
        </div>
    </footer>

    <!-- Modale accessible de confirmation (sans alert/confirm natif) -->
    <div class="modal fade" id="zouzaConfirmModal" tabindex="-1" aria-labelledby="zouzaConfirmModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header border-bottom bg-light py-3">
                    <h2 class="modal-title h6 fw-bold text-dark mb-0" id="zouzaConfirmModalLabel">Confirmation</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body py-3 px-4">
                    <p class="mb-0 small text-dark" id="zouzaConfirmModalMessage">Confirmez-vous cette action ?</p>
                </div>
                <div class="modal-footer border-top bg-light py-2 px-3 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-sm btn-danger rounded-pill px-3 fw-semibold" id="zouzaConfirmModalAccept">Confirmer</button>
                </div>
            </div>
        </div>
    </div>

    <?php if ($waFloatUrl !== ''): ?>
        <a href="<?= htmlspecialchars($waFloatUrl, ENT_QUOTES, 'UTF-8') ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="whatsapp-float-btn"
           title="Contacter <?= htmlspecialchars($waShopTitle, ENT_QUOTES, 'UTF-8') ?> sur WhatsApp<?= $waDisplayPhone !== '' ? ' (' . htmlspecialchars($waDisplayPhone, ENT_QUOTES, 'UTF-8') . ')' : '' ?>"
           aria-label="Contacter <?= htmlspecialchars($waShopTitle, ENT_QUOTES, 'UTF-8') ?> sur WhatsApp<?= $waDisplayPhone !== '' ? ' au ' . htmlspecialchars($waDisplayPhone, ENT_QUOTES, 'UTF-8') : '' ?>">
            <span class="whatsapp-float-icon" aria-hidden="true">
                <?= WhatsApp::iconSvg(22) ?>
            </span>
            <span class="whatsapp-float-label">WhatsApp</span>
        </a>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modalEl = document.getElementById('zouzaConfirmModal');
            const msgEl = document.getElementById('zouzaConfirmModalMessage');
            const titleEl = document.getElementById('zouzaConfirmModalLabel');
            const acceptBtn = document.getElementById('zouzaConfirmModalAccept');
            if (!modalEl || typeof bootstrap === 'undefined') return;

            const modal = new bootstrap.Modal(modalEl);
            let pendingForm = null;

            document.addEventListener('submit', function (ev) {
                const form = ev.target;
                if (!form || !form.matches('form[data-confirm-message]')) return;
                if (form.dataset.confirmed === '1') {
                    delete form.dataset.confirmed;
                    return;
                }
                ev.preventDefault();
                pendingForm = form;
                if (titleEl) {
                    titleEl.textContent = form.dataset.confirmTitle || 'Confirmation';
                }
                if (msgEl) {
                    msgEl.textContent = form.dataset.confirmMessage || 'Confirmez-vous cette action ?';
                }
                if (acceptBtn) {
                    acceptBtn.textContent = form.dataset.confirmLabel || 'Confirmer';
                    acceptBtn.className = 'btn btn-sm rounded-pill px-3 fw-semibold ' + (form.dataset.confirmBtnClass || 'btn-danger');
                }
                modal.show();
            });

            if (acceptBtn) {
                acceptBtn.addEventListener('click', function () {
                    if (!pendingForm) return;
                    const formToSubmit = pendingForm;
                    pendingForm = null;
                    formToSubmit.dataset.confirmed = '1';
                    modal.hide();
                    formToSubmit.submit();
                });
            }

            modalEl.addEventListener('hidden.bs.modal', function () {
                pendingForm = null;
            });
        });
    </script>
</body>
</html>
