<?php
/**
 * ZOUZA SHOP - Modèle Commande (Order)
 *
 * Gère la persistance et la consultation des commandes et de leurs lignes.
 * Utilise strictement des requêtes préparées via PDO et encapsule
 * la création de commande dans une transaction PDO atomique.
 */

require_once __DIR__ . '/../core/Model.php';
require_once __DIR__ . '/Product.php';
require_once __DIR__ . '/Box.php';
require_once __DIR__ . '/PredefinedBox.php';
require_once __DIR__ . '/Flavor.php';
require_once __DIR__ . '/Cart.php';
require_once __DIR__ . '/../core/Money.php';

class Order extends Model
{
    private Product $productModel;
    private Box $boxModel;
    private PredefinedBox $predefinedBoxModel;
    private Flavor $flavorModel;
    private ?bool $hasTrackingTokenColumnCache = null;
    private ?bool $hasWhatsAppOptInColumnsCache = null;

    /**
     * Liste stricte des statuts autorisés (alignée sur l'ENUM MySQL de la table orders)
     */
    public const ALLOWED_STATUSES = [
        'pending',
        'confirmed',
        'preparing',
        'ready',
        'delivered',
        'cancelled',
    ];

    /**
     * Libellés français conviviaux pour l'affichage des statuts
     */
    public const STATUS_LABELS = [
        'pending'   => 'En attente',
        'confirmed' => 'Confirmée',
        'preparing' => 'En préparation',
        'ready'     => 'Prête',
        'delivered' => 'Livrée',
        'cancelled' => 'Annulée',
    ];

    public function __construct()
    {
        parent::__construct();
        $this->productModel       = new Product();
        $this->boxModel           = new Box();
        $this->predefinedBoxModel = new PredefinedBox();
        $this->flavorModel        = new Flavor();
    }

    /**
     * Génère une référence de commande unique et conviviale
     * Format : ZS-YYYYMMDD-XXXX (ex: ZS-20261010-A1B2)
     *
     * @return string
     */
    public function generateReference(): string
    {
        $datePart = date('Ymd');
        $randomPart = strtoupper(bin2hex(random_bytes(2)));
        $reference = sprintf('ZS-%s-%s', $datePart, $randomPart);

        // Vérifier l'unicité au cas où
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM orders WHERE reference = :ref');
        $stmt->execute([':ref' => $reference]);
        if ((int)$stmt->fetchColumn() > 0) {
            return $this->generateReference();
        }

        return $reference;
    }

    /**
     * Crée une commande et ses lignes associées dans une transaction PDO atomique.
     * Les prix unitaires sont interrogés directement depuis la base de données
     * pour garantir qu'aucun prix falsifié ne soit enregistré.
     *
     * @param array $customerData Coordonnées et options client
     * @param array $cartItems Lignes du panier actuel
     * @param int|null $userId Identifiant de l'utilisateur si connecté
     * @return array Informations sur la commande créée ['order_id', 'reference', 'total']
     * @throws RuntimeException En cas de produit indisponible ou d'erreur technique
     */
    public function createOrder(array $customerData, array $cartItems, ?int $userId = null): array
    {
        if (empty($cartItems)) {
            throw new RuntimeException('Le panier est vide. Impossible de créer la commande.');
        }

        $this->db->beginTransaction();

        $hasTrackingToken = $this->hasTrackingTokenColumn();
        $trackingToken    = $hasTrackingToken ? $this->generateUniqueTrackingToken() : null;

        try {
            $totalOrderMillimes = 0;
            $validatedItems = [];

            // 1. Validation de chaque article (produit standard, coffret prédéfini ou coffret personnalisé) en temps réel depuis la base
            foreach ($cartItems as $item) {
                $itemType = $item['type'] ?? $item['item_type'] ?? 'product';

                if ($itemType === 'predefined_box') {
                    $predefinedBoxId = (int)($item['predefined_box_id'] ?? $item['predefined_box']['predefined_box_id'] ?? 0);
                    $quantity        = (int)($item['quantity'] ?? 0);

                    if ($predefinedBoxId <= 0 || $quantity <= 0) {
                        throw new RuntimeException('Un coffret prédéfini du panier présente des données invalides.');
                    }

                    // Rechargement frais du coffret prédéfini et de sa composition depuis la BDD
                    $pb = $this->predefinedBoxModel->getById($predefinedBoxId);
                    if (!$pb) {
                        throw new RuntimeException("Le coffret prédéfini sélectionné n'existe plus.");
                    }
                    if ((int)$pb['actif'] !== 1) {
                        throw new RuntimeException("Le coffret prédéfini '{$pb['nom']}' n'est plus disponible actuellement.");
                    }
                    if ((int)($pb['box_actif'] ?? 0) !== 1) {
                        throw new RuntimeException("Le format du coffret '{$pb['nom']}' n'est plus actif.");
                    }
                    if (empty($pb['items']) || !is_array($pb['items'])) {
                        throw new RuntimeException("La composition du coffret '{$pb['nom']}' est introuvable.");
                    }

                    $requiredCapacity = (int)$pb['box_capacite'];
                    $totalPieces = 0;
                    $boxSinglePriceMillimes = 0;
                    $validatedFlavors = [];

                    foreach ($pb['items'] as $pbItem) {
                        $pId  = (int)($pbItem['product_id'] ?? 0);
                        $pQty = (int)($pbItem['quantite'] ?? 0);

                        if ($pId <= 0 || $pQty <= 0) {
                            throw new RuntimeException("La composition du coffret '{$pb['nom']}' comporte une ligne invalide.");
                        }

                        if ((int)($pbItem['product_disponible'] ?? 0) !== 1) {
                            $pieceName = $pbItem['product_nom'] ?? ('#' . $pId);
                            throw new RuntimeException("La pièce '{$pieceName}' du coffret '{$pb['nom']}' n'est plus disponible actuellement.");
                        }

                        $pPriceMillimes = Money::decimalToMillimes((string)$pbItem['product_prix']);
                        $pSubtotalMillimes = $pPriceMillimes * $pQty;
                        $boxSinglePriceMillimes += $pSubtotalMillimes;
                        $totalPieces += $pQty;

                        $validatedFlavors[] = [
                            'flavor_id'     => null,
                            'product_id'    => $pId,
                            'nom_saveur'    => $pbItem['product_nom'], // Snapshot immuable
                            'quantite'      => $pQty,
                            'prix_unitaire' => Money::millimesToDecimal($pPriceMillimes),
                            'sous_total'    => Money::millimesToDecimal($pSubtotalMillimes),
                        ];
                    }

                    if ($totalPieces !== $requiredCapacity || $boxSinglePriceMillimes <= 0) {
                        throw new RuntimeException("La composition du coffret prédéfini '{$pb['nom']}' ne respecte plus la capacité requise ({$totalPieces}/{$requiredCapacity} pièces).");
                    }

                    $boxPriceMillimes = Money::decimalToMillimes((string)($pb['box_prix'] ?? '0.000'));
                    $boxSinglePriceMillimes += $boxPriceMillimes;

                    $boxLineTotalMillimes = $boxSinglePriceMillimes * $quantity;
                    $totalOrderMillimes  += $boxLineTotalMillimes;

                    $validatedItems[] = [
                        'item_type'          => 'predefined_box',
                        'product_id'         => null,
                        'predefined_box_id'  => $predefinedBoxId,
                        'predefined_box_nom' => $pb['nom'], // Snapshot immuable
                        'box_id'             => (int)$pb['box_id'],
                        'box_nom'            => $pb['box_nom'], // Snapshot immuable
                        'box_capacite'       => $requiredCapacity, // Snapshot immuable
                        'box_prix'           => Money::millimesToDecimal($boxPriceMillimes), // Snapshot immuable
                        'quantite'           => $quantity,
                        'prix_unitaire'      => Money::millimesToDecimal($boxSinglePriceMillimes),
                        'sous_total'         => Money::millimesToDecimal($boxLineTotalMillimes),
                        'flavors'            => $validatedFlavors,
                    ];

                } elseif ($itemType === 'custom_box') {
                    $boxId      = (int)($item['box_id'] ?? 0);
                    $quantity   = (int)($item['quantity'] ?? 0);
                    $piecesList = $item['pieces'] ?? $item['flavors'] ?? [];

                    if ($boxId <= 0 || $quantity <= 0 || empty($piecesList) || !is_array($piecesList)) {
                        throw new RuntimeException('Un coffret personnalisé présente des données invalides.');
                    }

                    // Récupération fraîche du format de coffret depuis la base
                    $box = $this->boxModel->getById($boxId);
                    if (!$box) {
                        throw new RuntimeException("Le coffret sélectionné n'existe plus.");
                    }
                    if ((int)$box['actif'] !== 1) {
                        throw new RuntimeException("Le coffret '{$box['nom']}' n'est plus disponible actuellement.");
                    }

                    $requiredCapacity = (int)$box['capacite'];
                    $totalPieces = 0;
                    $boxSinglePriceMillimes = 0;
                    $validatedFlavors = [];
                    $seenPieceIds = [];

                    foreach ($piecesList as $pieceKey => $pieceData) {
                        // Normalisation selon le format (tableau d'objets ou map id=>qty)
                        if (is_array($pieceData)) {
                            $pId  = (int)($pieceData['product_id'] ?? $pieceData['flavor_id'] ?? 0);
                            $pQty = (int)($pieceData['quantite'] ?? $pieceData['quantity'] ?? 0);
                        } else {
                            $pId  = (int)$pieceKey;
                            $pQty = (int)$pieceData;
                        }

                        if ($pId <= 0 || $pQty <= 0) {
                            continue;
                        }

                        // Anti-doublons de pièces dans la composition
                        if (isset($seenPieceIds[$pId])) {
                            throw new RuntimeException("Une pièce apparaît en double dans la composition du coffret.");
                        }
                        $seenPieceIds[$pId] = true;

                        $totalPieces += $pQty;

                        // Rechargement frais de la pièce individuelle depuis la table products
                        $piece = $this->productModel->getById($pId);
                        if (!$piece) {
                            throw new RuntimeException("Une pièce sélectionnée n'existe plus.");
                        }
                        if ((int)$piece['disponible'] !== 1) {
                            throw new RuntimeException("La pièce '{$piece['nom']}' n'est plus disponible actuellement.");
                        }
                        if ((int)($piece['is_piece'] ?? 0) !== 1) {
                            throw new RuntimeException("L'article '{$piece['nom']}' n'est pas autorisé comme pièce de coffret.");
                        }

                        // Calcul de précision monétaire sans float via Money
                        $pPriceMillimes = Money::decimalToMillimes((string)$piece['prix']);
                        $pSubtotalMillimes = $pPriceMillimes * $pQty;
                        $boxSinglePriceMillimes += $pSubtotalMillimes;

                        $validatedFlavors[] = [
                            'flavor_id'     => null,
                            'product_id'    => $pId,
                            'nom_saveur'    => $piece['nom'], // Snapshot immuable
                            'quantite'      => $pQty,
                            'prix_unitaire' => Money::millimesToDecimal($pPriceMillimes),
                            'sous_total'    => Money::millimesToDecimal($pSubtotalMillimes),
                        ];
                    }

                    // Vérification stricte de la capacité requise
                    if ($totalPieces !== $requiredCapacity) {
                        throw new RuntimeException("La composition du coffret '{$box['nom']}' ne correspond plus à sa capacité ({$totalPieces}/{$requiredCapacity} pièces).");
                    }

                    $boxPriceMillimes = Money::decimalToMillimes((string)($box['prix'] ?? '0.000'));
                    $boxSinglePriceMillimes += $boxPriceMillimes;

                    $boxLineTotalMillimes = $boxSinglePriceMillimes * $quantity;
                    $totalOrderMillimes  += $boxLineTotalMillimes;

                    $validatedItems[] = [
                        'item_type'          => 'custom_box',
                        'product_id'         => null,
                        'predefined_box_id'  => null,
                        'predefined_box_nom' => null,
                        'box_id'             => $boxId,
                        'box_nom'            => $box['nom'], // Figé immuable
                        'box_capacite'       => $requiredCapacity, // Figé immuable
                        'box_prix'           => Money::millimesToDecimal($boxPriceMillimes), // Figé immuable
                        'quantite'           => $quantity,
                        'prix_unitaire'      => Money::millimesToDecimal($boxSinglePriceMillimes),
                        'sous_total'         => Money::millimesToDecimal($boxLineTotalMillimes),
                        'flavors'            => $validatedFlavors,
                    ];

                } else {
                    // Produit classique (hors pièce individuelle isolée)
                    $productId = (int)($item['product_id'] ?? $item['product']['product_id'] ?? 0);
                    $quantity  = (int)($item['quantity'] ?? 0);

                    if ($productId <= 0 || $quantity <= 0) {
                        throw new RuntimeException('Un article du panier présente des données invalides.');
                    }

                    // Récupération fraîche du produit depuis la BDD
                    $product = $this->productModel->getById($productId);

                    if (!$product) {
                        throw new RuntimeException("Le produit ID {$productId} n'existe plus dans le catalogue.");
                    }

                    if ((int)$product['disponible'] !== 1) {
                        throw new RuntimeException("Le produit '{$product['nom']}' n'est plus disponible actuellement.");
                    }

                    if ((int)($product['is_piece'] ?? 0) === 1) {
                        throw new RuntimeException("La pièce individuelle '{$product['nom']}' ne peut pas être commandée isolément hors d'un coffret.");
                    }

                    $unitPriceMillimes = Money::decimalToMillimes((string)$product['prix']);
                    $subtotalMillimes  = $unitPriceMillimes * $quantity;
                    $totalOrderMillimes += $subtotalMillimes;

                    $validatedItems[] = [
                        'item_type'          => 'product',
                        'product_id'         => $productId,
                        'predefined_box_id'  => null,
                        'predefined_box_nom' => null,
                        'box_id'             => null,
                        'box_nom'            => null,
                        'box_capacite'       => null,
                        'box_prix'           => '0.000',
                        'quantite'           => $quantity,
                        'prix_unitaire'      => Money::millimesToDecimal($unitPriceMillimes),
                        'sous_total'         => Money::millimesToDecimal($subtotalMillimes),
                        'flavors'            => [],
                    ];
                }
            }

            // Calcul serveur en millimes entiers du sous-total articles et des frais selon le mode de réception
            $typeLivraison = in_array($customerData['type_livraison'] ?? 'livraison', ['livraison', 'a_emporter'], true)
                ? $customerData['type_livraison']
                : 'livraison';

            $subtotalOrderDecimal = Money::millimesToDecimal($totalOrderMillimes);
            $feeSummary           = Cart::calculateOrderTotals($subtotalOrderDecimal, $typeLivraison);
            $serviceFeeDecimal    = $feeSummary['service_fee_decimal'];
            $deliveryFeeDecimal   = $feeSummary['delivery_fee_decimal'];
            $totalOrderDecimal    = $feeSummary['total_decimal'];

            // 2. Génération de la référence unique
            $reference = $this->generateReference();

            // 3. Insertion de la commande principale avec snapshots des frais (+ token & opt-in si migrés)
            $hasOptInCols = $this->hasWhatsAppOptInColumns();
            $orderCols = [
                'reference'       => $reference,
                'user_id'         => $userId,
                'nom_client'      => trim($customerData['nom_client']),
                'prenom_client'   => trim($customerData['prenom_client']),
                'telephone'       => trim($customerData['telephone']),
                'email'           => mb_strtolower(trim($customerData['email'])),
                'adresse'         => !empty($customerData['adresse']) ? trim($customerData['adresse']) : null,
                'ville'           => !empty($customerData['ville']) ? trim($customerData['ville']) : null,
                'type_livraison'  => $typeLivraison,
                'sous_total'      => $subtotalOrderDecimal,
                'frais_service'   => $serviceFeeDecimal,
                'frais_livraison' => $deliveryFeeDecimal,
                'total'           => $totalOrderDecimal,
                'notes'           => !empty($customerData['notes']) ? trim($customerData['notes']) : null,
            ];

            if ($hasTrackingToken) {
                $orderCols['tracking_token'] = $trackingToken;
            }

            if ($hasOptInCols) {
                $optInFlag = !empty($customerData['whatsapp_opt_in']) ? 1 : 0;
                $orderCols['whatsapp_opt_in']    = $optInFlag;
                $orderCols['whatsapp_opt_in_at'] = ($optInFlag === 1) ? date('Y-m-d H:i:s') : null;
            }

            $colSql       = [];
            $valSql       = [];
            $orderParams  = [];
            foreach ($orderCols as $col => $val) {
                $colSql[]              = "`{$col}`";
                $valSql[]              = ":{$col}";
                $orderParams[":{$col}"] = $val;
            }
            $colSql[] = '`statut`';
            $valSql[] = "'pending'";
            $colSql[] = '`date_commande`';
            $valSql[] = 'NOW()';

            $sqlOrder  = 'INSERT INTO orders (' . implode(', ', $colSql) . ') VALUES (' . implode(', ', $valSql) . ')';
            $stmtOrder = $this->db->prepare($sqlOrder);
            $stmtOrder->execute($orderParams);

            $orderId = (int)$this->db->lastInsertId();

            // 4. Insertion de chaque ligne de commande avec snapshot immuable
            $sqlItem = "INSERT INTO order_items (
                            order_id, item_type, product_id, predefined_box_id, predefined_box_nom,
                            box_id, box_nom, box_capacite, box_prix,
                            quantite, prix_unitaire, sous_total
                        ) VALUES (
                            :order_id, :item_type, :product_id, :predefined_box_id, :predefined_box_nom,
                            :box_id, :box_nom, :box_capacite, :box_prix,
                            :quantite, :prix_unitaire, :sous_total
                        )";
            $stmtItem = $this->db->prepare($sqlItem);

            $sqlFlavor = "INSERT INTO order_box_flavors (
                              order_item_id, flavor_id, product_id, nom_saveur, quantite, prix_unitaire, sous_total
                          ) VALUES (
                              :order_item_id, :flavor_id, :product_id, :nom_saveur, :quantite, :prix_unitaire, :sous_total
                          )";
            $stmtFlavor = $this->db->prepare($sqlFlavor);

            foreach ($validatedItems as $vItem) {
                $stmtItem->execute([
                    ':order_id'           => $orderId,
                    ':item_type'          => $vItem['item_type'],
                    ':product_id'         => $vItem['product_id'],
                    ':predefined_box_id'  => $vItem['predefined_box_id'],
                    ':predefined_box_nom' => $vItem['predefined_box_nom'],
                    ':box_id'             => $vItem['box_id'],
                    ':box_nom'            => $vItem['box_nom'],
                    ':box_capacite'       => $vItem['box_capacite'],
                    ':box_prix'           => $vItem['box_prix'] ?? '0.000',
                    ':quantite'           => $vItem['quantite'],
                    ':prix_unitaire'      => $vItem['prix_unitaire'],
                    ':sous_total'         => $vItem['sous_total'],
                ]);

                $orderItemId = (int)$this->db->lastInsertId();

                if (in_array($vItem['item_type'], ['custom_box', 'predefined_box'], true) && !empty($vItem['flavors'])) {
                    foreach ($vItem['flavors'] as $vFlavor) {
                        $stmtFlavor->execute([
                            ':order_item_id' => $orderItemId,
                            ':flavor_id'     => $vFlavor['flavor_id'] ?? null,
                            ':product_id'    => $vFlavor['product_id'] ?? null,
                            ':nom_saveur'    => $vFlavor['nom_saveur'],
                            ':quantite'      => $vFlavor['quantite'],
                            ':prix_unitaire' => $vFlavor['prix_unitaire'],
                            ':sous_total'    => $vFlavor['sous_total'],
                        ]);
                    }
                }
            }

            // 5. Validation atomique de la transaction
            $this->db->commit();

            return [
                'order_id'        => $orderId,
                'reference'       => $reference,
                'tracking_token'  => $trackingToken,
                'sous_total'      => $subtotalOrderDecimal,
                'frais_service'   => $serviceFeeDecimal,
                'frais_livraison' => $deliveryFeeDecimal,
                'total'           => $totalOrderDecimal,
            ];

        } catch (Throwable $e) {
            // Annulation complète en cas d'incident
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Recherche une commande par sa référence unique
     *
     * @param string $reference
     * @return array|null
     */
    public function findByReference(string $reference): ?array
    {
        $sql = "SELECT o.*, u.email AS user_email
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.user_id
                WHERE o.reference = :reference
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':reference' => trim($reference)]);

        $order = $stmt->fetch();
        return $order ?: null;
    }

    /**
     * Recherche une commande par son identifiant unique
     *
     * @param int $orderId
     * @return array|null
     */
    public function findById(int $orderId): ?array
    {
        $sql = "SELECT o.*, u.email AS user_email
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.user_id
                WHERE o.order_id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $orderId]);

        $order = $stmt->fetch();
        return $order ?: null;
    }

    /**
     * Récupère une commande et ses lignes complètes par référence
     *
     * @param string $reference
     * @return array|null
     */
    public function findWithItemsByReference(string $reference): ?array
    {
        $order = $this->findByReference($reference);
        if (!$order) {
            return null;
        }

        $order['items'] = $this->getItems((int)$order['order_id']);
        return $order;
    }

    /**
     * Récupère une commande et ses lignes complètes par identifiant
     *
     * @param int $orderId
     * @return array|null
     */
    public function findWithItemsById(int $orderId): ?array
    {
        $order = $this->findById($orderId);
        if (!$order) {
            return null;
        }

        $order['items'] = $this->getItems($orderId);
        return $order;
    }

    /**
     * Récupère les lignes d'une commande avec les détails du produit au moment présent
     *
     * @param int $orderId
     * @return array
     */
    public function getItems(int $orderId): array
    {
        $sql = "SELECT oi.order_item_id, oi.order_id, oi.item_type, oi.product_id,
                       oi.predefined_box_id, oi.predefined_box_nom,
                       oi.box_id, oi.box_nom, oi.box_capacite, oi.box_prix,
                       oi.quantite, oi.prix_unitaire, oi.sous_total,
                       p.nom AS product_nom, p.slug AS product_slug,
                       p.image AS product_image, p.image_2 AS product_image_2, c.nom AS category_name,
                       b.image AS box_image, b.image_2 AS box_image_2,
                       COALESCE(
                           pb.image,
                           (SELECT pbi_img.image
                            FROM predefined_box_images pbi_img
                            WHERE pbi_img.predefined_box_id = pb.predefined_box_id
                            ORDER BY pbi_img.sort_order ASC, pbi_img.predefined_box_image_id ASC
                            LIMIT 1)
                       ) AS predefined_box_image
                FROM order_items oi
                LEFT JOIN products p ON oi.product_id = p.product_id
                LEFT JOIN categories c ON p.category_id = c.category_id
                LEFT JOIN boxes b ON oi.box_id = b.box_id
                LEFT JOIN predefined_boxes pb ON oi.predefined_box_id = pb.predefined_box_id
                WHERE oi.order_id = :order_id
                ORDER BY oi.order_item_id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':order_id' => $orderId]);
        $items = $stmt->fetchAll();

        // Pour chaque article de type custom_box ou predefined_box, charger les pièces/saveurs historisées
        if (!empty($items)) {
            $sqlFlavors = "SELECT obf.order_box_flavor_id, obf.order_item_id, obf.flavor_id, obf.product_id,
                                  obf.nom_saveur, obf.quantite, obf.prix_unitaire, obf.sous_total,
                                  COALESCE(p.image, f.image) AS flavor_image,
                                  p.image AS product_image,
                                  f.slug AS flavor_slug,
                                  p.slug AS product_slug
                           FROM order_box_flavors obf
                           LEFT JOIN flavors f ON obf.flavor_id = f.flavor_id
                           LEFT JOIN products p ON obf.product_id = p.product_id
                           WHERE obf.order_item_id = :order_item_id
                           ORDER BY obf.order_box_flavor_id ASC";
            $stmtFlavors = $this->db->prepare($sqlFlavors);

            foreach ($items as &$item) {
                $iType = $item['item_type'] ?? 'product';
                if (in_array($iType, ['custom_box', 'predefined_box'], true)) {
                    $stmtFlavors->execute([':order_item_id' => $item['order_item_id']]);
                    $rows = $stmtFlavors->fetchAll();
                    $item['flavors'] = $rows;
                    $item['items']   = $rows;
                } else {
                    $item['flavors'] = [];
                    $item['items']   = [];
                }
            }
            unset($item);
        }

        return $items;
    }

    public static function formatOrderBreakdown(array $order): array
    {
        $itemsSubtotalMillimes = 0;
        if (!empty($order['items']) && is_array($order['items'])) {
            foreach ($order['items'] as $it) {
                $itemsSubtotalMillimes += Money::decimalToMillimes((string)($it['sous_total'] ?? '0.000'));
            }
        }

        $totalDecimal = (string)($order['total'] ?? '0.000');
        $totalMillimes = Money::decimalToMillimes($totalDecimal);

        $sousTotalDecimal = isset($order['sous_total']) && $order['sous_total'] !== null && (string)$order['sous_total'] !== '0.000'
            ? (string)$order['sous_total']
            : ($itemsSubtotalMillimes > 0 ? Money::millimesToDecimal($itemsSubtotalMillimes) : $totalDecimal);

        $fraisServiceDecimal   = (string)($order['frais_service'] ?? '0.000');
        $fraisLivraisonDecimal = (string)($order['frais_livraison'] ?? '0.000');

        return [
            'sous_total'       => $sousTotalDecimal,
            'frais_service'    => $fraisServiceDecimal,
            'frais_livraison'  => $fraisLivraisonDecimal,
            'total'            => $totalDecimal,
            'has_fees'         => (Money::decimalToMillimes($fraisServiceDecimal) > 0 || Money::decimalToMillimes($fraisLivraisonDecimal) > 0),
        ];
    }

    /**
     * Vérifie si les colonnes de consentement WhatsApp (`whatsapp_opt_in`) existent dans `orders`
     */
    public function hasWhatsAppOptInColumns(): bool
    {
        if ($this->hasWhatsAppOptInColumnsCache !== null) {
            return $this->hasWhatsAppOptInColumnsCache;
        }

        try {
            $c1 = $this->db->query("SHOW COLUMNS FROM orders LIKE 'whatsapp_opt_in'");
            $c2 = $this->db->query("SHOW COLUMNS FROM orders LIKE 'whatsapp_opt_in_at'");
            $this->hasWhatsAppOptInColumnsCache = ($c1 !== false && $c1->fetch() !== false && $c2 !== false && $c2->fetch() !== false);
        } catch (Throwable $e) {
            $this->hasWhatsAppOptInColumnsCache = false;
        }

        return $this->hasWhatsAppOptInColumnsCache;
    }

    /**
     * Vérifie si la colonne `tracking_token` existe dans la table `orders`
     * (compatibilité avant/après exécution de la migration SQL).
     */
    public function hasTrackingTokenColumn(): bool
    {
        if ($this->hasTrackingTokenColumnCache !== null) {
            return $this->hasTrackingTokenColumnCache;
        }

        try {
            $stmt = $this->db->query("SHOW COLUMNS FROM orders LIKE 'tracking_token'");
            $this->hasTrackingTokenColumnCache = ($stmt !== false && $stmt->fetch() !== false);
        } catch (Throwable $e) {
            $this->hasTrackingTokenColumnCache = false;
        }

        return $this->hasTrackingTokenColumnCache;
    }

    /**
     * Génère un jeton cryptographique unique de 64 caractères hexadécimaux
     */
    public function generateUniqueTrackingToken(): string
    {
        $token = bin2hex(random_bytes(32));

        if ($this->hasTrackingTokenColumn()) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM orders WHERE tracking_token = :token');
            $stmt->execute([':token' => $token]);
            if ((int)$stmt->fetchColumn() > 0) {
                return $this->generateUniqueTrackingToken();
            }
        }

        return $token;
    }

    /**
     * Initialise le tracking_token d'une commande existante si la colonne est présente et encore NULL
     * (ne modifie aucun autre champ ni snapshot historique).
     */
    public function ensureTrackingToken(int $orderId): ?string
    {
        if ($orderId <= 0 || !$this->hasTrackingTokenColumn()) {
            return null;
        }

        $stmt = $this->db->prepare('SELECT tracking_token FROM orders WHERE order_id = :id LIMIT 1');
        $stmt->execute([':id' => $orderId]);
        $existing = $stmt->fetchColumn();

        if (is_string($existing) && trim($existing) !== '') {
            return trim($existing);
        }

        $token = $this->generateUniqueTrackingToken();
        $upd = $this->db->prepare(
            'UPDATE orders SET tracking_token = :token WHERE order_id = :id AND tracking_token IS NULL'
        );
        $upd->execute([
            ':token' => $token,
            ':id'    => $orderId,
        ]);

        $stmt->execute([':id' => $orderId]);
        $stored = $stmt->fetchColumn();
        return is_string($stored) && trim($stored) !== '' ? trim($stored) : null;
    }

    /**
     * Vérifie de façon constante dans le temps le jeton de suivi fourni pour une commande
     */
    public function verifyTrackingToken(array $order, string $submittedToken): bool
    {
        $stored    = trim((string)($order['tracking_token'] ?? ''));
        $submitted = trim($submittedToken);

        if ($stored === '' || $submitted === '') {
            return false;
        }

        return hash_equals($stored, $submitted);
    }

    /**
     * Recherche une commande et ses lignes via son jeton de suivi unique
     * (et optionnellement sa référence pour une double vérification).
     */
    public function findWithItemsByTrackingToken(string $token, ?string $reference = null): ?array
    {
        if (!$this->hasTrackingTokenColumn()) {
            return null;
        }

        $cleanToken = trim($token);
        if (!preg_match('/^[a-f0-9]{32,64}$/i', $cleanToken)) {
            return null;
        }

        $sql = "SELECT o.*, u.email AS user_email
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.user_id
                WHERE o.tracking_token = :token";
        $params = [':token' => $cleanToken];

        if ($reference !== null && trim($reference) !== '') {
            $sql .= " AND UPPER(o.reference) = UPPER(:reference)";
            $params[':reference'] = trim($reference);
        }

        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $order = $stmt->fetch();
        if (!$order) {
            return null;
        }

        $order['items'] = $this->getItems((int)$order['order_id']);
        return $order;
    }

    /**
     * Normalise un numéro de téléphone pour la comparaison côté serveur
     * (gère les formats locaux tunisiens avec ou sans +216 / 00216 et espaces).
     */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '00216') && strlen($digits) >= 13) {
            $digits = substr($digits, 5);
        } elseif (str_starts_with($digits, '216') && strlen($digits) === 11) {
            $digits = substr($digits, 3);
        }
        return $digits;
    }

    /**
     * Projection SQL commune pour les résumés de commandes (évite la duplication)
     */
    private function getOrderSummarySelect(): string
    {
        $tokenCol = $this->hasTrackingTokenColumn()
            ? 'o.tracking_token'
            : 'NULL AS tracking_token';

        return "SELECT o.order_id, o.reference, {$tokenCol}, o.user_id,
                       o.nom_client, o.prenom_client, o.telephone, o.email,
                       o.type_livraison, o.sous_total, o.frais_service, o.frais_livraison,
                       o.total, o.statut, o.date_commande,
                       COUNT(oi.order_item_id) AS items_count,
                       SUM(CASE WHEN oi.item_type = 'custom_box' THEN 1 ELSE 0 END) AS custom_boxes_count,
                       SUM(CASE WHEN oi.item_type = 'predefined_box' THEN 1 ELSE 0 END) AS predefined_boxes_count,
                       SUM(CASE WHEN oi.item_type = 'product' OR oi.item_type IS NULL THEN 1 ELSE 0 END) AS products_count
                FROM orders o
                LEFT JOIN order_items oi ON o.order_id = oi.order_id";
    }

    /**
     * Recherche sécurisée d'une commande invitée par Référence + Contact (Email ou Téléphone)
     */
    public function findForGuestByReferenceAndContact(string $reference, string $contact): ?array
    {
        $cleanRef     = strtoupper(trim($reference));
        $cleanContact = trim($contact);

        if ($cleanRef === '' || $cleanContact === '') {
            return null;
        }

        $order = $this->findByReference($cleanRef);
        if (!$order) {
            return null;
        }

        $orderEmail   = mb_strtolower(trim((string)($order['email'] ?? '')));
        $contactLower = mb_strtolower($cleanContact);

        if ($orderEmail !== '' && filter_var($contactLower, FILTER_VALIDATE_EMAIL) && hash_equals($orderEmail, $contactLower)) {
            return $order;
        }

        $normOrderPhone   = self::normalizePhone((string)($order['telephone'] ?? ''));
        $normContactPhone = self::normalizePhone($cleanContact);

        if (strlen($normContactPhone) >= 6 && $normOrderPhone !== '' && hash_equals($normOrderPhone, $normContactPhone)) {
            return $order;
        }

        return null;
    }

    /**
     * Retrouve toutes les commandes d'un client invité en vérifiant la correspondance
     * exacte de son email ET de son numéro de téléphone.
     */
    public function findAllByEmailAndPhone(string $email, string $phone): array
    {
        $cleanEmail = mb_strtolower(trim($email));
        $cleanPhone = self::normalizePhone($phone);

        if (!filter_var($cleanEmail, FILTER_VALIDATE_EMAIL) || strlen($cleanPhone) < 6) {
            return [];
        }

        $sql = $this->getOrderSummarySelect() . "
                WHERE LOWER(TRIM(o.email)) = :email
                GROUP BY o.order_id
                ORDER BY o.date_commande DESC, o.order_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => $cleanEmail]);
        $candidates = $stmt->fetchAll();

        $matched = [];
        foreach ($candidates as $row) {
            $rowPhone = self::normalizePhone((string)($row['telephone'] ?? ''));
            if ($rowPhone !== '' && hash_equals($cleanPhone, $rowPhone)) {
                $matched[] = $row;
            }
        }

        return $matched;
    }

    /**
     * Récupère les résumés d'une liste de références triés du plus récent au plus ancien
     */
    public function getSummariesByReferences(array $references): array
    {
        $cleanRefs = [];
        foreach ($references as $ref) {
            $r = trim((string)$ref);
            if ($r !== '' && mb_strlen($r) <= 40) {
                $cleanRefs[$r] = true;
            }
        }
        $uniqueRefs = array_slice(array_keys($cleanRefs), 0, 30);

        if (empty($uniqueRefs)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($uniqueRefs), '?'));
        $sql = $this->getOrderSummarySelect() . "
                WHERE o.reference IN ({$placeholders})
                GROUP BY o.order_id
                ORDER BY o.date_commande DESC, o.order_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($uniqueRefs);
        return $stmt->fetchAll();
    }

    /**
     * Récupère la liste des commandes d'un utilisateur
     *
     * @param int $userId
     * @return array
     */
    public function getByUserId(int $userId): array
    {
        $sql = $this->getOrderSummarySelect() . "
                WHERE o.user_id = :user_id
                GROUP BY o.order_id
                ORDER BY o.date_commande DESC, o.order_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':user_id' => $userId]);

        return $stmt->fetchAll();
    }

    /**
     * Récupère la liste de toutes les commandes pour l'administration
     * avec filtres optionnels par statut et recherche par mot-clé.
     *
     * @param string|null $status Statut à filtrer (validé par liste blanche)
     * @param string|null $search Terme de recherche (référence, client, email, téléphone)
     * @return array
     */
    public function getAllOrders(?string $status = null, ?string $search = null): array
    {
        $sql = "SELECT o.order_id, o.reference, o.user_id, o.nom_client, o.prenom_client,
                       o.telephone, o.email, o.type_livraison,
                       o.sous_total, o.frais_service, o.frais_livraison, o.total, o.statut,
                       o.date_commande,
                       COUNT(oi.order_item_id) AS items_count,
                       SUM(CASE WHEN oi.item_type = 'custom_box' THEN 1 ELSE 0 END) AS custom_boxes_count,
                       SUM(CASE WHEN oi.item_type = 'predefined_box' THEN 1 ELSE 0 END) AS predefined_boxes_count,
                       SUM(CASE WHEN oi.item_type = 'product' OR oi.item_type IS NULL THEN 1 ELSE 0 END) AS products_count
                FROM orders o
                LEFT JOIN order_items oi ON o.order_id = oi.order_id
                WHERE 1=1";

        $params = [];

        // Filtre par statut si valide
        if (!empty($status) && in_array($status, self::ALLOWED_STATUSES, true)) {
            $sql .= " AND o.statut = :status";
            $params[':status'] = $status;
        }

        // Filtre par recherche textuelle (référence, nom, prénom, email, téléphone)
        if (!empty($search)) {
            $sql .= " AND (
                        o.reference LIKE :s1
                        OR o.nom_client LIKE :s2
                        OR o.prenom_client LIKE :s3
                        OR o.email LIKE :s4
                        OR o.telephone LIKE :s5
                    )";
            $searchVal = '%' . trim($search) . '%';
            $params[':s1'] = $searchVal;
            $params[':s2'] = $searchVal;
            $params[':s3'] = $searchVal;
            $params[':s4'] = $searchVal;
            $params[':s5'] = $searchVal;
        }

        $sql .= " GROUP BY o.order_id
                  ORDER BY o.date_commande DESC, o.order_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Calcule le nombre total de commandes groupé par statut
     * Utile pour afficher les compteurs sur les onglets de filtres
     *
     * @return array Tableau associatif ['pending' => X, 'confirmed' => Y, ..., 'total' => Z]
     */
    public function getStatusCounts(): array
    {
        $counts = array_fill_keys(self::ALLOWED_STATUSES, 0);
        $counts['all'] = 0;

        $sql = "SELECT statut, COUNT(*) AS total
                FROM orders
                GROUP BY statut";

        $stmt = $this->db->query($sql);
        $rows = $stmt->fetchAll();

        foreach ($rows as $row) {
            $st = $row['statut'];
            $ct = (int)$row['total'];
            if (isset($counts[$st])) {
                $counts[$st] = $ct;
            }
            $counts['all'] += $ct;
        }

        return $counts;
    }

    /**
     * Met à jour le statut d'une commande
     *
     * @param int $orderId
     * @param string $newStatus Nouveau statut (strictement validé)
     * @return bool
     * @throws InvalidArgumentException Si le statut n'est pas autorisé
     */
    public function updateStatus(int $orderId, string $newStatus): bool
    {
        if (!in_array($newStatus, self::ALLOWED_STATUSES, true)) {
            throw new InvalidArgumentException("Statut '{$newStatus}' invalide ou non autorisé.");
        }

        $sql = "UPDATE orders SET statut = :statut WHERE order_id = :id";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([
            ':statut' => $newStatus,
            ':id'     => $orderId,
        ]);
    }

    /**
     * Compte le nombre total de commandes enregistrées
     *
     * @return int
     */
    public function countAll(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM orders");
        return (int)$stmt->fetchColumn();
    }

    /**
     * Calcule le chiffre d'affaires cumulé des commandes
     *
     * @param bool $excludeCancelled Exclure ou non les commandes annulées (par défaut true)
     * @return float
     */
    public function getTotalRevenue(bool $excludeCancelled = true): float
    {
        $sql = "SELECT COALESCE(SUM(total), 0) FROM orders";
        if ($excludeCancelled) {
            $sql .= " WHERE statut != 'cancelled'";
        }

        $stmt = $this->db->query($sql);
        return (float)$stmt->fetchColumn();
    }

    /**
     * Récupère les dernières commandes passées sur la boutique
     *
     * @param int $limit Nombre maximal de commandes à retourner (par défaut 5)
     * @return array
     */
    public function getRecentOrders(int $limit = 5): array
    {
        $limit = max(1, (int)$limit);

        $sql = "SELECT o.order_id, o.reference, o.user_id, o.nom_client, o.prenom_client,
                       o.telephone, o.email, o.type_livraison,
                       o.sous_total, o.frais_service, o.frais_livraison, o.total, o.statut,
                       o.date_commande,
                       COUNT(oi.order_item_id) AS items_count,
                       SUM(CASE WHEN oi.item_type = 'custom_box' THEN 1 ELSE 0 END) AS custom_boxes_count,
                       SUM(CASE WHEN oi.item_type = 'predefined_box' THEN 1 ELSE 0 END) AS predefined_boxes_count,
                       SUM(CASE WHEN oi.item_type = 'product' OR oi.item_type IS NULL THEN 1 ELSE 0 END) AS products_count
                FROM orders o
                LEFT JOIN order_items oi ON o.order_id = oi.order_id
                GROUP BY o.order_id
                ORDER BY o.date_commande DESC, o.order_id DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Récupère le palmarès des produits les plus vendus (quantités et chiffre d'affaires généré)
     * Exclut les commandes annulées pour refléter les ventes effectives.
     *
     * @param int $limit Nombre maximal de produits à retourner (par défaut 5)
     * @return array
     */
    public function getBestSellingProducts(int $limit = 5): array
    {
        $limit = max(1, (int)$limit);

        $sql = "SELECT p.product_id, p.nom, p.slug, p.prix, p.image,
                       c.nom AS category_name,
                       SUM(oi.quantite) AS total_sold,
                       SUM(oi.sous_total) AS total_revenue
                FROM order_items oi
                INNER JOIN products p ON oi.product_id = p.product_id
                LEFT JOIN categories c ON p.category_id = c.category_id
                INNER JOIN orders o ON oi.order_id = o.order_id
                WHERE o.statut != 'cancelled'
                GROUP BY p.product_id, p.nom, p.slug, p.prix, p.image, c.nom
                ORDER BY total_sold DESC, total_revenue DESC
                LIMIT :limit";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}
