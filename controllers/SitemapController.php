<?php
/**
 * ZOUZA SHOP - Contrôleur SEO & Sitemap Multilingue
 *
 * Génère dynamiquement le fichier sitemap.xml (protocole Sitemaps 0.9 + xhtml:link hreflang)
 * pour les langues FR, EN et AR, et sert robots.txt avec l'URL canonique du sitemap.
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Category.php';
require_once __DIR__ . '/../models/Box.php';

class SitemapController extends Controller
{
    private Product $productModel;
    private Category $categoryModel;
    private Box $boxModel;

    public function __construct()
    {
        $this->productModel  = new Product();
        $this->categoryModel = new Category();
        $this->boxModel      = new Box();
    }

    /**
     * Génère dynamiquement le sitemap XML multilingue (FR / EN / AR)
     */
    public function index(): void
    {
        $savedLocale = Lang::current();
        $langData = [];

        foreach (Lang::SUPPORTED_LOCALES as $loc) {
            Lang::setCurrent($loc);
            $langData[$loc] = [
                'products'   => $this->productModel->getAvailable(),
                'categories' => $this->categoryModel->getAll(),
                'boxes'      => $this->boxModel->getActive(),
            ];
        }
        Lang::setCurrent($savedLocale);

        header('Content-Type: application/xml; charset=utf-8');
        header('X-Robots-Tag: noindex, follow');

        $xml = new XMLWriter();
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->setIndentString('  ');
        $xml->startDocument('1.0', 'UTF-8');

        $xml->startElement('urlset');
        $xml->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $xml->writeAttribute('xmlns:xhtml', 'http://www.w3.org/1999/xhtml');

        // 1. Pages statiques publiques multilingues
        $staticRoutes = [
            ['path' => '/',                 'freq' => 'daily',   'prio' => '1.0'],
            ['path' => '/products',         'freq' => 'daily',   'prio' => '0.9'],
            ['path' => '/boxes',            'freq' => 'weekly',  'prio' => '0.9'],
            ['path' => '/predefined-boxes', 'freq' => 'weekly',  'prio' => '0.8'],
            ['path' => '/about',            'freq' => 'monthly', 'prio' => '0.8'],
        ];

        foreach ($staticRoutes as $route) {
            $alternates = Lang::buildHreflangMap($route['path']);
            foreach (Lang::SUPPORTED_LOCALES as $loc) {
                $this->writeUrlNode($xml, $alternates[$loc], $route['freq'], $route['prio'], null, $alternates);
            }
        }

        // 2. Catégories (indexées par category_id pour lier les variantes FR/EN/AR)
        $catMaps = [];
        foreach (Lang::SUPPORTED_LOCALES as $loc) {
            foreach ($langData[$loc]['categories'] as $cat) {
                $cid = (int)$cat['category_id'];
                $slug = !empty($cat['slug']) ? (string)$cat['slug'] : (string)$cid;
                $catMaps[$cid][$loc] = Lang::url('/products?category=' . urlencode($slug), $loc, true);
            }
        }
        foreach ($catMaps as $cid => $locUrls) {
            $alternates = $locUrls;
            $alternates['x-default'] = $locUrls[Lang::DEFAULT_LOCALE] ?? reset($locUrls);
            foreach (Lang::SUPPORTED_LOCALES as $loc) {
                if (isset($locUrls[$loc])) {
                    $this->writeUrlNode($xml, $locUrls[$loc], 'weekly', '0.8', null, $alternates);
                }
            }
        }

        // 3. Fiches produits disponibles
        $prodMaps = [];
        $prodLastMod = [];
        foreach (Lang::SUPPORTED_LOCALES as $loc) {
            foreach ($langData[$loc]['products'] as $prod) {
                $pid = (int)$prod['product_id'];
                $path = !empty($prod['slug'])
                    ? '/products/detail?slug=' . urlencode((string)$prod['slug'])
                    : '/products/detail?id=' . $pid;
                $prodMaps[$pid][$loc] = Lang::url($path, $loc, true);
                if (!isset($prodLastMod[$pid])) {
                    $prodLastMod[$pid] = !empty($prod['updated_at'])
                        ? date('Y-m-d', strtotime($prod['updated_at']))
                        : (!empty($prod['created_at']) ? date('Y-m-d', strtotime($prod['created_at'])) : date('Y-m-d'));
                }
            }
        }
        foreach ($prodMaps as $pid => $locUrls) {
            $alternates = $locUrls;
            $alternates['x-default'] = $locUrls[Lang::DEFAULT_LOCALE] ?? reset($locUrls);
            foreach (Lang::SUPPORTED_LOCALES as $loc) {
                if (isset($locUrls[$loc])) {
                    $this->writeUrlNode($xml, $locUrls[$loc], 'weekly', '0.7', $prodLastMod[$pid], $alternates);
                }
            }
        }

        // 4. Configurateur de coffrets personnalisés
        foreach ($langData[Lang::DEFAULT_LOCALE]['boxes'] as $box) {
            $path = '/boxes/configure?id=' . (int)$box['box_id'];
            $alternates = Lang::buildHreflangMap($path);
            foreach (Lang::SUPPORTED_LOCALES as $loc) {
                $this->writeUrlNode($xml, $alternates[$loc], 'weekly', '0.7', null, $alternates);
            }
        }

        $xml->endElement(); // </urlset>
        $xml->endDocument();

        echo $xml->outputMemory();
        exit;
    }

    /**
     * Écrit un nœud <url> avec ses balises <xhtml:link rel="alternate" hreflang="...">
     *
     * @param array<string, string> $alternates
     */
    private function writeUrlNode(
        XMLWriter $xml,
        string $loc,
        string $changefreq,
        string $priority,
        ?string $lastmod = null,
        array $alternates = []
    ): void {
        $xml->startElement('url');
        $xml->writeElement('loc', $loc);
        if ($lastmod !== null && $lastmod !== '') {
            $xml->writeElement('lastmod', $lastmod);
        }
        $xml->writeElement('changefreq', $changefreq);
        $xml->writeElement('priority', $priority);
        foreach ($alternates as $hreflang => $href) {
            $xml->startElement('xhtml:link');
            $xml->writeAttribute('rel', 'alternate');
            $xml->writeAttribute('hreflang', $hreflang);
            $xml->writeAttribute('href', $href);
            $xml->endElement();
        }
        $xml->endElement();
    }

    /**
     * Retourne dynamiquement les directives pour les robots d'indexation
     */
    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');

        $sitemapUrl = BASE_URL . '/sitemap.xml';

        echo "User-agent: *\n";
        echo "Allow: /\n";
        echo "Allow: /products\n";
        echo "Allow: /assets/\n";
        echo "Allow: /uploads/\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /admin/\n";
        echo "Disallow: /cart\n";
        echo "Disallow: /en/cart\n";
        echo "Disallow: /ar/cart\n";
        echo "Disallow: /checkout\n";
        echo "Disallow: /en/checkout\n";
        echo "Disallow: /ar/checkout\n";
        echo "Disallow: /profile\n";
        echo "Disallow: /orders\n";
        echo "Disallow: /en/orders\n";
        echo "Disallow: /ar/orders\n";
        echo "Disallow: /login\n";
        echo "Disallow: /logout\n\n";
        echo "Sitemap: {$sitemapUrl}\n";
        exit;
    }
}
