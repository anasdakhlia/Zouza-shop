<?php
$currentUri = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
$isAdminDashboard  = str_ends_with(rtrim($currentUri, '/'), '/admin') || str_contains($currentUri, '/admin/dashboard');
$isCategories      = str_contains($currentUri, '/admin/categories');
$isProducts        = str_contains($currentUri, '/admin/products');
$isPredefinedBoxes = str_contains($currentUri, '/admin/predefined-boxes');
$isBoxes           = str_contains($currentUri, '/admin/boxes') && !$isPredefinedBoxes;
$isFlavors         = str_contains($currentUri, '/admin/flavors');
$isOrders          = str_contains($currentUri, '/admin/orders');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle ?? 'Administration') ?> | <?= APP_NAME ?></title>

    <!-- Polices Typographiques Professionnelles -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Italianno&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS Bootstrap 5 & Styles d'Administration SaaS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= BASE_URL ?>/assets/css/admin.css" rel="stylesheet">
</head>
<body>
    <!-- Voile d'ombrage mobile (Backdrop) -->
    <div class="admin-mobile-backdrop" id="adminBackdrop"></div>

    <div class="admin-layout-wrapper">
        <!-- ========================================================
             1. SIDEBAR PROFESSIONNELLE (Volet Gauche)
             ======================================================== -->
        <aside class="admin-sidebar" id="adminSidebar">
            <!-- Entête / Logo de la Boutique -->
            <a href="<?= BASE_URL ?>/admin" class="admin-sidebar-brand">
                <div>
                    <span class="admin-sidebar-brand-title">Sweet Zouzza</span>
                    <span class="admin-sidebar-brand-sub">By Cyrine &bull; <?= APP_NAME ?></span>
                </div>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 rounded-pill small">
                    Admin
                </span>
            </a>

            <!-- Menu de Navigation Organisé par Pôles -->
            <nav class="admin-sidebar-nav">
                <div class="admin-sidebar-heading">Vue d'ensemble</div>
                <a class="nav-link <?= $isAdminDashboard ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin">
                    <span class="admin-nav-icon">&#128200;</span>
                    <span>Tableau de bord</span>
                </a>

                <div class="admin-sidebar-heading">Gestion du Catalogue</div>
                <a class="nav-link <?= $isCategories ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/categories">
                    <span class="admin-nav-icon">&#128193;</span>
                    <span>Catégories</span>
                </a>
                <a class="nav-link <?= $isProducts ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/products">
                    <span class="admin-nav-icon">&#129367;</span>
                    <span>Produits Zouzzas</span>
                </a>
                <a class="nav-link <?= $isBoxes ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/boxes">
                    <span class="admin-nav-icon">&#127852;</span>
                    <span>Formats de Coffrets</span>
                </a>
                <a class="nav-link <?= $isPredefinedBoxes ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/predefined-boxes">
                    <span class="admin-nav-icon">&#127873;</span>
                    <span>Coffrets prédéfinis</span>
                </a>
                <a class="nav-link <?= $isFlavors ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/flavors">
                    <span class="admin-nav-icon">&#127851;</span>
                    <span>Saveurs & Parfums</span>
                </a>

                <div class="admin-sidebar-heading">Ventes & Commandes</div>
                <a class="nav-link <?= $isOrders ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/orders">
                    <span class="admin-nav-icon">&#128220;</span>
                    <span>Commandes</span>
                </a>
            </nav>

            <!-- Pied de la Sidebar (Actions Utilisateur & Raccourcis) -->
            <div class="admin-sidebar-footer">
                <div class="d-flex flex-column gap-2">
                    <a href="<?= BASE_URL ?>/" class="btn btn-sm btn-outline-light d-flex align-items-center justify-content-center gap-2 w-100" target="_blank" rel="noopener">
                        <span>&#128065;</span> Voir la boutique &rarr;
                    </a>
                    <a href="<?= BASE_URL ?>/logout" class="btn btn-sm btn-danger d-flex align-items-center justify-content-center gap-2 w-100">
                        <span>&#128682;</span> Déconnexion
                    </a>
                </div>
            </div>
        </aside>

        <!-- ========================================================
             2. ZONE PRINCIPALE DE GESTION (Contenu Droite)
             ======================================================== -->
        <div class="admin-main-content">
            <!-- Topbar Supérieure -->
            <header class="admin-topbar">
                <div class="d-flex align-items-center gap-3">
                    <!-- Bouton menu burger sur mobile -->
                    <button class="navbar-toggler btn btn-sm btn-outline-secondary d-lg-none" type="button" id="sidebarToggle" aria-controls="adminSidebar" aria-expanded="false" aria-label="Ouvrir le menu latéral">
                        &#9776;
                    </button>
                    <div>
                        <h2 class="admin-topbar-title"><?= e($pageTitle ?? 'Administration') ?></h2>
                    </div>
                </div>

                <!-- Profil Administrateur Actif -->
                <div class="d-flex align-items-center gap-3">
                    <div class="admin-user-pill d-none d-sm-inline-flex">
                        <span class="admin-status-dot" title="Session active"></span>
                        <span><?= e($currentUser['prenom'] ?? 'Administrateur') ?></span>
                        <span class="badge bg-secondary text-white" style="font-size: 0.68rem;"><?= e($currentUser['role'] ?? 'admin') ?></span>
                    </div>
                </div>
            </header>

            <!-- Contenu Dynamique de la Vue -->
            <main class="p-3 p-md-4 flex-grow-1">
                <?php if (!empty($flashSuccess)): ?>
                    <div class="alert alert-success alert-dismissible fade show shadow-sm d-flex align-items-center gap-2" role="alert">
                        <span>&#10003;</span>
                        <div class="flex-grow-1"><?= e($flashSuccess) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($flashError)): ?>
                    <div class="alert alert-danger alert-dismissible fade show shadow-sm d-flex align-items-center gap-2" role="alert">
                        <span>&#9888;</span>
                        <div class="flex-grow-1"><?= e($flashError) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($flashInfo)): ?>
                    <div class="alert alert-info alert-dismissible fade show shadow-sm d-flex align-items-center gap-2" role="alert">
                        <span>&#8505;</span>
                        <div class="flex-grow-1"><?= e($flashInfo) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?= $content ?>
            </main>

            <!-- Pied de page discret -->
            <footer class="py-3 px-4 border-top bg-white text-muted small text-center text-md-start d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>&copy; <?= date('Y') ?> Sweet Zouzza — By Cyrine (<?= APP_NAME ?>). Console d'administration sécurisée.</div>
                <div>Version SaaS v2.0</div>
            </footer>
        </div>
    </div>

    <!-- Script Bootstrap & Gestion de la Sidebar Mobile -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('adminSidebar');
            const toggle = document.getElementById('sidebarToggle');
            const backdrop = document.getElementById('adminBackdrop');

            if (toggle && sidebar && backdrop) {
                toggle.addEventListener('click', function () {
                    sidebar.classList.toggle('show');
                    backdrop.classList.toggle('show');
                });

                backdrop.addEventListener('click', function () {
                    sidebar.classList.remove('show');
                    backdrop.classList.remove('show');
                });
            }

            // Aperçu automatique pour les champs d'upload dotés de data-preview-target
            document.querySelectorAll('input[type="file"][data-preview-target]').forEach(function (input) {
                const container = document.querySelector(input.dataset.previewTarget);
                if (!container) return;

                input.addEventListener('change', function () {
                    container.innerHTML = '';
                    Array.from(this.files || []).forEach(function (file) {
                        if (!file.type.startsWith('image/')) return;
                        const reader = new FileReader();
                        reader.onload = function (ev) {
                            const wrap = document.createElement('div');
                            wrap.className = 'position-relative border rounded p-1 bg-light';
                            wrap.innerHTML = '<img src="' + ev.target.result + '" alt="Aperçu" style="width: 56px; height: 56px; object-fit: cover; border-radius: 4px;">';
                            container.appendChild(wrap);
                        };
                        reader.readAsDataURL(file);
                    });
                });
            });
        });
    </script>
</body>
</html>
