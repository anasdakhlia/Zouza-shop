<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= htmlspecialchars($pageTitle ?? '404 - Page Non Trouvée', ENT_QUOTES, 'UTF-8') ?> | <?= defined('APP_NAME') ? APP_NAME : 'Zouza Shop' ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Italianno&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #FAF7F2;
            color: #2B1E16;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .error-card {
            background: #FFFFFF;
            border: 1px solid #EAE1D6;
            border-radius: 24px;
            box-shadow: 0 12px 35px rgba(43, 30, 22, 0.10);
            max-width: 520px;
            width: 100%;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        .error-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0; height: 5px;
            background: linear-gradient(90deg, #A65F17, #B8532F);
        }
        .error-brand {
            font-family: 'Italianno', Georgia, serif;
            font-size: 2.3rem;
            color: #2B1E16;
            line-height: 1;
        }
        .error-code {
            font-family: 'Cormorant Garamond', Georgia, serif;
            font-size: 4.75rem;
            font-weight: 700;
            color: #B8532F;
            line-height: 1;
            margin-bottom: 0.75rem;
        }
        .btn-zouza {
            background-color: #B8532F;
            color: #FFFFFF;
            border: 1px solid #B8532F;
            padding: 0.65rem 1.75rem;
            border-radius: 50rem;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 0.2s, transform 0.2s;
        }
        .btn-zouza:hover, .btn-zouza:focus-visible {
            background-color: #963E20;
            border-color: #963E20;
            color: #FFFFFF;
            transform: translateY(-1px);
            outline: 3px solid #E5A853;
            outline-offset: 2px;
        }
    </style>
</head>
<body>
    <main class="container py-4">
        <div class="error-card mx-auto p-4 p-md-5">
            <div class="error-brand mb-2">Sweet Zouzza</div>
            <div class="error-code">404</div>
            <h1 class="h4 fw-bold mb-3">Douceur introuvable...</h1>
            <p class="mb-4" style="color: #655548;">
                <?= htmlspecialchars($message ?? 'La page que vous recherchez n\'existe pas ou a été déplacée.', ENT_QUOTES, 'UTF-8') ?>
            </p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="<?= defined('BASE_URL') ? BASE_URL : '/' ?>" class="btn-zouza d-inline-block">
                    Retour à la boutique
                </a>
                <a href="<?= defined('BASE_URL') ? BASE_URL : '' ?>/products" class="btn btn-outline-secondary rounded-pill px-4 py-2 fw-semibold">
                    Catalogue
                </a>
            </div>
        </div>
    </main>
</body>
</html>
