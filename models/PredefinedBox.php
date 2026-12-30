<?php
/**
 * ZOUZA SHOP - Modèle Coffret Prédéfini (PredefinedBox)
 *
 * Gère l'accès aux données des coffrets de Zouza pré-composés par la boutique.
 * Intègre les règles strictes de composition (somme des pièces = capacité de la boîte),
 * le calcul monétaire exact en millimes via Money (sans float), et la protection
 * contre la suppression physique des coffrets commandés dans l'historique.
 */

require_once __DIR__ . '/../core/Model.php';
require_once __DIR__ . '/../core/Money.php';

class PredefinedBox extends Model
{
    /**
     * Récupère tous les coffrets prédéfinis avec leur format de boîte,
     * le nombre de commandes associées, leur composition et leur prix total calculé.
     *
     * @param bool $onlyActive Filtrer uniquement les coffrets actifs (pour le Front Office)
     * @return array
     */
    public function getAll(bool $onlyActive = false): array
    {
        $locale = class_exists('Lang') ? Lang::current() : 'fr';
        $sql = "SELECT pb.predefined_box_id, pb.box_id,
                       COALESCE(NULLIF(pbt.nom, ''), pb.nom) AS nom,
                       pb.slug,
                       COALESCE(NULLIF(pbt.description, ''), pb.description) AS description,
                       pbt.seo_title, pbt.meta_description, pbt.alt_text,
                       pb.image, pb.actif, pb.created_at, pb.updated_at,
                       COALESCE(NULLIF(bt.nom, ''), b.nom) AS box_nom,
                       b.capacite AS box_capacite, b.prix AS box_prix, b.image AS box_image,
                       b.image_2 AS box_image_2, b.actif AS box_actif,
                       COUNT(DISTINCT oi.order_item_id) AS total_orders_count
                FROM predefined_boxes pb
                INNER JOIN boxes b ON pb.box_id = b.box_id
                LEFT JOIN predefined_box_translations pbt ON pbt.predefined_box_id = pb.predefined_box_id AND pbt.locale = :locale_pb
                LEFT JOIN box_translations bt ON bt.box_id = b.box_id AND bt.locale = :locale_b
                LEFT JOIN order_items oi ON pb.predefined_box_id = oi.predefined_box_id";

        if ($onlyActive) {
            $sql .= " WHERE pb.actif = 1 AND b.actif = 1";
        }

        $sql .= " GROUP BY pb.predefined_box_id
                  ORDER BY pb.predefined_box_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':locale_pb' => $locale, ':locale_b' => $locale]);
        $boxes = $stmt->fetchAll();

        // Enrichir chaque coffret avec sa composition, son prix calculé et sa galerie photos
        foreach ($boxes as &$box) {
            $box = $this->hydrateBox($box);
        }
        unset($box);

        return $boxes;
    }

    /**
     * Récupère uniquement les coffrets prédéfinis actifs et disponibles pour le catalogue public Front Office :
     * - Le coffret prédéfini est actif (actif = 1)
     * - Le format de boîte associé est actif (actif = 1)
     * - La composition contient au moins une pièce
     * - TOUTES les pièces de la composition sont actuellement disponibles (disponible = 1)
     *
     * @return array
     */
    public function getAvailableForCatalog(): array
    {
        $all = $this->getAll(true);
        $available = [];
        foreach ($all as $box) {
            if (!empty($box['is_available']) && !empty($box['items'])) {
                $available[] = $box;
            }
        }
        return $available;
    }

    /**
     * Recherche un coffret prédéfini par son identifiant unique
     *
     * @param int $predefinedBoxId
     * @return array|null
     */
    public function getById(int $predefinedBoxId): ?array
    {
        $locale = class_exists('Lang') ? Lang::current() : 'fr';
        $sql = "SELECT pb.predefined_box_id, pb.box_id,
                       COALESCE(NULLIF(pbt.nom, ''), pb.nom) AS nom,
                       pb.slug,
                       COALESCE(NULLIF(pbt.description, ''), pb.description) AS description,
                       pbt.seo_title, pbt.meta_description, pbt.alt_text,
                       pb.image, pb.actif, pb.created_at, pb.updated_at,
                       COALESCE(NULLIF(bt.nom, ''), b.nom) AS box_nom,
                       b.capacite AS box_capacite, b.prix AS box_prix, b.image AS box_image,
                       b.image_2 AS box_image_2, b.actif AS box_actif,
                       COUNT(DISTINCT oi.order_item_id) AS total_orders_count
                FROM predefined_boxes pb
                INNER JOIN boxes b ON pb.box_id = b.box_id
                LEFT JOIN predefined_box_translations pbt ON pbt.predefined_box_id = pb.predefined_box_id AND pbt.locale = :locale_pb
                LEFT JOIN box_translations bt ON bt.box_id = b.box_id AND bt.locale = :locale_b
                LEFT JOIN order_items oi ON pb.predefined_box_id = oi.predefined_box_id
                WHERE pb.predefined_box_id = :id
                GROUP BY pb.predefined_box_id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $predefinedBoxId, ':locale_pb' => $locale, ':locale_b' => $locale]);

        $box = $stmt->fetch();
        if (!$box) {
            return null;
        }

        return $this->hydrateBox($box);
    }

    /**
     * Recherche un coffret prédéfini par son slug
     *
     * @param string $slug
     * @return array|null
     */
    public function getBySlug(string $slug): ?array
    {
        $sql = "SELECT pb.predefined_box_id, pb.box_id, pb.nom, pb.slug, pb.description,
                       pb.image, pb.actif, pb.created_at, pb.updated_at,
                       b.nom AS box_nom, b.capacite AS box_capacite, b.prix AS box_prix, b.image AS box_image,
                       b.image_2 AS box_image_2, b.actif AS box_actif,
                       COUNT(DISTINCT oi.order_item_id) AS total_orders_count
                FROM predefined_boxes pb
                INNER JOIN boxes b ON pb.box_id = b.box_id
                LEFT JOIN order_items oi ON pb.predefined_box_id = oi.predefined_box_id
                WHERE pb.slug = :slug
                GROUP BY pb.predefined_box_id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':slug' => trim($slug)]);

        $box = $stmt->fetch();
        if (!$box) {
            return null;
        }

        return $this->hydrateBox($box);
    }

    /**
     * Enrichit un coffret avec sa composition, son prix calculé, sa disponibilité et ses photos.
     *
     * @param array $box
     * @return array
     */
    private function hydrateBox(array $box): array
    {
        $pbId = (int)$box['predefined_box_id'];
        $items = $this->getItems($pbId);
        $galleryImages = $this->getGalleryImages($pbId);

        $itemsTotalMillimes = $this->calculateTotalPriceMillimes($items);
        $boxPriceMillimes   = Money::decimalToMillimes((string)($box['box_prix'] ?? '0.000'));
        $totalMillimes      = $itemsTotalMillimes + $boxPriceMillimes;

        $box['items']               = $items;
        $box['box_prix']            = Money::millimesToDecimal($boxPriceMillimes);
        $box['box_prix_millimes']   = $boxPriceMillimes;
        $box['prix_pieces']         = Money::millimesToDecimal($itemsTotalMillimes);
        $box['prix_total']          = Money::millimesToDecimal($totalMillimes);
        $box['prix_total_millimes'] = $totalMillimes;
        $box['is_available']        = $this->checkItemsAvailability($items, (int)$box['actif'], (int)$box['box_actif']);
        $box['gallery_images']      = $galleryImages;
        $box['all_images']          = $this->buildAllImages($box, $galleryImages);

        return $box;
    }

    /**
     * Construit la liste ordonnée des visuels affichables pour le front-office.
     * Priorité aux photos propres du coffret prédéfini (couverture + galerie),
     * sinon repli sur les photos du format de boîte associé.
     *
     * @param array $box
     * @param array $galleryImages
     * @return array Liste de noms de fichiers
     */
    private function buildAllImages(array $box, array $galleryImages): array
    {
        $images = [];

        if (!empty($box['image'])) {
            $images[] = $box['image'];
        }

        foreach ($galleryImages as $gImg) {
            if (!empty($gImg['image']) && !in_array($gImg['image'], $images, true)) {
                $images[] = $gImg['image'];
            }
        }

        if (empty($images)) {
            if (!empty($box['box_image'])) {
                $images[] = $box['box_image'];
            }
            if (!empty($box['box_image_2']) && !in_array($box['box_image_2'], $images, true)) {
                $images[] = $box['box_image_2'];
            }
        }

        return $images;
    }

    /**
     * Récupère toutes les photos additionnelles (galerie) d'un coffret prédéfini.
     *
     * @param int $predefinedBoxId
     * @return array
     */
    public function getGalleryImages(int $predefinedBoxId): array
    {
        $sql = "SELECT predefined_box_image_id, predefined_box_id, image, sort_order, created_at
                FROM predefined_box_images
                WHERE predefined_box_id = :id
                ORDER BY sort_order ASC, predefined_box_image_id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $predefinedBoxId]);

        return $stmt->fetchAll();
    }

    /**
     * Ajoute une ou plusieurs photos à la galerie d'un coffret prédéfini.
     *
     * @param int $predefinedBoxId
     * @param array $filenames Liste des noms de fichiers enregistrés dans uploads/boxes/
     * @return void
     */
    public function addGalleryImages(int $predefinedBoxId, array $filenames): void
    {
        if (empty($filenames)) {
            return;
        }

        $maxStmt = $this->db->prepare("SELECT COALESCE(MAX(sort_order), 0) FROM predefined_box_images WHERE predefined_box_id = :id");
        $maxStmt->execute([':id' => $predefinedBoxId]);
        $order = (int)$maxStmt->fetchColumn();

        $insertStmt = $this->db->prepare(
            "INSERT INTO predefined_box_images (predefined_box_id, image, sort_order, created_at)
             VALUES (:pb_id, :image, :sort_order, NOW())"
        );

        foreach ($filenames as $filename) {
            $clean = trim((string)$filename);
            if ($clean === '') {
                continue;
            }
            $order++;
            $insertStmt->execute([
                ':pb_id'      => $predefinedBoxId,
                ':image'      => $clean,
                ':sort_order' => $order,
            ]);
        }
    }

    /**
     * Récupère les noms de fichiers pour une sélection d'IDs d'images appartenant à un coffret.
     *
     * @param int $predefinedBoxId
     * @param array $imageIds
     * @return array Liste des noms de fichiers
     */
    public function getGalleryFilenamesByIds(int $predefinedBoxId, array $imageIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $imageIds), fn($id) => $id > 0)));
        if (empty($cleanIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $params = array_merge([$predefinedBoxId], $cleanIds);

        $selectStmt = $this->db->prepare(
            "SELECT image FROM predefined_box_images WHERE predefined_box_id = ? AND predefined_box_image_id IN ({$placeholders})"
        );
        $selectStmt->execute($params);
        return $selectStmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Supprime de la base des photos de galerie sélectionnées et retourne leurs noms de fichiers
     * pour permettre le nettoyage physique sur disque.
     *
     * @param int $predefinedBoxId
     * @param array $imageIds Liste d'identifiants predefined_box_image_id
     * @return array Liste des noms de fichiers supprimés
     */
    public function deleteGalleryImagesByIds(int $predefinedBoxId, array $imageIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $imageIds), fn($id) => $id > 0)));
        if (empty($cleanIds)) {
            return [];
        }

        $deletedFilenames = $this->getGalleryFilenamesByIds($predefinedBoxId, $cleanIds);

        if (!empty($deletedFilenames)) {
            $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
            $params = array_merge([$predefinedBoxId], $cleanIds);
            $deleteStmt = $this->db->prepare(
                "DELETE FROM predefined_box_images WHERE predefined_box_id = ? AND predefined_box_image_id IN ({$placeholders})"
            );
            $deleteStmt->execute($params);
        }

        return $deletedFilenames;
    }

    /**
     * Récupère la liste des pièces de Zouza et quantités d'un coffret prédéfini
     *
     * @param int $predefinedBoxId
     * @return array
     */
    public function getItems(int $predefinedBoxId): array
    {
        $sql = "SELECT pbi.predefined_box_item_id, pbi.predefined_box_id, pbi.product_id, pbi.quantite,
                       p.nom AS product_nom, p.slug AS product_slug, p.prix AS product_prix,
                       p.image AS product_image, p.image_2 AS product_image_2,
                       p.disponible AS product_disponible, p.is_piece AS product_is_piece,
                       c.nom AS category_name
                FROM predefined_box_items pbi
                INNER JOIN products p ON pbi.product_id = p.product_id
                LEFT JOIN categories c ON p.category_id = c.category_id
                WHERE pbi.predefined_box_id = :id
                ORDER BY p.nom ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $predefinedBoxId]);

        return $stmt->fetchAll();
    }

    /**
     * Calcule le prix total d'une composition en dinars tunisiens avec 3 décimales (ex: '15.600').
     * Calcule STRICTEMENT en arithmétique entière de millimes via Money (sans float).
     *
     * @param array $items Liste d'articles avec 'product_prix' ou 'prix' et 'quantite'
     * @return string Prix décimal formaté (ex: '15.600')
     */
    public function calculateTotalPrice(array $items): string
    {
        $totalMillimes = $this->calculateTotalPriceMillimes($items);
        return Money::millimesToDecimal($totalMillimes);
    }

    /**
     * Calcule le prix total d'une composition en millimes entiers (int).
     *
     * @param array $items
     * @return int Montant total en millimes (ex: 15600)
     */
    public function calculateTotalPriceMillimes(array $items): int
    {
        $totalMillimes = 0;
        foreach ($items as $item) {
            $unitPrice = $item['product_prix'] ?? $item['prix'] ?? '0.000';
            $qty = (int)($item['quantite'] ?? 0);
            if ($qty <= 0) {
                continue;
            }

            $unitMillimes = Money::decimalToMillimes($unitPrice);
            $totalMillimes += $unitMillimes * $qty;
        }

        return $totalMillimes;
    }

    /**
     * Valide de manière stricte la composition d'un coffret :
     * 1. Le format de boîte doit exister.
     * 2. Aucune quantité nulle, négative ou non entière.
     * 3. Aucun produit dupliqué.
     * 4. Chaque produit doit exister et être disponible (disponible = 1).
     * 5. La somme des quantités de pièces doit être EXACTEMENT égale à la capacité de la boîte.
     *
     * @param int $boxId Identifiant du format de boîte
     * @param array $rawItems Tableau sous forme [['product_id' => ..., 'quantite' => ...], ...]
     * @return array Tableau des items validés et enrichis
     * @throws InvalidArgumentException En cas de violation des règles
     */
    public function validateComposition(int $boxId, array $rawItems): array
    {
        // 1. Vérification du format de boîte
        if ($boxId <= 0) {
            throw new InvalidArgumentException("Format de boîte invalide.");
        }

        $boxStmt = $this->db->prepare("SELECT box_id, nom, capacite, prix, actif FROM boxes WHERE box_id = :box_id LIMIT 1");
        $boxStmt->execute([':box_id' => $boxId]);
        $box = $boxStmt->fetch();

        if (!$box) {
            throw new InvalidArgumentException("Le format de boîte sélectionné n'existe pas.");
        }

        $targetCapacity = (int)$box['capacite'];
        if ($targetCapacity <= 0) {
            throw new InvalidArgumentException("La capacité du format de boîte sélectionné est invalide.");
        }

        // 2. Nettoyage et vérification des doublons et des quantités
        if (empty($rawItems)) {
            throw new InvalidArgumentException("La composition du coffret ne peut pas être vide.");
        }

        $validatedItems = [];
        $seenProductIds = [];
        $totalPieces = 0;

        foreach ($rawItems as $entry) {
            $productId = isset($entry['product_id']) ? (int)$entry['product_id'] : 0;
            $quantiteRaw = $entry['quantite'] ?? 0;

            // Contrôle quantité entière et positive
            if (!is_numeric($quantiteRaw) || (int)$quantiteRaw != $quantiteRaw) {
                throw new InvalidArgumentException("Les quantités doivent être des nombres entiers.");
            }

            $quantite = (int)$quantiteRaw;
            if ($quantite <= 0) {
                throw new InvalidArgumentException("Chaque pièce incluse dans la composition doit avoir une quantité strictement positive.");
            }

            if ($productId <= 0) {
                throw new InvalidArgumentException("Identifiant de produit invalide.");
            }

            // Contrôle d'unicité (aucun doublon)
            if (isset($seenProductIds[$productId])) {
                throw new InvalidArgumentException("Le produit #{$productId} apparaît plusieurs fois dans la composition. Unifiez les quantités sur une seule ligne.");
            }
            $seenProductIds[$productId] = true;

            $totalPieces += $quantite;
            $validatedItems[] = [
                'product_id' => $productId,
                'quantite'   => $quantite,
            ];
        }

        // 3. Règle fondamentale : Somme des pièces == Capacité exacte de la boîte
        if ($totalPieces !== $targetCapacity) {
            throw new InvalidArgumentException(
                "Incohérence de capacité : la composition totalise {$totalPieces} pièce(s), alors que le format '{$box['nom']}' exige exactement {$targetCapacity} pièce(s)."
            );
        }

        // 4. Vérification de l'existence, de la qualification pièce et de la disponibilité de chaque produit
        $productStmt = $this->db->prepare("SELECT product_id, nom, prix, disponible, is_piece FROM products WHERE product_id = :id LIMIT 1");

        foreach ($validatedItems as &$item) {
            $productStmt->execute([':id' => $item['product_id']]);
            $product = $productStmt->fetch();

            if (!$product) {
                throw new InvalidArgumentException("Le produit #{$item['product_id']} est introuvable dans le catalogue.");
            }

            if ((int)$product['disponible'] !== 1) {
                throw new InvalidArgumentException(
                    "Le produit '{$product['nom']}' est actuellement marqué comme indisponible et ne peut pas être inclus dans un coffret prédéfini."
                );
            }

            if ((int)($product['is_piece'] ?? 0) !== 1) {
                throw new InvalidArgumentException(
                    "Le produit '{$product['nom']}' n'est pas qualifié comme pièce individuelle pour coffret."
                );
            }

            $item['nom']  = $product['nom'];
            $item['prix'] = $product['prix'];
        }
        unset($item);

        return $validatedItems;
    }

    /**
     * Enregistre un nouveau coffret prédéfini et sa composition
     * dans une transaction PDO atomique.
     *
     * @param array $data ['box_id', 'nom', 'description', 'image', 'actif']
     * @param array $items [['product_id' => X, 'quantite' => Y], ...]
     * @param array $galleryImages Liste optionnelle de noms de fichiers de galerie
     * @return int Identifiant du coffret créé
     * @throws Exception En cas d'erreur ou d'annulation
     */
    public function create(array $data, array $items, array $galleryImages = []): int
    {
        $nom         = trim($data['nom'] ?? '');
        $boxId       = (int)($data['box_id'] ?? 0);
        $description = isset($data['description']) && trim($data['description']) !== '' ? trim($data['description']) : null;
        $image       = !empty($data['image']) ? trim($data['image']) : null;
        $actif       = isset($data['actif']) ? (int)$data['actif'] : 1;

        if ($nom === '') {
            throw new InvalidArgumentException("Le nom du coffret est obligatoire.");
        }

        // 1. Valider la composition avant toute transaction
        $validatedItems = $this->validateComposition($boxId, $items);
        $slug = $this->generateSlug($nom);

        // 2. Transaction PDO atomique
        $shouldCommit = false;
        if (!$this->db->inTransaction()) {
            $this->db->beginTransaction();
            $shouldCommit = true;
        }

        try {
            $insertBoxSql = "INSERT INTO predefined_boxes (box_id, nom, slug, description, image, actif, created_at, updated_at)
                             VALUES (:box_id, :nom, :slug, :description, :image, :actif, NOW(), NOW())";

            $stmtBox = $this->db->prepare($insertBoxSql);
            $stmtBox->execute([
                ':box_id'      => $boxId,
                ':nom'         => $nom,
                ':slug'        => $slug,
                ':description' => $description,
                ':image'       => $image,
                ':actif'       => $actif,
            ]);

            $predefinedBoxId = (int)$this->db->lastInsertId();

            $insertItemSql = "INSERT INTO predefined_box_items (predefined_box_id, product_id, quantite)
                              VALUES (:box_id, :product_id, :quantite)";
            $stmtItem = $this->db->prepare($insertItemSql);

            foreach ($validatedItems as $item) {
                $stmtItem->execute([
                    ':box_id'     => $predefinedBoxId,
                    ':product_id' => $item['product_id'],
                    ':quantite'   => $item['quantite'],
                ]);
            }

            if (!empty($galleryImages)) {
                $this->addGalleryImages($predefinedBoxId, $galleryImages);
            }

            if ($shouldCommit) {
                $this->db->commit();
            }
            return $predefinedBoxId;
        } catch (Exception $e) {
            if ($shouldCommit && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Met à jour un coffret prédéfini existant, sa composition et sa galerie photos
     * dans une transaction PDO atomique.
     *
     * @param int $predefinedBoxId
     * @param array $data ['box_id', 'nom', 'description', 'image' (optionnel), 'actif']
     * @param array $items [['product_id' => X, 'quantite' => Y], ...]
     * @param array $addGalleryImages Nouvelles photos de galerie à ajouter
     * @param array $deleteGalleryIds IDs de photos de galerie à supprimer
     * @return bool
     * @throws Exception
     */
    public function update(
        int $predefinedBoxId,
        array $data,
        array $items,
        array $addGalleryImages = [],
        array $deleteGalleryIds = []
    ): bool {
        $existing = $this->getById($predefinedBoxId);
        if (!$existing) {
            throw new InvalidArgumentException("Coffret prédéfini introuvable (ID: {$predefinedBoxId}).");
        }

        $nom         = trim($data['nom'] ?? '');
        $boxId       = (int)($data['box_id'] ?? 0);
        $description = isset($data['description']) && trim($data['description']) !== '' ? trim($data['description']) : null;
        $actif       = isset($data['actif']) ? (int)$data['actif'] : 1;
        $hasImage    = array_key_exists('image', $data);

        if ($nom === '') {
            throw new InvalidArgumentException("Le nom du coffret est obligatoire.");
        }

        // Valider la composition
        $validatedItems = $this->validateComposition($boxId, $items);
        $slug = $this->generateSlug($nom, $predefinedBoxId);

        // Transaction PDO atomique
        $shouldCommit = false;
        if (!$this->db->inTransaction()) {
            $this->db->beginTransaction();
            $shouldCommit = true;
        }

        try {
            $sql = "UPDATE predefined_boxes
                    SET box_id = :box_id,
                        nom = :nom,
                        slug = :slug,
                        description = :description,
                        actif = :actif,
                        updated_at = NOW()";

            if ($hasImage) {
                $sql .= ", image = :image";
            }

            $sql .= " WHERE predefined_box_id = :id";

            $params = [
                ':box_id'      => $boxId,
                ':nom'         => $nom,
                ':slug'        => $slug,
                ':description' => $description,
                ':actif'       => $actif,
                ':id'          => $predefinedBoxId,
            ];

            if ($hasImage) {
                $params[':image'] = !empty($data['image']) ? trim($data['image']) : null;
            }

            $stmtBox = $this->db->prepare($sql);
            $stmtBox->execute($params);

            // Remplacement atomique de la composition
            $deleteItemsSql = "DELETE FROM predefined_box_items WHERE predefined_box_id = :id";
            $stmtDelete = $this->db->prepare($deleteItemsSql);
            $stmtDelete->execute([':id' => $predefinedBoxId]);

            $insertItemSql = "INSERT INTO predefined_box_items (predefined_box_id, product_id, quantite)
                              VALUES (:box_id, :product_id, :quantite)";
            $stmtItem = $this->db->prepare($insertItemSql);

            foreach ($validatedItems as $item) {
                $stmtItem->execute([
                    ':box_id'     => $predefinedBoxId,
                    ':product_id' => $item['product_id'],
                    ':quantite'   => $item['quantite'],
                ]);
            }

            if (!empty($deleteGalleryIds)) {
                $this->deleteGalleryImagesByIds($predefinedBoxId, $deleteGalleryIds);
            }

            if (!empty($addGalleryImages)) {
                $this->addGalleryImages($predefinedBoxId, $addGalleryImages);
            }

            if ($shouldCommit) {
                $this->db->commit();
            }
            return true;
        } catch (Exception $e) {
            if ($shouldCommit && $this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Supprime un coffret prédéfini de la base.
     * RÈGLE STRICTE : Si le coffret figure déjà dans des commandes passées,
     * la suppression physique est FORMELLEMENT INTERDITE afin de préserver l'historique.
     * Une exception explicite est alors levée pour inviter à la désactivation.
     *
     * @param int $predefinedBoxId
     * @return bool
     * @throws RuntimeException Si le coffret a déjà été commandé
     */
    public function delete(int $predefinedBoxId): bool
    {
        $box = $this->getById($predefinedBoxId);
        if (!$box) {
            return false;
        }

        // Vérifier si des commandes historiques référencent ce coffret prédéfini
        $checkStmt = $this->db->prepare("SELECT COUNT(*) FROM order_items WHERE predefined_box_id = :id");
        $checkStmt->execute([':id' => $predefinedBoxId]);
        $ordersCount = (int)$checkStmt->fetchColumn();

        if ($ordersCount > 0) {
            throw new RuntimeException(
                "Ce coffret prédéfini ne peut pas être supprimé car il figure dans {$ordersCount} commande(s) passée(s). " .
                "Pour préserver l'historique et les snapshots comptables, veuillez le désactiver au lieu de le supprimer."
            );
        }

        $sql = "DELETE FROM predefined_boxes WHERE predefined_box_id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $predefinedBoxId]);
    }

    /**
     * Bascule l'état actif/inactif d'un coffret prédéfini
     *
     * @param int $predefinedBoxId
     * @return bool
     */
    public function toggle(int $predefinedBoxId): bool
    {
        $sql = "UPDATE predefined_boxes SET actif = 1 - actif, updated_at = NOW() WHERE predefined_box_id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $predefinedBoxId]);
    }

    /**
     * Génère un slug URL unique pour un coffret prédéfini
     *
     * @param string $name
     * @param int|null $excludeId Identifiant à exclure (lors d'une modification)
     * @return string
     */
    public function generateSlug(string $name, ?int $excludeId = null): string
    {
        $slug = mb_strtolower(trim($name), 'UTF-8');
        $translits = [
            'à'=>'a', 'á'=>'a', 'â'=>'a', 'ã'=>'a', 'ä'=>'a', 'ç'=>'c',
            'è'=>'e', 'é'=>'e', 'ê'=>'e', 'ë'=>'e', 'ì'=>'i', 'í'=>'i',
            'î'=>'i', 'ï'=>'i', 'ñ'=>'n', 'ò'=>'o', 'ó'=>'o', 'ô'=>'o',
            'ö'=>'o', 'ù'=>'u', 'ú'=>'u', 'û'=>'u', 'ü'=>'u', 'ý'=>'y',
            'ÿ'=>'y', 'œ'=>'oe', 'æ'=>'ae'
        ];
        $slug = strtr($slug, $translits);
        $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug);
        $slug = trim($slug, '-');

        if ($slug === '') {
            $slug = 'coffret-predefini';
        }

        $originalSlug = $slug;
        $counter = 1;

        while ($this->slugExists($slug, $excludeId)) {
            $slug = $originalSlug . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Vérifie si un slug existe déjà dans predefined_boxes
     */
    private function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $sql = "SELECT COUNT(*) FROM predefined_boxes WHERE slug = :slug";
        $params = [':slug' => $slug];

        if ($excludeId !== null) {
            $sql .= " AND predefined_box_id != :exclude_id";
            $params[':exclude_id'] = $excludeId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Vérifie si un coffret et toutes ses pièces sont actuellement disponibles
     */
    private function checkItemsAvailability(array $items, int $boxActif, int $formatActif): bool
    {
        if ($boxActif !== 1 || $formatActif !== 1) {
            return false;
        }

        if (empty($items)) {
            return false;
        }

        foreach ($items as $item) {
            if ((int)($item['product_disponible'] ?? 0) !== 1) {
                return false;
            }
        }

        return true;
    }
}

