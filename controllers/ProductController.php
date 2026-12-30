<?php
/**
 * ZOUZA SHOP - Contrôleur Public du Catalogue Produits
 *
 * Permet aux visiteurs et clients de parcourir les pâtisseries Zouza,
 * de rechercher par mot-clé, de filtrer par catégorie et disponibilité,
 * de trier par prix et de naviguer via pagination serveur.
 * Accessible publiquement sans authentification.
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Category.php';

class ProductController extends Controller
{
    private Product $productModel;
    private Category $categoryModel;

    // Nombre de produits par page dans la grille du catalogue
    private const PER_PAGE = 6;

    public function __construct()
    {
        $this->productModel  = new Product();
        $this->categoryModel = new Category();
    }

    /**
     * Affiche le catalogue public avec recherche, filtres combinés, tri et pagination
     */
    public function index(): void
    {
        $categories = $this->categoryModel->getAll();

        // 1. Récupération et assainissement de la recherche textuelle
        $searchParam = trim($_GET['q'] ?? ($_GET['search'] ?? ''));

        // 2. Récupération et résolution du filtre de catégorie (par id ou par slug)
        $categoryParam    = trim($_GET['category'] ?? ($_GET['category_id'] ?? ''));
        $selectedCategory = null;

        if ($categoryParam !== '') {
            if (is_numeric($categoryParam)) {
                $selectedCategory = $this->categoryModel->getById((int)$categoryParam);
            } else {
                $selectedCategory = $this->categoryModel->getBySlug($categoryParam);
            }
        }

        // 3. Récupération du filtre de disponibilité ('available' / '1', '0' / 'out_of_stock', 'all')
        $availabilityParam = trim($_GET['availability'] ?? 'available');
        $validAvailabilities = ['available', '1', '0', 'out_of_stock', 'all'];
        if (!in_array($availabilityParam, $validAvailabilities, true)) {
            $availabilityParam = 'available';
        }

        // 4. Récupération et validation du tri
        $sortParam = trim($_GET['sort'] ?? 'newest');
        $validSorts = ['newest', 'price_asc', 'price_desc', 'name_asc', 'name_desc'];
        if (!in_array($sortParam, $validSorts, true)) {
            $sortParam = 'newest';
        }

        // 5. Récupération et validation du numéro de page
        $pageParam = isset($_GET['page']) ? filter_var($_GET['page'], FILTER_VALIDATE_INT) : null;
        $currentPage = ($pageParam && $pageParam > 0) ? (int)$pageParam : 1;

        // 6. Construction du tableau de filtres pour le modèle
        $filters = [
            'search'        => $searchParam,
            'category_id'   => $selectedCategory ? (int)$selectedCategory['category_id'] : null,
            'category_slug' => (!$selectedCategory && $categoryParam !== '') ? $categoryParam : null,
            'availability'  => $availabilityParam,
            'sort'          => $sortParam,
        ];

        // 7. Exécution de la requête de filtrage et pagination
        $result = $this->productModel->searchAndFilter($filters, $currentPage, self::PER_PAGE);

        // 8. Préparation des paramètres de requête pour la pagination (sans 'page')
        $queryParams = [];
        if ($searchParam !== '') {
            $queryParams['q'] = $searchParam;
        }
        if ($selectedCategory) {
            $queryParams['category'] = $selectedCategory['slug'];
        } elseif ($categoryParam !== '') {
            $queryParams['category'] = $categoryParam;
        }
        if ($availabilityParam !== 'available' && $availabilityParam !== '1') {
            $queryParams['availability'] = $availabilityParam;
        }
        if ($sortParam !== 'newest') {
            $queryParams['sort'] = $sortParam;
        }

        // 9. Titre dynamique et métadonnées SEO descriptives de la page
        $robotsMeta = 'index, follow';
        $breadcrumbs = [
            ['name' => __('nav.home'), 'url' => Lang::url('/')],
            ['name' => __('nav.products'), 'url' => Lang::url('/products')],
        ];
        if ($searchParam !== '') {
            $pageTitle       = __('products.search_title', ['q' => $searchParam]) . ' | ' . APP_NAME;
            $metaDescription = __('products.seo_desc');
            $canonicalUrl    = Lang::url('/products');
            $hreflangUrls    = [];
            $robotsMeta      = 'noindex, follow';
        } elseif ($selectedCategory) {
            $pageTitle       = !empty($selectedCategory['seo_title']) ? $selectedCategory['seo_title'] : ($selectedCategory['nom'] . ' | ' . APP_NAME);
            $metaDescription = !empty($selectedCategory['meta_description']) ? $selectedCategory['meta_description'] : __('products.seo_desc');
            $canonicalUrl    = Lang::url('/products?category=' . urlencode($selectedCategory['slug']));
            $breadcrumbs[]   = ['name' => $selectedCategory['nom'], 'url' => $canonicalUrl];
            $savedCatLocale  = Lang::current();
            $hreflangUrls    = [];
            foreach (Lang::SUPPORTED_LOCALES as $loc) {
                Lang::setCurrent($loc);
                $locCat = $this->categoryModel->getById((int)$selectedCategory['category_id']);
                $locSlug = ($locCat && !empty($locCat['slug'])) ? (string)$locCat['slug'] : (string)$selectedCategory['slug'];
                $hreflangUrls[$loc] = Lang::url('/products?category=' . urlencode($locSlug), $loc, true);
            }
            Lang::setCurrent($savedCatLocale);
            $hreflangUrls['x-default'] = $hreflangUrls[Lang::DEFAULT_LOCALE] ?? $canonicalUrl;
        } else {
            $pageTitle       = __('products.seo_title');
            $metaDescription = __('products.seo_desc');
            $canonicalUrl    = Lang::url('/products');
            $hreflangUrls    = Lang::buildHreflangMap('/products');
        }

        $catalogOgImage = BASE_URL . '/assets/img/logo.webp';
        $prodUploadDir = (defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__)) . '/uploads/products/';
        foreach ($result['items'] as $itemProd) {
            $candImg = trim((string)($itemProd['image'] ?? ''));
            if ($candImg !== '' && file_exists($prodUploadDir . $candImg)) {
                $catalogOgImage = BASE_URL . '/uploads/products/' . rawurlencode($candImg);
                break;
            }
        }

        $suggestionOld   = (string)($_SESSION['_suggestion_old'] ?? '');
        $suggestionError = (string)($_SESSION['_suggestion_error'] ?? '');
        unset($_SESSION['_suggestion_old'], $_SESSION['_suggestion_error']);

        $this->render('frontoffice/products/index', [
            'pageTitle'        => $pageTitle,
            'metaDescription'  => $metaDescription,
            'canonicalUrl'     => $canonicalUrl,
            'hreflangUrls'     => $hreflangUrls,
            'robotsMeta'       => $robotsMeta,
            'ogImage'          => $catalogOgImage,
            'structuredData'   => [Seo::buildBreadcrumbSchema($breadcrumbs)],
            'categories'       => $categories,
            'selectedCategory' => $selectedCategory,
            'products'         => $result['items'],
            'totalItems'       => $result['total'],
            'currentPage'      => $result['page'],
            'totalPages'       => $result['total_pages'],
            'perPage'          => $result['per_page'],
            'search'           => $searchParam,
            'availability'     => $availabilityParam,
            'sort'             => $sortParam,
            'queryParams'      => $queryParams,
            'suggestionOld'    => $suggestionOld,
            'suggestionError'  => $suggestionError,
        ], 'front');
    }

    /**
     * Affiche la fiche détaillée d'un produit
     */
    public function detail(): void
    {
        $id = isset($_GET['id']) ? filter_var($_GET['id'], FILTER_VALIDATE_INT) : null;
        $slug = trim($_GET['slug'] ?? '');

        $product = null;
        if ($id && $id > 0) {
            $product = $this->productModel->getById($id);
        } elseif ($slug !== '') {
            $product = $this->productModel->getBySlug($slug);
        }

        // Vérification d'existence du produit
        if (!$product) {
            ErrorHandler::renderNotFound("Le délice demandé n'existe pas ou a été retiré du catalogue.");
            return;
        }

        $metaDescription = !empty($product['meta_description'])
            ? (string)$product['meta_description']
            : (!empty($product['description'])
                ? mb_strimwidth(strip_tags($product['description']), 0, 155, '...')
                : ($product['nom'] . ' — ' . APP_NAME));

        $canonicalPath = !empty($product['slug'])
            ? '/products/detail?slug=' . urlencode($product['slug'])
            : '/products/detail?id=' . (int)$product['product_id'];
        $canonicalUrl = Lang::url($canonicalPath);

        $savedLocale = Lang::current();
        $hreflangUrls = [];
        foreach (Lang::SUPPORTED_LOCALES as $loc) {
            Lang::setCurrent($loc);
            $locProd = $this->productModel->getById((int)$product['product_id']);
            $locPath = ($locProd && !empty($locProd['slug']))
                ? '/products/detail?slug=' . urlencode($locProd['slug'])
                : '/products/detail?id=' . (int)$product['product_id'];
            $hreflangUrls[$loc] = Lang::url($locPath, $loc, true);
        }
        Lang::setCurrent($savedLocale);
        $hreflangUrls['x-default'] = $hreflangUrls[Lang::DEFAULT_LOCALE] ?? $canonicalUrl;

        $ogImage = '';
        $prodUploadDir = (defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__)) . '/uploads/products/';
        foreach ([$product['image'] ?? '', $product['image_2'] ?? ''] as $candImg) {
            $cleanImg = trim((string)$candImg);
            if ($cleanImg !== '' && file_exists($prodUploadDir . $cleanImg)) {
                $ogImage = BASE_URL . '/uploads/products/' . rawurlencode($cleanImg);
                break;
            }
        }

        $breadcrumbs = [
            ['name' => __('nav.home'), 'url' => Lang::url('/')],
            ['name' => __('nav.products'), 'url' => Lang::url('/products')],
        ];
        if (!empty($product['category_slug']) && !empty($product['category_name'])) {
            $breadcrumbs[] = [
                'name' => $product['category_name'],
                'url'  => Lang::url('/products?category=' . urlencode($product['category_slug'])),
            ];
        }
        $breadcrumbs[] = ['name' => $product['nom'], 'url' => $canonicalUrl];

        $this->render('frontoffice/products/detail', [
            'pageTitle'       => !empty($product['seo_title']) ? $product['seo_title'] : ($product['nom'] . ' | ' . APP_NAME),
            'metaDescription' => $metaDescription,
            'canonicalUrl'    => $canonicalUrl,
            'hreflangUrls'    => $hreflangUrls,
            'ogType'          => 'product',
            'ogImage'         => $ogImage,
            'structuredData'  => [
                Seo::buildBreadcrumbSchema($breadcrumbs),
                Seo::buildProductSchema(
                    (string)$product['nom'],
                    $canonicalUrl,
                    (string)$product['prix'],
                    (int)($product['disponible'] ?? 0) === 1,
                    (string)($product['description'] ?? ''),
                    $ogImage,
                    (string)($product['category_name'] ?? '')
                ),
            ],
            'product'         => $product,
        ], 'front');
    }
}
