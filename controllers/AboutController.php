<?php
/**
 * ZOUZA SHOP - Contrôleur Public "À Propos & Atelier"
 *
 * Affiche la présentation de Sweet Zouzza — By Cyrine, son histoire,
 * l'adresse et les horaires de l'atelier, les coordonnées de contact
 * et les consignes de retrait sur place.
 */

require_once __DIR__ . '/../core/Controller.php';
require_once __DIR__ . '/../models/About.php';

class AboutController extends Controller
{
    private About $aboutModel;

    public function __construct()
    {
        $this->aboutModel = new About();
    }

    /**
     * Affiche la page publique "À propos / Notre Atelier"
     */
    public function index(): void
    {
        $atelier = $this->aboutModel->getInfo();

        $ogImage = !empty($atelier['image'])
            ? BASE_URL . '/uploads/atelier/' . $atelier['image']
            : BASE_URL . '/assets/img/logo.webp';

        $suggestionOld   = (string)($_SESSION['_suggestion_old'] ?? '');
        $suggestionError = (string)($_SESSION['_suggestion_error'] ?? '');
        unset($_SESSION['_suggestion_old'], $_SESSION['_suggestion_error']);

        $aboutUrl = Lang::url('/about');
        $this->render('frontoffice/about', [
            'pageTitle'       => __('about.seo_prefix') . ' — ' . ($atelier['nom_atelier'] ?? APP_NAME),
            'metaDescription' => mb_strimwidth((string)($atelier['histoire'] ?? __('site.default_meta')), 0, 155, '...'),
            'canonicalUrl'    => $aboutUrl,
            'hreflangUrls'    => Lang::buildHreflangMap('/about'),
            'ogImage'         => $ogImage,
            'structuredData'  => [
                Seo::buildBakerySchema($atelier, $ogImage),
                Seo::buildBreadcrumbSchema([
                    ['name' => __('nav.home'), 'url' => Lang::url('/')],
                    ['name' => __('nav.about'), 'url' => $aboutUrl],
                ]),
            ],
            'atelier'         => $atelier,
            'suggestionOld'   => $suggestionOld,
            'suggestionError' => $suggestionError,
        ], 'front');
    }

    /**
     * Valide une suggestion de saveur/produit et redirige vers WhatsApp Click to Chat (sans envoi automatique).
     */
    public function suggest(): void
    {
        $this->validateCsrf();

        $allowedReturns = ['/about', '/products'];
        $rawReturn      = trim((string)($_POST['return_to'] ?? '/about'));
        $returnTo       = in_array($rawReturn, $allowedReturns, true) ? $rawReturn : '/about';

        $rawSuggestion = trim((string)($_POST['suggestion'] ?? ''));
        $clean         = WhatsApp::sanitizeInlineText($rawSuggestion, WhatsApp::MAX_SUGGESTION_LENGTH);

        if (mb_strlen($clean) < 2) {
            $_SESSION['_suggestion_old']   = $rawSuggestion;
            $_SESSION['_suggestion_error'] = 'Veuillez saisir une suggestion de saveur ou de produit (au moins 2 caractères).';
            Session::setFlash('error', 'Veuillez saisir une suggestion valide avant l\'envoi.');
            $this->redirect($returnTo);
        }

        $waConfig = $this->loadFrontWhatsAppConfig();
        $waUrl    = WhatsApp::buildSuggestionUrl($clean, $waConfig);

        if ($waUrl === '') {
            $_SESSION['_suggestion_old']   = $clean;
            $_SESSION['_suggestion_error'] = 'La redirection WhatsApp est momentanément indisponible.';
            Session::setFlash('error', 'Le service WhatsApp de la boutique est temporairement indisponible.');
            $this->redirect($returnTo);
        }

        unset($_SESSION['_suggestion_old'], $_SESSION['_suggestion_error']);
        $this->redirect($waUrl);
    }
}
