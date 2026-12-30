<?php
/**
 * ZOUZA SHOP - Front Controller & Point d'Entrée Unique
 *
 * Centralise toutes les requêtes HTTP, initialise la configuration,
 * enregistre le gestionnaire d'erreurs et dispatche vers le routeur.
 */

// 1. Initialisation de la configuration générale
require_once __DIR__ . '/config/config.php';

// 2. Initialisation de la gestion des sessions sécurisées
require_once __DIR__ . '/core/Session.php';
Session::start();

// 2b. En-têtes de sécurité HTTP et masquage de signature serveur
if (!headers_sent()) {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

    // HSTS activé uniquement en production lorsque HTTPS est actif
    if (defined('APP_ENV') && APP_ENV === 'production' && function_exists('isHttpsRequest') && isHttpsRequest()) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }

    // Désactiver la mise en cache navigateur/proxy sur les espaces privés et sensibles
    $reqPathCheck = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
    if (preg_match('#/(admin|login|logout|checkout|cart|orders|order/confirmation|profile)(/|$)#i', $reqPathCheck) === 1) {
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
    }
}

// 3. Enregistrement du gestionnaire d'erreurs centralisé
require_once __DIR__ . '/core/ErrorHandler.php';
ErrorHandler::register();

// 4. Chargement du socle MVC
require_once __DIR__ . '/core/Lang.php';
require_once __DIR__ . '/core/Router.php';
require_once __DIR__ . '/core/Controller.php';
require_once __DIR__ . '/core/Model.php';
require_once __DIR__ . '/core/Money.php';
require_once __DIR__ . '/core/Seo.php';
require_once __DIR__ . '/core/WhatsApp.php';
require_once __DIR__ . '/core/WhatsAppCloudClient.php';
require_once __DIR__ . '/core/OrderNotificationService.php';

// 5. Chargement des modèles transversaux et contrôleurs
require_once __DIR__ . '/models/Cart.php';
require_once __DIR__ . '/models/Order.php';
require_once __DIR__ . '/models/PredefinedBox.php';
require_once __DIR__ . '/models/About.php';
require_once __DIR__ . '/controllers/HomeController.php';
require_once __DIR__ . '/controllers/AboutController.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/ProductController.php';
require_once __DIR__ . '/controllers/BoxController.php';
require_once __DIR__ . '/controllers/CartController.php';
require_once __DIR__ . '/controllers/OrderController.php';
require_once __DIR__ . '/controllers/ProfileController.php';
require_once __DIR__ . '/controllers/WhatsAppWebhookController.php';
require_once __DIR__ . '/controllers/admin/AdminDashboardController.php';
require_once __DIR__ . '/controllers/admin/AdminCategoryController.php';
require_once __DIR__ . '/controllers/admin/AdminProductController.php';
require_once __DIR__ . '/controllers/admin/AdminBoxController.php';
require_once __DIR__ . '/controllers/admin/AdminPredefinedBoxController.php';
require_once __DIR__ . '/controllers/admin/AdminFlavorController.php';
require_once __DIR__ . '/controllers/admin/AdminOrderController.php';
require_once __DIR__ . '/controllers/admin/AdminAboutController.php';
require_once __DIR__ . '/controllers/admin/AdminSettingsController.php';
require_once __DIR__ . '/controllers/SitemapController.php';

// 6. Définition des routes de l'application
$router = new Router();

// Routes publiques
$router->get('/', [HomeController::class, 'index']);
$router->get('/about', [AboutController::class, 'index']);
$router->post('/about/suggest', [AboutController::class, 'suggest']);
$router->get('/products', [ProductController::class, 'index']);
$router->get('/products/detail', [ProductController::class, 'detail']);
$router->get('/boxes', [BoxController::class, 'index']);
$router->get('/boxes/configure', [BoxController::class, 'configure']);
$router->post('/boxes/configure', [BoxController::class, 'validateComposition']);
$router->get('/predefined-boxes', [BoxController::class, 'predefinedIndex']);

// Routes SEO dynamiques
$router->get('/sitemap.xml', [SitemapController::class, 'index']);
$router->get('/robots.txt', [SitemapController::class, 'robots']);

// Panier d'achat (accessible à tous : invités et connectés)
$router->get('/cart', [CartController::class, 'index']);
$router->post('/cart/add', [CartController::class, 'add']);
$router->post('/cart/add-box', [CartController::class, 'addBox']);
$router->post('/cart/add-predefined-box', [CartController::class, 'addPredefinedBox']);
$router->post('/cart/update', [CartController::class, 'update']);
$router->post('/cart/remove', [CartController::class, 'remove']);
$router->post('/cart/clear', [CartController::class, 'clear']);

// Commande client (Checkout & Suivi)
$router->get('/checkout', [OrderController::class, 'checkout']);
$router->post('/checkout', [OrderController::class, 'processCheckout']);
$router->get('/order/confirmation', [OrderController::class, 'confirmation']);
$router->get('/orders', [OrderController::class, 'myOrders']);
$router->post('/orders/lookup', [OrderController::class, 'lookup']);
$router->post('/orders/forget', [OrderController::class, 'forgetHistory']);
$router->get('/orders/detail', [OrderController::class, 'detail']);

// Espace Compte & Sécurité Administrateur (alias /admin/profile et /profile)
$router->get('/profile', [ProfileController::class, 'show']);
$router->post('/profile', [ProfileController::class, 'update']);
$router->post('/profile/password', [ProfileController::class, 'updatePassword']);
$router->get('/admin/profile', [ProfileController::class, 'show']);
$router->post('/admin/profile', [ProfileController::class, 'update']);
$router->post('/admin/profile/password', [ProfileController::class, 'updatePassword']);

// Routes d'authentification
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/logout', [AuthController::class, 'logout']);
$router->post('/logout', [AuthController::class, 'logout']);

// Routes d'administration protégées
$router->get('/admin', [AdminDashboardController::class, 'index']);
$router->get('/admin/dashboard', [AdminDashboardController::class, 'index']);

// Administration des catégories
$router->get('/admin/categories', [AdminCategoryController::class, 'index']);
$router->get('/admin/categories/create', [AdminCategoryController::class, 'create']);
$router->post('/admin/categories/create', [AdminCategoryController::class, 'store']);
$router->get('/admin/categories/edit', [AdminCategoryController::class, 'edit']);
$router->post('/admin/categories/edit', [AdminCategoryController::class, 'update']);
$router->post('/admin/categories/delete', [AdminCategoryController::class, 'delete']);

// Administration des produits
$router->get('/admin/products', [AdminProductController::class, 'index']);
$router->get('/admin/products/create', [AdminProductController::class, 'create']);
$router->post('/admin/products/create', [AdminProductController::class, 'store']);
$router->get('/admin/products/edit', [AdminProductController::class, 'edit']);
$router->post('/admin/products/edit', [AdminProductController::class, 'update']);
$router->post('/admin/products/delete', [AdminProductController::class, 'delete']);

// Administration des formats de coffrets personnalisables
$router->get('/admin/boxes', [AdminBoxController::class, 'index']);
$router->get('/admin/boxes/create', [AdminBoxController::class, 'create']);
$router->post('/admin/boxes/create', [AdminBoxController::class, 'store']);
$router->get('/admin/boxes/edit', [AdminBoxController::class, 'edit']);
$router->post('/admin/boxes/edit', [AdminBoxController::class, 'update']);
$router->post('/admin/boxes/toggle', [AdminBoxController::class, 'toggle']);
$router->post('/admin/boxes/delete', [AdminBoxController::class, 'delete']);

// Administration des coffrets prédéfinis (formules prêtes à commander)
$router->get('/admin/predefined-boxes', [AdminPredefinedBoxController::class, 'index']);
$router->get('/admin/predefined-boxes/create', [AdminPredefinedBoxController::class, 'create']);
$router->post('/admin/predefined-boxes/create', [AdminPredefinedBoxController::class, 'store']);
$router->get('/admin/predefined-boxes/edit', [AdminPredefinedBoxController::class, 'edit']);
$router->post('/admin/predefined-boxes/edit', [AdminPredefinedBoxController::class, 'update']);
$router->post('/admin/predefined-boxes/toggle', [AdminPredefinedBoxController::class, 'toggle']);
$router->post('/admin/predefined-boxes/delete', [AdminPredefinedBoxController::class, 'delete']);

// Administration des saveurs et parfums de Zouza
$router->get('/admin/flavors', [AdminFlavorController::class, 'index']);
$router->get('/admin/flavors/create', [AdminFlavorController::class, 'create']);
$router->post('/admin/flavors/create', [AdminFlavorController::class, 'store']);
$router->get('/admin/flavors/edit', [AdminFlavorController::class, 'edit']);
$router->post('/admin/flavors/edit', [AdminFlavorController::class, 'update']);
$router->post('/admin/flavors/toggle', [AdminFlavorController::class, 'toggle']);
$router->post('/admin/flavors/delete', [AdminFlavorController::class, 'delete']);

// Administration des commandes
$router->get('/admin/orders', [AdminOrderController::class, 'index']);
$router->get('/admin/orders/detail', [AdminOrderController::class, 'detail']);
$router->post('/admin/orders/status', [AdminOrderController::class, 'updateStatus']);

// Configuration de la boutique (Atelier / À propos & WhatsApp Phase B/C)
$router->get('/admin/about', [AdminAboutController::class, 'index']);
$router->post('/admin/about', [AdminAboutController::class, 'update']);
$router->get('/admin/settings', [AdminSettingsController::class, 'whatsapp']);
$router->get('/admin/settings/whatsapp', [AdminSettingsController::class, 'whatsapp']);
$router->post('/admin/settings/whatsapp', [AdminSettingsController::class, 'updateWhatsapp']);
$router->post('/admin/settings/whatsapp/api', [AdminSettingsController::class, 'updateCloudApi']);
$router->post('/admin/settings/whatsapp/templates', [AdminSettingsController::class, 'updateTemplates']);
$router->post('/admin/settings/whatsapp/simulate', [AdminSettingsController::class, 'simulate']);
$router->post('/admin/settings/whatsapp/retry', [AdminSettingsController::class, 'retryNotification']);
$router->post('/admin/settings/whatsapp/process-queue', [AdminSettingsController::class, 'processQueue']);

// Webhook officiel Meta WhatsApp Business Cloud API
$router->get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify']);
$router->post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'handle']);

// 7. Exécution du routage
$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$requestUri    = $_SERVER['REQUEST_URI'] ?? '/';

$router->dispatch($requestMethod, $requestUri);
