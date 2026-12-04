<?php
/**
 * ZOUZA SHOP - Contrôleur d'Administration "À Propos & Atelier"
 *
 * Permet à l'administrateur de mettre à jour les informations de l'atelier
 * (identité, histoire, adresse, horaires, contact, consignes de retrait,
 * photo de l'atelier et réseaux sociaux).
 */

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/About.php';

class AdminAboutController extends Controller
{
    private About $aboutModel;

    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    private const MAX_FILE_SIZE      = 5 * 1024 * 1024; // 5 Mo

    public function __construct()
    {
        $this->requireAdmin();
        $this->aboutModel = new About();
    }

    /**
     * Affiche le formulaire de gestion des informations de l'atelier
     */
    public function index(): void
    {
        $this->requireAdmin();

        $atelier = $this->aboutModel->getInfo();
        $old     = $_SESSION['_about_old'] ?? [];
        $errors  = $_SESSION['_about_errors'] ?? [];
        unset($_SESSION['_about_old'], $_SESSION['_about_errors']);

        $this->render('backoffice/about/index', [
            'pageTitle' => 'Gestion À propos & Atelier | ' . APP_NAME,
            'atelier'   => $atelier,
            'old'       => $old,
            'errors'    => $errors,
        ], 'admin');
    }

    /**
     * Valide et enregistre les modifications de la fiche atelier
     */
    public function update(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $current = $this->aboutModel->getInfo();

        $nomAtelier          = trim($_POST['nom_atelier'] ?? '');
        $slogan              = trim($_POST['slogan'] ?? '');
        $histoire            = trim($_POST['histoire'] ?? '');
        $adresse             = trim($_POST['adresse'] ?? '');
        $ville               = trim($_POST['ville'] ?? '');
        $horaires            = trim($_POST['horaires'] ?? '');
        $telephone           = trim($_POST['telephone'] ?? '');
        $whatsapp            = trim($_POST['whatsapp'] ?? '');
        $email               = trim($_POST['email'] ?? '');
        $googleMapsUrl       = trim($_POST['google_maps_url'] ?? '');
        $instructionsRetrait = trim($_POST['instructions_retrait'] ?? '');
        $instagramUrl        = trim($_POST['instagram_url'] ?? '');
        $facebookUrl         = trim($_POST['facebook_url'] ?? '');
        $removeImage         = isset($_POST['remove_image']) && $_POST['remove_image'] === '1';

        $errors = [];

        if ($nomAtelier === '' || mb_strlen($nomAtelier) > 150) {
            $errors['nom_atelier'] = 'Le nom de l\'atelier est obligatoire (150 caractères max).';
        }
        if ($slogan === '' || mb_strlen($slogan) > 200) {
            $errors['slogan'] = 'Le slogan est obligatoire (200 caractères max).';
        }
        if ($histoire === '' || mb_strlen($histoire) > 5000) {
            $errors['histoire'] = 'Le texte de présentation est obligatoire (5000 caractères max).';
        }
        if ($adresse === '' || mb_strlen($adresse) > 255) {
            $errors['adresse'] = 'L\'adresse de l\'atelier est obligatoire (255 caractères max).';
        }
        if ($ville === '' || mb_strlen($ville) > 100) {
            $errors['ville'] = 'La ville / région est obligatoire (100 caractères max).';
        }
        if ($horaires === '' || mb_strlen($horaires) > 1000) {
            $errors['horaires'] = 'Les horaires d\'ouverture sont obligatoires (1000 caractères max).';
        }
        if ($telephone === '' || mb_strlen($telephone) > 30 || !preg_match('/^[+0-9\s\-()]{6,30}$/', $telephone)) {
            $errors['telephone'] = 'Veuillez saisir un numéro de téléphone valide (ex: 99324295 ou +216 99 324 295).';
        }
        if ($whatsapp !== '' && (mb_strlen($whatsapp) > 30 || !preg_match('/^[+0-9\s\-()]{6,30}$/', $whatsapp))) {
            $errors['whatsapp'] = 'Veuillez saisir un numéro WhatsApp valide.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
            $errors['email'] = 'Veuillez saisir une adresse email valide.';
        }
        if ($instructionsRetrait !== '' && mb_strlen($instructionsRetrait) > 2000) {
            $errors['instructions_retrait'] = 'Les instructions de retrait ne doivent pas dépasser 2000 caractères.';
        }

        foreach ([
            'google_maps_url' => $googleMapsUrl,
            'instagram_url'   => $instagramUrl,
            'facebook_url'    => $facebookUrl,
        ] as $field => $urlValue) {
            if ($urlValue !== '' && !$this->isSafeHttpUrl($urlValue, $field === 'google_maps_url' ? 500 : 255)) {
                $errors[$field] = 'Veuillez saisir une URL http:// ou https:// valide.';
            }
        }

        if (!empty($errors)) {
            $_SESSION['_about_old']    = $_POST;
            $_SESSION['_about_errors'] = $errors;
            Session::setFlash('error', 'Veuillez corriger les erreurs signalées dans le formulaire.');
            $this->redirect('/admin/about');
        }

        $updateData = [
            'nom_atelier'          => $nomAtelier,
            'slogan'               => $slogan,
            'histoire'             => $histoire,
            'adresse'              => $adresse,
            'ville'                => $ville,
            'horaires'             => $horaires,
            'telephone'            => $telephone,
            'whatsapp'             => $whatsapp,
            'email'                => $email,
            'google_maps_url'      => $googleMapsUrl,
            'instructions_retrait' => $instructionsRetrait,
            'instagram_url'        => $instagramUrl,
            'facebook_url'         => $facebookUrl,
        ];

        // Gestion de la photo de l'atelier (suppression physique uniquement après succès en base)
        $newUploadedImage = null;
        $oldImageToDelete = null;
        if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = $this->handleImageUpload($_FILES['image']);
            if (!$uploadResult['success']) {
                $_SESSION['_about_old'] = $_POST;
                Session::setFlash('error', $uploadResult['error']);
                $this->redirect('/admin/about');
            }
            $newUploadedImage = $uploadResult['filename'];
            $updateData['image'] = $newUploadedImage;
            if (!empty($current['image'])) {
                $oldImageToDelete = $current['image'];
            }
        } elseif ($removeImage && !empty($current['image'])) {
            $updateData['image'] = null;
            $oldImageToDelete = $current['image'];
        }

        try {
            $this->aboutModel->updateInfo($updateData);
            if ($oldImageToDelete !== null) {
                $this->deletePhysicalImage($oldImageToDelete);
            }
            Session::setFlash('success', 'Les informations de l\'atelier et la page À propos ont été mises à jour.');
        } catch (Throwable $e) {
            if ($newUploadedImage !== null) {
                $this->deletePhysicalImage($newUploadedImage);
            }
            error_log('Erreur mise à jour atelier_info : ' . $e->getMessage());
            Session::setFlash('error', 'Une erreur technique est survenue lors de l\'enregistrement.');
        }

        $this->redirect('/admin/about');
    }

    /**
     * Vérifie qu'une URL est valide et utilise uniquement HTTP/HTTPS
     */
    private function isSafeHttpUrl(string $url, int $maxLength): bool
    {
        if (mb_strlen($url) > $maxLength || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }

    /**
     * Téléversement sécurisé de la photo de l'atelier dans uploads/atelier/
     */
    private function handleImageUpload(array $file): array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Erreur lors du téléversement du fichier image.'];
        }

        if ($file['size'] > self::MAX_FILE_SIZE) {
            return ['success' => false, 'error' => 'L\'image ne doit pas dépasser 5 Mo.'];
        }

        $originalExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($originalExt, self::ALLOWED_EXTENSIONS, true)) {
            return ['success' => false, 'error' => 'Format d\'image non autorisé (formats acceptés : jpg, png, webp).'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $realMime = $finfo->file($file['tmp_name']);
        if (!in_array($realMime, self::ALLOWED_MIME_TYPES, true)) {
            return ['success' => false, 'error' => 'Le contenu du fichier n\'est pas une image authentique.'];
        }

        if (@getimagesize($file['tmp_name']) === false) {
            return ['success' => false, 'error' => 'Le fichier n\'est pas une image valide.'];
        }

        $safeExtension = ($originalExt === 'jpeg') ? 'jpg' : $originalExt;
        $uniqueFilename = 'atelier_' . bin2hex(random_bytes(16)) . '.' . $safeExtension;

        $uploadDir = __DIR__ . '/../../uploads/atelier/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $uniqueFilename)) {
            return ['success' => false, 'error' => 'Impossible de sauvegarder l\'image sur le serveur.'];
        }

        return ['success' => true, 'filename' => $uniqueFilename];
    }

    /**
     * Supprime physiquement l'ancienne image de l'atelier
     */
    private function deletePhysicalImage(?string $filename): void
    {
        if (empty($filename)) {
            return;
        }

        $cleanFilename = basename($filename);
        $filePath = __DIR__ . '/../../uploads/atelier/' . $cleanFilename;

        if (file_exists($filePath) && is_file($filePath)) {
            @unlink($filePath);
        }
    }
}
