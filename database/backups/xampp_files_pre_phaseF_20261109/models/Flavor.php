<?php
/**
 * ZOUZA SHOP - Modèle Saveur de Zouza (Flavor)
 *
 * Gère le catalogue des parfums/saveurs individuels de Zouza et leurs prix unitaires.
 * Utilise strictement la classe Money pour la validation des prix sans type float.
 * Utilise strictement des requêtes préparées via PDO.
 */

require_once __DIR__ . '/../core/Model.php';
require_once __DIR__ . '/../core/Money.php';

class Flavor extends Model
{
    /**
     * Récupère toutes les saveurs de Zouza enregistrées
     *
     * @return array
     */
    public function getAll(): array
    {
        $sql = "SELECT f.flavor_id, f.nom, f.slug, f.description, f.prix_unitaire,
                       f.image, f.disponible, f.created_at, f.updated_at,
                       COUNT(obf.order_box_flavor_id) AS total_orders_count
                FROM flavors f
                LEFT JOIN order_box_flavors obf ON f.flavor_id = obf.flavor_id
                GROUP BY f.flavor_id
                ORDER BY f.nom ASC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Récupère toutes les saveurs disponibles à la vente (pour le configurateur)
     *
     * @return array
     */
    public function getAvailable(): array
    {
        $sql = "SELECT flavor_id, nom, slug, description, prix_unitaire, image, disponible, created_at
                FROM flavors
                WHERE disponible = 1
                ORDER BY nom ASC";

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Recherche une saveur par son identifiant unique
     *
     * @param int $flavorId
     * @return array|null
     */
    public function getById(int $flavorId): ?array
    {
        $sql = "SELECT flavor_id, nom, slug, description, prix_unitaire, image, disponible, created_at, updated_at
                FROM flavors
                WHERE flavor_id = :id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $flavorId]);

        $flavor = $stmt->fetch();
        return $flavor ?: null;
    }

    /**
     * Recherche une saveur par son slug URL
     *
     * @param string $slug
     * @return array|null
     */
    public function getBySlug(string $slug): ?array
    {
        $sql = "SELECT flavor_id, nom, slug, description, prix_unitaire, image, disponible, created_at, updated_at
                FROM flavors
                WHERE slug = :slug
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':slug' => trim($slug)]);

        $flavor = $stmt->fetch();
        return $flavor ?: null;
    }

    /**
     * Crée une nouvelle saveur avec validation stricte du prix unitaire (sans float)
     *
     * @param array $data ['nom', 'description', 'prix_unitaire', 'image', 'disponible']
     * @return int Identifiant de la saveur créée
     * @throws InvalidArgumentException Si le prix unitaire est invalide
     */
    public function create(array $data): int
    {
        $nom = trim($data['nom'] ?? '');

        // Validation stricte du prix en millimes entiers via Money
        $prixRaw = trim((string)($data['prix_unitaire'] ?? ''));
        $prixMillimes = Money::decimalToMillimes($prixRaw);
        if ($prixMillimes < 0) {
            throw new InvalidArgumentException("Le prix unitaire ne peut pas être négatif.");
        }
        $prixDecimal = Money::millimesToDecimal($prixMillimes);

        $slug        = $this->generateSlug($nom);
        $description = !empty($data['description']) ? trim($data['description']) : null;
        $image       = !empty($data['image']) ? trim($data['image']) : null;
        $disponible  = isset($data['disponible']) ? (int)(bool)$data['disponible'] : 1;

        $sql = "INSERT INTO flavors (nom, slug, description, prix_unitaire, image, disponible, created_at, updated_at)
                VALUES (:nom, :slug, :description, :prix_unitaire, :image, :disponible, NOW(), NOW())";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':nom'           => $nom,
            ':slug'          => $slug,
            ':description'   => $description,
            ':prix_unitaire' => $prixDecimal,
            ':image'         => $image,
            ':disponible'    => $disponible,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Met à jour une saveur existante
     *
     * @param int $flavorId
     * @param array $data ['nom', 'description', 'prix_unitaire', 'image', 'disponible']
     * @return bool
     */
    public function update(int $flavorId, array $data): bool
    {
        $nom = trim($data['nom'] ?? '');

        // Validation stricte du prix en millimes entiers via Money
        $prixRaw = trim((string)($data['prix_unitaire'] ?? ''));
        $prixMillimes = Money::decimalToMillimes($prixRaw);
        if ($prixMillimes < 0) {
            throw new InvalidArgumentException("Le prix unitaire ne peut pas être négatif.");
        }
        $prixDecimal = Money::millimesToDecimal($prixMillimes);

        $slug        = $this->generateSlug($nom, $flavorId);
        $description = !empty($data['description']) ? trim($data['description']) : null;
        $disponible  = isset($data['disponible']) ? (int)(bool)$data['disponible'] : 1;
        $updateImage = array_key_exists('image', $data);

        $sql = "UPDATE flavors
                SET nom = :nom,
                    slug = :slug,
                    description = :description,
                    prix_unitaire = :prix_unitaire,
                    disponible = :disponible,
                    updated_at = NOW()";

        if ($updateImage) {
            $sql .= ", image = :image";
        }

        $sql .= " WHERE flavor_id = :id";

        $params = [
            ':nom'           => $nom,
            ':slug'          => $slug,
            ':description'   => $description,
            ':prix_unitaire' => $prixDecimal,
            ':disponible'    => $disponible,
            ':id'            => $flavorId,
        ];

        if ($updateImage) {
            $params[':image'] = !empty($data['image']) ? trim($data['image']) : null;
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Bascule la disponibilité d'une saveur
     *
     * @param int $flavorId
     * @return bool
     */
    public function toggleAvailable(int $flavorId): bool
    {
        $sql = "UPDATE flavors SET disponible = 1 - disponible, updated_at = NOW() WHERE flavor_id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $flavorId]);
    }

    /**
     * Supprime une saveur si elle n'est référencée dans aucune commande
     *
     * @param int $flavorId
     * @return bool
     */
    public function delete(int $flavorId): bool
    {
        if ($this->hasOrders($flavorId)) {
            return false;
        }

        $sql = "DELETE FROM flavors WHERE flavor_id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':id' => $flavorId]);
    }

    /**
     * Vérifie si une saveur est référencée dans des commandes passées
     *
     * @param int $flavorId
     * @return bool
     */
    public function hasOrders(int $flavorId): bool
    {
        $sql = "SELECT COUNT(*) FROM order_box_flavors WHERE flavor_id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $flavorId]);

        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Génère un slug unique URL-friendly pour une saveur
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
            $slug = 'saveur-' . bin2hex(random_bytes(3));
        }

        $baseSlug = $slug;
        $counter = 1;

        while (true) {
            $sql = "SELECT flavor_id FROM flavors WHERE slug = :slug";
            if ($excludeId !== null) {
                $sql .= " AND flavor_id != :exclude_id";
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

