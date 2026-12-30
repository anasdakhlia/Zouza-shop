<?php
/**
 * ZOUZA SHOP - Modèle Boîte / Coffret Personnalisable (Box)
 *
 * Gère l'accès aux données des formats de boîtes configurables.
 * Utilise strictement des requêtes préparées via PDO.
 */

require_once __DIR__ . '/../core/Model.php';
require_once __DIR__ . '/../core/Money.php';

class Box extends Model
{
    /**
     * Récupère tous les formats de boîtes enregistrés
     *
     * @return array
     */
    public function getAll(): array
    {
        $sql = "SELECT b.box_id, b.nom, b.slug, b.description, b.capacite, b.prix,
                       b.image, b.image_2, b.actif, b.created_at, b.updated_at,
                       COUNT(oi.order_item_id) AS total_orders_count
                FROM boxes b
                LEFT JOIN order_items oi ON b.box_id = oi.box_id
                GROUP BY b.box_id
                ORDER BY b.capacite ASC, b.nom ASC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Récupère tous les formats de boîtes actifs (pour le configurateur client)
     *
     * @return array
     */
    public function getActive(): array
    {
        $locale = class_exists('Lang') ? Lang::current() : 'fr';
        $sql = "SELECT b.box_id,
                       COALESCE(NULLIF(bt.nom, ''), b.nom) AS nom,
                       COALESCE(NULLIF(bt.slug, ''), b.slug) AS slug,
                       COALESCE(NULLIF(bt.description, ''), b.description) AS description,
                       bt.seo_title, bt.meta_description, bt.alt_text,
                       b.capacite, b.prix, b.image, b.image_2, b.actif, b.created_at
                FROM boxes b
                LEFT JOIN box_translations bt ON bt.box_id = b.box_id AND bt.locale = :locale
                WHERE b.actif = 1
                ORDER BY b.capacite ASC, nom ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':locale' => $locale]);
        return $stmt->fetchAll();
    }

    /**
     * Recherche un format de boîte par son identifiant unique
     *
     * @param int $boxId
     * @return array|null
     */
    public function getById(int $boxId): ?array
    {
        $locale = class_exists('Lang') ? Lang::current() : 'fr';
        $sql = "SELECT b.box_id,
                       COALESCE(NULLIF(bt.nom, ''), b.nom) AS nom,
                       COALESCE(NULLIF(bt.slug, ''), b.slug) AS slug,
                       COALESCE(NULLIF(bt.description, ''), b.description) AS description,
                       bt.seo_title, bt.meta_description, bt.alt_text,
                       b.capacite, b.prix, b.image, b.image_2, b.actif, b.created_at, b.updated_at
                FROM boxes b
                LEFT JOIN box_translations bt ON bt.box_id = b.box_id AND bt.locale = :locale
                WHERE b.box_id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $boxId, ':locale' => $locale]);

        $box = $stmt->fetch();
        return $box ?: null;
    }

    /**
     * Recherche une boîte par son slug URL
     *
     * @param string $slug
     * @return array|null
     */
    public function getBySlug(string $slug): ?array
    {
        $locale = class_exists('Lang') ? Lang::current() : 'fr';
        $sql = "SELECT b.box_id,
                       COALESCE(NULLIF(bt.nom, ''), b.nom) AS nom,
                       COALESCE(NULLIF(bt.slug, ''), b.slug) AS slug,
                       COALESCE(NULLIF(bt.description, ''), b.description) AS description,
                       bt.seo_title, bt.meta_description, bt.alt_text,
                       b.capacite, b.prix, b.image, b.image_2, b.actif, b.created_at, b.updated_at
                FROM boxes b
                LEFT JOIN box_translations bt ON bt.box_id = b.box_id AND bt.locale = :locale
                WHERE bt.slug = :slug_loc OR b.slug = :slug_base
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $cleanSlug = trim($slug);
        $stmt->execute([':slug_loc' => $cleanSlug, ':slug_base' => $cleanSlug, ':locale' => $locale]);

        $box = $stmt->fetch();
        return $box ?: null;
    }

    /**
     * Crée un nouveau format de boîte
     *
     * @param array $data ['nom', 'description', 'capacite', 'image', 'image_2', 'actif']
     * @return int Identifiant de la boîte créée
     * @throws InvalidArgumentException Si la capacité n'est pas un entier strictement positif
     */
    public function create(array $data): int
    {
        $nom      = trim($data['nom'] ?? '');
        $capacite = (int)($data['capacite'] ?? 0);

        if ($capacite <= 0) {
            throw new InvalidArgumentException("La capacité du coffret doit être un nombre entier strictement positif ({$capacite} reçu).");
        }

        $slug        = $this->generateSlug($nom);
        $description = !empty($data['description']) ? trim($data['description']) : null;
        $prix        = Money::millimesToDecimal(max(0, Money::decimalToMillimes((string)($data['prix'] ?? '0.000'))));
        $image       = !empty($data['image']) ? trim($data['image']) : null;
        $image2      = !empty($data['image_2']) ? trim($data['image_2']) : null;
        $actif       = isset($data['actif']) ? (int)(bool)$data['actif'] : 1;

        $sql = "INSERT INTO boxes (nom, slug, description, capacite, prix, image, image_2, actif, created_at, updated_at)
                VALUES (:nom, :slug, :description, :capacite, :prix, :image, :image_2, :actif, NOW(), NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nom'         => $nom,
            ':slug'        => $slug,
            ':description' => $description,
            ':capacite'    => $capacite,
            ':prix'        => $prix,
            ':image'       => $image,
            ':image_2'     => $image2,
            ':actif'       => $actif,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Met à jour un format de boîte existant
     *
     * @param int $boxId
     * @param array $data ['nom', 'description', 'capacite', 'image', 'image_2', 'actif']
     * @return bool
     */
    public function update(int $boxId, array $data): bool
    {
        $nom      = trim($data['nom'] ?? '');
        $capacite = (int)($data['capacite'] ?? 0);

        if ($capacite <= 0) {
            throw new InvalidArgumentException("La capacité du coffret doit être un nombre entier strictement positif ({$capacite} reçu).");
        }

        $slug         = $this->generateSlug($nom, $boxId);
        $description  = !empty($data['description']) ? trim($data['description']) : null;
        $actif        = isset($data['actif']) ? (int)(bool)$data['actif'] : 1;
        $updatePrix   = array_key_exists('prix', $data);
        $updateImage  = array_key_exists('image', $data);
        $updateImage2 = array_key_exists('image_2', $data);

        $sql = "UPDATE boxes
                SET nom = :nom,
                    slug = :slug,
                    description = :description,
                    capacite = :capacite,
                    actif = :actif,
                    updated_at = NOW()";

        if ($updatePrix) {
            $sql .= ", prix = :prix";
        }
        if ($updateImage) {
            $sql .= ", image = :image";
        }
        if ($updateImage2) {
            $sql .= ", image_2 = :image_2";
        }

        $sql .= " WHERE box_id = :id";

        $params = [
            ':nom'         => $nom,
            ':slug'        => $slug,
            ':description' => $description,
            ':capacite'    => $capacite,
            ':actif'       => $actif,
            ':id'          => $boxId,
        ];

        if ($updatePrix) {
            $params[':prix'] = Money::millimesToDecimal(max(0, Money::decimalToMillimes((string)$data['prix'])));
        }

        if ($updateImage) {
            $params[':image'] = !empty($data['image']) ? trim($data['image']) : null;
        }
        if ($updateImage2) {
            $params[':image_2'] = !empty($data['image_2']) ? trim($data['image_2']) : null;
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Bascule l'état actif / inactif d'une boîte
     *
     * @param int $boxId
     * @return bool
     */
    public function toggleActive(int $boxId): bool
    {
        $sql = "UPDATE boxes SET actif = 1 - actif, updated_at = NOW() WHERE box_id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $boxId]);
    }

    /**
     * Supprime un format de boîte s'il n'est référencé dans aucune commande
     *
     * @param int $boxId
     * @return bool
     */
    public function delete(int $boxId): bool
    {
        if ($this->hasOrders($boxId)) {
            return false;
        }

        $sql = "DELETE FROM boxes WHERE box_id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $boxId]);
    }

    /**
     * Vérifie si un format de boîte est référencé dans l'historique des commandes
     *
     * @param int $boxId
     * @return bool
     */
    public function hasOrders(int $boxId): bool
    {
        $sql = "SELECT COUNT(*) FROM order_items WHERE box_id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $boxId]);

        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Génère un slug unique URL-friendly pour une boîte
     *
     * @param string $name
     * @param int|null $excludeId
     * @return string
     */
    public function generateSlug(string $name, ?int $excludeId = null): string
    {
        $slug = mb_strtolower(trim($name), 'UTF-8');
        $translits = [
            'à'=>'a', 'á'=>'a', 'â'=>'a', 'ã'=>'a', 'ä'=>'a', 'ç'=>'c',
            'è'=>'e', 'é'=>'e', 'ê'=>'e', 'ë'=>'e', 'ì'=>'i', 'í'=>'i',
            'î'=>'i', 'ï'=>'i', 'ñ'=>'n', 'ò'=>'o', 'ó'=>'o', 'ô'=>'o',
            'õ'=>'o', 'ö'=>'o', 'ù'=>'u', 'ú'=>'u', 'û'=>'u', 'ü'=>'u',
            'ý'=>'y', 'ÿ'=>'y',
        ];
        $slug = strtr($slug, $translits);
        $slug = preg_replace('/[^a-z0-9\-]/', '-', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');

        if (empty($slug)) {
            $slug = 'coffret-' . bin2hex(random_bytes(3));
        }

        $baseSlug = $slug;
        $counter = 1;

        while (true) {
            $sql = "SELECT box_id FROM boxes WHERE slug = :slug";
            if ($excludeId !== null) {
                $sql .= " AND box_id != :exclude_id";
            }
            $sql .= " LIMIT 1";

            $stmt = $this->db->prepare($sql);
            $params = [':slug' => $slug];
            if ($excludeId !== null) {
                $params[':exclude_id'] = $excludeId;
            }
            $stmt->execute($params);

            if (!$stmt->fetch()) {
                break;
            }

            $counter++;
            $slug = $baseSlug . '-' . $counter;
        }

        return $slug;
    }
}

