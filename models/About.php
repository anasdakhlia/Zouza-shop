<?php
/**
 * ZOUZA SHOP - Modèle Informations Atelier & À Propos (About)
 *
 * Gère les informations publiques et pratiques de l'atelier artisanal
 * (histoire du projet, adresse, horaires, coordonnées, consignes de retrait,
 * photo et réseaux sociaux). Utilise exclusivement PDO avec requêtes préparées.
 */

require_once __DIR__ . '/../core/Model.php';

class About extends Model
{
    /**
     * Valeurs par défaut si la table atelier_info n'est pas encore initialisée
     *
     * @return array
     */
    public static function getDefaultInfo(): array
    {
        return [
            'atelier_id'           => null,
            'nom_atelier'          => 'Sweet Zouzza — By Cyrine',
            'slogan'               => 'Le goût qui fait la différence',
            'histoire'             => 'Depuis 2008, Sweet Zouzza — By Cyrine perpétue l\'art de la Zouza tunisienne faite maison avec passion et exigence. Chaque pièce est préparée à la commande dans notre atelier artisanal à Menzel Bouzelfa (Nabeul) à partir d\'ingrédients soigneusement sélectionnés : amandes torréfiées, pistaches fraîches, noisettes, caramel maison et chocolat fin.',
            'adresse'              => 'Menzel Bouzelfa',
            'ville'                => 'Nabeul, Tunisie',
            'horaires'             => 'Tous les jours sauf le lundi',
            'telephone'            => '99324295',
            'whatsapp'             => '21699324295',
            'email'                => 'sweetzouzza@gmail.com',
            'google_maps_url'      => null,
            'instructions_retrait' => 'Le retrait gratuit s\'effectue directement à notre atelier à Menzel Bouzelfa, Nabeul (ouvert tous les jours sauf le lundi). Après validation de votre commande, notre équipe vous contactera et vous enverra la localisation exacte (lien Google Maps) par WhatsApp au 99 324 295.',
            'image'                => null,
            'instagram_url'        => 'https://www.instagram.com/sweet_zouzza?utm_source=ig_web_button_share_sheet&evlk=ZDNlZDc0MzIxNw==',
            'facebook_url'         => 'https://www.facebook.com/profile.php?id=61566454193760',
            'updated_at'           => null,
        ];
    }

    /**
     * Récupère les informations de l'atelier depuis la base de données
     * avec repli sur les valeurs par défaut.
     *
     * @return array
     */
    public function getInfo(): array
    {
        $defaults = self::getDefaultInfo();

        try {
            $locale = class_exists('Lang') ? Lang::current() : 'fr';
            $sql = "SELECT a.atelier_id,
                           COALESCE(NULLIF(at.nom_atelier, ''), a.nom_atelier) AS nom_atelier,
                           COALESCE(NULLIF(at.slogan, ''), a.slogan) AS slogan,
                           COALESCE(NULLIF(at.histoire, ''), a.histoire) AS histoire,
                           a.adresse, a.ville,
                           COALESCE(NULLIF(at.horaires, ''), a.horaires) AS horaires,
                           a.telephone, a.whatsapp, a.email, a.google_maps_url,
                           COALESCE(NULLIF(at.instructions_retrait, ''), a.instructions_retrait) AS instructions_retrait,
                           a.image, a.instagram_url, a.facebook_url,
                           a.created_at, a.updated_at
                    FROM atelier_info a
                    LEFT JOIN atelier_translations at ON at.atelier_id = a.atelier_id AND at.locale = :locale
                    ORDER BY a.atelier_id ASC
                    LIMIT 1";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':locale' => $locale]);
            $row = $stmt->fetch();

            if ($row && is_array($row)) {
                return array_merge($defaults, $row);
            }
        } catch (Throwable $e) {
            error_log('About::getInfo fallback : ' . $e->getMessage());
        }

        return $defaults;
    }

    /**
     * Enregistre ou met à jour l'unique fiche d'informations de l'atelier
     *
     * @param array $data
     * @return bool
     */
    public function updateInfo(array $data): bool
    {
        $stmt = $this->db->query("SELECT atelier_id FROM atelier_info ORDER BY atelier_id ASC LIMIT 1");
        $existingId = $stmt->fetchColumn();

        $params = [
            ':nom_atelier'          => trim((string)($data['nom_atelier'] ?? '')),
            ':slogan'               => trim((string)($data['slogan'] ?? '')),
            ':histoire'             => trim((string)($data['histoire'] ?? '')),
            ':adresse'              => trim((string)($data['adresse'] ?? '')),
            ':ville'                => trim((string)($data['ville'] ?? '')),
            ':horaires'             => trim((string)($data['horaires'] ?? '')),
            ':telephone'            => trim((string)($data['telephone'] ?? '')),
            ':whatsapp'             => !empty($data['whatsapp']) ? trim((string)$data['whatsapp']) : null,
            ':email'                => mb_strtolower(trim((string)($data['email'] ?? ''))),
            ':google_maps_url'      => !empty($data['google_maps_url']) ? trim((string)$data['google_maps_url']) : null,
            ':instructions_retrait' => !empty($data['instructions_retrait']) ? trim((string)$data['instructions_retrait']) : null,
            ':instagram_url'        => !empty($data['instagram_url']) ? trim((string)$data['instagram_url']) : null,
            ':facebook_url'         => !empty($data['facebook_url']) ? trim((string)$data['facebook_url']) : null,
        ];

        if ($existingId) {
            $params[':id'] = (int)$existingId;
            $imageSql = array_key_exists('image', $data) ? ', image = :image' : '';
            if (array_key_exists('image', $data)) {
                $params[':image'] = $data['image'] !== null && $data['image'] !== '' ? trim((string)$data['image']) : null;
            }

            $sql = "UPDATE atelier_info
                    SET nom_atelier = :nom_atelier,
                        slogan = :slogan,
                        histoire = :histoire,
                        adresse = :adresse,
                        ville = :ville,
                        horaires = :horaires,
                        telephone = :telephone,
                        whatsapp = :whatsapp,
                        email = :email,
                        google_maps_url = :google_maps_url,
                        instructions_retrait = :instructions_retrait,
                        instagram_url = :instagram_url,
                        facebook_url = :facebook_url
                        {$imageSql},
                        updated_at = NOW()
                    WHERE atelier_id = :id";

            $updateStmt = $this->db->prepare($sql);
            return $updateStmt->execute($params);
        }

        $params[':image'] = !empty($data['image']) ? trim((string)$data['image']) : null;

        $sql = "INSERT INTO atelier_info (
                    nom_atelier, slogan, histoire, adresse, ville,
                    horaires, telephone, whatsapp, email, google_maps_url,
                    instructions_retrait, image, instagram_url, facebook_url,
                    created_at, updated_at
                ) VALUES (
                    :nom_atelier, :slogan, :histoire, :adresse, :ville,
                    :horaires, :telephone, :whatsapp, :email, :google_maps_url,
                    :instructions_retrait, :image, :instagram_url, :facebook_url,
                    NOW(), NOW()
                )";

        $insertStmt = $this->db->prepare($sql);
        return $insertStmt->execute($params);
    }

    /**
     * Normalise un numéro WhatsApp vers des chiffres internationaux (ex: 99324295 -> 21699324295)
     *
     * @param string|null $rawPhone
     * @return string
     */
    public static function formatWhatsappNumber(?string $rawPhone): string
    {
        $digits = preg_replace('/\D+/', '', (string)($rawPhone ?? ''));
        if ($digits === '') {
            return '';
        }

        if (strlen($digits) === 8) {
            return '216' . $digits;
        }

        return $digits;
    }

    /**
     * Formate un numéro WhatsApp/téléphone pour affichage lisible (ex: 99 324 295)
     */
    public static function formatDisplayPhone(?string $rawPhone): string
    {
        $digits = preg_replace('/\D+/', '', (string)($rawPhone ?? '')) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '216') && strlen($digits) === 11) {
            $local = substr($digits, 3);
            return substr($local, 0, 2) . ' ' . substr($local, 2, 3) . ' ' . substr($local, 5, 3);
        }

        if (strlen($digits) === 8) {
            return substr($digits, 0, 2) . ' ' . substr($digits, 2, 3) . ' ' . substr($digits, 5, 3);
        }

        return trim((string)$rawPhone);
    }

    /**
     * Valide et nettoie une URL externe http/https (réseaux sociaux)
     */
    public static function sanitizeExternalUrl(?string $rawUrl): string
    {
        $url = trim((string)($rawUrl ?? ''));
        if ($url === '' || mb_strlen($url) > 500) {
            return '';
        }

        if (stripos($url, 'http://') !== 0 && stripos($url, 'https://') !== 0) {
            return '';
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false ? $url : '';
    }
}
