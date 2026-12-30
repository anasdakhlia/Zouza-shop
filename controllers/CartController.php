<?php
/**
 * ZOUZA SHOP - Contrôleur du Panier d'Achat
 *
 * Gère les actions sur le panier : consultation, ajout, modification de quantité,
 * suppression d'un article et vidage complet du panier.
 * Fonctionne en mode invité (session) sans imposer de connexion préalable.
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Cart.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/PredefinedBox.php';

class CartController extends Controller
{
    private Cart $cartModel;
    private Product $productModel;

    public function __construct()
    {
        $this->cartModel    = new Cart();
        $this->productModel = new Product();
    }

    /**
     * Affiche le contenu actuel du panier
     */
    public function index(): void
    {
        $items   = $this->cartModel->getItems();
        $summary = $this->cartModel->getSummary();

        $this->render('frontoffice/cart/index', [
            'pageTitle'   => __('cart.title') . ' | ' . APP_NAME,
            'robotsMeta'  => 'noindex, nofollow',
            'items'       => $items,
            'subtotal'    => $summary['subtotal_decimal'],
            'serviceFee'  => $summary['service_fee_decimal'],
            'deliveryFee' => $summary['delivery_fee_decimal'],
            'total'       => $summary['total_decimal'],
            'summary'     => $summary,
            'itemCount'   => $this->cartModel->count(),
        ], 'front');
    }

    /**
     * Ajoute un produit au panier
     */
    public function add(): void
    {
        $this->validateCsrf();

        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        $quantity  = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT) ?? 1;

        if (!$productId || $productId <= 0) {
            Session::setFlash('error', 'Produit invalide ou inexistant.');
            $this->redirect('/products');
        }

        if (!$quantity || $quantity <= 0) {
            Session::setFlash('error', 'Veuillez indiquer une quantité valide (au moins 1).');
            $this->redirect('/products/detail?id=' . $productId);
        }

        if ($quantity > Cart::MAX_QUANTITY_PER_ITEM) {
            Session::setFlash('error', 'La quantité maximale par article est de ' . Cart::MAX_QUANTITY_PER_ITEM . '.');
            $this->redirect('/products/detail?id=' . $productId);
        }

        // Vérification de la disponibilité du produit en base
        $product = $this->productModel->getById($productId);
        if (!$product || (int)$product['disponible'] !== 1) {
            Session::setFlash('error', 'Ce produit n\'est actuellement plus disponible.');
            $this->redirect('/products');
        }

        // Interdiction d'acheter une pièce individuelle hors d'un coffret
        if ((int)($product['is_piece'] ?? 0) === 1) {
            Session::setFlash('error', 'Une pièce de Zouza ne peut pas être achetée individuellement. Composez votre coffret sur-mesure !');
            $this->redirect('/boxes/configure?preselect_piece=' . (int)$product['product_id']);
        }

        $success = $this->cartModel->add($productId, $quantity);

        if ($success) {
            Session::setFlash('success', "Le délice '{$product['nom']}' a été ajouté à votre panier !");
        } else {
            Session::setFlash('error', 'Impossible d\'ajouter ce produit au panier.');
        }

        $this->redirect('/cart');
    }

    /**
     * Ajoute un coffret personnalisé au panier (depuis le configurateur ou la session)
     */
    public function addBox(): void
    {
        $this->validateCsrf();

        $boxId      = filter_input(INPUT_POST, 'box_id', FILTER_VALIDATE_INT);
        $rawFlavors = $_POST['pieces'] ?? ($_POST['flavors'] ?? []);
        $quantity   = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT) ?? 1;

        // Si non transmis directement en POST, on tente de récupérer la composition en session (Étape 4)
        if (!$boxId || empty($rawFlavors)) {
            $pending = Session::get('pending_custom_box');
            if ($pending && !empty($pending['box_id']) && !empty($pending['flavors'])) {
                $boxId = (int)$pending['box_id'];
                $rawFlavors = [];
                foreach ($pending['flavors'] as $f) {
                    $pieceId = (int)($f['product_id'] ?? ($f['flavor_id'] ?? 0));
                    if ($pieceId > 0) {
                        $rawFlavors[$pieceId] = (int)$f['quantite'];
                    }
                }
            }
        }

        if (!$boxId || $boxId <= 0 || empty($rawFlavors) || !is_array($rawFlavors)) {
            Session::setFlash('error', 'Aucune composition de coffret valide à ajouter au panier.');
            $this->redirect('/boxes');
        }

        $hasExplicitQty = isset($_POST['quantity']) && trim((string)$_POST['quantity']) !== '';
        $cleanQuantity  = max(1, min(Cart::MAX_QUANTITY_PER_ITEM, (int)$quantity));

        // Gestion du mode modification : préserve le coffret existant tant que la nouvelle composition n'est pas validée
        $editBoxKey = trim($_POST['edit_box_key'] ?? '');
        $cartBoxes  = Session::get('cart_boxes') ?? [];
        $isEditing  = ($editBoxKey !== '' && isset($cartBoxes[$editBoxKey]));
        if ($isEditing) {
            $existingQty = (int)($cartBoxes[$editBoxKey]['quantity'] ?? 1);
            if (!$hasExplicitQty && $existingQty > 1) {
                $cleanQuantity = $existingQty;
            }
            $success = $this->cartModel->replaceBox($editBoxKey, $boxId, $rawFlavors, $cleanQuantity);
        } else {
            // Validation en base de données et ajout au panier (recalcul 100% serveur)
            $success = $this->cartModel->addBox($boxId, $rawFlavors, $cleanQuantity);
        }

        if ($success) {
            Session::remove('pending_custom_box');
            $msg = $isEditing
                ? 'Votre coffret personnalisé a été mis à jour avec succès dans votre panier !'
                : 'Votre coffret personnalisé a été ajouté avec succès à votre panier !';
            Session::setFlash('success', $msg);
            $this->redirect('/cart');
        } else {
            Session::setFlash('error', 'Impossible d\'ajouter ce coffret au panier : veuillez vérifier sa capacité et la disponibilité des saveurs.');
            $redirectUrl = '/boxes/configure?id=' . $boxId . ($isEditing ? '&edit=' . urlencode($editBoxKey) : '');
            $this->redirect($redirectUrl);
        }
    }

    /**
     * Ajoute un coffret prédéfini au panier
     */
    public function addPredefinedBox(): void
    {
        $this->validateCsrf();

        $predefinedBoxId = filter_input(INPUT_POST, 'predefined_box_id', FILTER_VALIDATE_INT);
        $quantity        = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT) ?? 1;

        if (!$predefinedBoxId || $predefinedBoxId <= 0) {
            Session::setFlash('error', 'Coffret prédéfini invalide ou inexistant.');
            $this->redirect('/boxes');
        }

        if (!$quantity || $quantity <= 0) {
            Session::setFlash('error', 'Veuillez indiquer une quantité valide (au moins 1).');
            $this->redirect('/boxes');
        }

        if ($quantity > Cart::MAX_QUANTITY_PER_ITEM) {
            Session::setFlash('error', 'La quantité maximale par article est de ' . Cart::MAX_QUANTITY_PER_ITEM . '.');
            $this->redirect('/boxes');
        }

        $predefinedBoxModel = new PredefinedBox();
        $box = $predefinedBoxModel->getById($predefinedBoxId);
        if (!$box || (int)$box['actif'] !== 1) {
            Session::setFlash('error', 'Ce coffret prédéfini n\'est actuellement plus disponible.');
            $this->redirect('/boxes');
        }

        if ((int)$box['box_actif'] !== 1) {
            Session::setFlash('error', 'Le format de ce coffret n\'est actuellement plus disponible.');
            $this->redirect('/boxes');
        }

        if (empty($box['is_available'])) {
            Session::setFlash('error', 'Certaines douceurs de ce coffret sont temporairement indisponibles.');
            $this->redirect('/boxes');
        }

        $success = $this->cartModel->addPredefinedBox($predefinedBoxId, $quantity);

        if ($success) {
            Session::setFlash('success', "Le coffret '{$box['nom']}' a été ajouté à votre panier !");
        } else {
            Session::setFlash('error', 'Impossible d\'ajouter ce coffret au panier : vérifiez sa disponibilité.');
        }

        $this->redirect('/cart');
    }

    /**
     * Met à jour la quantité d'un article dans le panier (produit classique ou coffret)
     */
    public function update(): void
    {
        $this->validateCsrf();

        $boxKey = trim($_POST['box_key'] ?? ($_POST['item_key'] ?? ''));
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

        if ($quantity === null || $quantity === false || $quantity < 0) {
            Session::setFlash('error', 'La quantité doit être un nombre entier positif ou nul.');
            $this->redirect('/cart');
        }

        if ($quantity > Cart::MAX_QUANTITY_PER_ITEM) {
            Session::setFlash('error', 'La quantité ne peut pas dépasser ' . Cart::MAX_QUANTITY_PER_ITEM . ' unités.');
            $this->redirect('/cart');
        }

        // Cas 1 : Mise à jour d'un coffret prédéfini
        if (!empty($boxKey) && (str_starts_with($boxKey, 'predefined_') || isset($_SESSION['cart_predefined_boxes'][$boxKey]))) {
            if ($quantity === 0) {
                $this->cartModel->removePredefinedBox($boxKey);
                Session::setFlash('info', 'Le coffret prédéfini a été retiré de votre panier.');
            } else {
                $updated = $this->cartModel->updatePredefinedBoxQuantity($boxKey, $quantity);
                if ($updated) {
                    Session::setFlash('success', 'La quantité du coffret prédéfini a été mise à jour.');
                } else {
                    Session::setFlash('error', 'Impossible de mettre à jour ce coffret (certaines pièces ne sont plus disponibles).');
                }
            }
            $this->redirect('/cart');
        }

        // Cas 2 : Mise à jour d'un coffret personnalisé
        if (!empty($boxKey)) {
            if ($quantity === 0) {
                $this->cartModel->removeBox($boxKey);
                Session::setFlash('info', 'Le coffret a été retiré de votre panier.');
            } else {
                $updated = $this->cartModel->updateBoxQuantity($boxKey, $quantity);
                if ($updated) {
                    Session::setFlash('success', 'La quantité du coffret a été mise à jour.');
                } else {
                    Session::setFlash('error', 'Impossible de mettre à jour ce coffret (format ou saveurs indisponibles).');
                }
            }
            $this->redirect('/cart');
        }

        // Cas 3 : Mise à jour d'un produit classique
        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        if (!$productId || $productId <= 0) {
            Session::setFlash('error', 'Identifiant de produit invalide.');
            $this->redirect('/cart');
        }

        if ($quantity === 0) {
            $this->cartModel->remove($productId);
            Session::setFlash('info', 'L\'article a été retiré de votre panier.');
            $this->redirect('/cart');
        }

        $updated = $this->cartModel->update($productId, $quantity);
        if ($updated) {
            Session::setFlash('success', 'La quantité a été mise à jour.');
        } else {
            Session::setFlash('error', 'Impossible de mettre à jour cet article (produit indisponible ou introuvable).');
        }
        $this->redirect('/cart');
    }

    /**
     * Supprime un article du panier (produit classique ou coffret)
     */
    public function remove(): void
    {
        $this->validateCsrf();

        $boxKey = trim($_POST['box_key'] ?? ($_POST['item_key'] ?? ''));
        if (!empty($boxKey)) {
            if (str_starts_with($boxKey, 'predefined_') || isset($_SESSION['cart_predefined_boxes'][$boxKey])) {
                $this->cartModel->removePredefinedBox($boxKey);
                Session::setFlash('info', 'Le coffret prédéfini a été retiré de votre panier.');
                $this->redirect('/cart');
            }

            $this->cartModel->removeBox($boxKey);
            Session::setFlash('info', 'Le coffret personnalisé a été retiré de votre panier.');
            $this->redirect('/cart');
        }

        $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
        if (!$productId || $productId <= 0) {
            Session::setFlash('error', 'Article introuvable.');
            $this->redirect('/cart');
        }

        $this->cartModel->remove($productId);
        Session::setFlash('info', 'L\'article a été retiré de votre panier.');
        $this->redirect('/cart');
    }

    /**
     * Vide intégralement le panier
     */
    public function clear(): void
    {
        $this->validateCsrf();

        $this->cartModel->clear();
        Session::setFlash('info', 'Votre panier a été entièrement vidé.');
        $this->redirect('/cart');
    }
}
