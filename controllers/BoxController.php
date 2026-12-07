<?php
/**
 * ZOUZA SHOP - Contrôleur Public des Coffrets Personnalisables
 *
 * Gère le catalogue public des formats de coffrets actifs et le configurateur
 * sur-mesure permettant au client de composer sa boîte avec les saveurs de son choix.
 *
 * Règles métier d'or :
 * - Les capacités sont 100% dynamiques (lues depuis la BDD, jamais codées en dur).
 * - Aucun prix de packaging ou frais supplémentaire.
 * - Le prix total est exclusivement la somme exacte des pièces sélectionnées.
 * - Tous les calculs monétaires serveur utilisent Money en millimes entiers (zéro float).
 * - Ne fait jamais confiance aux données tarifaires envoyées par le navigateur.
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Money.php';
require_once __DIR__ . '/../models/Box.php';
require_once __DIR__ . '/../models/Flavor.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/PredefinedBox.php';

class BoxController extends Controller
{
    private Box $boxModel;
    private Flavor $flavorModel;
    private Product $productModel;
    private PredefinedBox $predefinedBoxModel;

    public function __construct()
    {
        $this->boxModel           = new Box();
        $this->flavorModel        = new Flavor();
        $this->productModel       = new Product();
        $this->predefinedBoxModel = new PredefinedBox();
    }

    /**
     * Affiche le catalogue public des coffrets disponibles (formats actifs et coffrets prédéfinis)
     */
    public function index(): void
    {
        $boxes           = $this->boxModel->getActive();
        $predefinedBoxes = $this->predefinedBoxModel->getAvailableForCatalog();

        $preselectPieceId = isset($_GET['preselect_piece']) ? filter_var($_GET['preselect_piece'], FILTER_VALIDATE_INT) : null;
        $preselectPiece   = null;
        if ($preselectPieceId && $preselectPieceId > 0) {
            $candidate = $this->productModel->getById($preselectPieceId);
            if ($candidate && (int)($candidate['is_piece'] ?? 0) === 1 && (int)$candidate['disponible'] === 1) {
                $preselectPiece = $candidate;
            }
        }

        $this->render('frontoffice/boxes/index', [
            'pageTitle'       => 'Nos Coffrets de Zouza — Signatures & Sur-Mesure | ' . APP_NAME,
            'metaDescription' => 'Découvrez nos coffrets de Zouza artisanale : assortiments signatures prêts à offrir ou confection sur-mesure de votre boîte personnalisée.',
            'boxes'           => $boxes,
            'predefinedBoxes' => $predefinedBoxes,
            'preselectPiece'  => $preselectPiece,
            'canonicalUrl'    => BASE_URL . '/boxes',
        ], 'front');
    }

    /**
     * Affiche spécifiquement la collection des coffrets prédéfinis prêts à offrir
     */
    public function predefinedIndex(): void
    {
        $predefinedBoxes = $this->predefinedBoxModel->getAvailableForCatalog();

        $this->render('frontoffice/boxes/predefined', [
            'pageTitle'       => 'Nos Coffrets Prédéfinis de Zouza | ' . APP_NAME,
            'metaDescription' => 'Commandez nos coffrets de Zouza artisanale signatures prêts à être dégustés : compositions équilibrées aux amandes, pistaches et chocolat.',
            'predefinedBoxes' => $predefinedBoxes,
            'canonicalUrl'    => BASE_URL . '/predefined-boxes',
        ], 'front');
    }

    /**
     * Affiche l'interface du configurateur pour un format de coffret donné
     */
    public function configure(): void
    {
        $boxId            = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;
        $slug             = trim($_GET['slug'] ?? '');
        $preselectPieceId = isset($_GET['preselect_piece']) ? filter_var($_GET['preselect_piece'], FILTER_VALIDATE_INT) : null;

        $allBoxes = $this->boxModel->getActive();

        $box = null;
        if ($boxId && $boxId > 0) {
            $box = $this->boxModel->getById($boxId);
        } elseif ($slug !== '') {
            $box = $this->boxModel->getBySlug($slug);
        } elseif ($preselectPieceId && $preselectPieceId > 0 && !empty($allBoxes)) {
            // Si accès direct depuis une fiche pièce sans format choisi, sélectionner le premier format actif
            $box = $allBoxes[0];
        }

        // Vérification d'existence et d'activité du coffret
        if (!$box || (int)$box['actif'] !== 1) {
            Session::setFlash('error', "Ce format de coffret n'est pas disponible ou a été désactivé.");
            $this->redirect('/boxes');
        }

        // Récupération uniquement des véritables pièces individuelles disponibles (is_piece = 1 et disponible = 1)
        $pieces = $this->productModel->getAvailablePieces();
        if (empty($pieces)) {
            Session::setFlash('error', "Aucune pièce de Zouza n'est actuellement disponible à la composition.");
            $this->redirect('/boxes');
        }

        // Vérification de la pièce présélectionnée éventuelle
        $validPreselectPiece = null;
        if ($preselectPieceId && $preselectPieceId > 0) {
            foreach ($pieces as $p) {
                if ((int)$p['product_id'] === $preselectPieceId) {
                    $validPreselectPiece = $p;
                    break;
                }
            }
        }

        // Récupération de la composition depuis le panier en mode édition ou depuis la session
        $editBoxKey = trim($_GET['edit'] ?? '');
        $currentComposition = null;

        $cartBoxes = Session::get('cart_boxes') ?? [];
        if ($editBoxKey !== '' && isset($cartBoxes[$editBoxKey])) {
            $cartBox = $cartBoxes[$editBoxKey];
            if ((int)($cartBox['box_id'] ?? 0) === (int)$box['box_id']) {
                $currentComposition = [
                    'box_id'       => (int)$box['box_id'],
                    'box_nom'      => $box['nom'],
                    'box_capacite' => (int)$box['capacite'],
                    'pieces'       => $cartBox['pieces'] ?? ($cartBox['flavors'] ?? []),
                    'flavors'      => $cartBox['pieces'] ?? ($cartBox['flavors'] ?? []),
                    'edit_box_key' => $editBoxKey,
                    'is_edit_mode' => true,
                ];
            }
        }

        if (!$currentComposition && !$validPreselectPiece) {
            $pendingBox = Session::get('pending_custom_box');
            if ($pendingBox && (int)($pendingBox['box_id'] ?? 0) === (int)$box['box_id']) {
                $currentComposition = $pendingBox;
            }
        }

        $this->render('frontoffice/boxes/configure', [
            'pageTitle'          => 'Composer votre ' . $box['nom'] . ' (' . (int)$box['capacite'] . ' pièces) | ' . APP_NAME,
            'metaDescription'    => 'Choisissez vos pièces de Zouza artisanale pour garnir votre ' . $box['nom'] . '.',
            'box'                => $box,
            'allBoxes'           => $allBoxes,
            'pieces'             => $pieces,
            'flavors'            => $pieces,
            'preselectPiece'     => $validPreselectPiece,
            'currentComposition' => $currentComposition,
            'editBoxKey'         => $editBoxKey,
            'canonicalUrl'       => BASE_URL . '/boxes/configure?id=' . (int)$box['box_id'],
        ], 'front');
    }

    /**
     * Valide rigoureusement la composition soumise côté serveur
     * Stocke la composition normalisée en session PHP sans impacter le panier.
     */
    public function validateComposition(): void
    {
        $this->validateCsrf();

        $boxId = filter_input(INPUT_POST, 'box_id', FILTER_VALIDATE_INT);
        if (!$boxId || $boxId <= 0) {
            Session::setFlash('error', 'Format de coffret invalide.');
            $this->redirect('/boxes');
        }

        // 1. Re-vérification stricte du coffret en base de données
        $box = $this->boxModel->getById($boxId);
        if (!$box || (int)$box['actif'] !== 1) {
            Session::setFlash('error', "Ce format de coffret n'est plus actif ou n'existe pas.");
            $this->redirect('/boxes');
        }

        // La capacité provient STRICTEMENT de la base de données
        $requiredCapacity = (int)$box['capacite'];
        if ($requiredCapacity <= 0) {
            Session::setFlash('error', "Capacité de coffret invalide enregistrée en base.");
            $this->redirect('/boxes');
        }

        // 2. Traitement et assainissement des quantités par pièce individuelle
        $rawPieces = $_POST['pieces'] ?? ($_POST['flavors'] ?? []);
        if (!is_array($rawPieces)) {
            Session::setFlash('error', 'Données de composition malformées.');
            $this->redirect('/boxes/configure?id=' . $boxId);
        }

        $sanitizedSelections = [];
        $totalPieces = 0;

        foreach ($rawPieces as $pieceIdRaw => $qtyRaw) {
            // Validation de l'identifiant de pièce
            if (!is_numeric($pieceIdRaw) || (int)$pieceIdRaw <= 0) {
                Session::setFlash('error', 'Identifiant de pièce invalide détecté.');
                $this->redirect('/boxes/configure?id=' . $boxId);
            }
            $pieceId = (int)$pieceIdRaw;

            // Rejet des doublons potentiels (clé déjà vue)
            if (array_key_exists($pieceId, $sanitizedSelections)) {
                Session::setFlash('error', 'Identifiant de pièce dupliqué dans la requête.');
                $this->redirect('/boxes/configure?id=' . $boxId);
            }

            // Validation stricte de la quantité : entier positif ou nul
            $qtyStr = trim((string)$qtyRaw);
            if (!ctype_digit($qtyStr)) {
                Session::setFlash('error', "Quantité invalide spécifiée pour l'une des pièces (seuls les entiers positifs sont acceptés).");
                $this->redirect('/boxes/configure?id=' . $boxId);
            }

            $qty = (int)$qtyStr;
            if ($qty < 0) {
                Session::setFlash('error', "Une quantité de pièces ne peut pas être négative.");
                $this->redirect('/boxes/configure?id=' . $boxId);
            }

            // On ne traite que les pièces choisies (quantité > 0)
            if ($qty > 0) {
                $sanitizedSelections[$pieceId] = $qty;
                $totalPieces += $qty;
            }
        }

        // 3. Contrôle strict de la capacité totale
        if ($totalPieces === 0) {
            Session::setFlash('error', "Veuillez choisir au moins une pièce pour composer votre coffret.");
            $this->redirect('/boxes/configure?id=' . $boxId);
        }

        if ($totalPieces !== $requiredCapacity) {
            if ($totalPieces < $requiredCapacity) {
                $manquantes = $requiredCapacity - $totalPieces;
                Session::setFlash('error', "Composition incomplète : il manque {$manquantes} pièce(s) pour remplir ce coffret de {$requiredCapacity} pièces.");
            } else {
                $enTrop = $totalPieces - $requiredCapacity;
                Session::setFlash('error', "Composition excédentaire : vous avez sélectionné {$enTrop} pièce(s) de trop pour ce coffret de {$requiredCapacity} pièces.");
            }
            $this->redirect('/boxes/configure?id=' . $boxId);
        }

        // 4. Vérification d'existence, de qualification (is_piece = 1), disponibilité et calcul monétaire 100% serveur
        // AUCUN PRIX DU NAVIGATEUR N'EST ACCEPTÉ
        $totalMillimes = 0;
        $detailedPieces = [];

        foreach ($sanitizedSelections as $pieceId => $qty) {
            $piece = $this->productModel->getById($pieceId);

            if (!$piece) {
                Session::setFlash('error', "L'une des pièces choisies n'existe plus.");
                $this->redirect('/boxes/configure?id=' . $boxId);
            }

            if ((int)($piece['is_piece'] ?? 0) !== 1) {
                Session::setFlash('error', "Le produit '" . e($piece['nom']) . "' n'est pas autorisé comme pièce individuelle de coffret.");
                $this->redirect('/boxes/configure?id=' . $boxId);
            }

            if ((int)$piece['disponible'] !== 1) {
                Session::setFlash('error', "La pièce '" . e($piece['nom']) . "' est actuellement épuisée et ne peut plus être sélectionnée.");
                $this->redirect('/boxes/configure?id=' . $boxId);
            }

            // Calcul monétaire de haute précision en millimes entiers via Money
            $unitPriceDecimal  = (string)$piece['prix'];
            $unitPriceMillimes = Money::decimalToMillimes($unitPriceDecimal);
            $lineMillimes      = $unitPriceMillimes * $qty;
            $totalMillimes    += $lineMillimes;

            $detailedPieces[] = [
                'product_id'    => (int)$piece['product_id'],
                'flavor_id'     => null,
                'nom'           => $piece['nom'],
                'slug'          => $piece['slug'],
                'image'         => !empty($piece['image']) ? $piece['image'] : ($piece['image_2'] ?? null),
                'category_name' => $piece['category_name'] ?? '',
                'prix_unitaire' => $unitPriceDecimal,
                'quantite'      => $qty,
                'sous_total'    => Money::millimesToDecimal($lineMillimes),
            ];
        }

        $totalPriceDecimal = Money::millimesToDecimal($totalMillimes);

        // 5. Normalisation de la composition pour la session
        $normalizedComposition = [
            'box_id'          => (int)$box['box_id'],
            'box_nom'         => $box['nom'],
            'box_slug'        => $box['slug'] ?? '',
            'box_capacite'    => $requiredCapacity,
            'box_image'       => $box['image'],
            'pieces'          => $detailedPieces,
            'flavors'         => $detailedPieces,
            'total_pieces'    => $totalPieces,
            'prix_total'      => $totalPriceDecimal,
            'prix_formatte'   => Money::format($totalPriceDecimal),
            'validated_at'    => date('Y-m-d H:i:s'),
        ];

        // Enregistrement en session PHP (sans ajout au panier)
        Session::set('pending_custom_box', $normalizedComposition);

        // Réponse JSON si demandée (ex: requête AJAX depuis le configurateur)
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
               || (isset($_GET['format']) && $_GET['format'] === 'json');

        if ($isAjax) {
            $this->json([
                'success'     => true,
                'message'     => "Composition validée avec succès.",
                'composition' => $normalizedComposition,
            ]);
        }

        $formattedPrice = Money::format($totalPriceDecimal);
        Session::setFlash('success', "Votre composition pour le coffret '{$box['nom']}' ({$totalPieces} pièces — {$formattedPrice}) a été validée avec succès !");
        $this->redirect('/boxes/configure?id=' . $boxId);
    }
}

