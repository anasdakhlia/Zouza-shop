<?php
/**
 * ZOUZA SHOP - Contrôleur du Compte & Sécurité Administrateur
 *
 * Gère l'espace de configuration du compte administrateur authentifié :
 * mise à jour des coordonnées (avec mot de passe requis si changement d'email),
 * changement sécurisé du mot de passe (politique robuste, verrouillage anti-force-brute)
 * et révocation des autres sessions actives.
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Order.php';

class ProfileController extends Controller
{
    private const MAX_CURRENT_PW_FAILURES = 5;
    private const MIN_PASSWORD_LENGTH     = 12;
    private const MAX_PASSWORD_BYTES      = 72; // Limite algorithmique de bcrypt

    private User $userModel;
    private Order $orderModel;

    public function __construct(?User $userModel = null, ?Order $orderModel = null)
    {
        // Accès strictement réservé à l'administrateur authentifié et revalidé en BDD
        $this->requireAdmin();

        $this->userModel  = $userModel ?? new User();
        $this->orderModel = $orderModel ?? new Order();
    }

    /**
     * Affiche la page de gestion du compte & sécurité administrateur
     */
    public function show(): void
    {
        $userId = (int)(Session::user()['user_id'] ?? 0);
        $user   = $this->userModel->findById($userId);

        if (!$user || ($user['role'] ?? '') !== 'admin') {
            Session::logout();
            Session::start();
            Session::setFlash('error', 'Compte administrateur introuvable.');
            $this->redirect('/login');
        }

        $isDevEmail   = str_ends_with(mb_strtolower((string)$user['email'], 'UTF-8'), '.local');
        $needsRehash  = password_needs_rehash((string)$user['password'], PASSWORD_DEFAULT);

        // Ne jamais transmettre le hash du mot de passe vers les vues
        $safeUser = $user;
        unset($safeUser['password']);

        $this->render('backoffice/profile/index', [
            'pageTitle'         => 'Mon Compte & Sécurité | ' . APP_NAME,
            'robotsMeta'        => 'noindex, nofollow',
            'user'              => $safeUser,
            'isDevEmail'        => $isDevEmail,
            'needsRehash'       => $needsRehash,
            'profileActionBase' => $this->resolveProfileBasePath(),
        ], 'admin');
    }

    /**
     * Met à jour les coordonnées du compte administrateur.
     * Exige le mot de passe actuel si l'adresse email est modifiée.
     */
    public function update(): void
    {
        $this->validateCsrf();

        $redirectPath = $this->resolveProfileBasePath();
        $userId       = (int)(Session::user()['user_id'] ?? 0);
        $user         = $this->userModel->findById($userId);

        if (!$user || ($user['role'] ?? '') !== 'admin') {
            Session::logout();
            Session::start();
            $this->redirect('/login');
        }

        $prenom          = trim((string)($_POST['prenom'] ?? ''));
        $nom             = trim((string)($_POST['nom'] ?? ''));
        $email           = trim((string)($_POST['email'] ?? ''));
        $telephone       = trim((string)($_POST['telephone'] ?? ''));
        $confirmPassword = (string)($_POST['current_password_email'] ?? '');

        if ($prenom === '' || mb_strlen($prenom, 'UTF-8') > 100) {
            Session::setFlash('error', 'Veuillez renseigner un prénom valide (100 caractères max).');
            $this->redirect($redirectPath);
        }

        if ($nom === '' || mb_strlen($nom, 'UTF-8') > 100) {
            Session::setFlash('error', 'Veuillez renseigner un nom valide (100 caractères max).');
            $this->redirect($redirectPath);
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email, 'UTF-8') > 191) {
            Session::setFlash('error', 'Veuillez fournir une adresse email valide.');
            $this->redirect($redirectPath);
        }

        if ($telephone !== '' && (mb_strlen($telephone, 'UTF-8') > 30 || !preg_match('/^[+0-9\s\-()]{6,30}$/', $telephone))) {
            Session::setFlash('error', 'Veuillez fournir un numéro de téléphone valide.');
            $this->redirect($redirectPath);
        }

        if ($this->userModel->isEmailTaken($email, $userId)) {
            Session::setFlash('error', 'Cette adresse email est déjà associée à un autre compte.');
            $this->redirect($redirectPath);
        }

        $emailChanged = mb_strtolower($email, 'UTF-8') !== mb_strtolower((string)$user['email'], 'UTF-8');
        if ($emailChanged) {
            if ($confirmPassword === '') {
                Session::setFlash('error', 'Pour modifier votre adresse email administrateur, saisissez votre mot de passe actuel.');
                $this->redirect($redirectPath);
            }
            if (!password_verify($confirmPassword, (string)$user['password'])) {
                $this->handleWrongCurrentPassword($redirectPath);
            }
            unset($_SESSION['_pw_verify_failures']);
        }

        try {
            $this->userModel->updateProfile($userId, [
                'nom'       => $nom,
                'prenom'    => $prenom,
                'email'     => $email,
                'telephone' => $telephone !== '' ? $telephone : null,
            ]);

            Session::syncUserIdentity([
                'nom'    => $nom,
                'prenom' => $prenom,
                'email'  => mb_strtolower($email, 'UTF-8'),
                'role'   => $user['role'],
            ]);

            if ($emailChanged && session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
                session_regenerate_id(true);
                Session::regenerateCsrfToken();
            }

            Session::setFlash('success', 'Les informations de votre compte administrateur ont été mises à jour.');
        } catch (Throwable $e) {
            error_log('Erreur mise à jour profil admin : ' . $e->getMessage());
            Session::setFlash('error', 'Une erreur est survenue lors de la mise à jour du compte.');
        }

        $this->redirect($redirectPath);
    }

    /**
     * Traite le changement sécurisé du mot de passe administrateur
     */
    public function updatePassword(): void
    {
        $this->validateCsrf();

        $redirectPath = $this->resolveProfileBasePath();
        $userId       = (int)(Session::user()['user_id'] ?? 0);
        $user         = $this->userModel->findById($userId);

        if (!$user || ($user['role'] ?? '') !== 'admin') {
            Session::logout();
            Session::start();
            $this->redirect('/login');
        }

        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword     = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
            Session::setFlash('error', 'Veuillez remplir tous les champs relatifs au mot de passe.');
            $this->redirect($redirectPath);
        }

        if (!password_verify($currentPassword, (string)$user['password'])) {
            $this->handleWrongCurrentPassword($redirectPath);
        }
        unset($_SESSION['_pw_verify_failures']);

        if ($newPassword !== $confirmPassword) {
            Session::setFlash('error', 'Le nouveau mot de passe et sa confirmation ne correspondent pas.');
            $this->redirect($redirectPath);
        }

        if ($newPassword === $currentPassword) {
            Session::setFlash('error', 'Le nouveau mot de passe doit être différent du mot de passe actuel.');
            $this->redirect($redirectPath);
        }

        $policyError = self::validatePasswordStrength($newPassword, (string)$user['email']);
        if ($policyError !== null) {
            Session::setFlash('error', $policyError);
            $this->redirect($redirectPath);
        }

        try {
            $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
            $this->userModel->updatePassword($userId, $newHash);

            // Mise à jour de l'empreinte + régénération ID/CSRF : invalide toutes les autres sessions actives
            Session::refreshPasswordFingerprint($newHash);
            if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
                session_regenerate_id(true);
            }
            Session::regenerateCsrfToken();

            Session::setFlash('success', 'Votre mot de passe administrateur a été modifié avec succès. Toute autre session éventuelle devra se reconnecter.');
        } catch (Throwable $e) {
            error_log('Erreur changement mot de passe admin : ' . $e->getMessage());
            Session::setFlash('error', 'Une erreur technique empêche la modification du mot de passe.');
        }

        $this->redirect($redirectPath);
    }

    /**
     * Valide la robustesse d'un nouveau mot de passe administrateur.
     */
    public static function validatePasswordStrength(string $password, string $accountEmail = ''): ?string
    {
        if (mb_strlen($password, 'UTF-8') < self::MIN_PASSWORD_LENGTH) {
            return 'Le nouveau mot de passe doit comporter au moins ' . self::MIN_PASSWORD_LENGTH . ' caractères.';
        }

        if (strlen($password) > self::MAX_PASSWORD_BYTES) {
            return 'Le nouveau mot de passe ne doit pas dépasser ' . self::MAX_PASSWORD_BYTES . ' octets.';
        }

        if (
            preg_match('/\p{Lu}/u', $password) !== 1
            || preg_match('/\p{Ll}/u', $password) !== 1
            || preg_match('/\d/', $password) !== 1
            || preg_match('/[^\p{L}\p{N}\s]/u', $password) !== 1
        ) {
            return 'Le mot de passe doit contenir au moins 1 majuscule, 1 minuscule, 1 chiffre et 1 caractère spécial.';
        }

        $lowerPw = mb_strtolower($password, 'UTF-8');
        if ($accountEmail !== '' && str_contains($accountEmail, '@')) {
            $localPart = mb_strtolower((string)strstr($accountEmail, '@', true), 'UTF-8');
            if (mb_strlen($localPart, 'UTF-8') >= 4 && str_contains($lowerPw, $localPart)) {
                return 'Le mot de passe ne doit pas contenir votre identifiant email.';
            }
        }

        return null;
    }

    private function handleWrongCurrentPassword(string $redirectPath): void
    {
        $failures = (int)($_SESSION['_pw_verify_failures'] ?? 0) + 1;
        $_SESSION['_pw_verify_failures'] = $failures;

        error_log(sprintf('[SECURITY] Échec vérification mot de passe actuel en session admin (%d/%d).', $failures, self::MAX_CURRENT_PW_FAILURES));

        if ($failures >= self::MAX_CURRENT_PW_FAILURES) {
            Session::logout();
            Session::start();
            Session::setFlash('error', 'Trop de tentatives erronées sur le mot de passe actuel. Session fermée par sécurité.');
            $this->redirect('/login');
        }

        Session::setFlash('error', 'Le mot de passe actuel est incorrect.');
        $this->redirect($redirectPath);
    }

    private function resolveProfileBasePath(): string
    {
        $uri = (string)(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '');
        return str_contains($uri, '/admin/profile') ? '/admin/profile' : '/profile';
    }
}
