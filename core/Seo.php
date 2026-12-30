<?php
/**
 * ZOUZA SHOP - Assistant SEO & Données Structurées (Schema.org JSON-LD)
 *
 * Génère uniquement des données structurées basées sur les informations réelles
 * de la boutique, du catalogue et des coffrets en base de données.
 */

class Seo
{
    /**
     * Construit le schéma Bakery / LocalBusiness à partir des données réelles `atelier_info`
     */
    public static function buildBakerySchema(array $atelier, string $imageUrl = ''): array
    {
        $name = trim((string)($atelier['nom_atelier'] ?? ''));
        if ($name === '') {
            $name = defined('APP_NAME') ? APP_NAME : 'Zouza Shop';
        }

        $baseUrl = rtrim(BASE_URL, '/');
        $schema = [
            '@context' => 'https://schema.org',
            '@type'    => 'Bakery',
            'name'     => $name,
            'url'      => $baseUrl . '/',
            'image'    => $imageUrl !== '' ? $imageUrl : ($baseUrl . '/assets/img/logo.webp'),
            'priceRange' => 'DT',
        ];

        $desc = trim((string)($atelier['histoire'] ?? ''));
        if ($desc !== '') {
            $schema['description'] = mb_strimwidth(strip_tags($desc), 0, 250, '...');
        }

        $tel = trim((string)($atelier['telephone'] ?? ''));
        if ($tel !== '') {
            $schema['telephone'] = $tel;
        }

        $email = trim((string)($atelier['email'] ?? ''));
        if ($email !== '') {
            $schema['email'] = $email;
        }

        $street = trim((string)($atelier['adresse'] ?? ''));
        $city   = trim((string)($atelier['ville'] ?? ''));
        if ($street !== '' || $city !== '') {
            $schema['address'] = array_filter([
                '@type'           => 'PostalAddress',
                'streetAddress'   => $street !== '' ? $street : null,
                'addressLocality' => $city !== '' ? $city : null,
                'addressCountry'  => 'TN',
            ]);
        }

        $sameAs = [];
        foreach (['instagram_url', 'facebook_url'] as $socialKey) {
            $url = trim((string)($atelier[$socialKey] ?? ''));
            if ($url !== '' && filter_var($url, FILTER_VALIDATE_URL) !== false) {
                $sameAs[] = $url;
            }
        }
        if (!empty($sameAs)) {
            $schema['sameAs'] = $sameAs;
        }

        return $schema;
    }

    /**
     * Construit un fil d'Ariane Schema.org BreadcrumbList
     *
     * @param array<int, array{name:string, url:string}> $items
     */
    public static function buildBreadcrumbSchema(array $items): array
    {
        $listItems = [];
        $pos = 1;
        foreach ($items as $item) {
            $listItems[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => (string)$item['name'],
                'item'     => (string)$item['url'],
            ];
        }

        return [
            '@context'        => 'https://schema.org',
            '@type'           => 'BreadcrumbList',
            'itemListElement' => $listItems,
        ];
    }

    /**
     * Construit un schéma Product + Offer (devise TND) à partir de données réelles
     */
    public static function buildProductSchema(
        string $name,
        string $url,
        string $priceDecimal,
        bool $inStock,
        string $description = '',
        string $imageUrl = '',
        string $category = ''
    ): array {
        $baseUrl = rtrim(BASE_URL, '/');
        $schema = [
            '@context' => 'https://schema.org',
            '@type'    => 'Product',
            'name'     => $name,
            'url'      => $url,
            'image'    => $imageUrl !== '' ? $imageUrl : ($baseUrl . '/assets/img/logo.webp'),
            'brand'    => [
                '@type' => 'Brand',
                'name'  => defined('APP_NAME') ? APP_NAME : 'Zouza Shop',
            ],
            'offers'   => [
                '@type'         => 'Offer',
                'url'           => $url,
                'priceCurrency' => defined('APP_CURRENCY') ? APP_CURRENCY : 'TND',
                'price'         => number_format((float)$priceDecimal, 3, '.', ''),
                'availability'  => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            ],
        ];

        $cleanDesc = trim(strip_tags($description));
        if ($cleanDesc !== '') {
            $schema['description'] = $cleanDesc;
        }

        if ($category !== '') {
            $schema['category'] = $category;
        }

        return $schema;
    }
}
