<?php
/**
 * ZOUZA SHOP - Contrôleur d'Administration des Saveurs de Zouza
 *
 * Gère le catalogue des parfums/saveurs individuels côté Back Office :
 * listing, ajout, modification, bascule de disponibilité et suppression sécurisée.
 * Les prix sont rigoureusement validés et manipulés en millimes entiers via Money (sans float).
 */

require_once __DIR__ . '/../../core/Controller.php';
require_once __DIR__ . '/../../core/Money.php';
require_once __DIR__ . '/../../models/Flavor.php';

class AdminFlavorController extends Controller
{
    private Flavor $flavorModel;

    // Configuration des téléversements d'images de saveurs
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp'];
    private const MAX_FILE_SIZE      = 5 * 1024 * 1024; // 5 Mo (adapté aux photos smartphone JPG/PNG/WEBP)

    public function __construct()
    {
        $this->requireAdmin();
        $this->flavorModel = new Flavor();
    }

    /**
     * Affiche la liste des saveurs
     */
    public function index(): void
    {
        $this->requireAdmin();

        $flavors = $this->flavorModel->getAll();

        $this->render('backoffice/flavors/index', [
            'pageTitle' => 'Gestion des Saveurs | ' . APP_NAME,
            'flavors'   => $flavors,
        ], 'admin');
    }

    /**
     * Affiche le formulaire de création d'une saveur
     */
    public function create(): void
    {
        $this->requireAdmin();

        $this->render('backoffice/flavors/create', [
            'pageTitle' => 'Ajouter une Saveur | ' . APP_NAME,
        ], 'admin');
    }

    /**
     * Traite l'enregistrement d'une nouvelle saveur
     */
    public function store(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $nom         = trim($_POST['nom'] ?? '');
        $prixRaw     = trim($_POST['prix_unitaire'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $disponible  = isset($_POST['disponible']) ? 1 : 0;

        // 1. Validation du nom
        if ($nom === '') {
            Session::setFlash('error', 'Le nom de la saveur est obligatoire.');
            $this->redirect('/admin/flavors/create');
        }

        if (mb_strlen($nom) > 100) {
            Session::setFlash('error', 'Le nom de la saveur ne peut pas dépasser 100 caractères.');
            $this->redirect('/admin/flavors/create');
        }

        // 2. Validation stricte du prix unitaire (sans float via Money)
        try {
            $prixMillimes = Money::decimalToMillimes($prixRaw);
            if ($prixMillimes < 0) {
                throw new InvalidArgumentException('Le prix doit être positif.');
            }
            $prixDecimal = Money::millimesToDecimal($prixMillimes);
        } catch (Throwable $e) {
            Session::setFlash('error', 'Veuillez saisir un prix valide avec au maximum 3 décimales (ex: 1.200 DT).');
            $this->redirect('/admin/flavors/create');
        }

        // 3. Téléversement sécurisé de l'image (si fournie)
        $imageFilename = null;
        if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = $this->handleImageUpload($_FILES['image']);
            if (!$uploadResult['success']) {
                Session::setFlash('error', $uploadResult['error']);
                $this->redirect('/admin/flavors/create');
            }
            $imageFilename = $uploadResult['filename'];
        }

        try {
            $this->flavorModel->create([
                'nom'           => $nom,
                'description'   => $description,
                'prix_unitaire' => $prixDecimal,
                'image'         => $imageFilename,
                'disponible'    => $disponible,
            ]);

            $formattedPrice = Money::format($prixDecimal);
            Session::setFlash('success', "La saveur '{$nom}' ({$formattedPrice}) a été créée avec succès.");
            $this->redirect('/admin/flavors');
        } catch (Throwable $e) {
            error_log('Erreur création saveur : ' . $e->getMessage());
            Session::setFlash('error', 'Une erreur est survenue lors de l\'enregistrement de la saveur.');
            $this->redirect('/admin/flavors/create');
        }
    }

    /**
     * Affiche le formulaire de modification d'une saveur
     */
    public function edit(): void
    {
        $this->requireAdmin();

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            Session::setFlash('error', 'Identifiant de saveur invalide.');
            $this->redirect('/admin/flavors');
        }

        $flavor = $this->flavorModel->getById($id);
        if (!$flavor) {
            Session::setFlash('error', 'Saveur introuvable.');
            $this->redirect('/admin/flavors');
        }

        $this->render('backoffice/flavors/edit', [
            'pageTitle' => 'Modifier la Saveur : ' . $flavor['nom'] . ' | ' . APP_NAME,
            'flavor'    => $flavor,
        ], 'admin');
    }

    /**
     * Traite la mise à jour d'une saveur existante
     */
    public function update(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            Session::setFlash('error', 'Identifiant de saveur invalide.');
            $this->redirect('/admin/flavors');
        }

        $flavor = $this->flavorModel->getById($id);
        if (!$flavor) {
            Session::setFlash('error', 'Saveur introuvable.');
            $this->redirect('/admin/flavors');
        }

        $nom         = trim($_POST['nom'] ?? '');
        $prixRaw     = trim($_POST['prix_unitaire'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $disponible  = isset($_POST['disponible']) ? 1 : 0;

        if ($nom === '') {
            Session::setFlash('error', 'Le nom de la saveur est obligatoire.');
            $this->redirect('/admin/flavors/edit?id=' . $id);
        }

        if (mb_strlen($nom) > 100) {
            Session::setFlash('error', 'Le nom de la saveur ne peut pas dépasser 100 caractères.');
            $this->redirect('/admin/flavors/edit?id=' . $id);
        }

        // Validation stricte du prix sans float
        try {
            $prixMillimes = Money::decimalToMillimes($prixRaw);
            if ($prixMillimes < 0) {
                throw new InvalidArgumentException('Le prix doit être positif.');
            }
            $prixDecimal = Money::millimesToDecimal($prixMillimes);
        } catch (Throwable $e) {
            Session::setFlash('error', 'Veuillez saisir un prix valide avec au maximum 3 décimales (ex: 1.200 DT).');
            $this->redirect('/admin/flavors/edit?id=' . $id);
        }

        $updateData = [
            'nom'           => $nom,
            'description'   => $description,
            'prix_unitaire' => $prixDecimal,
            'disponible'    => $disponible,
        ];

        // Téléversement d'une nouvelle image si fournie
        if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = $this->handleImageUpload($_FILES['image']);
            if (!$uploadResult['success']) {
                Session::setFlash('error', $uploadResult['error']);
                $this->redirect('/admin/flavors/edit?id=' . $id);
            }

            $this->deletePhysicalImage($flavor['image']);
            $updateData['image'] = $uploadResult['filename'];
        }

        try {
            $this->flavorModel->update($id, $updateData);
            Session::setFlash('success', "La saveur '{$nom}' a été mise à jour avec succès.");
            $this->redirect('/admin/flavors');
        } catch (Throwable $e) {
            error_log('Erreur modification saveur : ' . $e->getMessage());
            Session::setFlash('error', 'Une erreur est survenue lors de la mise à jour.');
            $this->redirect('/admin/flavors/edit?id=' . $id);
        }
    }

    /**
     * Bascule la disponibilité d'une saveur
     */
    public function toggle(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            Session::setFlash('error', 'Identifiant de saveur invalide.');
            $this->redirect('/admin/flavors');
        }

        $flavor = $this->flavorModel->getById($id);
        if (!$flavor) {
            Session::setFlash('error', 'Saveur introuvable.');
            $this->redirect('/admin/flavors');
        }

        $this->flavorModel->toggleAvailable($id);
        $newStatus = (int)$flavor['disponible'] === 1 ? 'marquée indisponible' : 'marquée disponible';
        Session::setFlash('success', "La saveur '{$flavor['nom']}' a été {$newStatus}.");
        $this->redirect('/admin/flavors');
    }

    /**
     * Supprime une saveur si elle n'est liée à aucune commande
     */
    public function delete(): void
    {
        $this->requireAdmin();
        $this->validateCsrf();

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            Session::setFlash('error', 'Identifiant de saveur invalide.');
            $this->redirect('/admin/flavors');
        }

        $flavor = $this->flavorModel->getById($id);
        if (!$flavor) {
            Session::setFlash('error', 'Saveur introuvable.');
            $this->redirect('/admin/flavors');
        }

        if ($this->flavorModel->hasOrders($id)) {
            Session::setFlash('error', "Impossible de supprimer la saveur '{$flavor['nom']}' car elle fait partie de commandes existantes. Vous pouvez la marquer indisponible pour suspendre son choix.");
            $this->redirect('/admin/flavors');
        }

        try {
            $this->deletePhysicalImage($flavor['image']);
            $this->flavorModel->delete($id);
            Session::setFlash('success', "La saveur '{$flavor['nom']}' a été supprimée.");
        } catch (Throwable $e) {
            error_log('Erreur suppression saveur : ' . $e->getMessage());
            Session::setFlash('error', 'Une erreur technique empêche la suppression.');
        }

        $this->redirect('/admin/flavors');
    }

    /**
     * Téléversement sécurisé d'image de saveur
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
        $uniqueFilename = 'flavor_' . bin2hex(random_bytes(16)) . '.' . $safeExtension;

        $uploadDir = __DIR__ . '/../../uploads/flavors/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        if (!move_uploaded_file($file['tmp_name'], $uploadDir . $uniqueFilename)) {
            return ['success' => false, 'error' => 'Impossible de sauvegarder l\'image sur le serveur.'];
        }

        return ['success' => true, 'filename' => $uniqueFilename];
    }

    /**
     * Supprime physiquement une image du dossier uploads/flavors/
     */
    private function deletePhysicalImage(?string $filename): void
    {
        if (empty($filename)) {
            return;
        }

        $cleanFilename = basename($filename);
        $filePath = __DIR__ . '/../../uploads/flavors/' . $cleanFilename;

        if (file_exists($filePath) && is_file($filePath)) {
            @unlink($filePath);
        }
    }
}

