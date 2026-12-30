<?php
/**
 * ZOUZA SHOP - Modèle Produit
 *
 * Gère l'accès aux données des produits Zouza en base.
 * Utilise strictement des requêtes préparées via PDO.
 */

require_once __DIR__ . '/../core/Model.php';

class Product extends Model
{
    /**
     * Récupère tous les produits avec le nom de leur catégorie
     *
     * @return array
     */
    public function getAll(): array
    {
        $sql = "SELECT p.product_id, p.category_id, p.nom, p.slug, p.description,
                       p.prix, p.image, p.image_2, p.disponible, p.is_piece, p.created_at, p.updated_at,
                       c.nom AS category_name, c.slug AS category_slug
                FROM products p
                INNER JOIN categories c ON p.category_id = c.category_id
                ORDER BY p.product_id DESC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Récupère tous les produits disponibles (pour le catalogue public)
     *
     * @return array
     */
    public function getAvailable(): array
    {
        $locale = class_exists('Lang') ? Lang::current() : 'fr';
        $sql = "SELECT p.product_id, p.category_id,
                       COALESCE(NULLIF(pt.nom, ''), p.nom) AS nom,
                       COALESCE(NULLIF(pt.slug, ''), p.slug) AS slug,
                       COALESCE(NULLIF(pt.description, ''), p.description) AS description,
                       pt.seo_title, pt.meta_description, pt.alt_text,
                       p.prix, p.image, p.image_2, p.disponible, p.is_piece, p.created_at,
                       COALESCE(NULLIF(ct.nom, ''), c.nom) AS category_name,
                       COALESCE(NULLIF(ct.slug, ''), c.slug) AS category_slug
                FROM products p
                INNER JOIN categories c ON p.category_id = c.category_id
                LEFT JOIN product_translations pt ON pt.product_id = p.product_id AND pt.locale = :locale_p
                LEFT JOIN category_translations ct ON ct.category_id = c.category_id AND ct.locale = :locale_c
                WHERE p.disponible = 1
                ORDER BY p.product_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':locale_p' => $locale, ':locale_c' => $locale]);
        return $stmt->fetchAll();
    }

    /**
     * Récupère les produits d'une catégorie spécifique
     *
     * @param int $categoryId
     * @param bool $onlyAvailable Filtrer uniquement les produits disponibles
     * @return array
     */
    public function getByCategory(int $categoryId, bool $onlyAvailable = true): array
    {
        $sql = "SELECT p.product_id, p.category_id, p.nom, p.slug, p.description,
                       p.prix, p.image, p.image_2, p.disponible, p.is_piece, p.created_at,
                       c.nom AS category_name, c.slug AS category_slug
                FROM products p
                INNER JOIN categories c ON p.category_id = c.category_id
                WHERE p.category_id = :category_id";

        if ($onlyAvailable) {
            $sql .= " AND p.disponible = 1";
        }

        $sql .= " ORDER BY p.product_id DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':category_id' => $categoryId]);

        return $stmt->fetchAll();
    }

    /**
     * Recherche un produit par son identifiant unique
     *
     * @param int $productId
     * @return array|null
     */
    public function getById(int $productId): ?array
    {
        $locale = class_exists('Lang') ? Lang::current() : 'fr';
        $sql = "SELECT p.product_id, p.category_id,
                       COALESCE(NULLIF(pt.nom, ''), p.nom) AS nom,
                       COALESCE(NULLIF(pt.slug, ''), p.slug) AS slug,
                       COALESCE(NULLIF(pt.description, ''), p.description) AS description,
                       pt.seo_title, pt.meta_description, pt.alt_text,
                       p.prix, p.image, p.image_2, p.disponible, p.is_piece, p.created_at, p.updated_at,
                       COALESCE(NULLIF(ct.nom, ''), c.nom) AS category_name,
                       COALESCE(NULLIF(ct.slug, ''), c.slug) AS category_slug
                FROM products p
                INNER JOIN categories c ON p.category_id = c.category_id
                LEFT JOIN product_translations pt ON pt.product_id = p.product_id AND pt.locale = :locale_p
                LEFT JOIN category_translations ct ON ct.category_id = c.category_id AND ct.locale = :locale_c
                WHERE p.product_id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $productId, ':locale_p' => $locale, ':locale_c' => $locale]);

        $product = $stmt->fetch();
        return $product ?: null;
    }

    /**
     * Recherche un produit par son slug
     *
     * @param string $slug
     * @return array|null
     */
    public function getBySlug(string $slug): ?array
    {
        $locale = class_exists('Lang') ? Lang::current() : 'fr';
        $cleanSlug = trim($slug);
        $sql = "SELECT p.product_id, p.category_id,
                       COALESCE(NULLIF(pt.nom, ''), p.nom) AS nom,
                       COALESCE(NULLIF(pt.slug, ''), p.slug) AS slug,
                       COALESCE(NULLIF(pt.description, ''), p.description) AS description,
                       pt.seo_title, pt.meta_description, pt.alt_text,
                       p.prix, p.image, p.image_2, p.disponible, p.is_piece, p.created_at, p.updated_at,
                       COALESCE(NULLIF(ct.nom, ''), c.nom) AS category_name,
                       COALESCE(NULLIF(ct.slug, ''), c.slug) AS category_slug
                FROM products p
                INNER JOIN categories c ON p.category_id = c.category_id
                LEFT JOIN product_translations pt ON pt.product_id = p.product_id AND pt.locale = :locale_p
                LEFT JOIN category_translations ct ON ct.category_id = c.category_id AND ct.locale = :locale_c
                WHERE pt.slug = :slug_loc OR p.slug = :slug_base
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':slug_loc'  => $cleanSlug,
            ':slug_base' => $cleanSlug,
            ':locale_p'  => $locale,
            ':locale_c'  => $locale,
        ]);

        $product = $stmt->fetch();
        return $product ?: null;
    }

    /**
     * Crée un nouveau produit
     *
     * @param array $data ['category_id', 'nom', 'description', 'prix', 'image', 'image_2', 'disponible', 'is_piece']
     * @return int Identifiant du produit créé
     */
    public function create(array $data): int
    {
        $nom = trim($data['nom'] ?? '');
        $slug = $this->generateSlug($nom);
        $description = isset($data['description']) && trim($data['description']) !== ''
            ? trim($data['description'])
            : null;
        $image = !empty($data['image']) ? trim($data['image']) : null;
        $image2 = !empty($data['image_2']) ? trim($data['image_2']) : null;
        $disponible = isset($data['disponible']) ? (int)$data['disponible'] : 1;
        $isPiece = isset($data['is_piece']) && (int)$data['is_piece'] === 1 ? 1 : 0;
        $prix = (float)($data['prix'] ?? 0);

        $sql = "INSERT INTO products (category_id, nom, slug, description, prix, image, image_2, disponible, is_piece, created_at, updated_at)
                VALUES (:category_id, :nom, :slug, :description, :prix, :image, :image_2, :disponible, :is_piece, NOW(), NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':category_id' => (int)$data['category_id'],
            ':nom'         => $nom,
            ':slug'        => $slug,
            ':description' => $description,
            ':prix'        => $prix,
            ':image'       => $image,
            ':image_2'     => $image2,
            ':disponible'  => $disponible,
            ':is_piece'    => $isPiece,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Met à jour un produit existant
     *
     * @param int $productId
     * @param array $data
     * @return bool
     */
    public function update(int $productId, array $data): bool
    {
        $nom = trim($data['nom'] ?? '');
        $slug = $this->generateSlug($nom, $productId);
        $description = isset($data['description']) && trim($data['description']) !== ''
            ? trim($data['description'])
            : null;
        $disponible = isset($data['disponible']) ? (int)$data['disponible'] : 1;
        $prix = (float)($data['prix'] ?? 0);

        // Si une nouvelle image est spécifiée, on la met à jour, sinon on garde l'existante
        $updateImage   = array_key_exists('image', $data);
        $updateImage2  = array_key_exists('image_2', $data);
        $updateIsPiece = array_key_exists('is_piece', $data);

        $sql = "UPDATE products
                SET category_id = :category_id,
                    nom = :nom,
                    slug = :slug,
                    description = :description,
                    prix = :prix,
                    disponible = :disponible,
                    updated_at = NOW()";

        if ($updateImage) {
            $sql .= ", image = :image";
        }

        if ($updateImage2) {
            $sql .= ", image_2 = :image_2";
        }

        if ($updateIsPiece) {
            $sql .= ", is_piece = :is_piece";
        }

        $sql .= " WHERE product_id = :id";

        $params = [
            ':category_id' => (int)$data['category_id'],
            ':nom'         => $nom,
            ':slug'        => $slug,
            ':description' => $description,
            ':prix'        => $prix,
            ':disponible'  => $disponible,
            ':id'          => $productId,
        ];

        if ($updateImage) {
            $params[':image'] = !empty($data['image']) ? trim($data['image']) : null;
        }

        if ($updateImage2) {
            $params[':image_2'] = !empty($data['image_2']) ? trim($data['image_2']) : null;
        }

        if ($updateIsPiece) {
            $params[':is_piece'] = (int)$data['is_piece'] === 1 ? 1 : 0;
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Vérifie si un produit est référencé dans les commandes ou dans un coffret prédéfini
     * afin d'interdire sa suppression physique et préserver l'historique.
     *
     * @param int $productId
     * @return bool
     */
    public function hasOrdersOrPredefinedBoxes(int $productId): bool
    {
        if ($productId <= 0) {
            return false;
        }

        $stmtOrders = $this->db->prepare("SELECT COUNT(*) FROM order_items WHERE product_id = :id");
        $stmtOrders->execute([':id' => $productId]);
        if ((int)$stmtOrders->fetchColumn() > 0) {
            return true;
        }

        $stmtFlavors = $this->db->prepare("SELECT COUNT(*) FROM order_box_flavors WHERE product_id = :id");
        $stmtFlavors->execute([':id' => $productId]);
        if ((int)$stmtFlavors->fetchColumn() > 0) {
            return true;
        }

        $stmtPredefined = $this->db->prepare("SELECT COUNT(*) FROM predefined_box_items WHERE product_id = :id");
        $stmtPredefined->execute([':id' => $productId]);
        return (int)$stmtPredefined->fetchColumn() > 0;
    }

    /**
     * Supprime définitivement un produit de la base
     *
     * @param int $productId
     * @return bool
     */
    public function delete(int $productId): bool
    {
        $sql = "DELETE FROM products WHERE product_id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $productId]);
    }

    /**
     * Bascule la disponibilité d'un produit
     *
     * @param int $productId
     * @return bool
     */
    public function toggleAvailability(int $productId): bool
    {
        $sql = "UPDATE products SET disponible = 1 - disponible, updated_at = NOW() WHERE product_id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $productId]);
    }

    /**
     * Génère un slug URL-friendly unique pour un produit
     *
     * @param string $name
     * @param int|null $excludeId Identifiant à exclure de la vérification d'unicité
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
            ' '=>'-', '\''=>'-', '_'=>'-',
        ];
        $slug = strtr($slug, $translits);
        $slug = preg_replace('/[^a-z0-9\-]/', '', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');

        if ($slug === '') {
            $slug = 'produit';
        }

        $baseSlug = $slug;
        $counter = 1;

        while (true) {
            $sql = "SELECT product_id FROM products WHERE slug = :slug";
            $params = [':slug' => $slug];

            if ($excludeId !== null) {
                $sql .= " AND product_id != :exclude_id";
                $params[':exclude_id'] = $excludeId;
            }

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);

            if (!$stmt->fetch()) {
                break;
            }

            $counter++;
            $slug = $baseSlug . '-' . $counter;
        }

        return $slug;
    }

    /**
     * Compte le nombre total de produits enregistrés
     *
     * @return int
     */
    public function countAll(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM products");
        return (int)$stmt->fetchColumn();
    }

    /**
     * Compte le nombre de produits actuellement disponibles à la vente
     *
     * @return int
     */
    public function countAvailable(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM products WHERE disponible = 1");
        return (int)$stmt->fetchColumn();
    }

    /**
     * Recherche et filtre les produits avec pagination et tri sécurisé
     *
     * @param array $filters [
     *     'search'        => string,
     *     'category_id'   => int,
     *     'category_slug' => string,
     *     'availability'  => string ('1', '0', 'all'),
     *     'sort'          => string ('newest', 'price_asc', 'price_desc', 'name_asc')
     * ]
     * @param int $page Numéro de page courant (1-indexé)
     * @param int $perPage Nombre d'articles par page
     * @return array [
     *     'items'       => array,
     *     'total'       => int,
     *     'page'        => int,
     *     'per_page'    => int,
     *     'total_pages' => int
     * ]
     */
    public function searchAndFilter(array $filters = [], int $page = 1, int $perPage = 6): array
    {
        $page    = max(1, $page);
        $perPage = max(1, min(100, $perPage));

        $locale = class_exists('Lang') ? Lang::current() : 'fr';
        $where = [];
        $params = [':locale_p' => $locale, ':locale_c' => $locale];

        // 1. Recherche textuelle multi-champs (Nom, Description, Catégorie)
        $search = trim($filters['search'] ?? ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[] = "(COALESCE(NULLIF(pt.nom, ''), p.nom) LIKE :s1 OR COALESCE(NULLIF(pt.description, ''), p.description) LIKE :s2 OR COALESCE(NULLIF(ct.nom, ''), c.nom) LIKE :s3)";
            $searchVal = '%' . $search . '%';
            $params[':s1'] = $searchVal;
            $params[':s2'] = $searchVal;
            $params[':s3'] = $searchVal;
        }

        // 2. Filtrage par catégorie (par identifiant ou par slug)
        if (!empty($filters['category_id']) && (int)$filters['category_id'] > 0) {
            $where[] = "p.category_id = :cat_id";
            $params[':cat_id'] = (int)$filters['category_id'];
        } elseif (!empty($filters['category_slug'])) {
            $where[] = "(ct.slug = :cat_slug_loc OR c.slug = :cat_slug_base)";
            $cleanCatSlug = trim($filters['category_slug']);
            $params[':cat_slug_loc'] = $cleanCatSlug;
            $params[':cat_slug_base'] = $cleanCatSlug;
        }

        // 3. Filtrage par disponibilité
        $availability = $filters['availability'] ?? null;
        if ($availability === '1' || $availability === 'in_stock') {
            $where[] = "p.disponible = 1";
        } elseif ($availability === '0' || $availability === 'out_of_stock') {
            $where[] = "p.disponible = 0";
        } elseif ($availability === 'all') {
            // Aucun filtre : affiche disponibles et en rupture
        } else {
            // Par défaut dans le catalogue : uniquement les produits disponibles
            $where[] = "p.disponible = 1";
        }

        // 3b. Filtrage optionnel par qualification pièce individuelle
        if (isset($filters['is_piece']) && ($filters['is_piece'] === 1 || $filters['is_piece'] === '1')) {
            $where[] = "p.is_piece = 1";
        } elseif (isset($filters['is_piece']) && ($filters['is_piece'] === 0 || $filters['is_piece'] === '0')) {
            $where[] = "p.is_piece = 0";
        }

        $whereSql = !empty($where) ? ' WHERE ' . implode(' AND ', $where) : '';

        // 4. Calcul du nombre total d'enregistrements correspondants
        $countSql = "SELECT COUNT(*)
                     FROM products p
                     INNER JOIN categories c ON p.category_id = c.category_id
                     LEFT JOIN product_translations pt ON pt.product_id = p.product_id AND pt.locale = :locale_p
                     LEFT JOIN category_translations ct ON ct.category_id = c.category_id AND ct.locale = :locale_c
                     {$whereSql}";

        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute($params);
        $totalItems = (int)$countStmt->fetchColumn();

        $totalPages = max(1, (int)ceil($totalItems / $perPage));

        // Ajuster la page si hors limites et des éléments existent
        if ($page > $totalPages && $totalItems > 0) {
            $page = $totalPages;
        }

        $offset = ($page - 1) * $perPage;

        // 5. Tri validé par liste blanche stricte
        $allowedSorts = [
            'newest'     => 'p.product_id DESC',
            'price_asc'  => 'p.prix ASC, p.product_id DESC',
            'price_desc' => 'p.prix DESC, p.product_id DESC',
            'name_asc'   => 'p.nom ASC, p.product_id DESC',
            'name_desc'  => 'p.nom DESC, p.product_id DESC',
        ];
        $sortKey = $filters['sort'] ?? 'newest';
        $orderClause = $allowedSorts[$sortKey] ?? $allowedSorts['newest'];

        // 6. Récupération des données paginées
        $dataSql = "SELECT p.product_id, p.category_id,
                           COALESCE(NULLIF(pt.nom, ''), p.nom) AS nom,
                           COALESCE(NULLIF(pt.slug, ''), p.slug) AS slug,
                           COALESCE(NULLIF(pt.description, ''), p.description) AS description,
                           pt.seo_title, pt.meta_description, pt.alt_text,
                           p.prix, p.image, p.image_2, p.disponible, p.is_piece, p.created_at, p.updated_at,
                           COALESCE(NULLIF(ct.nom, ''), c.nom) AS category_name,
                           COALESCE(NULLIF(ct.slug, ''), c.slug) AS category_slug
                    FROM products p
                    INNER JOIN categories c ON p.category_id = c.category_id
                    LEFT JOIN product_translations pt ON pt.product_id = p.product_id AND pt.locale = :locale_p
                    LEFT JOIN category_translations ct ON ct.category_id = c.category_id AND ct.locale = :locale_c
                    {$whereSql}
                    ORDER BY {$orderClause}
                    LIMIT :limit OFFSET :offset";

        $dataStmt = $this->db->prepare($dataSql);
        foreach ($params as $key => $val) {
            $dataStmt->bindValue($key, $val);
        }
        $dataStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $dataStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $dataStmt->execute();

        $items = $dataStmt->fetchAll();

        return [
            'items'       => $items,
            'total'       => $totalItems,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    /**
     * Récupère les véritables pièces individuelles de Zouza (is_piece = 1)
     * destinées aux compositions de coffrets, avec prise en compte optionnelle
     * des filtres actifs du catalogue (catégorie, recherche, disponibilité, tri).
     * Sans filtre ($filters = []), retourne toutes les pièces disponibles (disponible = 1).
     *
     * @param array $filters Filtres optionnels ['category_id', 'category_slug', 'search', 'availability', 'sort']
     * @return array Liste des pièces correspondantes avec nom et slug de catégorie
     */
    public function getAvailablePieces(array $filters = []): array
    {
        $locale = class_exists('Lang') ? Lang::current() : 'fr';
        $where = ["p.is_piece = 1"];
        $params = [':locale_p' => $locale, ':locale_c' => $locale];

        // 1. Recherche textuelle multi-champs (Nom, Description, Catégorie)
        $search = trim($filters['search'] ?? ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[] = "(COALESCE(NULLIF(pt.nom, ''), p.nom) LIKE :s1 OR COALESCE(NULLIF(pt.description, ''), p.description) LIKE :s2 OR COALESCE(NULLIF(ct.nom, ''), c.nom) LIKE :s3)";
            $searchVal = '%' . $search . '%';
            $params[':s1'] = $searchVal;
            $params[':s2'] = $searchVal;
            $params[':s3'] = $searchVal;
        }

        // 2. Filtrage par catégorie (par identifiant category_id ou par slug)
        if (!empty($filters['category_id']) && (int)$filters['category_id'] > 0) {
            $where[] = "p.category_id = :cat_id";
            $params[':cat_id'] = (int)$filters['category_id'];
        } elseif (!empty($filters['category_slug'])) {
            $where[] = "(ct.slug = :cat_slug_loc OR c.slug = :cat_slug_base)";
            $cleanCatSlug = trim($filters['category_slug']);
            $params[':cat_slug_loc'] = $cleanCatSlug;
            $params[':cat_slug_base'] = $cleanCatSlug;
        }

        // 3. Filtrage par disponibilité (par défaut : uniquement disponible = 1)
        $availability = $filters['availability'] ?? 'available';
        if ($availability === '0' || $availability === 'out_of_stock') {
            $where[] = "p.disponible = 0";
        } elseif ($availability === 'all') {
            // Aucun filtre de disponibilité : affiche disponibles et en rupture
        } else {
            $where[] = "p.disponible = 1";
        }

        $whereSql = ' WHERE ' . implode(' AND ', $where);

        // 4. Tri validé par liste blanche stricte
        $allowedSorts = [
            'newest'     => 'p.product_id DESC',
            'price_asc'  => 'p.prix ASC, p.product_id DESC',
            'price_desc' => 'p.prix DESC, p.product_id DESC',
            'name_asc'   => 'p.nom ASC, p.product_id DESC',
            'name_desc'  => 'p.nom DESC, p.product_id DESC',
            'default'    => 'c.nom ASC, p.nom ASC',
        ];
        $sortKey = $filters['sort'] ?? 'default';
        $orderClause = $allowedSorts[$sortKey] ?? $allowedSorts['default'];

        $sql = "SELECT p.product_id, p.category_id,
                       COALESCE(NULLIF(pt.nom, ''), p.nom) AS nom,
                       COALESCE(NULLIF(pt.slug, ''), p.slug) AS slug,
                       COALESCE(NULLIF(pt.description, ''), p.description) AS description,
                       pt.seo_title, pt.meta_description, pt.alt_text,
                       p.prix, p.image, p.image_2, p.disponible, p.is_piece,
                       COALESCE(NULLIF(ct.nom, ''), c.nom) AS category_name,
                       COALESCE(NULLIF(ct.slug, ''), c.slug) AS category_slug
                FROM products p
                INNER JOIN categories c ON p.category_id = c.category_id
                LEFT JOIN product_translations pt ON pt.product_id = p.product_id AND pt.locale = :locale_p
                LEFT JOIN category_translations ct ON ct.category_id = c.category_id AND ct.locale = :locale_c
                {$whereSql}
                ORDER BY {$orderClause}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Vérifie si un produit est qualifié comme une véritable pièce individuelle
     *
     * @param int $productId
     * @return bool
     */
    public function isIndividualPiece(int $productId): bool
    {
        if ($productId <= 0) {
            return false;
        }
        $product = $this->getById($productId);
        return $product !== null && (int)($product['is_piece'] ?? 0) === 1;
    }
}
