<?php
/**
 * ZOUZA SHOP - Contrôleur d'Accueil
 *
 * Prépare la vitrine d'accueil avec les créations et coffrets actifs
 * issus des modèles existants (lecture seule, sans logique dans les vues).
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../core/Money.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/PredefinedBox.php';
require_once __DIR__ . '/../models/Box.php';

class HomeController extends Controller
{
    /**
     * Affiche la page d'accueil vitrine
     */
    public function index(): void
    {
        $featuredPredefined = [];
        $featuredBoxes      = [];
        $featuredProducts   = [];
        $heroShowcaseImage  = null;

        try {
            $predefinedModel = new PredefinedBox();
            $allPredefined   = $predefinedModel->getAvailableForCatalog();
            $featuredPredefined = array_slice($allPredefined, 0, 3);

            foreach ($allPredefined as $pb) {
                $candidates = !empty($pb['all_images'])
                    ? $pb['all_images']
                    : array_filter([$pb['image'] ?? null, $pb['box_image'] ?? null, $pb['box_image_2'] ?? null]);
                foreach ($candidates as $img) {
                    $full = ROOT_PATH . '/uploads/boxes/' . $img;
                    if (!empty($img) && file_exists($full)) {
                        $heroShowcaseImage = [
                            'url' => BASE_URL . '/uploads/boxes/' . rawurlencode($img),
                            'alt' => 'Coffret artisanal ' . ($pb['nom'] ?? 'Sweet Zouzza'),
                        ];
                        break 2;
                    }
                }
            }

            $boxModel      = new Box();
            $allBoxes      = $boxModel->getActive();
            $featuredBoxes = array_slice($allBoxes, 0, 3);

            if ($heroShowcaseImage === null) {
                foreach ($allBoxes as $bx) {
                    foreach (array_filter([$bx['image'] ?? null, $bx['image_2'] ?? null]) as $img) {
                        $full = ROOT_PATH . '/uploads/boxes/' . $img;
                        if (file_exists($full)) {
                            $heroShowcaseImage = [
                                'url' => BASE_URL . '/uploads/boxes/' . rawurlencode($img),
                                'alt' => 'Coffret Sweet Zouzza — ' . ($bx['nom'] ?? 'By Cyrine'),
                            ];
                            break 2;
                        }
                    }
                }
            }

            $productModel = new Product();
            $allAvailable = $productModel->getAvailable();
            $withPhoto    = [];
            $withoutPhoto = [];
            foreach ($allAvailable as $p) {
                $img1 = trim((string)($p['image'] ?? ''));
                $img2 = trim((string)($p['image_2'] ?? ''));
                $hasDisk = ($img1 !== '' && file_exists(ROOT_PATH . '/uploads/products/' . $img1))
                    || ($img2 !== '' && file_exists(ROOT_PATH . '/uploads/products/' . $img2));
                if ($hasDisk) {
                    $withPhoto[] = $p;
                } else {
                    $withoutPhoto[] = $p;
                }
            }
            $featuredProducts = array_slice(array_merge($withPhoto, $withoutPhoto), 0, 3);
        } catch (Throwable $e) {
            error_log('HomeController vitrine : ' . $e->getMessage());
        }

        $atelierInfo = [];
        try {
            $aboutModel = new About();
            $atelierInfo = $aboutModel->getInfo();
        } catch (Throwable $e) {
            error_log('HomeController atelier : ' . $e->getMessage());
        }

        $homeOgImage = !empty($heroShowcaseImage['url'])
            ? (string)$heroShowcaseImage['url']
            : (BASE_URL . '/assets/img/logo.webp');

        $this->render('frontoffice/home', [
            'pageTitle'          => __('home.seo_title'),
            'tagline'            => $atelierInfo['slogan'] ?? APP_TAGLINE,
            'metaDescription'    => __('home.seo_desc'),
            'canonicalUrl'       => Lang::url('/'),
            'hreflangUrls'       => Lang::buildHreflangMap('/'),
            'ogImage'            => $homeOgImage,
            'structuredData'     => [
                Seo::buildBakerySchema($atelierInfo, $homeOgImage),
            ],
            'featuredPredefined' => $featuredPredefined,
            'featuredBoxes'      => $featuredBoxes,
            'featuredProducts'   => $featuredProducts,
            'heroShowcaseImage'  => $heroShowcaseImage,
        ]);
    }
}
