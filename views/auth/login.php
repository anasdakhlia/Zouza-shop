<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= htmlspecialchars($pageTitle ?? 'Connexion | Sweet Zouzza — By Sirine', ENT_QUOTES, 'UTF-8') ?></title>
    
    <!-- Polices Typographiques Gourmandes -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,600;0,700;1,600&family=Italianno&family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Stylesheets Centralisés (Bootstrap & Front CSS) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/front.css" rel="stylesheet">
</head>
<body class="auth-page-wrapper">
    <div class="container d-flex justify-content-center">
        <div class="auth-card p-4 p-sm-5">
            <div class="auth-brand-signature">
                <a href="<?= BASE_URL ?>/" class="text-decoration-none d-inline-block" title="Retour à l'accueil Sweet Zouzza">
                    <div class="auth-brand-title">Sweet Zouzza</div>
                    <div class="auth-brand-subtitle">By Sirine</div>
                </a>
                <p class="text-muted small mt-2 mb-0">&#128274; Accès réservé à l'administration &bull; <?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <?php if (!empty($flashError)): ?>
                <div class="alert alert-danger py-2 px-3 small mb-3 d-flex align-items-center gap-2" role="alert">
                    <span>&#9888;</span>
                    <div><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            <?php endif; ?>

            <?php if (!empty($flashSuccess)): ?>
                <div class="alert alert-success py-2 px-3 small mb-3 d-flex align-items-center gap-2" role="alert">
                    <span>&#10004;</span>
                    <div><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>/login" method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="mb-3">
                    <label for="email" class="form-label small fw-semibold">Adresse Email</label>
                    <input type="email"
                           class="form-control"
                           id="email"
                           name="email"
                           placeholder="nom@exemple.com"
                           required
                           autocomplete="email"
                           autofocus>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label small fw-semibold">Mot de passe</label>
                    <input type="password"
                           class="form-control"
                           id="password"
                           name="password"
                           placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                           required
                           autocomplete="current-password">
                </div>

                <button type="submit" class="btn btn-zouza w-100 py-2 fs-6 shadow-sm">
                    Se connecter
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <a href="<?= BASE_URL ?>/" class="text-decoration-none text-muted small d-inline-flex align-items-center gap-1">
                    <span>&larr;</span> <span>Retour à la boutique</span>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
