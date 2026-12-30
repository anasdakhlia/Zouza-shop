<?php
/**
 * ZOUZA SHOP - Contrôleur d'Authentification
 *
 * Gère l'affichage du formulaire de connexion, la protection anti force-brute,
 * la vérification sécurisée du mot de passe, l'anti-énumération et la déconnexion CSRF.
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/LoginRateLimiter.php';
require_once __DIR__ . '/../models/User.php';

class AuthController extends Controller
{
    /**
     * Hash bcrypt factice non secret utilisé pour égaliser le temps de réponse
     * lorsque l'adresse email soumise est inconnue (anti-énumération temporelle).
     */
    private const DUMMY_BCRYPT_HASH = '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';

    private User $userModel;
    private LoginRateLimiter $rateLimiter;

    public function __construct(?User $userModel = null, ?LoginRateLimiter $rateLimiter = null)
    {
        $this->userModel   = $userModel ?? new User();
        $this->rateLimiter = $rateLimiter ?? new LoginRateLimiter();
    }

    /**
     * Affiche le formulaire de connexion réservé à l'administration
     */
    public function showLogin(): void
    {
        if (Session::isLoggedIn()) {
            if (Session::isAdmin()) {
                $this->redirect('/admin');
            }
            Session::logout();
            Session::start();
        }

        $this->render('auth/login', [
            'pageTitle'  => 'Administration — Connexion | ' . APP_NAME,
            'robotsMeta' => 'noindex, nofollow',
        ], null);
    }

    /**
     * Traite la soumission du formulaire de connexion administrateur
     */
    public function login(): void
    {
        if (Session::isLoggedIn()) {
            if (Session::isAdmin()) {
                $this->redirect('/admin');
            }
            Session::logout();
            Session::start();
        }

        // 1. Validation de la protection CSRF
        $this->validateCsrf();

        // 2. Récupération et normalisation des entrées
        $email    = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $ip       = $this->resolveClientIp();

        // 3. Contrôle préalable anti force-brute avant toute requête lourde / bcrypt
        $block = $this->rateLimiter->isBlocked($ip, $email);
        if ($block['blocked']) {
            $minutes = max(1, (int)ceil($block['retry_after'] / 60));
            error_log(sprintf(
                '[SECURITY] Connexion temporairement bloquée (scope=%s, ip=%s, email=%s, retry_after=%ds)',
                (string)$block['scope'],
                $this->maskIp($ip),
                $this->maskEmail($email),
                (int)$block['retry_after']
            ));
            Session::setFlash(
                'error',
                "Trop de tentatives de connexion échouées. Veuillez patienter {$minutes} minute(s) avant de réessayer."
            );
            $this->redirect('/login');
        }

        // 4. Validation des champs requis
        if ($email === '' || $password === '') {
            Session::setFlash('error', 'Veuillez saisir votre adresse email et votre mot de passe.');
            $this->redirect('/login');
        }

        // 5. Validation du format d'email (sans révéler l'existence ni le rôle du compte)
        if (mb_strlen($email, 'UTF-8') > 191 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            password_verify($password, self::DUMMY_BCRYPT_HASH);
            $this->recordFailureAndFlash($ip, $email, 'invalid_email_format');
            $this->redirect('/login');
        }

        $user = null;
        try {
            // 6. Recherche de l'utilisateur par email
            $user = $this->userModel->findByEmail($email);
        } catch (Throwable $e) {
            error_log('Erreur technique lors de l\'authentification : ' . $e->getMessage());
            Session::setFlash('error', 'Un incident technique empêche la connexion. Veuillez réessayer.');
            $this->redirect('/login');
        }

        // 7. Vérification à temps constant + contrôle strict du rôle admin (anti-oracle)
        $hashToVerify = $user['password'] ?? self::DUMMY_BCRYPT_HASH;
        $passwordOk   = password_verify($password, (string)$hashToVerify);
        $isAdmin      = $user !== null && ($user['role'] ?? '') === 'admin';

        if (!$user || !$passwordOk || !$isAdmin) {
            $reason = !$user ? 'unknown_email' : (!$passwordOk ? 'invalid_password' : 'non_admin_role');
            $this->recordFailureAndFlash($ip, $email, $reason);
            $this->redirect('/login');
        }

        // 8. Succès : réinitialisation des compteurs anti force-brute
        $this->rateLimiter->clear($ip, $email);

        // 9. Mise à niveau transparente du hash si coût/algorithme PHP évolue
        if (password_needs_rehash((string)$user['password'], PASSWORD_DEFAULT)) {
            try {
                $upgradedHash = password_hash($password, PASSWORD_DEFAULT);
                if ($upgradedHash !== '') {
                    $this->userModel->updatePassword((int)$user['user_id'], $upgradedHash);
                    $user['password'] = $upgradedHash;
                }
            } catch (Throwable $e) {
                error_log('Erreur lors du re-hachage transparent du mot de passe : ' . $e->getMessage());
            }
        }

        // 10. Alerte non sensible dans les logs si un compte .local reste utilisé en production
        if (defined('APP_ENV') && APP_ENV === 'production' && str_ends_with(mb_strtolower((string)$user['email'], 'UTF-8'), '.local')) {
            error_log('[SECURITY WARNING] Connexion administrateur avec un compte .local de développement en production.');
        }

        // 11. Régénération de session + empreinte mot de passe + nouveau jeton CSRF
        Session::login($user);
        unset($_SESSION['_pw_verify_failures']);

        $this->redirect('/admin');
    }

    /**
     * Déconnecte l'utilisateur uniquement sur POST + CSRF valide (GET affiche une confirmation)
     */
    public function logout(): void
    {
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        if ($method === 'POST') {
            $this->validateCsrf();
            Session::logout();
            Session::start();
            Session::setFlash('success', 'Vous avez été déconnecté avec succès.');
            $this->redirect('/login');
        }

        if (!Session::isLoggedIn()) {
            $this->redirect('/login');
        }

        $this->render('auth/logout_confirm', [
            'pageTitle'  => 'Déconnexion | ' . APP_NAME,
            'robotsMeta' => 'noindex, nofollow',
        ], null);
    }

    private function recordFailureAndFlash(string $ip, string $email, string $reason): void
    {
        $state = $this->rateLimiter->recordFailure($ip, $email);
        error_log(sprintf(
            '[SECURITY] Échec authentification admin (reason=%s, ip=%s, email=%s, blocked=%s)',
            $reason,
            $this->maskIp($ip),
            $this->maskEmail($email),
            $state['blocked'] ? 'yes' : 'no'
        ));

        if ($state['blocked']) {
            $minutes = max(1, (int)ceil($state['retry_after'] / 60));
            Session::setFlash(
                'error',
                "Trop de tentatives de connexion échouées. Veuillez patienter {$minutes} minute(s) avant de réessayer."
            );
            return;
        }

        Session::setFlash('error', 'Email ou mot de passe incorrect.');
    }

    private function resolveClientIp(): string
    {
        $remote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
        return filter_var($remote, FILTER_VALIDATE_IP) !== false ? $remote : '0.0.0.0';
    }

    private function maskIp(string $ip): string
    {
        if (str_contains($ip, '.')) {
            $parts = explode('.', $ip);
            if (count($parts) === 4) {
                return $parts[0] . '.' . $parts[1] . '.*.*';
            }
        }
        return substr(hash('sha256', $ip), 0, 12);
    }

    private function maskEmail(string $email): string
    {
        $lower = mb_strtolower(trim($email), 'UTF-8');
        if (!str_contains($lower, '@')) {
            return '***';
        }
        [$local, $domain] = explode('@', $lower, 2);
        $prefix = mb_substr($local, 0, min(2, mb_strlen($local, 'UTF-8')), 'UTF-8');
        return $prefix . '***@' . $domain;
    }
}
