<?php
/**
 * ZOUZA SHOP - Modèle Panier d'Achat (Shopping Cart)
 *
 * Gère le panier d'achat stocké en session PHP :
 * - Produits classiques du catalogue (`$_SESSION['cart'][productId] => quantity`)
 * - Coffrets de Zouza personnalisables (`$_SESSION['cart_boxes'][boxKey] => [...]`)
 *
 * Règles métier d'or :
 * - Ne stocke en session que les identifiants, compositions et quantités.
 * - Les prix, noms, images et disponibilités sont SYSTÉMATIQUEMENT rechargés
 *   en temps réel depuis la base de données via Product, Box et Flavor.
 * - Tous les calculs monétaires utilisent Money en millimes entiers (zéro float).
 * - Distingue les compositions différentes et regroupe les compositions identiques.
 */

require_once __DIR__ . '/Product.php';
require_once __DIR__ . '/Box.php';
require_once __DIR__ . '/Flavor.php';
require_once __DIR__ . '/../core/Session.php';
require_once __DIR__ . '/../core/Money.php';

class Cart
{
    private Product $productModel;
    private Box $boxModel;
    private Flavor $flavorModel;

    public const MAX_QUANTITY_PER_ITEM = 99;

    public function __construct()
    {
        Session::start();
        $this->productModel = new Product();
        $this->boxModel     = new Box();
        $this->flavorModel  = new Flavor();

        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        if (!isset($_SESSION['cart_boxes']) || !is_array($_SESSION['cart_boxes'])) {
            $_SESSION['cart_boxes'] = [];
        }
    }

    /**
     * Génère une clé d'identification canonique et stable pour un coffret personnalisé
     * Tri déterministe des saveurs pour garantir que l'ordre de sélection ne modifie pas la clé.
     *
     * @param int $boxId
     * @param array $flavors [flavor_id => quantity]
     * @return string Clé stable (ex: 'box_1_a3f4e2...')
     */
    public static function generateBoxKey(int $boxId, array $flavors): string
    {
        $normalized = [];
        foreach ($flavors as $fId => $qty) {
            $fId = (int)$fId;
            $qty = (int)$qty;
            if ($fId > 0 && $qty > 0) {
                $normalized[$fId] = $qty;
            }
        }
        ksort($normalized, SORT_NUMERIC);

        return 'box_' . $boxId . '_' . md5(json_encode($normalized));
    }

    /**
     * Retourne tous les articles du panier (produits classiques et coffrets personnalisés)
     * enrichis des données réelles de la base de données.
     *
     * @return array
     */
    public function getItems(): array
    {
        $items = [];

        // 1. Traitement des produits classiques du catalogue
        $cartProducts = $_SESSION['cart'] ?? [];
        foreach ($cartProducts as $productId => $quantity) {
            $productId = (int)$productId;
            $quantity  = (int)$quantity;

            if ($productId <= 0 || $quantity <= 0) {
                unset($_SESSION['cart'][$productId]);
                continue;
            }

            // Rechargement en temps réel depuis la base
            $product = $this->productModel->getById($productId);
            if (!$product || (int)$product['disponible'] !== 1) {
                unset($_SESSION['cart'][$productId]);
                continue;
            }

            $unitPriceDecimal  = (string)$product['prix'];
            $unitPriceMillimes = Money::decimalToMillimes($unitPriceDecimal);
            $subtotalMillimes  = $unitPriceMillimes * $quantity;
            $subtotalDecimal   = Money::millimesToDecimal($subtotalMillimes);

            $items[] = [
                'type'             => 'product',
                'item_key'         => (string)$productId,
                'product_id'       => $productId,
                'product'          => $product,
                'quantity'         => $quantity,
                'unit_price'       => $unitPriceDecimal,
                'subtotal'         => (float)$subtotalDecimal, // Compatibilité ascendante
                'subtotal_decimal' => $subtotalDecimal,
                'subtotal_format'  => Money::format($subtotalDecimal),
            ];
        }

        // 2. Traitement des coffrets de Zouza personnalisables
        $cartBoxes = $_SESSION['cart_boxes'] ?? [];
        foreach ($cartBoxes as $boxKey => $boxData) {
            $boxId    = (int)($boxData['box_id'] ?? 0);
            $quantity = (int)($boxData['quantity'] ?? 0);
            $flavors  = $boxData['flavors'] ?? [];

            if ($boxId <= 0 || $quantity <= 0 || empty($flavors) || !is_array($flavors)) {
                unset($_SESSION['cart_boxes'][$boxKey]);
                continue;
            }

            // Vérification de l'existence et du statut actif du coffret en BDD
            $box = $this->boxModel->getById($boxId);
            if (!$box || (int)$box['actif'] !== 1) {
                unset($_SESSION['cart_boxes'][$boxKey]);
                continue;
            }

            $requiredCapacity = (int)$box['capacite'];
            $totalPieces = 0;
            $boxSinglePriceMillimes = 0;
            $detailedFlavors = [];
            $hasUnavailableFlavor = false;

            foreach ($flavors as $fId => $fQty) {
                $fId  = (int)$fId;
                $fQty = (int)$fQty;

                if ($fId <= 0 || $fQty <= 0) {
                    continue;
                }

                $totalPieces += $fQty;

                // Rechargement en temps réel de la saveur depuis la BDD
                $flavor = $this->flavorModel->getById($fId);
                if (!$flavor || (int)$flavor['disponible'] !== 1) {
                    $hasUnavailableFlavor = true;
                    break;
                }

                // Calcul monétaire de haute précision en millimes entiers via Money
                $flavorPriceDecimal  = (string)$flavor['prix_unitaire'];
                $flavorPriceMillimes = Money::decimalToMillimes($flavorPriceDecimal);
                $flavorLineMillimes  = $flavorPriceMillimes * $fQty;
                $boxSinglePriceMillimes += $flavorLineMillimes;

                $detailedFlavors[] = [
                    'flavor_id'     => $fId,
                    'nom'           => $flavor['nom'],
                    'slug'          => $flavor['slug'],
                    'image'         => $flavor['image'],
                    'prix_unitaire' => $flavorPriceDecimal,
                    'quantite'      => $fQty,
                    'sous_total'    => Money::millimesToDecimal($flavorLineMillimes),
                ];
            }

            // Si une saveur est indisponible ou si la capacité ne correspond plus, on retire le coffret
            if ($hasUnavailableFlavor || $totalPieces !== $requiredCapacity) {
                unset($_SESSION['cart_boxes'][$boxKey]);
                continue;
            }

            // Calcul du sous-total du coffret multiplié par le nombre d'exemplaires
            $boxTotalMillimes  = $boxSinglePriceMillimes * $quantity;
            $boxSingleDecimal  = Money::millimesToDecimal($boxSinglePriceMillimes);
            $boxTotalDecimal   = Money::millimesToDecimal($boxTotalMillimes);

            $items[] = [
                'type'             => 'custom_box',
                'item_key'         => $boxKey,
                'box_key'          => $boxKey,
                'box_id'           => $boxId,
                'box'              => $box,
                'box_nom'          => $box['nom'],
                'box_capacite'     => $requiredCapacity,
                'flavors'          => $detailedFlavors,
                'total_pieces'     => $totalPieces,
                'quantity'         => $quantity,
                'unit_price'       => $boxSingleDecimal,
                'subtotal'         => (float)$boxTotalDecimal, // Compatibilité ascendante
                'subtotal_decimal' => $boxTotalDecimal,
                'subtotal_format'  => Money::format($boxTotalDecimal),
            ];
        }

        return $items;
    }

    /**
     * Calcule le montant total du panier en dinars (float pour compatibilité ascendante)
     *
     * @return float
     */
    public function getTotal(): float
    {
        return (float)$this->getTotalDecimal();
    }

    /**
     * Calcule le montant total du panier sous forme de chaîne décimale exacte via Money
     *
     * @return string
     */
    public function getTotalDecimal(): string
    {
        $items = $this->getItems();
        $totalMillimes = 0;

        foreach ($items as $item) {
            $dec = (string)($item['subtotal_decimal'] ?? $item['subtotal']);
            $totalMillimes += Money::decimalToMillimes($dec);
        }

        return Money::millimesToDecimal($totalMillimes);
    }

    /**
     * Retourne le nombre total d'unités d'articles dans le panier
     * (produits classiques + coffrets)
     *
     * @return int
     */
    public function count(): int
    {
        Session::start();
        $total = 0;

        foreach ($_SESSION['cart'] ?? [] as $qty) {
            $total += (int)$qty;
        }

        foreach ($_SESSION['cart_boxes'] ?? [] as $boxData) {
            $total += (int)($boxData['quantity'] ?? 0);
        }

        return $total;
    }

    /**
     * Méthode statique pour la navigation et badges de panier
     *
     * @return int
     */
    public static function countItems(): int
    {
        Session::start();
        $total = 0;

        foreach ($_SESSION['cart'] ?? [] as $qty) {
            $total += (int)$qty;
        }

        foreach ($_SESSION['cart_boxes'] ?? [] as $boxData) {
            $total += (int)($boxData['quantity'] ?? 0);
        }

        return $total;
    }

    /**
     * Ajoute un produit classique au panier ou incrémente sa quantité
     *
     * @param int $productId
     * @param int $quantity
     * @return bool
     */
    public function add(int $productId, int $quantity = 1): bool
    {
        if ($productId <= 0 || $quantity <= 0) {
            return false;
        }

        $product = $this->productModel->getById($productId);
        if (!$product || (int)$product['disponible'] !== 1) {
            return false;
        }

        $currentQty = $_SESSION['cart'][$productId] ?? 0;
        $newQty = min(self::MAX_QUANTITY_PER_ITEM, $currentQty + $quantity);

        $_SESSION['cart'][$productId] = $newQty;
        return true;
    }

    /**
     * Ajoute un coffret personnalisé au panier ou incrémente sa quantité s'il est identique
     *
     * @param int $boxId
     * @param array $flavors [flavor_id => quantity]
     * @param int $quantity
     * @return bool
     */
    public function addBox(int $boxId, array $flavors, int $quantity = 1): bool
    {
        if ($boxId <= 0 || $quantity <= 0 || empty($flavors)) {
            return false;
        }

        // 1. Vérification du coffret en BDD
        $box = $this->boxModel->getById($boxId);
        if (!$box || (int)$box['actif'] !== 1) {
            return false;
        }

        $requiredCapacity = (int)$box['capacite'];
        $cleanFlavors = [];
        $totalPieces = 0;

        // 2. Assainissement et vérification des saveurs
        foreach ($flavors as $fId => $qty) {
            $fId = (int)$fId;
            $qty = (int)$qty;

            if ($fId <= 0 || $qty < 0) {
                return false;
            }

            if ($qty > 0) {
                $flavor = $this->flavorModel->getById($fId);
                if (!$flavor || (int)$flavor['disponible'] !== 1) {
                    return false;
                }

                $cleanFlavors[$fId] = $qty;
                $totalPieces += $qty;
            }
        }

        // 3. Contrôle strict de la capacité
        if ($totalPieces !== $requiredCapacity) {
            return false;
        }

        // 4. Clé stable et gestion des doublons / regroupement
        $boxKey = self::generateBoxKey($boxId, $cleanFlavors);

        if (isset($_SESSION['cart_boxes'][$boxKey])) {
            $currentQty = (int)$_SESSION['cart_boxes'][$boxKey]['quantity'];
            $_SESSION['cart_boxes'][$boxKey]['quantity'] = min(self::MAX_QUANTITY_PER_ITEM, $currentQty + $quantity);
        } else {
            $_SESSION['cart_boxes'][$boxKey] = [
                'box_id'   => $boxId,
                'flavors'  => $cleanFlavors,
                'quantity' => min(self::MAX_QUANTITY_PER_ITEM, $quantity),
            ];
        }

        return true;
    }

    /**
     * Met à jour la quantité d'un produit classique dans le panier
     *
     * @param int $productId
     * @param int $quantity
     * @return bool
     */
    public function update(int $productId, int $quantity): bool
    {
        if ($productId <= 0) {
            return false;
        }

        if ($quantity <= 0) {
            return $this->remove($productId);
        }

        $product = $this->productModel->getById($productId);
        if (!$product || (int)$product['disponible'] !== 1) {
            $this->remove($productId);
            return false;
        }

        $cleanQuantity = min(self::MAX_QUANTITY_PER_ITEM, $quantity);
        $_SESSION['cart'][$productId] = $cleanQuantity;
        return true;
    }

    /**
     * Met à jour la quantité d'un coffret personnalisé dans le panier
     *
     * @param string $boxKey
     * @param int $quantity
     * @return bool
     */
    public function updateBoxQuantity(string $boxKey, int $quantity): bool
    {
        if (empty($boxKey)) {
            return false;
        }

        if ($quantity <= 0) {
            return $this->removeBox($boxKey);
        }

        if (isset($_SESSION['cart_boxes'][$boxKey])) {
            $_SESSION['cart_boxes'][$boxKey]['quantity'] = min(self::MAX_QUANTITY_PER_ITEM, $quantity);
            return true;
        }

        return false;
    }

    /**
     * Retire un produit classique du panier
     *
     * @param int $productId
     * @return bool
     */
    public function remove(int $productId): bool
    {
        if (isset($_SESSION['cart'][$productId])) {
            unset($_SESSION['cart'][$productId]);
            return true;
        }

        return false;
    }

    /**
     * Retire un coffret personnalisé du panier
     *
     * @param string $boxKey
     * @return bool
     */
    public function removeBox(string $boxKey): bool
    {
        if (isset($_SESSION['cart_boxes'][$boxKey])) {
            unset($_SESSION['cart_boxes'][$boxKey]);
            return true;
        }

        return false;
    }

    /**
     * Vide intégralement le panier (produits et coffrets)
     */
    public function clear(): void
    {
        $_SESSION['cart'] = [];
        $_SESSION['cart_boxes'] = [];
    }

    /**
     * Vérifie si le panier est entièrement vide
     *
     * @return bool
     */
    public function isEmpty(): bool
    {
        $hasProducts = !empty($_SESSION['cart']);
        $hasBoxes    = !empty($_SESSION['cart_boxes']);

        return !$hasProducts && !$hasBoxes;
    }
}

