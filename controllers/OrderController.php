<?php
/**
 * ZOUZA SHOP - Contrôleur des Commandes (Checkout, Historique & Suivi Invité)
 *
 * Gère le processus de commande client (checkout invité), la validation des données,
 * la création transactionnelle des commandes, la page de confirmation,
 * l'historique multi-commandes et le suivi sécurisé par jeton vérifié côté serveur.
 * Intègre une protection rigoureuse contre les failles CSRF et IDOR.
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Order.php';
require_once __DIR__ . '/../models/User.php';

class OrderController extends Controller
{
    private const GUEST_HISTORY_COOKIE  = 'zouza_order_history';
    private const GUEST_HISTORY_TTL     = 7776000; // 90 jours
    private const GUEST_HISTORY_MAX     = 20;
    private const LOOKUP_MAX_ATTEMPTS   = 10;
    private const LOOKUP_WINDOW_SECONDS = 300; // 5 minutes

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

        // 2. Commande sans compte client (mode invité par défaut)
        $userData = null;

        // 3. Récupération des données précédentes en cas d'erreur de validation
        $oldInputs = $_SESSION['_checkout_old'] ?? [];
        $errors    = $_SESSION['_checkout_errors'] ?? [];
        unset($_SESSION['_checkout_old'], $_SESSION['_checkout_errors']);

        $selectedDeliveryType = (($oldInputs['type_livraison'] ?? 'livraison') === 'a_emporter')
            ? 'a_emporter'
            : 'livraison';
        $summary         = $this->cartModel->getSummary($selectedDeliveryType);
        $summaryDelivery = $this->cartModel->getSummary('livraison');
        $summaryPickup   = $this->cartModel->getSummary('a_emporter');

        $this->render('frontoffice/orders/checkout', [
            'pageTitle'       => 'Valider ma commande | ' . APP_NAME,
            'robotsMeta'      => 'noindex, nofollow',
            'items'           => $items,
            'subtotal'        => $summary['subtotal_decimal'],
            'serviceFee'      => $summary['service_fee_decimal'],
            'deliveryFee'     => $summary['delivery_fee_decimal'],
            'total'           => $summary['total_decimal'],
            'summary'         => $summary,
            'summaryDelivery' => $summaryDelivery,
            'summaryPickup'   => $summaryPickup,
            'userData'        => $userData,
            'old'             => $oldInputs,
            'errors'          => $errors,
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
        $whatsappOptIn = (isset($_POST['whatsapp_opt_in']) && $_POST['whatsapp_opt_in'] === '1') ? 1 : 0;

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
                'whatsapp_opt_in'=> $whatsappOptIn,
            ];

            $orderResult = $this->orderModel->createOrder($customerData, $items, $userId);

            // 6. Succès de la transaction : vidage du panier et mémorisation multi-commandes
            $this->cartModel->clear();
            unset($_SESSION['_last_checkout_timestamp']);

            $confirmToken = !empty($orderResult['tracking_token'])
                ? (string)$orderResult['tracking_token']
                : bin2hex(random_bytes(32));

            $_SESSION['last_order_reference'] = $orderResult['reference'];
            $this->rememberGuestOrder((string)$orderResult['reference'], $confirmToken);

            Session::setFlash('success', "Votre commande #{$orderResult['reference']} a été enregistrée avec succès !");
            $this->redirect('/order/confirmation?ref=' . urlencode((string)$orderResult['reference']) . '&token=' . urlencode($confirmToken));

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
     * Mémorise une commande consultée/passée par l'invité en session et en cookie HttpOnly
     * afin de conserver l'historique sur l'appareil même après plusieurs commandes.
     */
    private function rememberGuestOrder(string $reference, string $token = ''): void
    {
        $cleanRef   = trim($reference);
        $cleanToken = trim($token);
        if ($cleanRef === '') {
            return;
        }

        $tokens = $this->getRememberedGuestTokens();
        unset($tokens[$cleanRef]);
        $tokens[$cleanRef] = $cleanToken;

        if (count($tokens) > self::GUEST_HISTORY_MAX) {
            $tokens = array_slice($tokens, -self::GUEST_HISTORY_MAX, null, true);
        }

        $_SESSION['guest_order_tokens'] = $tokens;

        if (!headers_sent()) {
            $cookiePayload = [];
            foreach ($tokens as $ref => $tok) {
                if (is_string($tok) && $tok !== '') {
                    $cookiePayload[$ref] = $tok;
                }
            }

            $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                     || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

            setcookie(self::GUEST_HISTORY_COOKIE, json_encode($cookiePayload, JSON_UNESCAPED_SLASHES), [
                'expires'  => time() + self::GUEST_HISTORY_TTL,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isSecure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    /**
     * Retourne la map [reference => token] mémorisée pour le navigateur courant
     */
    private function getRememberedGuestTokens(): array
    {
        $tokens = [];

        if (!empty($_COOKIE[self::GUEST_HISTORY_COOKIE]) && is_string($_COOKIE[self::GUEST_HISTORY_COOKIE])) {
            $decoded = json_decode($_COOKIE[self::GUEST_HISTORY_COOKIE], true);
            if (is_array($decoded)) {
                foreach ($decoded as $ref => $tok) {
                    if (is_string($ref) && is_string($tok) && trim($ref) !== '' && mb_strlen($ref) <= 40 && mb_strlen($tok) <= 64) {
                        $tokens[trim($ref)] = trim($tok);
                    }
                }
            }
        }

        if (!empty($_SESSION['guest_order_tokens']) && is_array($_SESSION['guest_order_tokens'])) {
            foreach ($_SESSION['guest_order_tokens'] as $ref => $tok) {
                if (is_string($ref) && is_string($tok) && trim($ref) !== '' && mb_strlen($ref) <= 40) {
                    $tokens[trim($ref)] = trim($tok);
                }
            }
        }

        return $tokens;
    }

    /**
     * Efface l'historique des commandes mémorisé sur cet appareil (session + cookie)
     */
    private function forgetRememberedGuestOrders(): void
    {
        unset($_SESSION['guest_order_tokens'], $_SESSION['last_order_reference']);

        if (!headers_sent()) {
            $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                     || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

            setcookie(self::GUEST_HISTORY_COOKIE, '', [
                'expires'  => time() - 42000,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isSecure,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    /**
     * Résout le jeton de suivi applicable à une commande donnée (BDD prioritaire, puis session)
     */
    private function resolveOrderTrackingToken(array $order): string
    {
        $dbToken = trim((string)($order['tracking_token'] ?? ''));
        if ($dbToken !== '') {
            return $dbToken;
        }

        $ref = (string)($order['reference'] ?? '');
        if ($ref !== '' && !empty($_SESSION['guest_order_tokens'][$ref])) {
            return (string)$_SESSION['guest_order_tokens'][$ref];
        }

        return '';
    }

    /**
     * Construit l'URL publique complète de suivi d'une commande
     */
    private function buildTrackingUrl(string $reference, string $token = ''): string
    {
        $url = BASE_URL . '/orders/detail?ref=' . urlencode($reference);
        if ($token !== '') {
            $url .= '&token=' . urlencode($token);
        }
        return $url;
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

        $urlToken   = trim((string)($_GET['token'] ?? ''));
        $dbHasToken = $this->orderModel->hasTrackingTokenColumn() && !empty($order['tracking_token']);

        // 1. Si un jeton est fourni dans l'URL, la vérification stricte porte sur ce jeton
        if ($urlToken !== '') {
            if ($dbHasToken) {
                return $this->orderModel->verifyTrackingToken($order, $urlToken);
            }

            $sessionTokens = $_SESSION['guest_order_tokens'] ?? [];
            return !empty($sessionTokens[$reference])
                && hash_equals((string)$sessionTokens[$reference], $urlToken);
        }

        // 2. Administrateur authentifié
        if (Session::isAdmin()) {
            return true;
        }

        // 3. Navigateur disposant d'un jeton valide en session ou en cookie HttpOnly
        $remembered = $this->getRememberedGuestTokens();
        if ($dbHasToken && !empty($remembered[$reference])) {
            if ($this->orderModel->verifyTrackingToken($order, (string)$remembered[$reference])) {
                return true;
            }
        }

        $sessionTokens = $_SESSION['guest_order_tokens'] ?? [];
        if (isset($sessionTokens[$reference])) {
            if (!$dbHasToken || (!empty($order['tracking_token']) && hash_equals((string)$order['tracking_token'], (string)$sessionTokens[$reference]))) {
                return true;
            }
        }

        // 4. Repli léger sur la dernière référence de session uniquement avant backfill
        if (!empty($_SESSION['last_order_reference']) && hash_equals((string)$_SESSION['last_order_reference'], $reference)) {
            return true;
        }

        return false;
    }

    /**
     * Affiche la page de confirmation de commande
     * Protégée contre les attaques IDOR.
     */
    public function confirmation(): void
    {
        $reference = trim((string)($_GET['ref'] ?? ''));
        $urlToken  = trim((string)($_GET['token'] ?? ''));

        if ($reference === '' && $urlToken === '') {
            ErrorHandler::renderNotFound('Référence de commande manquante.');
            return;
        }

        $order = null;
        if ($reference !== '') {
            $order = $this->orderModel->findWithItemsByReference($reference);
        } elseif ($urlToken !== '') {
            $order = $this->orderModel->findWithItemsByTrackingToken($urlToken);
        }

        if (!$order) {
            ErrorHandler::renderNotFound("La commande référence '{$reference}' est introuvable.");
            return;
        }

        if (!$this->isAuthorizedToViewOrder($order)) {
            ErrorHandler::renderForbidden("Vous n'êtes pas autorisé à consulter cette commande.");
            return;
        }

        $trackingToken = $this->resolveOrderTrackingToken($order);
        if ($urlToken !== '' && !Session::isAdmin()) {
            $this->rememberGuestOrder((string)$order['reference'], $trackingToken);
        }

        $hasPersistentToken = $this->orderModel->hasTrackingTokenColumn() && !empty($order['tracking_token']);
        $trackingUrl        = $this->buildTrackingUrl((string)$order['reference'], $trackingToken);

        $this->render('frontoffice/orders/confirmation', [
            'pageTitle'          => 'Confirmation de commande | ' . APP_NAME,
            'robotsMeta'         => 'noindex, nofollow',
            'order'              => $order,
            'trackingToken'      => $trackingToken,
            'trackingUrl'        => $trackingUrl,
            'hasPersistentToken' => $hasPersistentToken,
        ], 'front');
    }

    /**
     * Affiche l'espace "Mes commandes & Suivi" accessible aux clients invités
     * (et conservant l'historique administrateur s'il est connecté).
     */
    public function myOrders(): void
    {
        $rememberedTokens = $this->getRememberedGuestTokens();
        $hasTokenCol      = $this->orderModel->hasTrackingTokenColumn();
        $sessionTokens    = $_SESSION['guest_order_tokens'] ?? [];
        $lastOrderRef     = trim((string)($_SESSION['last_order_reference'] ?? ''));

        $candidateRefs = array_keys($rememberedTokens);
        if ($lastOrderRef !== '' && !in_array($lastOrderRef, $candidateRefs, true)) {
            $candidateRefs[] = $lastOrderRef;
        }

        $ordersById = [];

        if (!empty($candidateRefs)) {
            $candidates = $this->orderModel->getSummariesByReferences($candidateRefs);
            foreach ($candidates as $ord) {
                $ref   = (string)$ord['reference'];
                $dbTok = trim((string)($ord['tracking_token'] ?? ''));

                $isVerified = false;
                if ($hasTokenCol && $dbTok !== '') {
                    if (!empty($rememberedTokens[$ref]) && hash_equals($dbTok, (string)$rememberedTokens[$ref])) {
                        $isVerified = true;
                    } elseif ($lastOrderRef !== '' && hash_equals($lastOrderRef, $ref)) {
                        $isVerified = true;
                    }
                } else {
                    if (array_key_exists($ref, $sessionTokens) || ($lastOrderRef !== '' && hash_equals($lastOrderRef, $ref))) {
                        $isVerified = true;
                    }
                }

                if ($isVerified) {
                    $ord['resolved_token'] = $dbTok !== '' ? $dbTok : (string)($sessionTokens[$ref] ?? '');
                    $ordersById[(int)$ord['order_id']] = $ord;
                }
            }
        }

        // Conserver l'affichage des commandes associées au compte admin s'il est connecté
        if (Session::isAdmin()) {
            $adminUserId = (int)(Session::user()['user_id'] ?? 0);
            if ($adminUserId > 0) {
                foreach ($this->orderModel->getByUserId($adminUserId) as $ord) {
                    $oid = (int)$ord['order_id'];
                    if (!isset($ordersById[$oid])) {
                        $ord['resolved_token'] = trim((string)($ord['tracking_token'] ?? ''));
                        $ordersById[$oid] = $ord;
                    }
                }
            }
        }

        $orders = array_values($ordersById);
        usort($orders, static function (array $a, array $b): int {
            $cmp = strcmp((string)($b['date_commande'] ?? ''), (string)($a['date_commande'] ?? ''));
            return $cmp !== 0 ? $cmp : ((int)$b['order_id'] <=> (int)$a['order_id']);
        });

        $lookupOld  = $_SESSION['_order_lookup_old'] ?? [];
        $lookupMode = $_SESSION['_order_lookup_mode'] ?? 'reference';
        unset($_SESSION['_order_lookup_old'], $_SESSION['_order_lookup_mode']);

        $this->render('frontoffice/orders/my_orders', [
            'pageTitle'         => 'Mes Commandes & Suivi | ' . APP_NAME,
            'robotsMeta'        => 'noindex, nofollow',
            'orders'            => $orders,
            'lookupOld'         => $lookupOld,
            'lookupMode'        => $lookupMode,
            'hasTokenMigration' => $hasTokenCol,
        ], 'front');
    }

    /**
     * Recherche sécurisée de commandes précédentes pour les clients sans compte
     * (par Référence + Email/Téléphone, ou par Email + Téléphone pour l'historique complet).
     */
    public function lookup(): void
    {
        $this->validateCsrf();

        $rate = $_SESSION['_order_lookup_rate'] ?? ['window_start' => time(), 'failures' => 0];
        if ((time() - (int)($rate['window_start'] ?? 0)) > self::LOOKUP_WINDOW_SECONDS) {
            $rate = ['window_start' => time(), 'failures' => 0];
        }

        if ((int)($rate['failures'] ?? 0) >= self::LOOKUP_MAX_ATTEMPTS) {
            Session::setFlash('error', 'Trop de tentatives de recherche. Veuillez patienter quelques minutes avant de réessayer.');
            $this->redirect('/orders');
        }

        $lookupType = trim((string)($_POST['lookup_type'] ?? 'reference'));
        if (!in_array($lookupType, ['reference', 'history'], true)) {
            $lookupType = 'reference';
        }

        if ($lookupType === 'history') {
            $email     = trim((string)($_POST['email'] ?? ''));
            $telephone = trim((string)($_POST['telephone'] ?? ''));

            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen(Order::normalizePhone($telephone)) < 6) {
                $_SESSION['_order_lookup_old']  = $_POST;
                $_SESSION['_order_lookup_mode'] = 'history';
                Session::setFlash('error', 'Veuillez saisir une adresse email et un numéro de téléphone valides.');
                $this->redirect('/orders');
            }

            $matchedOrders = $this->orderModel->findAllByEmailAndPhone($email, $telephone);
            if (empty($matchedOrders)) {
                $rate['failures'] = (int)$rate['failures'] + 1;
                $_SESSION['_order_lookup_rate'] = $rate;
                $_SESSION['_order_lookup_old']  = $_POST;
                $_SESSION['_order_lookup_mode'] = 'history';
                Session::setFlash('error', 'Aucune commande associée à cet email et ce numéro de téléphone.');
                $this->redirect('/orders');
            }

            $_SESSION['_order_lookup_rate'] = ['window_start' => time(), 'failures' => 0];

            // Mémoriser de la plus ancienne à la plus récente pour conserver un ordre propre
            foreach (array_reverse($matchedOrders) as $ord) {
                $token = $this->orderModel->ensureTrackingToken((int)$ord['order_id']);
                if ($token === null) {
                    $token = $_SESSION['guest_order_tokens'][$ord['reference']] ?? bin2hex(random_bytes(32));
                }
                $this->rememberGuestOrder((string)$ord['reference'], $token);
            }

            $count = count($matchedOrders);
            Session::setFlash('success', "{$count} commande(s) retrouvée(s) et affichée(s) ci-dessous.");
            $this->redirect('/orders');
        }

        // Recherche par Référence + Email ou Téléphone
        $reference = strtoupper(trim((string)($_POST['reference'] ?? '')));
        $contact   = trim((string)($_POST['contact'] ?? ''));

        if ($reference === '' || $contact === '') {
            $_SESSION['_order_lookup_old']  = $_POST;
            $_SESSION['_order_lookup_mode'] = 'reference';
            Session::setFlash('error', 'Veuillez renseigner la référence de commande ainsi que votre email ou téléphone.');
            $this->redirect('/orders');
        }

        $order = $this->orderModel->findForGuestByReferenceAndContact($reference, $contact);
        if (!$order) {
            $rate['failures'] = (int)$rate['failures'] + 1;
            $_SESSION['_order_lookup_rate'] = $rate;
            $_SESSION['_order_lookup_old']  = $_POST;
            $_SESSION['_order_lookup_mode'] = 'reference';
            Session::setFlash('error', 'Aucune commande trouvée avec cette référence et ce moyen de contact.');
            $this->redirect('/orders');
        }

        $_SESSION['_order_lookup_rate'] = ['window_start' => time(), 'failures' => 0];

        $token = $this->orderModel->ensureTrackingToken((int)$order['order_id']);
        if ($token === null) {
            $token = $_SESSION['guest_order_tokens'][$order['reference']] ?? bin2hex(random_bytes(32));
        }

        $_SESSION['last_order_reference'] = (string)$order['reference'];
        $this->rememberGuestOrder((string)$order['reference'], $token);

        Session::setFlash('success', "Commande #{$order['reference']} retrouvée.");
        $this->redirect('/orders/detail?ref=' . urlencode((string)$order['reference']) . '&token=' . urlencode($token));
    }

    /**
     * Efface la liste des commandes mémorisées sur le navigateur courant
     */
    public function forgetHistory(): void
    {
        $this->validateCsrf();
        $this->forgetRememberedGuestOrders();
        Session::setFlash('info', 'Votre historique local de commandes sur cet appareil a été effacé.');
        $this->redirect('/orders');
    }

    /**
     * Affiche le détail complet d'une commande
     * Protégé contre les attaques IDOR.
     */
    public function detail(): void
    {
        $orderId   = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;
        $reference = trim((string)($_GET['ref'] ?? ''));
        $urlToken  = trim((string)($_GET['token'] ?? ''));

        $order = null;
        if ($orderId && $orderId > 0) {
            $order = $this->orderModel->findWithItemsById((int)$orderId);
        } elseif ($reference !== '') {
            $order = $this->orderModel->findWithItemsByReference($reference);
        } elseif ($urlToken !== '') {
            $order = $this->orderModel->findWithItemsByTrackingToken($urlToken);
        }

        if (!$order) {
            ErrorHandler::renderNotFound('Commande introuvable.');
            return;
        }

        if (!$this->isAuthorizedToViewOrder($order)) {
            ErrorHandler::renderForbidden("Vous n'êtes pas autorisé à consulter cette commande.");
            return;
        }

        $trackingToken = $this->resolveOrderTrackingToken($order);
        if ($urlToken !== '' && !Session::isAdmin()) {
            $this->rememberGuestOrder((string)$order['reference'], $trackingToken);
        }

        $hasPersistentToken = $this->orderModel->hasTrackingTokenColumn() && !empty($order['tracking_token']);
        $trackingUrl        = $this->buildTrackingUrl((string)$order['reference'], $trackingToken);

        $this->render('frontoffice/orders/detail', [
            'pageTitle'          => 'Suivi de commande #' . $order['reference'] . ' | ' . APP_NAME,
            'robotsMeta'         => 'noindex, nofollow',
            'order'              => $order,
            'trackingToken'      => $trackingToken,
            'trackingUrl'        => $trackingUrl,
            'hasPersistentToken' => $hasPersistentToken,
        ], 'front');
    }
}
