<?php
/**
 * ZOUZA SHOP - Contrôleur d'Administration des Boîtes / Coffrets Personnalisables
 *
 * Gère le cycle de vie des formats de boîtes côté Back Office :
 * listing, création, modification, bascule d'activation et suppression sécurisée.
 * Les capacités sont 100% dynamiques et configurées par l'administrateur.
 */

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/Box.php';

class AdminBoxController extends Controller
{
    private Box $boxModel;

    // Configuration des téléversements d'images de coffrets
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    private const MAX_FILE_SIZE      = 2 * 1024 * 1024; // 2 Mo

    public function __construct()
    {
        $this->requireAdmin();
        $this->boxModel = new Box();
    }

    /**
     * Affiche la liste des formats de coffrets
     */
    public function index(): void
    {
        $this->requireAdmin();

        $boxes = $this->boxModel->getAll();

        $this->render('backoffice/boxes/index', [
            'pageTitle' => 'Gestion des Formats de Boîtes | ' . APP_NAME,
            'boxes'     => $boxes,
        ], 'admin');
    }

    /**
     * Affiche le formulaire de création d'une boîte
     */
    public function create(): void
    {
        $this->requireAdmin();

        $this->render('backoffice/boxes/create', [
            'pageTitle' => 'Ajouter un Format de Boîte | ' . APP_NAME,
        ], 'admin');
    }

    /**
     * Traite l'enregistrement d'une nouvelle boîte
     */
    public function store(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $nom         = trim($_POST['nom'] ?? '');
        $capaciteRaw = trim($_POST['capacite'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $actif       = isset($_POST['actif']) ? 1 : 0;

        // 1. Validations métier
        if ($nom === '') {
            Session::setFlash('error', 'Le nom du coffret est obligatoire.');
            $this->redirect('/admin/boxes/create');
        }

        if (mb_strlen($nom) > 120) {
            Session::setFlash('error', 'Le nom du coffret ne peut pas dépasser 120 caractères.');
            $this->redirect('/admin/boxes/create');
        }

        if (!ctype_digit($capaciteRaw) || (int)$capaciteRaw <= 0) {
            Session::setFlash('error', 'La capacité doit être un nombre entier strictement positif (ex: 6, 8, 12, 24).');
            $this->redirect('/admin/boxes/create');
        }
        $capacite = (int)$capaciteRaw;

        // 2. Téléversement sécurisé de l'image (si fournie)
        $imageFilename = null;
        if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = $this->handleImageUpload($_FILES['image']);
            if (!$uploadResult['success']) {
                Session::setFlash('error', $uploadResult['error']);
                $this->redirect('/admin/boxes/create');
            }
            $imageFilename = $uploadResult['filename'];
        }

        try {
            $this->boxModel->create([
                'nom'         => $nom,
                'description' => $description,
                'capacite'    => $capacite,
                'image'       => $imageFilename,
                'actif'       => $actif,
            ]);

            Session::setFlash('success', "Le format de boîte '{$nom}' ({$capacite} pièces) a été créé avec succès.");
            $this->redirect('/admin/boxes');
        } catch (Throwable $e) {
            error_log('Erreur création boîte : ' . $e->getMessage());
            Session::setFlash('error', 'Une erreur est survenue lors de l\'enregistrement de la boîte.');
            $this->redirect('/admin/boxes/create');
        }
    }

    /**
     * Affiche le formulaire de modification d'une boîte
     */
    public function edit(): void
    {
        $this->requireAdmin();

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            Session::setFlash('error', 'Identifiant de boîte invalide.');
            $this->redirect('/admin/boxes');
        }

        $box = $this->boxModel->getById($id);
        if (!$box) {
            Session::setFlash('error', 'Format de boîte introuvable.');
            $this->redirect('/admin/boxes');
        }

        $this->render('backoffice/boxes/edit', [
            'pageTitle' => 'Modifier le Format : ' . $box['nom'] . ' | ' . APP_NAME,
            'box'       => $box,
        ], 'admin');
    }

    /**
     * Traite la mise à jour d'un format de boîte
     */
    public function update(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            Session::setFlash('error', 'Identifiant de boîte invalide.');
            $this->redirect('/admin/boxes');
        }

        $box = $this->boxModel->getById($id);
        if (!$box) {
            Session::setFlash('error', 'Format de boîte introuvable.');
            $this->redirect('/admin/boxes');
        }

        $nom         = trim($_POST['nom'] ?? '');
        $capaciteRaw = trim($_POST['capacite'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $actif       = isset($_POST['actif']) ? 1 : 0;

        if ($nom === '') {
            Session::setFlash('error', 'Le nom du coffret est obligatoire.');
            $this->redirect('/admin/boxes/edit?id=' . $id);
        }

        if (mb_strlen($nom) > 120) {
            Session::setFlash('error', 'Le nom du coffret ne peut pas dépasser 120 caractères.');
            $this->redirect('/admin/boxes/edit?id=' . $id);
        }

        if (!ctype_digit($capaciteRaw) || (int)$capaciteRaw <= 0) {
            Session::setFlash('error', 'La capacité doit être un nombre entier strictement positif (ex: 6, 8, 12, 24).');
            $this->redirect('/admin/boxes/edit?id=' . $id);
        }
        $capacite = (int)$capaciteRaw;

        $updateData = [
            'nom'         => $nom,
            'description' => $description,
            'capacite'    => $capacite,
            'actif'       => $actif,
        ];

        // Téléversement d'une nouvelle image si fournie
        if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = $this->handleImageUpload($_FILES['image']);
            if (!$uploadResult['success']) {
                Session::setFlash('error', $uploadResult['error']);
                $this->redirect('/admin/boxes/edit?id=' . $id);
            }

            // Suppression de l'ancienne image si présente
            $this->deletePhysicalImage($box['image']);
            $updateData['image'] = $uploadResult['filename'];
        }

        try {
            $this->boxModel->update($id, $updateData);
            Session::setFlash('success', "Le format de boîte '{$nom}' a été mis à jour avec succès.");
            $this->redirect('/admin/boxes');
        } catch (Throwable $e) {
            error_log('Erreur modification boîte : ' . $e->getMessage());
            Session::setFlash('error', 'Une erreur est survenue lors de la mise à jour.');
            $this->redirect('/admin/boxes/edit?id=' . $id);
        }
    }

    /**
     * Bascule l'activation d'un format de boîte
     */
    public function toggle(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            Session::setFlash('error', 'Identifiant de boîte invalide.');
            $this->redirect('/admin/boxes');
        }

        $box = $this->boxModel->getById($id);
        if (!$box) {
            Session::setFlash('error', 'Format de boîte introuvable.');
            $this->redirect('/admin/boxes');
        }

        $this->boxModel->toggleActive($id);
        $newStatus = (int)$box['actif'] === 1 ? 'désactivé' : 'activé';
        Session::setFlash('success', "Le format '{$box['nom']}' a été {$newStatus}.");
        $this->redirect('/admin/boxes');
    }

    /**
     * Supprime un format de boîte s'il n'est lié à aucune commande
     */
    public function delete(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            Session::setFlash('error', 'Identifiant de boîte invalide.');
            $this->redirect('/admin/boxes');
        }

        $box = $this->boxModel->getById($id);
        if (!$box) {
            Session::setFlash('error', 'Format de boîte introuvable.');
            $this->redirect('/admin/boxes');
        }

        if ($this->boxModel->hasOrders($id)) {
            Session::setFlash('error', "Impossible de supprimer le format '{$box['nom']}' car des commandes y font référence. Vous pouvez le désactiver pour ne plus le proposer aux clients.");
            $this->redirect('/admin/boxes');
        }

        try {
            $this->deletePhysicalImage($box['image']);
            $this->boxModel->delete($id);
            Session::setFlash('success', "Le format de boîte '{$box['nom']}' a été supprimé.");
        } catch (Throwable $e) {
            error_log('Erreur suppression boîte : ' . $e->getMessage());
            Session::setFlash('error', 'Une erreur technique empêche la suppression.');
        }

        $this->redirect('/admin/boxes');
    }

    /**
     * Téléversement sécurisé d'image de boîte
     */
    private function handleImageUpload(array $file): array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Erreur lors du téléversement du fichier image.'];
        }

        if ($file['size'] > self::MAX_FILE_SIZE) {
            return ['success' => false, 'error' => 'L\'image ne doit pas dépasser 2 Mo.'];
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
        $uniqueFilename = 'box_' . bin2hex(random_bytes(16)) . '.' . $safeExtension;

        $uploadDir = __DIR__ . '/../../uploads/boxes/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $uniqueFilename)) {
            return ['success' => false, 'error' => 'Impossible de sauvegarder l\'image sur le serveur.'];
        }

        return ['success' => true, 'filename' => $uniqueFilename];
    }

    /**
     * Supprime physiquement une image du dossier uploads/boxes/
     */
    private function deletePhysicalImage(?string $filename): void
    {
        if (empty($filename)) {
            return;
        }

        $cleanFilename = basename($filename);
        $filePath = __DIR__ . '/../../uploads/boxes/' . $cleanFilename;

        if (file_exists($filePath) && is_file($filePath)) {
            @unlink($filePath);
        }
    }
}

