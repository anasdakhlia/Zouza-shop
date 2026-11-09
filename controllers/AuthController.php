<?php
/**
 * ZOUZA SHOP - Contrôleur d'Authentification
 *
 * Gère l'affichage du formulaire de connexion, la validation des identifiants,
 * la vérification sécurisée du mot de passe et la déconnexion.
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/User.php';

class AuthController extends Controller
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Affiche le formulaire de connexion réservé à l'administration
     */
    public function showLogin(): void
    {
        // Si déjà connecté en tant qu'administrateur, rediriger vers le Back Office
        if (Session::isLoggedIn()) {
            if (Session::isAdmin()) {
                $this->redirect('/admin');
            }
            // Tout compte non-admin est déconnecté car la connexion est réservée à l'administration
            Session::logout();
            Session::start();
        }

        $this->render('auth/login', [
            'pageTitle' => 'Administration — Connexion | ' . APP_NAME,
        ], null); // Rendu autonome sans layout englobant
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

        // 2. Récupération et nettoyage des données d'entrée
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        // 3. Validation des champs requis
        if ($email === '' || $password === '') {
            Session::setFlash('error', 'Veuillez saisir votre adresse email et votre mot de passe.');
            $this->redirect('/login');
        }

        // 4. Validation du format d'email (message générique pour éviter l'énumération)
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::setFlash('error', 'Email ou mot de passe incorrect.');
            $this->redirect('/login');
        }

        try {
            // 5. Recherche de l'utilisateur par email
            $user = $this->userModel->findByEmail($email);

            // 6. Vérification sécurisée du mot de passe avec password_verify()
            if (!$user || !password_verify($password, $user['password'])) {
                // Message d'erreur strictement générique (anti-énumération)
                Session::setFlash('error', 'Email ou mot de passe incorrect.');
                $this->redirect('/login');
            }

            // 7. Contrôle strict du rôle : la connexion est exclusivement réservée à l'administrateur
            if (($user['role'] ?? '') !== 'admin') {
                Session::setFlash('error', 'Accès refusé : cet espace est strictement réservé à l\'administration.');
                $this->redirect('/login');
            }

            // 8. Connexion administrateur réussie : régénération de session
            Session::login($user);

            // 9. Redirection vers le tableau de bord Back Office
            $this->redirect('/admin');

        } catch (Throwable $e) {
            // Journalisation de l'erreur technique sans fuite d'informations
            error_log('Erreur technique lors de l\'authentification : ' . $e->getMessage());
            Session::setFlash('error', 'Un incident technique empêche la connexion. Veuillez réessayer.');
            $this->redirect('/login');
        }
    }

    /**
     * Déconnecte l'utilisateur et détruit la session
     */
    public function logout(): void
    {
        Session::logout();
        $this->redirect('/login');
    }
}
