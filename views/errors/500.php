<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= htmlspecialchars($pageTitle ?? '500 - Erreur Serveur', ENT_QUOTES, 'UTF-8') ?> | <?= defined('APP_NAME') ? APP_NAME : 'Zouza Shop' ?></title>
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
            max-width: 680px;
            width: 100%;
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
            font-size: 4.5rem;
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
        .debug-box {
            background: #2B1E16;
            color: #FAF7F2;
            border-radius: 10px;
            padding: 1rem;
            font-size: 0.82rem;
            max-height: 280px;
            overflow-y: auto;
            text-align: left;
        }
    </style>
</head>
<body>
    <main class="container py-4">
        <div class="error-card mx-auto text-center p-4 p-md-5">
            <div class="error-brand mb-2">Sweet Zouzza</div>
            <div class="error-code">500</div>
            <h1 class="h4 fw-bold mb-3">Une erreur inattendue est survenue</h1>
            <p class="mb-4" style="color: #655548;">
                <?= (defined('APP_ENV') && APP_ENV === 'production')
                    ? 'Notre équipe technique a été notifiée. Veuillez nous excuser pour la gêne occasionnée et réessayer dans quelques instants.'
                    : 'Une exception non interceptée a interrompu l\'exécution de la requête.'
                ?>
            </p>

            <?php if (defined('APP_ENV') && APP_ENV === 'development' && isset($e)): ?>
                <div class="text-start mb-4">
                    <div class="alert alert-warning mb-2 py-2">
                        <strong>Message :</strong> <?= htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') ?><br>
                        <strong>Fichier :</strong> <?= htmlspecialchars($e->getFile(), ENT_QUOTES, 'UTF-8') ?>:<?= (int)$e->getLine() ?>
                    </div>
                    <details>
                        <summary class="text-muted small mb-2" style="cursor: pointer;">Afficher la pile d'exécution (Trace)</summary>
                        <pre class="debug-box"><?= htmlspecialchars($e->getTraceAsString(), ENT_QUOTES, 'UTF-8') ?></pre>
                    </details>
                </div>
            <?php endif; ?>

            <a href="<?= defined('BASE_URL') ? BASE_URL : '/' ?>" class="btn-zouza d-inline-block">
                Retour à l'accueil
            </a>
        </div>
    </main>
</body>
</html>
