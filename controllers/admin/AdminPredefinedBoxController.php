<?php
/**
 * ZOUZA SHOP - Contrôleur d'Administration des Coffrets Prédéfinis
 *
 * Gère le cycle de vie des coffrets prédéfinis côté Back Office :
 * listing avec compositions et prix calculés, création atomique,
 * modification, bascule de statut et suppression sécurisée avec
 * protection stricte de l'historique des commandes.
 */

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../models/PredefinedBox.php';
require_once __DIR__ . '/../../models/Box.php';
require_once __DIR__ . '/../../models/Product.php';
require_once __DIR__ . '/../../core/Money.php';

class AdminPredefinedBoxController extends Controller
{
    private PredefinedBox $predefinedBoxModel;
    private Box $boxModel;
    private Product $productModel;

    // Configuration des téléversements d'images de coffrets
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    private const MAX_FILE_SIZE      = 5 * 1024 * 1024; // 5 Mo (adapté aux photos smartphone JPG/PNG/WEBP)

    public function __construct()
    {
        $this->requireAdmin();
        $this->predefinedBoxModel = new PredefinedBox();
        $this->boxModel           = new Box();
        $this->productModel       = new Product();
    }

    /**
     * Affiche la liste complète des coffrets prédéfinis
     */
    public function index(): void
    {
        $this->requireAdmin();

        $boxes = $this->predefinedBoxModel->getAll();

        $this->render('backoffice/predefined_boxes/index', [
            'pageTitle' => 'Coffrets Prédéfinis | ' . APP_NAME,
            'boxes'     => $boxes,
        ], 'admin');
    }

    /**
     * Affiche le formulaire de création d'un coffret prédéfini
     */
    public function create(): void
    {
        $this->requireAdmin();

        $boxFormats = $this->boxModel->getActive();
        $pieces     = $this->productModel->getAvailablePieces();
        $old        = Session::get('_admin_pb_old', []);
        unset($_SESSION['_admin_pb_old']);

        $this->render('backoffice/predefined_boxes/create', [
            'pageTitle'  => 'Créer un Coffret Prédéfini | ' . APP_NAME,
            'boxFormats' => $boxFormats,
            'pieces'     => $pieces,
            'old'        => $old,
        ], 'admin');
    }

    /**
     * Enregistre un nouveau coffret prédéfini et sa composition
     */
    public function store(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $nom         = trim($_POST['nom'] ?? '');
        $boxId       = (int)($_POST['box_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $actif       = isset($_POST['actif']) ? 1 : 0;
        $itemsRaw    = $_POST['items'] ?? [];

        // 1. Validation des champs de base
        if ($nom === '') {
            $_SESSION['_admin_pb_old'] = $_POST;
            Session::setFlash('error', 'Le nom du coffret prédéfini est obligatoire.');
            $this->redirect('/admin/predefined-boxes/create');
        }

        if (mb_strlen($nom) > 150) {
            $_SESSION['_admin_pb_old'] = $_POST;
            Session::setFlash('error', 'Le nom du coffret ne peut pas dépasser 150 caractères.');
            $this->redirect('/admin/predefined-boxes/create');
        }

        if ($boxId <= 0) {
            $_SESSION['_admin_pb_old'] = $_POST;
            Session::setFlash('error', 'Veuillez sélectionner un format de boîte valide.');
            $this->redirect('/admin/predefined-boxes/create');
        }

        $selectedFormat = $this->boxModel->getById($boxId);
        if (!$selectedFormat || (int)$selectedFormat['actif'] !== 1) {
            $_SESSION['_admin_pb_old'] = $_POST;
            Session::setFlash('error', 'Le format de boîte sélectionné n\'existe pas ou n\'est plus actif.');
            $this->redirect('/admin/predefined-boxes/create');
        }

        // 2. Préparation et extraction des pièces sélectionnées (quantité > 0)
        $compositionItems = [];
        if (is_array($itemsRaw)) {
            foreach ($itemsRaw as $productId => $qty) {
                $cleanQty = (int)$qty;
                if ($cleanQty > 0) {
                    $compositionItems[] = [
                        'product_id' => (int)$productId,
                        'quantite'   => $cleanQty,
                    ];
                }
            }
        }

        if (empty($compositionItems)) {
            $_SESSION['_admin_pb_old'] = $_POST;
            Session::setFlash('error', 'Veuillez composer le coffret en sélectionnant au moins une pièce de Zouza.');
            $this->redirect('/admin/predefined-boxes/create');
        }

        // 3. Téléversement optionnel de l'image principale et des photos de galerie
        $imageFilename = null;
        if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = $this->handleImageUpload($_FILES['image']);
            if (!$uploadResult['success']) {
                $_SESSION['_admin_pb_old'] = $_POST;
                Session::setFlash('error', $uploadResult['error']);
                $this->redirect('/admin/predefined-boxes/create');
            }
            $imageFilename = $uploadResult['filename'];
        }

        $galleryFilenames = [];
        if (!empty($_FILES['gallery_images'])) {
            $galleryResult = $this->handleMultipleGalleryUploads($_FILES['gallery_images']);
            if (!$galleryResult['success']) {
                $this->deletePhysicalImage($imageFilename);
                $_SESSION['_admin_pb_old'] = $_POST;
                Session::setFlash('error', $galleryResult['error']);
                $this->redirect('/admin/predefined-boxes/create');
            }
            $galleryFilenames = $galleryResult['filenames'];
        }

        // 4. Enregistrement transactionnel via le modèle
        try {
            $this->predefinedBoxModel->create([
                'box_id'      => $boxId,
                'nom'         => $nom,
                'description' => $description,
                'image'       => $imageFilename,
                'actif'       => $actif,
            ], $compositionItems, $galleryFilenames);

            unset($_SESSION['_admin_pb_old']);
            Session::setFlash('success', "Le coffret prédéfini '{$nom}' a été créé avec succès.");
            $this->redirect('/admin/predefined-boxes');
        } catch (Exception $e) {
            // Nettoyage des images orphelines en cas d'échec
            $this->deletePhysicalImage($imageFilename);
            $this->deletePhysicalImages($galleryFilenames);

            $_SESSION['_admin_pb_old'] = $_POST;
            Session::setFlash('error', $e->getMessage());
            $this->redirect('/admin/predefined-boxes/create');
        }
    }

    /**
     * Affiche le formulaire d'édition d'un coffret prédéfini existant
     */
    public function edit(): void
    {
        $this->requireAdmin();

        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            Session::setFlash('error', 'Identifiant de coffret prédéfini invalide.');
            $this->redirect('/admin/predefined-boxes');
        }

        $box = $this->predefinedBoxModel->getById($id);
        if (!$box) {
            Session::setFlash('error', 'Coffret prédéfini introuvable.');
            $this->redirect('/admin/predefined-boxes');
        }

        // Récupérer tous les formats de boîtes (y compris l'actuel s'il a été désactivé entre-temps)
        $allFormats = $this->boxModel->getAll();
        $pieces     = $this->productModel->getAvailablePieces();

        // Récupérer les anciennes valeurs soumises en cas d'erreur de validation
        $old = Session::get('_admin_pb_edit_old_' . $id, []);
        unset($_SESSION['_admin_pb_edit_old_' . $id]);

        // Indexer les quantités actuelles par product_id pour pré-remplissage rapide
        $currentQuantities = [];
        if (!empty($old['items']) && is_array($old['items'])) {
            foreach ($old['items'] as $pid => $qty) {
                $currentQuantities[(int)$pid] = (int)$qty;
            }
        } elseif (!empty($box['items'])) {
            foreach ($box['items'] as $it) {
                $currentQuantities[(int)$it['product_id']] = (int)$it['quantite'];
            }
        }

        $this->render('backoffice/predefined_boxes/edit', [
            'pageTitle'         => "Modifier {$box['nom']} | " . APP_NAME,
            'box'               => $box,
            'boxFormats'        => $allFormats,
            'pieces'            => $pieces,
            'currentQuantities' => $currentQuantities,
            'old'               => $old,
        ], 'admin');
    }

    /**
     * Met à jour un coffret prédéfini et sa composition
     */
    public function update(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $id          = (int)($_POST['id'] ?? 0);
        $nom         = trim($_POST['nom'] ?? '');
        $boxId       = (int)($_POST['box_id'] ?? 0);
        $description = trim($_POST['description'] ?? '');
        $actif       = isset($_POST['actif']) ? 1 : 0;
        $itemsRaw    = $_POST['items'] ?? [];

        if ($id <= 0) {
            Session::setFlash('error', 'Identifiant de coffret invalide.');
            $this->redirect('/admin/predefined-boxes');
        }

        $existing = $this->predefinedBoxModel->getById($id);
        if (!$existing) {
            Session::setFlash('error', 'Coffret prédéfini introuvable.');
            $this->redirect('/admin/predefined-boxes');
        }

        if ($nom === '') {
            $_SESSION['_admin_pb_edit_old_' . $id] = $_POST;
            Session::setFlash('error', 'Le nom du coffret prédéfini est obligatoire.');
            $this->redirect('/admin/predefined-boxes/edit?id=' . $id);
        }

        if (mb_strlen($nom) > 150) {
            $_SESSION['_admin_pb_edit_old_' . $id] = $_POST;
            Session::setFlash('error', 'Le nom du coffret ne peut pas dépasser 150 caractères.');
            $this->redirect('/admin/predefined-boxes/edit?id=' . $id);
        }

        if ($boxId <= 0) {
            $_SESSION['_admin_pb_edit_old_' . $id] = $_POST;
            Session::setFlash('error', 'Veuillez sélectionner un format de boîte valide.');
            $this->redirect('/admin/predefined-boxes/edit?id=' . $id);
        }

        // Extraction de la composition
        $compositionItems = [];
        if (is_array($itemsRaw)) {
            foreach ($itemsRaw as $productId => $qty) {
                $cleanQty = (int)$qty;
                if ($cleanQty > 0) {
                    $compositionItems[] = [
                        'product_id' => (int)$productId,
                        'quantite'   => $cleanQty,
                    ];
                }
            }
        }

        if (empty($compositionItems)) {
            $_SESSION['_admin_pb_edit_old_' . $id] = $_POST;
            Session::setFlash('error', 'La composition du coffret ne peut pas être vide.');
            $this->redirect('/admin/predefined-boxes/edit?id=' . $id);
        }

        // Données à mettre à jour
        $updateData = [
            'box_id'      => $boxId,
            'nom'         => $nom,
            'description' => $description,
            'actif'       => $actif,
        ];

        // Téléversement optionnel ou suppression de l'image de couverture
        $newUploadedImage = null;
        $oldCoverToDelete = null;
        if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = $this->handleImageUpload($_FILES['image']);
            if (!$uploadResult['success']) {
                $_SESSION['_admin_pb_edit_old_' . $id] = $_POST;
                Session::setFlash('error', $uploadResult['error']);
                $this->redirect('/admin/predefined-boxes/edit?id=' . $id);
            }
            $newUploadedImage = $uploadResult['filename'];
            $updateData['image'] = $newUploadedImage;
            if (!empty($existing['image'])) {
                $oldCoverToDelete = $existing['image'];
            }
        } elseif (!empty($_POST['remove_cover_image'])) {
            $updateData['image'] = null;
            if (!empty($existing['image'])) {
                $oldCoverToDelete = $existing['image'];
            }
        }

        // Téléversement multiple des nouvelles photos de galerie
        $newGalleryFilenames = [];
        if (!empty($_FILES['gallery_images'])) {
            $galleryResult = $this->handleMultipleGalleryUploads($_FILES['gallery_images']);
            if (!$galleryResult['success']) {
                $this->deletePhysicalImage($newUploadedImage);
                $_SESSION['_admin_pb_edit_old_' . $id] = $_POST;
                Session::setFlash('error', $galleryResult['error']);
                $this->redirect('/admin/predefined-boxes/edit?id=' . $id);
            }
            $newGalleryFilenames = $galleryResult['filenames'];
        }

        // Identification des photos de galerie existantes cochées pour suppression
        $deleteGalleryIds = [];
        if (!empty($_POST['delete_gallery_images']) && is_array($_POST['delete_gallery_images'])) {
            $deleteGalleryIds = array_map('intval', $_POST['delete_gallery_images']);
        }
        $galleryFilesToDelete = $this->predefinedBoxModel->getGalleryFilenamesByIds($id, $deleteGalleryIds);

        try {
            $this->predefinedBoxModel->update(
                $id,
                $updateData,
                $compositionItems,
                $newGalleryFilenames,
                $deleteGalleryIds
            );

            // Nettoyage physique après succès de la transaction BDD
            if ($oldCoverToDelete !== null && $oldCoverToDelete !== $newUploadedImage) {
                $this->deletePhysicalImage($oldCoverToDelete);
            }
            $this->deletePhysicalImages($galleryFilesToDelete);

            unset($_SESSION['_admin_pb_edit_old_' . $id]);
            Session::setFlash('success', "Le coffret prédéfini '{$nom}' a été mis à jour avec succès.");
            $this->redirect('/admin/predefined-boxes');
        } catch (Exception $e) {
            $this->deletePhysicalImage($newUploadedImage);
            $this->deletePhysicalImages($newGalleryFilenames);

            $_SESSION['_admin_pb_edit_old_' . $id] = $_POST;
            Session::setFlash('error', $e->getMessage());
            $this->redirect('/admin/predefined-boxes/edit?id=' . $id);
        }
    }

    /**
     * Bascule l'activation (actif / inactif) d'un coffret prédéfini
     */
    public function toggle(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Session::setFlash('error', 'Identifiant de coffret invalide.');
            $this->redirect('/admin/predefined-boxes');
        }

        $box = $this->predefinedBoxModel->getById($id);
        if (!$box) {
            Session::setFlash('error', 'Coffret introuvable.');
            $this->redirect('/admin/predefined-boxes');
        }

        $this->predefinedBoxModel->toggle($id);

        $newStatus = ((int)$box['actif'] === 1) ? 'désactivé (masqué aux clients)' : 'activé (visible dans la boutique)';
        Session::setFlash('success', "Le coffret '{$box['nom']}' a été {$newStatus}.");
        $this->redirect('/admin/predefined-boxes');
    }

    /**
     * Supprime un coffret prédéfini
     * Protégé contre la suppression physique si le coffret a déjà été commandé.
     */
    public function delete(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Session::setFlash('error', 'Identifiant de coffret invalide.');
            $this->redirect('/admin/predefined-boxes');
        }

        $box = $this->predefinedBoxModel->getById($id);
        if (!$box) {
            Session::setFlash('error', 'Coffret prédéfini introuvable.');
            $this->redirect('/admin/predefined-boxes');
        }

        try {
            $this->predefinedBoxModel->delete($id);

            $this->deletePhysicalImage($box['image'] ?? null);
            if (!empty($box['gallery_images'])) {
                $galleryNames = array_column($box['gallery_images'], 'image');
                $this->deletePhysicalImages($galleryNames);
            }

            Session::setFlash('success', "Le coffret prédéfini '{$box['nom']}' a été supprimé.");
        } catch (RuntimeException $e) {
            Session::setFlash('error', $e->getMessage());
        } catch (Exception $e) {
            Session::setFlash('error', "Impossible de supprimer ce coffret : " . $e->getMessage());
        }

        $this->redirect('/admin/predefined-boxes');
    }

    /**
     * Gère le téléversement multiple de photos pour la galerie d'un coffret prédéfini
     *
     * @param array $filesInput Tableau $_FILES['gallery_images']
     * @return array ['success' => bool, 'filenames' => string[], 'error' => ?string]
     */
    private function handleMultipleGalleryUploads(array $filesInput): array
    {
        if (!isset($filesInput['name']) || !is_array($filesInput['name'])) {
            return ['success' => true, 'filenames' => []];
        }

        $uploadedFilenames = [];
        $fileCount = count($filesInput['name']);

        for ($i = 0; $i < $fileCount; $i++) {
            $errorCode = $filesInput['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($errorCode === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $singleFile = [
                'name'     => $filesInput['name'][$i] ?? '',
                'type'     => $filesInput['type'][$i] ?? '',
                'tmp_name' => $filesInput['tmp_name'][$i] ?? '',
                'error'    => $errorCode,
                'size'     => $filesInput['size'][$i] ?? 0,
            ];

            $result = $this->handleImageUpload($singleFile);
            if (!$result['success']) {
                $this->deletePhysicalImages($uploadedFilenames);
                $safeName = htmlspecialchars(basename((string)$singleFile['name']), ENT_QUOTES, 'UTF-8');
                return [
                    'success'   => false,
                    'filenames' => [],
                    'error'     => "Photo « {$safeName} » : " . $result['error'],
                ];
            }

            $uploadedFilenames[] = $result['filename'];
        }

        return ['success' => true, 'filenames' => $uploadedFilenames];
    }

    /**
     * Gère la validation et le téléversement sécurisé d'une image
     */
    private function handleImageUpload(array $file): array
    {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Erreur lors du téléversement du fichier (code: ' . $file['error'] . ').'];
        }

        if ($file['size'] > self::MAX_FILE_SIZE) {
            return ['success' => false, 'error' => 'L\'image dépasse le poids maximal autorisé de 5 Mo.'];
        }

        $originalExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($originalExt, self::ALLOWED_EXTENSIONS, true)) {
            return ['success' => false, 'error' => 'Extension de fichier non autorisée. Formats acceptés : JPG, PNG, WEBP.'];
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
        $uniqueFilename = 'predefined_box_' . bin2hex(random_bytes(16)) . '.' . $safeExtension;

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
     * Supprime physiquement une liste d'images du dossier uploads/boxes/
     */
    private function deletePhysicalImages(array $filenames): void
    {
        foreach ($filenames as $filename) {
            $this->deletePhysicalImage($filename);
        }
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

