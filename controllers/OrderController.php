<?php
/**
 * ZOUZA SHOP - Contrôleur des Commandes (Checkout & Orders)
 *
 * Gère le processus de commande client (checkout), la validation des données,
 * la création transactionnelle des commandes, la page de confirmation,
 * ainsi que l'historique "Mes Commandes" pour les clients authentifiés.
 * Intègre une protection rigoureuse contre les failles CSRF et IDOR.
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/User.php';

class OrderController extends Controller
{
    private Cart $cartModel;
    private Product $productModel;
    private Order $orderModel;
    private User $userModel;

    public function __construct()
    {
        $this->cartModel    = new Cart();
        $this->productModel = new Product();
        $this->orderModel   = new Order();
        $this->userModel    = new User();
    }

    /**
     * Affiche la page de validation de commande (formulaire + récapitulatif panier)
     */
    public function checkout(): void
    {
        // 1. Vérification que le panier n'est pas vide
        if ($this->cartModel->isEmpty()) {
            Session::setFlash('error', 'Votre panier est vide. Veuillez ajouter des délices avant de commander.');
            $this->redirect('/cart');
        }

        $items = $this->cartModel->getItems();
        if (empty($items)) {
            Session::setFlash('error', 'Aucun produit disponible dans votre panier.');
            $this->redirect('/cart');
        }

        $summary = $this->cartModel->getSummary();

        // 2. Commande sans compte client (mode invité par défaut)
        $userData = null;

        // 3. Récupération des données précédentes en cas d'erreur de validation
        $oldInputs = $_SESSION['_checkout_old'] ?? [];
        $errors    = $_SESSION['_checkout_errors'] ?? [];
        unset($_SESSION['_checkout_old'], $_SESSION['_checkout_errors']);

        $this->render('frontoffice/orders/checkout', [
            'pageTitle'   => 'Valider ma commande | ' . APP_NAME,
            'items'       => $items,
            'subtotal'    => $summary['subtotal_decimal'],
            'serviceFee'  => $summary['service_fee_decimal'],
            'deliveryFee' => $summary['delivery_fee_decimal'],
            'total'       => $summary['total_decimal'],
            'summary'     => $summary,
            'userData'    => $userData,
            'old'         => $oldInputs,
            'errors'      => $errors,
        ], 'front');
    }

    /**
     * Traite la soumission du formulaire de commande
     */
    public function processCheckout(): void
    {
        // 1. Protection CSRF stricte
        $this->validateCsrf();

        // 1b. Protection anti-double soumission (cooldown de 2 secondes)
        $now = microtime(true);
        $lastSubmit = (float)($_SESSION['_last_checkout_timestamp'] ?? 0);
        if (($now - $lastSubmit) < 2.0) {
            Session::setFlash('warning', 'Votre commande est déjà en cours de traitement. Veuillez patienter.');
            $this->redirect('/checkout');
        }
        $_SESSION['_last_checkout_timestamp'] = $now;

        // Régénération immédiate du jeton CSRF pour invalider toute resoumission
        Session::regenerateCsrfToken();

        // 2. Vérification que le panier n'est pas vide
        if ($this->cartModel->isEmpty()) {
            $_SESSION['_last_checkout_timestamp'] = 0;
            Session::setFlash('error', 'Votre panier est vide.');
            $this->redirect('/cart');
        }

        $items = $this->cartModel->getItems();
        if (empty($items)) {
            $_SESSION['_last_checkout_timestamp'] = 0;
            Session::setFlash('error', 'Aucun article disponible dans votre panier.');
            $this->redirect('/cart');
        }

        // 3. Récupération et nettoyage des données soumises
        $prenom        = trim($_POST['prenom'] ?? '');
        $nom           = trim($_POST['nom'] ?? '');
        $email         = trim($_POST['email'] ?? '');
        $telephone     = trim($_POST['telephone'] ?? '');
        $typeLivraison = trim($_POST['type_livraison'] ?? 'livraison');
        $adresse       = trim($_POST['adresse'] ?? '');
        $ville         = trim($_POST['ville'] ?? '');
        $notes         = trim($_POST['notes'] ?? '');

        // 4. Validation côté serveur
        $errors = [];

        if ($prenom === '') {
            $errors['prenom'] = 'Le prénom est obligatoire.';
        } elseif (mb_strlen($prenom) > 100) {
            $errors['prenom'] = 'Le prénom ne doit pas dépasser 100 caractères.';
        }

        if ($nom === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($nom) > 100) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($email === '') {
            $errors['email'] = 'L\'adresse email est obligatoire.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
            $errors['email'] = 'Veuillez saisir une adresse email valide.';
        }

        if ($telephone === '') {
            $errors['telephone'] = 'Le numéro de téléphone est obligatoire.';
        } elseif (mb_strlen($telephone) > 30 || !preg_match('/^[+0-9\s\-()]{6,30}$/', $telephone)) {
            $errors['telephone'] = 'Veuillez saisir un numéro de téléphone valide (ex: +216 20 000 000).';
        }

        if (!in_array($typeLivraison, ['livraison', 'a_emporter'], true)) {
            $errors['type_livraison'] = 'Veuillez sélectionner un mode de livraison valide.';
        }

        if ($typeLivraison === 'livraison') {
            if ($adresse === '') {
                $errors['adresse'] = 'L\'adresse de livraison est obligatoire pour une livraison à domicile.';
            } elseif (mb_strlen($adresse) > 500) {
                $errors['adresse'] = 'L\'adresse est trop longue (500 caractères max).';
            }

            if ($ville === '') {
                $errors['ville'] = 'La ville de livraison est obligatoire.';
            } elseif (mb_strlen($ville) > 100) {
                $errors['ville'] = 'La ville ne doit pas dépasser 100 caractères.';
            }
        }

        if (mb_strlen($notes) > 1000) {
            $errors['notes'] = 'Les instructions de livraison ne doivent pas dépasser 1000 caractères.';
        }

        // Si erreurs de validation, recharger le formulaire avec messages
        if (!empty($errors)) {
            $_SESSION['_last_checkout_timestamp'] = 0;
            $_SESSION['_checkout_old']    = $_POST;
            $_SESSION['_checkout_errors'] = $errors;
            Session::setFlash('error', 'Veuillez corriger les erreurs signalées dans le formulaire.');
            $this->redirect('/checkout');
        }

        // 5. Création de la commande sans compte client (user_id = NULL) dans une transaction PDO
        try {
            $userId = null;

            $customerData = [
                'prenom_client'  => $prenom,
                'nom_client'     => $nom,
                'email'          => $email,
                'telephone'      => $telephone,
                'type_livraison' => $typeLivraison,
                'adresse'        => ($typeLivraison === 'livraison') ? $adresse : null,
                'ville'          => ($typeLivraison === 'livraison') ? $ville : null,
                'notes'          => $notes !== '' ? $notes : null,
            ];

            $orderResult = $this->orderModel->createOrder($customerData, $items, $userId);

            // 6. Succès de la transaction : vidage du panier et génération du jeton de consultation invité
            $this->cartModel->clear();
            unset($_SESSION['_last_checkout_timestamp']);

            $confirmToken = bin2hex(random_bytes(16));
            $_SESSION['last_order_reference'] = $orderResult['reference'];
            if (!isset($_SESSION['guest_order_tokens']) || !is_array($_SESSION['guest_order_tokens'])) {
                $_SESSION['guest_order_tokens'] = [];
            }
            $_SESSION['guest_order_tokens'][$orderResult['reference']] = $confirmToken;

            Session::setFlash('success', "Votre commande #{$orderResult['reference']} a été enregistrée avec succès !");
            $this->redirect('/order/confirmation?ref=' . urlencode($orderResult['reference']) . '&token=' . urlencode($confirmToken));

        } catch (Throwable $e) {
            $_SESSION['_last_checkout_timestamp'] = 0;
            // Le panier est préservé grâce au rollback dans createOrder()
            error_log('Erreur lors du traitement de la commande : ' . $e->getMessage());

            // Masquer les détails SQL/techniques internes en cas d'exception inattendue (anti-fuite d'informations)
            $userMessage = ($e instanceof RuntimeException)
                ? $e->getMessage()
                : 'Une erreur technique est survenue lors de l\'enregistrement de votre commande. Veuillez réessayer ultérieurement.';

            Session::setFlash('error', 'Impossible de valider la commande : ' . $userMessage);
            $_SESSION['_checkout_old'] = $_POST;
            $this->redirect('/checkout');
        }
    }

    /**
     * Vérifie si le visiteur courant est autorisé à consulter une commande donnée (anti-IDOR)
     *
     * @param array $order
     * @return bool
     */
    private function isAuthorizedToViewOrder(array $order): bool
    {
        $reference = (string)($order['reference'] ?? '');
        if ($reference === '') {
            return false;
        }

        // 1. Administrateur authentifié
        if (Session::isAdmin()) {
            return true;
        }

        // 2. Invité ayant passé cette commande dans sa session active (avec ou sans jeton URL)
        $isLastOrder = !empty($_SESSION['last_order_reference'])
                       && hash_equals((string)$_SESSION['last_order_reference'], $reference);

        $hasGuestToken = !empty($_SESSION['guest_order_tokens'][$reference]);
        $urlToken      = trim($_GET['token'] ?? '');
        if ($hasGuestToken && $urlToken !== '') {
            if (!hash_equals((string)$_SESSION['guest_order_tokens'][$reference], $urlToken)) {
                return false;
            }
        }

        return $isLastOrder || $hasGuestToken;
    }

    /**
     * Affiche la page de confirmation de commande
     * Protégée contre les attaques IDOR.
     */
    public function confirmation(): void
    {
        $reference = trim($_GET['ref'] ?? '');

        if ($reference === '') {
            ErrorHandler::renderNotFound('Référence de commande manquante.');
            return;
        }

        $order = $this->orderModel->findWithItemsByReference($reference);
        if (!$order) {
            ErrorHandler::renderNotFound("La commande référence '{$reference}' est introuvable.");
            return;
        }

        if (!$this->isAuthorizedToViewOrder($order)) {
            ErrorHandler::renderForbidden("Vous n'êtes pas autorisé à consulter cette commande.");
            return;
        }

        $this->render('frontoffice/orders/confirmation', [
            'pageTitle' => 'Confirmation de commande | ' . APP_NAME,
            'order'     => $order,
        ], 'front');
    }

    /**
     * Affiche l'historique des commandes (réservé à l'administration)
     */
    public function myOrders(): void
    {
        $this->requireAdmin();

        $userId = (int)Session::user()['user_id'];
        $orders = $this->orderModel->getByUserId($userId);

        $this->render('frontoffice/orders/my_orders', [
            'pageTitle' => 'Mes Commandes | ' . APP_NAME,
            'orders'    => $orders,
        ], 'front');
    }

    /**
     * Affiche le détail complet d'une commande
     * Protégé contre les attaques IDOR.
     */
    public function detail(): void
    {
        $orderId   = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;
        $reference = trim($_GET['ref'] ?? '');

        $order = null;
        if ($orderId && $orderId > 0) {
            $order = $this->orderModel->findWithItemsById((int)$orderId);
        } elseif ($reference !== '') {
            $order = $this->orderModel->findWithItemsByReference($reference);
        }

        if (!$order) {
            ErrorHandler::renderNotFound('Commande introuvable.');
            return;
        }

        if (!$this->isAuthorizedToViewOrder($order)) {
            ErrorHandler::renderForbidden("Vous n'êtes pas autorisé à consulter cette commande.");
            return;
        }

        $this->render('frontoffice/orders/detail', [
            'pageTitle' => 'Détail de la commande #' . $order['reference'] . ' | ' . APP_NAME,
            'order'     => $order,
        ], 'front');
    }
}
