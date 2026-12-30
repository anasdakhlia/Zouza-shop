<?php
/**
 * ZOUZA SHOP - Contrôleur de Base
 *
 * Fournit les fonctionnalités communes réutilisables par les contrôleurs enfants :
 * rendu de vues, redirections, réponses JSON, authentification, rôles et protection CSRF.
 */

require_once __DIR__ . '/Session.php';
require_once __DIR__ . '/ErrorHandler.php';
require_once __DIR__ . '/WhatsApp.php';

abstract class Controller
{
    /**
     * Rend une vue avec des données et un layout optionnel
     *
     * @param string $view Chemin relatif dans le dossier views/ (ex: 'frontoffice/home')
     * @param array $data Données transmises à la vue
     * @param string|null $layout Nom du layout dans views/layouts/ (ex: 'front', 'admin' ou null)
     */
    protected function render(string $view, array $data = [], ?string $layout = 'front'): void
    {
        // Données globales automatiquement disponibles dans les vues
        $defaultData = [
            'currentUser'  => Session::user(),
            'csrfToken'    => Session::getCsrfToken(),
            'flashSuccess' => Session::getFlash('success'),
            'flashError'   => Session::getFlash('error'),
            'flashInfo'    => Session::getFlash('info'),
            'currentLang'  => class_exists('Lang') ? Lang::current() : 'fr',
            'isRtl'        => class_exists('Lang') ? Lang::isRtl() : false,
        ];

        // Configuration WhatsApp injectée côté contrôleur pour les vues Front Office (strict MVC)
        if ($layout === 'front' && !array_key_exists('whatsappConfig', $data)) {
            $defaultData['whatsappConfig'] = $this->loadFrontWhatsAppConfig();
        }

        // Fusion des données par défaut et des données passées
        $viewData = array_merge($defaultData, $data);
        extract($viewData, EXTR_SKIP);

        // Nettoyage du chemin pour interdire la traversée de répertoire
        $sanitizedView = str_replace(['../', '..\\'], '', $view);
        $viewPath = __DIR__ . '/../views/' . trim($sanitizedView, '/') . '.php';

        if (!file_exists($viewPath)) {
            throw new RuntimeException("Fichier de vue introuvable : views/{$sanitizedView}.php");
        }

        // Capture du rendu de la vue dans un tampon
        ob_start();
        require $viewPath;
        $content = ob_get_clean();

        // Si un layout est demandé, l'inclure en lui injectant $content
        if ($layout !== null) {
            $sanitizedLayout = str_replace(['../', '..\\'], '', $layout);
            $layoutPath = __DIR__ . '/../views/layouts/' . $sanitizedLayout . '.php';

            if (!file_exists($layoutPath)) {
                throw new RuntimeException("Fichier de layout introuvable : views/layouts/{$sanitizedLayout}.php");
            }

            require $layoutPath;
        } else {
            echo $content;
        }
    }

    /**
     * Exige qu'un utilisateur soit authentifié pour continuer
     */
    protected function requireAuth(): void
    {
        if (!Session::isLoggedIn()) {
            if (!Session::hasFlash('error')) {
                Session::setFlash('error', 'Veuillez vous connecter pour accéder à cette page.');
            }
            $this->redirect('/login');
        }
    }

    /**
     * Exige un rôle spécifique pour continuer (sinon 403 Forbidden),
     * avec revalidation temps réel en base de données (compte actif, rôle, mot de passe).
     */
    protected function requireRole(string $role): void
    {
        $this->requireAuth();

        if (!Session::hasRole($role)) {
            ErrorHandler::renderForbidden("Vous n'avez pas les droits d'accès requis pour cette section.");
        }

        $sessionUser = Session::user();
        $userId      = (int)($sessionUser['user_id'] ?? 0);
        if ($userId <= 0) {
            Session::logout();
            Session::start();
            Session::setFlash('error', 'Session invalide. Veuillez vous reconnecter.');
            $this->redirect('/login');
        }

        require_once __DIR__ . '/../models/User.php';
        $userModel = new User();
        $dbUser    = $userModel->findById($userId);

        if (!$dbUser) {
            Session::logout();
            Session::start();
            Session::setFlash('error', 'Votre compte est introuvable. Veuillez vous reconnecter.');
            $this->redirect('/login');
        }

        if (($dbUser['role'] ?? '') !== $role) {
            Session::logout();
            Session::start();
            ErrorHandler::renderForbidden("Vous n'avez pas les droits d'accès requis pour cette section.");
        }

        $sessionPwFp = Session::getPasswordFingerprint();
        if ($sessionPwFp !== null && !hash_equals($sessionPwFp, hash('sha256', (string)$dbUser['password']))) {
            Session::logout();
            Session::start();
            Session::setFlash('error', 'Vos identifiants ont été modifiés. Veuillez vous reconnecter.');
            $this->redirect('/login');
        }

        Session::syncUserIdentity($dbUser);
    }

    /**
     * Exige le rôle administrateur (sinon 403 Forbidden)
     */
    protected function requireAdmin(): void
    {
        $this->requireRole('admin');
    }

    /**
     * Valide le jeton CSRF pour les requêtes modifiant l'état (POST)
     */
    protected function validateCsrf(): void
    {
        $token = $_POST['csrf_token'] ?? null;

        if (!Session::verifyCsrfToken($token)) {
            ErrorHandler::renderForbidden('Requête refusée : jeton CSRF manquant ou invalide.');
        }
    }

    /**
     * Redirige vers une URL relative à BASE_URL ou absolue
     *
     * @param string $path
     */
    protected function redirect(string $path): void
    {
        if (!str_starts_with($path, 'http://') && !str_starts_with($path, 'https://')) {
            $clean = '/' . ltrim($path, '/');
            $skipLangPrefix = str_starts_with($clean, '/admin')
                || str_starts_with($clean, '/login')
                || str_starts_with($clean, '/logout')
                || str_starts_with($clean, '/webhooks');
            if (!$skipLangPrefix && class_exists('Lang')) {
                $path = Lang::url($clean);
            } else {
                $path = BASE_URL . $clean;
            }
        }

        header("Location: {$path}");
        exit;
    }

    /**
     * Charge la configuration WhatsApp de la boutique pour le Front Office
     */
    protected function loadFrontWhatsAppConfig(): array
    {
        try {
            require_once __DIR__ . '/../models/ShopSettings.php';
            $settingsModel = new ShopSettings();
            return $settingsModel->getWhatsAppConfig();
        } catch (Throwable $e) {
            error_log('Chargement config WhatsApp front impossible : ' . $e->getMessage());
            return class_exists('ShopSettings') ? ShopSettings::getDefaultWhatsAppConfig() : [];
        }
    }

    /**
     * Retourne une réponse au format JSON
     *
     * @param mixed $data
     * @param int $statusCode
     */
    protected function json(mixed $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
