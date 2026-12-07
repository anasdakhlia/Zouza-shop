<?php
$currentUri = strtok($_SERVER['REQUEST_URI'] ?? '', '?');
$isAdminDashboard  = str_ends_with(rtrim($currentUri, '/'), '/admin') || str_contains($currentUri, '/admin/dashboard');
$isCategories      = str_contains($currentUri, '/admin/categories');
$isProducts        = str_contains($currentUri, '/admin/products');
$isPredefinedBoxes = str_contains($currentUri, '/admin/predefined-boxes');
$isBoxes           = str_contains($currentUri, '/admin/boxes') && !$isPredefinedBoxes;
$isFlavors         = str_contains($currentUri, '/admin/flavors');
$isOrders          = str_contains($currentUri, '/admin/orders');
$isAbout           = str_contains($currentUri, '/admin/about');
$isSettings        = str_contains($currentUri, '/admin/settings');
$isProfile         = str_contains($currentUri, '/admin/profile') || str_ends_with(rtrim($currentUri, '/'), '/profile');
$csrfToken         = $csrfToken ?? Session::getCsrfToken();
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
    <link href="<?= BASE_URL ?>/assets/css/admin.css?v=<?= file_exists(dirname(__DIR__, 2) . '/assets/css/admin.css') ? filemtime(dirname(__DIR__, 2) . '/assets/css/admin.css') : '20261202' ?>" rel="stylesheet">
</head>
<body>
    <a href="#admin-main-content" class="skip-link-admin">Aller au contenu principal</a>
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
            <nav class="admin-sidebar-nav" aria-label="Menu d'administration">
                <div class="admin-sidebar-heading">Vue d'ensemble</div>
                <a class="nav-link <?= $isAdminDashboard ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin" <?= $isAdminDashboard ? 'aria-current="page"' : '' ?>>
                    <span class="admin-nav-icon" aria-hidden="true">&#128200;</span>
                    <span>Tableau de bord</span>
                </a>

                <div class="admin-sidebar-heading">Gestion du Catalogue</div>
                <a class="nav-link <?= $isCategories ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/categories" <?= $isCategories ? 'aria-current="page"' : '' ?>>
                    <span class="admin-nav-icon" aria-hidden="true">&#128193;</span>
                    <span>Catégories</span>
                </a>
                <a class="nav-link <?= $isProducts ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/products" <?= $isProducts ? 'aria-current="page"' : '' ?>>
                    <span class="admin-nav-icon" aria-hidden="true">&#129367;</span>
                    <span>Produits Zouzzas</span>
                </a>
                <a class="nav-link <?= $isBoxes ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/boxes" <?= $isBoxes ? 'aria-current="page"' : '' ?>>
                    <span class="admin-nav-icon" aria-hidden="true">&#127852;</span>
                    <span>Formats de Coffrets</span>
                </a>
                <a class="nav-link <?= $isPredefinedBoxes ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/predefined-boxes" <?= $isPredefinedBoxes ? 'aria-current="page"' : '' ?>>
                    <span class="admin-nav-icon" aria-hidden="true">&#127873;</span>
                    <span>Coffrets prédéfinis</span>
                </a>
                <a class="nav-link <?= $isFlavors ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/flavors" <?= $isFlavors ? 'aria-current="page"' : '' ?>>
                    <span class="admin-nav-icon" aria-hidden="true">&#127851;</span>
                    <span>Saveurs & Parfums</span>
                </a>

                <div class="admin-sidebar-heading">Ventes & Commandes</div>
                <a class="nav-link <?= $isOrders ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/orders" <?= $isOrders ? 'aria-current="page"' : '' ?>>
                    <span class="admin-nav-icon" aria-hidden="true">&#128220;</span>
                    <span>Commandes</span>
                </a>

                <div class="admin-sidebar-heading">Contenu &amp; Configuration</div>
                <a class="nav-link <?= $isAbout ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/about" <?= $isAbout ? 'aria-current="page"' : '' ?>>
                    <span class="admin-nav-icon" aria-hidden="true">&#127978;</span>
                    <span>À propos / Atelier</span>
                </a>
                <a class="nav-link <?= $isSettings ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/settings/whatsapp" <?= $isSettings ? 'aria-current="page"' : '' ?>>
                    <span class="admin-nav-icon" aria-hidden="true">&#128172;</span>
                    <span>WhatsApp & Contact</span>
                </a>
                <a class="nav-link <?= $isProfile ? 'active' : '' ?>" href="<?= BASE_URL ?>/admin/profile" <?= $isProfile ? 'aria-current="page"' : '' ?>>
                    <span class="admin-nav-icon" aria-hidden="true">&#128274;</span>
                    <span>Compte &amp; Sécurité</span>
                </a>
            </nav>

            <!-- Pied de la Sidebar (Actions Utilisateur & Raccourcis) -->
            <div class="admin-sidebar-footer">
                <div class="d-flex flex-column gap-2">
                    <a href="<?= BASE_URL ?>/" class="btn btn-sm btn-outline-light d-flex align-items-center justify-content-center gap-2 w-100" target="_blank" rel="noopener">
                        <span aria-hidden="true">&#128065;</span> Voir la boutique &rarr;
                    </a>
                    <form method="POST" action="<?= BASE_URL ?>/logout" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <button type="submit" class="btn btn-sm btn-danger d-flex align-items-center justify-content-center gap-2 w-100">
                            <span aria-hidden="true">&#128682;</span> Déconnexion
                        </button>
                    </form>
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
                    <a href="<?= BASE_URL ?>/admin/profile" class="admin-user-pill d-none d-sm-inline-flex text-decoration-none" title="Gérer mon compte administrateur et changer de mot de passe">
                        <span class="admin-status-dot" title="Session active"></span>
                        <span><?= e($currentUser['prenom'] ?? 'Administrateur') ?></span>
                        <span class="badge bg-secondary text-white" style="font-size: 0.68rem;"><?= e($currentUser['role'] ?? 'admin') ?></span>
                    </a>
                </div>
            </header>

            <!-- Contenu Dynamique de la Vue -->
            <main id="admin-main-content" tabindex="-1" class="p-3 p-md-4 flex-grow-1">
                <?php if (!empty($flashSuccess)): ?>
                    <div class="alert alert-success alert-dismissible fade show shadow-sm d-flex align-items-center gap-2" role="alert">
                        <span aria-hidden="true">&#10003;</span>
                        <div class="flex-grow-1"><?= e($flashSuccess) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($flashError)): ?>
                    <div class="alert alert-danger alert-dismissible fade show shadow-sm d-flex align-items-center gap-2" role="alert">
                        <span aria-hidden="true">&#9888;</span>
                        <div class="flex-grow-1"><?= e($flashError) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($flashInfo)): ?>
                    <div class="alert alert-info alert-dismissible fade show shadow-sm d-flex align-items-center gap-2" role="alert">
                        <span aria-hidden="true">&#8505;</span>
                        <div class="flex-grow-1"><?= e($flashInfo) ?></div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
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

    <!-- Modale de confirmation Back Office -->
    <div class="modal fade" id="adminConfirmModal" tabindex="-1" aria-labelledby="adminConfirmModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow-lg rounded-3 overflow-hidden">
                <div class="modal-header border-bottom bg-light py-3">
                    <h2 class="modal-title h6 fw-bold text-dark mb-0" id="adminConfirmModalLabel">Confirmation</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body py-3 px-4">
                    <p class="mb-0 small text-dark" id="adminConfirmModalMessage">Confirmez-vous cette action ?</p>
                </div>
                <div class="modal-footer border-top bg-light py-2 px-3 d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="button" class="btn btn-sm btn-danger fw-semibold" id="adminConfirmModalAccept">Confirmer</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Script Bootstrap & Gestion de la Sidebar Mobile -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sidebar = document.getElementById('adminSidebar');
            const toggle = document.getElementById('sidebarToggle');
            const backdrop = document.getElementById('adminBackdrop');

            function setSidebarOpen(isOpen) {
                if (!sidebar || !backdrop || !toggle) return;
                sidebar.classList.toggle('show', isOpen);
                backdrop.classList.toggle('show', isOpen);
                toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }

            if (toggle && sidebar && backdrop) {
                toggle.addEventListener('click', function () {
                    setSidebarOpen(!sidebar.classList.contains('show'));
                });

                backdrop.addEventListener('click', function () {
                    setSidebarOpen(false);
                });

                document.addEventListener('keydown', function (ev) {
                    if (ev.key === 'Escape' && sidebar.classList.contains('show')) {
                        setSidebarOpen(false);
                        toggle.focus();
                    }
                });
            }

            // Modale de confirmation réutilisable (formulaires dotés de data-confirm-message)
            const confirmModalEl = document.getElementById('adminConfirmModal');
            const confirmMsgEl = document.getElementById('adminConfirmModalMessage');
            const confirmTitleEl = document.getElementById('adminConfirmModalLabel');
            const confirmAcceptBtn = document.getElementById('adminConfirmModalAccept');
            if (confirmModalEl && typeof bootstrap !== 'undefined') {
                const confirmModal = new bootstrap.Modal(confirmModalEl);
                let pendingAdminForm = null;

                document.addEventListener('submit', function (ev) {
                    const form = ev.target;
                    if (!form || !form.matches('form[data-confirm-message]')) return;
                    if (form.dataset.confirmed === '1') {
                        delete form.dataset.confirmed;
                        return;
                    }
                    ev.preventDefault();
                    pendingAdminForm = form;
                    if (confirmTitleEl) {
                        confirmTitleEl.textContent = form.dataset.confirmTitle || 'Confirmation requise';
                    }
                    if (confirmMsgEl) {
                        confirmMsgEl.textContent = form.dataset.confirmMessage || 'Confirmez-vous cette suppression ?';
                    }
                    if (confirmAcceptBtn) {
                        confirmAcceptBtn.textContent = form.dataset.confirmLabel || 'Supprimer';
                        confirmAcceptBtn.className = 'btn btn-sm fw-semibold ' + (form.dataset.confirmBtnClass || 'btn-danger');
                    }
                    confirmModal.show();
                });

                if (confirmAcceptBtn) {
                    confirmAcceptBtn.addEventListener('click', function () {
                        if (!pendingAdminForm) return;
                        const formToSubmit = pendingAdminForm;
                        pendingAdminForm = null;
                        formToSubmit.dataset.confirmed = '1';
                        confirmModal.hide();
                        formToSubmit.submit();
                    });
                }

                confirmModalEl.addEventListener('hidden.bs.modal', function () {
                    pendingAdminForm = null;
                });
            }

            // Aperçu automatique pour les champs d'upload dotés de data-preview-target
            document.querySelectorAll('input[type="file"][data-preview-target]').forEach(function (input) {
                const container = document.querySelector(input.dataset.previewTarget);
                if (!container) return;

                input.addEventListener('change', function () {
                    container.textContent = '';
                    Array.from(this.files || []).forEach(function (file) {
                        if (!file.type || !file.type.startsWith('image/')) return;
                        const reader = new FileReader();
                        reader.onload = function (ev) {
                            const wrap = document.createElement('div');
                            wrap.className = 'position-relative border rounded p-1 bg-light';
                            const img = document.createElement('img');
                            img.src = ev.target.result;
                            img.alt = 'Aperçu sélectionné';
                            img.style.width = '56px';
                            img.style.height = '56px';
                            img.style.objectFit = 'cover';
                            img.style.borderRadius = '4px';
                            wrap.appendChild(img);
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
