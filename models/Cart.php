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
require_once __DIR__ . '/PredefinedBox.php';
require_once __DIR__ . '/../core/Session.php';
require_once __DIR__ . '/../core/Money.php';

class Cart
{
    private Product $productModel;
    private Box $boxModel;
    private Flavor $flavorModel;
    private PredefinedBox $predefinedBoxModel;

    public const MAX_QUANTITY_PER_ITEM = 99;

    /**
     * Frais fixes par commande en millimes entiers (1 DT = 1000 millimes)
     * - Frais d'utilisation du site : 100 millimes (0.100 DT)
     * - Frais de livraison : 7000 millimes (7.000 DT)
     */
    public const SERVICE_FEE_MILLIMES  = 100;
    public const DELIVERY_FEE_MILLIMES = 7000;
    public const SERVICE_FEE_DECIMAL   = '0.100';
    public const DELIVERY_FEE_DECIMAL  = '7.000';

    public function __construct()
    {
        Session::start();
        $this->productModel       = new Product();
        $this->boxModel           = new Box();
        $this->flavorModel        = new Flavor();
        $this->predefinedBoxModel = new PredefinedBox();

        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        if (!isset($_SESSION['cart_boxes']) || !is_array($_SESSION['cart_boxes'])) {
            $_SESSION['cart_boxes'] = [];
        }

        if (!isset($_SESSION['cart_predefined_boxes']) || !is_array($_SESSION['cart_predefined_boxes'])) {
            $_SESSION['cart_predefined_boxes'] = [];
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
     * Génère une clé d'identification canonique et stable pour un coffret prédéfini
     * Tri déterministe des produits pour garantir que l'ordre n'affecte pas la clé.
     *
     * @param int $predefinedBoxId
     * @param array $items Composition du coffret
     * @return string Clé stable (ex: 'predefined_1_a3f4e2...')
     */
    public static function generatePredefinedBoxKey(int $predefinedBoxId, array $items = []): string
    {
        $normalized = [];
        foreach ($items as $item) {
            $pId = (int)($item['product_id'] ?? 0);
            $qty = (int)($item['quantite'] ?? 0);
            if ($pId > 0 && $qty > 0) {
                $normalized[$pId] = $qty;
            }
        }
        ksort($normalized, SORT_NUMERIC);

        return 'predefined_' . $predefinedBoxId . '_' . md5(json_encode($normalized));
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

            // Rechargement en temps réel depuis la base (exclut les pièces individuelles qui ne peuvent être achetées isolément)
            $product = $this->productModel->getById($productId);
            if (!$product || (int)$product['disponible'] !== 1 || (int)($product['is_piece'] ?? 0) === 1) {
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

        // 2. Traitement des coffrets de Zouza personnalisables (composés de pièces individuelles)
        $cartBoxes = $_SESSION['cart_boxes'] ?? [];
        foreach ($cartBoxes as $boxKey => $boxData) {
            $boxId    = (int)($boxData['box_id'] ?? 0);
            $quantity = (int)($boxData['quantity'] ?? 0);
            $flavors  = $boxData['pieces'] ?? ($boxData['flavors'] ?? []);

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

                // Rechargement en temps réel de la pièce individuelle depuis la BDD
                $piece = $this->productModel->getById($fId);
                if (!$piece || (int)$piece['disponible'] !== 1 || (int)($piece['is_piece'] ?? 0) !== 1) {
                    $hasUnavailableFlavor = true;
                    break;
                }

                // Calcul monétaire de haute précision en millimes entiers via Money
                $piecePriceDecimal  = (string)$piece['prix'];
                $piecePriceMillimes = Money::decimalToMillimes($piecePriceDecimal);
                $pieceLineMillimes  = $piecePriceMillimes * $fQty;
                $boxSinglePriceMillimes += $pieceLineMillimes;

                $detailedFlavors[] = [
                    'product_id'    => $fId,
                    'flavor_id'     => null,
                    'nom'           => $piece['nom'],
                    'slug'          => $piece['slug'],
                    'image'         => !empty($piece['image']) ? $piece['image'] : ($piece['image_2'] ?? null),
                    'category_name' => $piece['category_name'] ?? '',
                    'prix_unitaire' => $piecePriceDecimal,
                    'quantite'      => $fQty,
                    'sous_total'    => Money::millimesToDecimal($pieceLineMillimes),
                ];
            }

            // Si une pièce est indisponible ou si la capacité ne correspond plus, on retire le coffret
            if ($hasUnavailableFlavor || $totalPieces !== $requiredCapacity) {
                unset($_SESSION['cart_boxes'][$boxKey]);
                continue;
            }

            // Prix du format de coffret (boîte) rechargé depuis la BDD
            $boxPriceDecimal  = Money::millimesToDecimal(max(0, Money::decimalToMillimes((string)($box['prix'] ?? '0.000'))));
            $boxPriceMillimes = Money::decimalToMillimes($boxPriceDecimal);
            $piecesTotalMillimes = $boxSinglePriceMillimes;
            $boxSinglePriceMillimes += $boxPriceMillimes;

            // Calcul du sous-total du coffret multiplié par le nombre d'exemplaires
            $boxTotalMillimes  = $boxSinglePriceMillimes * $quantity;
            $boxSingleDecimal  = Money::millimesToDecimal($boxSinglePriceMillimes);
            $boxTotalDecimal   = Money::millimesToDecimal($boxTotalMillimes);

            $items[] = [
                'type'                 => 'custom_box',
                'item_key'             => $boxKey,
                'box_key'              => $boxKey,
                'box_id'               => $boxId,
                'box'                  => $box,
                'box_nom'              => $box['nom'],
                'box_capacite'         => $requiredCapacity,
                'box_prix'             => $boxPriceDecimal,
                'box_prix_millimes'    => $boxPriceMillimes,
                'pieces_total_decimal' => Money::millimesToDecimal($piecesTotalMillimes),
                'pieces'               => $detailedFlavors,
                'flavors'              => $detailedFlavors,
                'total_pieces'         => $totalPieces,
                'quantity'             => $quantity,
                'unit_price'           => $boxSingleDecimal,
                'unit_price_millimes'  => $boxSinglePriceMillimes,
                'subtotal'             => (float)$boxTotalDecimal, // Compatibilité ascendante
                'subtotal_decimal'     => $boxTotalDecimal,
                'subtotal_millimes'    => $boxTotalMillimes,
                'subtotal_format'      => Money::format($boxTotalDecimal),
            ];
        }

        // 3. Traitement des coffrets de Zouza prédéfinis
        $cartPredefined = $_SESSION['cart_predefined_boxes'] ?? [];
        foreach ($cartPredefined as $boxKey => $boxData) {
            $predefinedBoxId = (int)($boxData['predefined_box_id'] ?? 0);
            $quantity        = (int)($boxData['quantity'] ?? 0);

            if ($predefinedBoxId <= 0 || $quantity <= 0) {
                unset($_SESSION['cart_predefined_boxes'][$boxKey]);
                continue;
            }

            // Rechargement en temps réel depuis la base de données
            $box = $this->predefinedBoxModel->getById($predefinedBoxId);
            if (!$box || (int)$box['actif'] !== 1) {
                unset($_SESSION['cart_predefined_boxes'][$boxKey]);
                continue;
            }

            if ((int)$box['box_actif'] !== 1) {
                unset($_SESSION['cart_predefined_boxes'][$boxKey]);
                continue;
            }

            $requiredCapacity = (int)$box['box_capacite'];
            $itemsComposition = $box['items'] ?? [];
            if (empty($itemsComposition)) {
                unset($_SESSION['cart_predefined_boxes'][$boxKey]);
                continue;
            }

            $totalPieces = 0;
            $boxSinglePriceMillimes = 0;
            $detailedItems = [];
            $hasUnavailablePiece = false;

            foreach ($itemsComposition as $it) {
                $pId    = (int)($it['product_id'] ?? 0);
                $pQty   = (int)($it['quantite'] ?? 0);
                $pDispo = (int)($it['product_disponible'] ?? 0);

                if ($pId <= 0 || $pQty <= 0) {
                    continue;
                }

                if ($pDispo !== 1) {
                    $hasUnavailablePiece = true;
                    break;
                }

                $totalPieces += $pQty;

                // Calcul monétaire de haute précision en millimes entiers via Money
                $piecePriceDecimal  = (string)$it['product_prix'];
                $piecePriceMillimes = Money::decimalToMillimes($piecePriceDecimal);
                $pieceLineMillimes  = $piecePriceMillimes * $pQty;
                $boxSinglePriceMillimes += $pieceLineMillimes;

                $detailedItems[] = [
                    'product_id'     => $pId,
                    'nom'            => $it['product_nom'],
                    'slug'           => $it['product_slug'] ?? '',
                    'image'          => $it['product_image'] ?? null,
                    'prix_unitaire'  => $piecePriceDecimal,
                    'quantite'       => $pQty,
                    'sous_total'     => Money::millimesToDecimal($pieceLineMillimes),
                ];
            }

            // Si une pièce est indisponible ou si la somme des pièces ne correspond plus à la capacité
            if ($hasUnavailablePiece || $totalPieces !== $requiredCapacity) {
                unset($_SESSION['cart_predefined_boxes'][$boxKey]);
                continue;
            }

            // Prix du format de coffret (boîte) rechargé depuis la BDD
            $boxPriceDecimal  = Money::millimesToDecimal(max(0, Money::decimalToMillimes((string)($box['box_prix'] ?? '0.000'))));
            $boxPriceMillimes = Money::decimalToMillimes($boxPriceDecimal);
            $piecesTotalMillimes = $boxSinglePriceMillimes;
            $boxSinglePriceMillimes += $boxPriceMillimes;

            $boxTotalMillimes = $boxSinglePriceMillimes * $quantity;
            $boxSingleDecimal = Money::millimesToDecimal($boxSinglePriceMillimes);
            $boxTotalDecimal  = Money::millimesToDecimal($boxTotalMillimes);

            $items[] = [
                'type'                 => 'predefined_box',
                'item_key'             => $boxKey,
                'box_key'              => $boxKey,
                'predefined_box_id'    => $predefinedBoxId,
                'predefined_box'       => $box,
                'nom'                  => $box['nom'],
                'image'                => !empty($box['all_images'][0]) ? $box['all_images'][0] : (!empty($box['image']) ? $box['image'] : ($box['box_image'] ?? null)),
                'box_id'               => (int)$box['box_id'],
                'box_nom'              => $box['box_nom'],
                'box_capacite'         => $requiredCapacity,
                'box_prix'             => $boxPriceDecimal,
                'box_prix_millimes'    => $boxPriceMillimes,
                'pieces_total_decimal' => Money::millimesToDecimal($piecesTotalMillimes),
                'items'                => $detailedItems,
                'composition'          => $detailedItems,
                'total_pieces'         => $totalPieces,
                'quantity'             => $quantity,
                'unit_price'           => $boxSingleDecimal,
                'unit_price_millimes'  => $boxSinglePriceMillimes,
                'subtotal'             => (float)$boxTotalDecimal, // Compatibilité ascendante
                'subtotal_decimal'     => $boxTotalDecimal,
                'subtotal_millimes'    => $boxTotalMillimes,
                'subtotal_format'      => Money::format($boxTotalDecimal),
            ];
        }

        return $items;
    }

    /**
     * Calcule le sous-total des articles (hors frais) en millimes entiers
     *
     * @return int
     */
    public function getSubtotalMillimes(): int
    {
        $items = $this->getItems();
        $subtotalMillimes = 0;

        foreach ($items as $item) {
            $dec = (string)($item['subtotal_decimal'] ?? $item['subtotal']);
            $subtotalMillimes += Money::decimalToMillimes($dec);
        }

        return $subtotalMillimes;
    }

    /**
     * Calcule le sous-total des articles (hors frais) sous forme de chaîne décimale exacte via Money
     *
     * @return string
     */
    public function getSubtotalDecimal(): string
    {
        return Money::millimesToDecimal($this->getSubtotalMillimes());
    }

    /**
     * Calcule le sous-total des articles (float pour compatibilité ascendante)
     *
     * @return float
     */
    public function getSubtotal(): float
    {
        return (float)$this->getSubtotalDecimal();
    }

    /**
     * Retourne les frais fixes d'utilisation du site en millimes (100 millimes si panier non vide, 0 sinon)
     *
     * @return int
     */
    public function getServiceFeeMillimes(): int
    {
        return $this->getSubtotalMillimes() > 0 ? self::SERVICE_FEE_MILLIMES : 0;
    }

    /**
     * Retourne les frais fixes d'utilisation du site sous forme décimale ('0.100' si panier non vide, '0.000' sinon)
     *
     * @return string
     */
    public function getServiceFeeDecimal(): string
    {
        return Money::millimesToDecimal($this->getServiceFeeMillimes());
    }

    /**
     * Retourne les frais fixes de livraison en millimes (7000 en livraison à domicile si panier non vide, 0 en retrait atelier ou panier vide)
     *
     * @param string $deliveryType 'livraison' ou 'a_emporter'
     * @return int
     */
    public function getDeliveryFeeMillimes(string $deliveryType = 'livraison'): int
    {
        if ($deliveryType === 'a_emporter') {
            return 0;
        }
        return $this->getSubtotalMillimes() > 0 ? self::DELIVERY_FEE_MILLIMES : 0;
    }

    /**
     * Retourne les frais fixes de livraison sous forme décimale ('7.000' en livraison à domicile, '0.000' en retrait atelier ou panier vide)
     *
     * @param string $deliveryType 'livraison' ou 'a_emporter'
     * @return string
     */
    public function getDeliveryFeeDecimal(string $deliveryType = 'livraison'): string
    {
        return Money::millimesToDecimal($this->getDeliveryFeeMillimes($deliveryType));
    }

    /**
     * Calcule la ventilation complète (sous-total, frais d'utilisation, frais de livraison, total à payer)
     * à partir d'un sous-total d'articles et du mode de réception, exclusivement via Money et millimes entiers.
     *
     * @param string|int $subtotalDecimal Sous-total des articles (ex: '288.000')
     * @param string $deliveryType Mode de réception ('livraison' ou 'a_emporter')
     * @return array
     */
    public static function calculateOrderTotals(string|int $subtotalDecimal, string $deliveryType = 'livraison'): array
    {
        $normalizedDeliveryType = ($deliveryType === 'a_emporter') ? 'a_emporter' : 'livraison';
        $subtotalMillimes = Money::decimalToMillimes($subtotalDecimal);

        if ($subtotalMillimes <= 0) {
            return [
                'delivery_type'         => $normalizedDeliveryType,
                'is_pickup'             => ($normalizedDeliveryType === 'a_emporter'),
                'subtotal_millimes'     => 0,
                'subtotal_decimal'      => '0.000',
                'subtotal_format'       => Money::format('0.000'),
                'service_fee_millimes'  => 0,
                'service_fee_decimal'   => '0.000',
                'service_fee_format'    => Money::format('0.000'),
                'delivery_fee_millimes' => 0,
                'delivery_fee_decimal'  => '0.000',
                'delivery_fee_format'   => Money::format('0.000'),
                'total_millimes'        => 0,
                'total_decimal'         => '0.000',
                'total_format'          => Money::format('0.000'),
            ];
        }

        $serviceFeeMillimes  = self::SERVICE_FEE_MILLIMES;
        $deliveryFeeMillimes = ($normalizedDeliveryType === 'a_emporter') ? 0 : self::DELIVERY_FEE_MILLIMES;
        $totalMillimes       = $subtotalMillimes + $serviceFeeMillimes + $deliveryFeeMillimes;

        $subDec  = Money::millimesToDecimal($subtotalMillimes);
        $srvDec  = Money::millimesToDecimal($serviceFeeMillimes);
        $dlvDec  = Money::millimesToDecimal($deliveryFeeMillimes);
        $totDec  = Money::millimesToDecimal($totalMillimes);

        return [
            'delivery_type'         => $normalizedDeliveryType,
            'is_pickup'             => ($normalizedDeliveryType === 'a_emporter'),
            'subtotal_millimes'     => $subtotalMillimes,
            'subtotal_decimal'      => $subDec,
            'subtotal_format'       => Money::format($subDec),
            'service_fee_millimes'  => $serviceFeeMillimes,
            'service_fee_decimal'   => $srvDec,
            'service_fee_format'    => Money::format($srvDec),
            'delivery_fee_millimes' => $deliveryFeeMillimes,
            'delivery_fee_decimal'  => $dlvDec,
            'delivery_fee_format'   => Money::format($dlvDec),
            'total_millimes'        => $totalMillimes,
            'total_decimal'         => $totDec,
            'total_format'          => Money::format($totDec),
        ];
    }

    /**
     * Retourne le récapitulatif financier complet du panier actuel (en millimes et décimales via Money)
     *
     * @param string $deliveryType Mode de réception ('livraison' ou 'a_emporter')
     * @return array
     */
    public function getSummary(string $deliveryType = 'livraison'): array
    {
        return self::calculateOrderTotals($this->getSubtotalDecimal(), $deliveryType);
    }

    /**
     * Calcule le montant total à payer (sous-total + frais d'utilisation + frais de livraison) en millimes entiers
     *
     * @param string $deliveryType Mode de réception ('livraison' ou 'a_emporter')
     * @return int
     */
    public function getTotalMillimes(string $deliveryType = 'livraison'): int
    {
        $summary = $this->getSummary($deliveryType);
        return (int)$summary['total_millimes'];
    }

    /**
     * Calcule le montant total à payer (sous-total + frais) sous forme de chaîne décimale exacte via Money
     *
     * @param string $deliveryType Mode de réception ('livraison' ou 'a_emporter')
     * @return string
     */
    public function getTotalWithFeesDecimal(string $deliveryType = 'livraison'): string
    {
        $summary = $this->getSummary($deliveryType);
        return (string)$summary['total_decimal'];
    }

    /**
     * Calcule le montant total à payer du panier sous forme de chaîne décimale exacte via Money
     *
     * @param string $deliveryType Mode de réception ('livraison' ou 'a_emporter')
     * @return string
     */
    public function getTotalDecimal(string $deliveryType = 'livraison'): string
    {
        return $this->getTotalWithFeesDecimal($deliveryType);
    }

    /**
     * Calcule le montant total à payer du panier en dinars (float pour compatibilité ascendante)
     *
     * @param string $deliveryType Mode de réception ('livraison' ou 'a_emporter')
     * @return float
     */
    public function getTotal(string $deliveryType = 'livraison'): float
    {
        return (float)$this->getTotalDecimal($deliveryType);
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

        foreach ($_SESSION['cart_predefined_boxes'] ?? [] as $boxData) {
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

        foreach ($_SESSION['cart_predefined_boxes'] ?? [] as $boxData) {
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
        // Une pièce individuelle (is_piece = 1) ne peut jamais être achetée isolément hors d'un coffret
        if (!$product || (int)$product['disponible'] !== 1 || (int)($product['is_piece'] ?? 0) === 1) {
            return false;
        }

        $currentQty = $_SESSION['cart'][$productId] ?? 0;
        $newQty = min(self::MAX_QUANTITY_PER_ITEM, $currentQty + $quantity);

        $_SESSION['cart'][$productId] = $newQty;
        return true;
    }

    /**
     * Valide et assainit la composition d'un coffret personnalisé contre la base de données
     * sans modifier la session (utilisé pour l'ajout, le remplacement et la mise à jour).
     *
     * @param int $boxId
     * @param array $flavors [product_id => quantity]
     * @return array{box_id: int, pieces: array<int, int>, box_key: string}|null
     */
    private function validateCustomBoxComposition(int $boxId, array $flavors): ?array
    {
        if ($boxId <= 0 || empty($flavors) || !is_array($flavors)) {
            return null;
        }

        // 1. Vérification du coffret en BDD
        $box = $this->boxModel->getById($boxId);
        if (!$box || (int)$box['actif'] !== 1) {
            return null;
        }

        $requiredCapacity = (int)$box['capacite'];
        $cleanFlavors = [];
        $totalPieces = 0;

        // 2. Assainissement et vérification stricte des pièces individuelles
        foreach ($flavors as $fId => $qty) {
            $fId = (int)$fId;

            if (!is_int($qty) && !(is_string($qty) && preg_match('/^\d+$/', trim($qty)))) {
                return null;
            }
            $qty = (int)$qty;

            if ($fId <= 0 || $qty < 0) {
                return null;
            }

            if ($qty > 0) {
                $piece = $this->productModel->getById($fId);
                if (!$piece || (int)$piece['disponible'] !== 1 || (int)($piece['is_piece'] ?? 0) !== 1) {
                    return null;
                }

                $cleanFlavors[$fId] = $qty;
                $totalPieces += $qty;
            }
        }

        // 3. Contrôle strict de la capacité
        if ($totalPieces !== $requiredCapacity) {
            return null;
        }

        return [
            'box_id'  => $boxId,
            'pieces'  => $cleanFlavors,
            'box_key' => self::generateBoxKey($boxId, $cleanFlavors),
        ];
    }

    /**
     * Ajoute un coffret personnalisé au panier ou incrémente sa quantité s'il est identique
     *
     * @param int $boxId
     * @param array $flavors [product_id => quantity] (pièces individuelles sélectionnées)
     * @param int $quantity
     * @return bool
     */
    public function addBox(int $boxId, array $flavors, int $quantity = 1): bool
    {
        if ($quantity <= 0) {
            return false;
        }

        $validated = $this->validateCustomBoxComposition($boxId, $flavors);
        if ($validated === null) {
            return false;
        }

        $boxKey       = $validated['box_key'];
        $cleanFlavors = $validated['pieces'];

        if (isset($_SESSION['cart_boxes'][$boxKey])) {
            $currentQty = (int)$_SESSION['cart_boxes'][$boxKey]['quantity'];
            $_SESSION['cart_boxes'][$boxKey]['quantity'] = min(self::MAX_QUANTITY_PER_ITEM, $currentQty + $quantity);
        } else {
            $_SESSION['cart_boxes'][$boxKey] = [
                'box_id'   => $boxId,
                'pieces'   => $cleanFlavors,
                'flavors'  => $cleanFlavors,
                'quantity' => min(self::MAX_QUANTITY_PER_ITEM, $quantity),
            ];
        }

        return true;
    }

    /**
     * Remplace un coffret personnalisé existant par une nouvelle composition uniquement si celle-ci est valide.
     * Préserve intégralement le coffret d'origine en cas d'erreur de validation.
     *
     * @param string $oldBoxKey
     * @param int $boxId
     * @param array $flavors [product_id => quantity]
     * @param int $quantity
     * @return bool
     */
    public function replaceBox(string $oldBoxKey, int $boxId, array $flavors, int $quantity = 1): bool
    {
        if ($oldBoxKey === '' || $quantity <= 0 || !isset($_SESSION['cart_boxes'][$oldBoxKey])) {
            return false;
        }

        $validated = $this->validateCustomBoxComposition($boxId, $flavors);
        if ($validated === null) {
            return false;
        }

        $newBoxKey    = $validated['box_key'];
        $cleanFlavors = $validated['pieces'];
        $cleanQty     = min(self::MAX_QUANTITY_PER_ITEM, $quantity);

        if ($newBoxKey === $oldBoxKey) {
            $_SESSION['cart_boxes'][$oldBoxKey] = [
                'box_id'   => $boxId,
                'pieces'   => $cleanFlavors,
                'flavors'  => $cleanFlavors,
                'quantity' => $cleanQty,
            ];
            return true;
        }

        unset($_SESSION['cart_boxes'][$oldBoxKey]);
        $existingTargetQty = (int)($_SESSION['cart_boxes'][$newBoxKey]['quantity'] ?? 0);
        $_SESSION['cart_boxes'][$newBoxKey] = [
            'box_id'   => $boxId,
            'pieces'   => $cleanFlavors,
            'flavors'  => $cleanFlavors,
            'quantity' => min(self::MAX_QUANTITY_PER_ITEM, $existingTargetQty + $cleanQty),
        ];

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
        if (!$product || (int)$product['disponible'] !== 1 || (int)($product['is_piece'] ?? 0) === 1) {
            $this->remove($productId);
            return false;
        }

        $cleanQuantity = min(self::MAX_QUANTITY_PER_ITEM, $quantity);
        $_SESSION['cart'][$productId] = $cleanQuantity;
        return true;
    }

    /**
     * Met à jour la quantité d'un coffret personnalisé dans le panier après re-vérification BDD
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
            $boxData = $_SESSION['cart_boxes'][$boxKey];
            $boxId   = (int)($boxData['box_id'] ?? 0);
            $pieces  = $boxData['pieces'] ?? ($boxData['flavors'] ?? []);

            if ($this->validateCustomBoxComposition($boxId, is_array($pieces) ? $pieces : []) === null) {
                $this->removeBox($boxKey);
                return false;
            }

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
     * Ajoute un coffret prédéfini au panier ou incrémente sa quantité s'il est déjà présent
     *
     * @param int $predefinedBoxId
     * @param int $quantity
     * @return bool
     */
    public function addPredefinedBox(int $predefinedBoxId, int $quantity = 1): bool
    {
        if ($predefinedBoxId <= 0 || $quantity <= 0) {
            return false;
        }

        // 1. Vérification du coffret prédéfini en BDD
        $box = $this->predefinedBoxModel->getById($predefinedBoxId);
        if (!$box || (int)$box['actif'] !== 1) {
            return false;
        }

        // 2. Vérification que le format associé est actif
        if ((int)$box['box_actif'] !== 1) {
            return false;
        }

        // 3. Vérification de la composition et de la disponibilité des pièces
        $items = $box['items'] ?? [];
        if (empty($items)) {
            return false;
        }

        $requiredCapacity = (int)$box['box_capacite'];
        $totalPieces = 0;
        $compositionSnapshot = [];

        foreach ($items as $it) {
            $pId    = (int)($it['product_id'] ?? 0);
            $pQty   = (int)($it['quantite'] ?? 0);
            $pDispo = (int)($it['product_disponible'] ?? 0);

            if ($pId <= 0 || $pQty <= 0 || $pDispo !== 1) {
                return false;
            }

            $totalPieces += $pQty;
            $compositionSnapshot[] = [
                'product_id'    => $pId,
                'nom'           => $it['product_nom'],
                'prix_unitaire' => (string)$it['product_prix'],
                'quantite'      => $pQty,
            ];
        }

        // 4. Contrôle strict de la capacité du format
        if ($totalPieces !== $requiredCapacity) {
            return false;
        }

        // 5. Clé stable et gestion des doublons / regroupement
        $boxKey = self::generatePredefinedBoxKey($predefinedBoxId, $items);

        if (isset($_SESSION['cart_predefined_boxes'][$boxKey])) {
            $currentQty = (int)$_SESSION['cart_predefined_boxes'][$boxKey]['quantity'];
            $_SESSION['cart_predefined_boxes'][$boxKey]['quantity'] = min(self::MAX_QUANTITY_PER_ITEM, $currentQty + $quantity);
        } else {
            $_SESSION['cart_predefined_boxes'][$boxKey] = [
                'type'              => 'predefined_box',
                'predefined_box_id' => $predefinedBoxId,
                'nom'               => $box['nom'],
                'box_id'            => (int)$box['box_id'],
                'box_nom'           => $box['box_nom'],
                'box_capacite'      => $requiredCapacity,
                'composition'       => $compositionSnapshot,
                'quantity'          => min(self::MAX_QUANTITY_PER_ITEM, $quantity),
            ];
        }

        return true;
    }

    /**
     * Met à jour la quantité d'un coffret prédéfini dans le panier
     *
     * @param string $itemKey
     * @param int $quantity
     * @return bool
     */
    public function updatePredefinedBoxQuantity(string $itemKey, int $quantity): bool
    {
        if (empty($itemKey)) {
            return false;
        }

        if ($quantity <= 0) {
            return $this->removePredefinedBox($itemKey);
        }

        if (isset($_SESSION['cart_predefined_boxes'][$itemKey])) {
            $pId = (int)($_SESSION['cart_predefined_boxes'][$itemKey]['predefined_box_id'] ?? 0);
            $box = $this->predefinedBoxModel->getById($pId);
            if (!$box || (int)$box['actif'] !== 1 || (int)$box['box_actif'] !== 1 || empty($box['is_available'])) {
                $this->removePredefinedBox($itemKey);
                return false;
            }

            $_SESSION['cart_predefined_boxes'][$itemKey]['quantity'] = min(self::MAX_QUANTITY_PER_ITEM, $quantity);
            return true;
        }

        return false;
    }

    /**
     * Retire un coffret prédéfini du panier
     *
     * @param string $itemKey
     * @return bool
     */
    public function removePredefinedBox(string $itemKey): bool
    {
        if (isset($_SESSION['cart_predefined_boxes'][$itemKey])) {
            unset($_SESSION['cart_predefined_boxes'][$itemKey]);
            return true;
        }

        return false;
    }

    /**
     * Vide intégralement le panier (produits, coffrets sur-mesure et prédéfinis)
     */
    public function clear(): void
    {
        $_SESSION['cart'] = [];
        $_SESSION['cart_boxes'] = [];
        $_SESSION['cart_predefined_boxes'] = [];
    }

    /**
     * Vérifie si le panier est entièrement vide
     *
     * @return bool
     */
    public function isEmpty(): bool
    {
        $hasProducts   = !empty($_SESSION['cart']);
        $hasBoxes      = !empty($_SESSION['cart_boxes']);
        $hasPredefined = !empty($_SESSION['cart_predefined_boxes']);

        return !$hasProducts && !$hasBoxes && !$hasPredefined;
    }
}

