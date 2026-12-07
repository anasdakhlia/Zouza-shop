<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= htmlspecialchars($pageTitle ?? 'Déconnexion | ' . APP_NAME, ENT_QUOTES, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/front.css?v=<?= file_exists(dirname(__DIR__, 2) . '/assets/css/front.css') ? filemtime(dirname(__DIR__, 2) . '/assets/css/front.css') : '20261202' ?>" rel="stylesheet">
</head>
<body class="auth-page-wrapper">
    <main class="container d-flex justify-content-center" tabindex="-1">
        <div class="auth-card p-4 p-sm-5 text-center">
            <div class="auth-brand-signature mb-3">
                <div class="auth-brand-title">Sweet Zouzza</div>
                <div class="auth-brand-subtitle">By Cyrine</div>
            </div>
            <h1 class="h5 fw-bold text-dark mb-2">Confirmer la déconnexion</h1>
            <p class="text-muted small mb-4">
                Pour votre sécurité, la fermeture de session s'effectue via un formulaire protégé par jeton CSRF.
            </p>
            <form method="POST" action="<?= BASE_URL ?>/logout" class="d-grid gap-2">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="btn btn-danger py-2 fw-semibold">
                    Se déconnecter maintenant
                </button>
                <a href="<?= BASE_URL ?>/admin" class="btn btn-outline-secondary py-2">
                    Annuler et retourner à l'administration
                </a>
            </form>
        </div>
    </main>
</body>
</html>
