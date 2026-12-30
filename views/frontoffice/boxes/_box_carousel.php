<?php
/**
 * Composant partiel réutilisable : Carrousel / Galerie photo d'un coffret (prédéfini ou format)
 *
 * Variables attendues avant inclusion :
 * - string $carouselId               Identifiant unique DOM du carrousel
 * - array  $carouselImages           Liste ordonnée des noms de fichiers
 * - string $carouselFolder           (Optionnel) Dossier d'uploads ('boxes' ou 'products', défaut 'boxes')
 * - string $carouselAlt              Texte alternatif de base
 * - string $carouselTitle            Titre affiché dans la fenêtre d'agrandissement
 * - string $carouselFallbackIcon     Entité HTML / SVG si aucune image
 * - string $carouselFallbackLabel    Titre si aucune image
 * - string $carouselFallbackSublabel (Optionnel) Sous-texte si aucune image
 * - string $carouselBadgeHtml        (Optionnel) Badge HTML superposé en haut à droite
 * - string $carouselHeight           (Optionnel) Hauteur CSS (défaut '220px')
 */

$rootDir        = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 3);
$carouselFolder = (isset($carouselFolder) && in_array($carouselFolder, ['boxes', 'products'], true))
    ? $carouselFolder
    : 'boxes';
$carouselImages = array_values(array_filter($carouselImages ?? [], static function ($img) use ($rootDir, $carouselFolder): bool {
    $clean = trim((string)$img);
    return $clean !== '' && file_exists($rootDir . '/uploads/' . $carouselFolder . '/' . $clean);
}));
$carouselHeight           = $carouselHeight ?? '220px';
$carouselDefaultModalTitle = $carouselDefaultModalTitle ?? 'Aperçu';
$carouselTitle            = $carouselTitle ?? $carouselAlt ?? $carouselDefaultModalTitle;
$carouselFallbackSublabel = $carouselFallbackSublabel ?? '';
$imageUrls                = array_map(fn($img) => BASE_URL . '/uploads/' . $carouselFolder . '/' . rawurlencode((string)$img), $carouselImages);
$photoCount               = count($carouselImages);
?>
<div class="position-relative product-image-container text-center box-gallery-container" style="height: <?= e($carouselHeight) ?>; overflow: hidden;">
    <?php if ($photoCount > 1): ?>
        <div id="<?= e($carouselId) ?>"
             class="carousel slide h-100 box-gallery-carousel"
             data-bs-interval="false"
             data-gallery-title="<?= e($carouselTitle) ?>"
             data-gallery-images="<?= e(json_encode($imageUrls)) ?>">
            <div class="carousel-indicators box-carousel-indicators mb-2">
                <?php foreach ($carouselImages as $idx => $imgFile): ?>
                    <button type="button"
                            data-bs-target="#<?= e($carouselId) ?>"
                            data-bs-slide-to="<?= $idx ?>"
                            class="<?= $idx === 0 ? 'active' : '' ?>"
                            aria-current="<?= $idx === 0 ? 'true' : 'false' ?>"
                            aria-label="<?= e(__('common.photo')) ?> <?= $idx + 1 ?>"></button>
                <?php endforeach; ?>
            </div>

            <div class="carousel-inner h-100">
                <?php foreach ($carouselImages as $idx => $imgFile): ?>
                    <div class="carousel-item h-100 <?= $idx === 0 ? 'active' : '' ?>">
                        <img src="<?= BASE_URL ?>/uploads/<?= e($carouselFolder) ?>/<?= e(rawurlencode((string)$imgFile)) ?>"
                             alt="<?= e($carouselAlt) ?> (<?= e(__('common.photo')) ?> <?= $idx + 1 ?>/<?= $photoCount ?>)"
                             class="w-100 h-100 box-gallery-zoomable"
                             data-slide-index="<?= $idx ?>"
                             loading="lazy"
                             style="object-fit: cover; cursor: zoom-in;"
                             onerror="this.classList.add('d-none'); if (this.nextElementSibling) { this.nextElementSibling.classList.remove('d-none'); }">
                        <div class="zouza-img-fallback d-none">
                            <div class="zouza-img-fallback-monogram" aria-hidden="true">
                                <span style="font-size: 1.75rem;"><?= $carouselFallbackIcon ?></span>
                            </div>
                            <span class="small fw-semibold"><?= e($carouselFallbackLabel) ?></span>
                            <?php if ($carouselFallbackSublabel !== ''): ?>
                                <span class="small text-muted mt-1"><?= e($carouselFallbackSublabel) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <button class="carousel-control-prev box-carousel-control" type="button" data-bs-target="#<?= e($carouselId) ?>" data-bs-slide="prev" aria-label="<?= e(__('common.prev_photo')) ?>">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            </button>
            <button class="carousel-control-next box-carousel-control" type="button" data-bs-target="#<?= e($carouselId) ?>" data-bs-slide="next" aria-label="<?= e(__('common.next_photo')) ?>">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
            </button>
        </div>

        <!-- Indicateur nombre de photos + bouton agrandir -->
        <button type="button"
                class="position-absolute top-0 start-0 m-3 btn btn-sm box-photo-count-badge rounded-pill px-2 py-1 border-0 box-gallery-trigger"
                data-gallery-title="<?= e($carouselTitle) ?>"
                data-gallery-images="<?= e(json_encode($imageUrls)) ?>"
                data-slide-index="0"
                title="<?= e(__('common.zoom_photos', ['count' => $photoCount])) ?>"
                aria-label="<?= e(__('common.zoom_photos', ['count' => $photoCount])) ?>">
            <span aria-hidden="true">&#128247;</span> <?= $photoCount ?> <?= e(__('common.photos')) ?>
        </button>
    <?php elseif ($photoCount === 1): ?>
        <img src="<?= BASE_URL ?>/uploads/<?= e($carouselFolder) ?>/<?= e(rawurlencode((string)$carouselImages[0])) ?>"
             alt="<?= e($carouselAlt) ?>"
             class="w-100 h-100 box-gallery-zoomable"
             data-gallery-title="<?= e($carouselTitle) ?>"
             data-gallery-images="<?= e(json_encode($imageUrls)) ?>"
             data-slide-index="0"
             loading="lazy"
             style="object-fit: cover; cursor: zoom-in;"
             onerror="this.classList.add('d-none'); if (this.nextElementSibling) { this.nextElementSibling.classList.remove('d-none'); }">
        <div class="zouza-img-fallback d-none" role="img" aria-label="<?= e($carouselAlt) ?>">
            <div class="zouza-img-fallback-monogram" aria-hidden="true">
                <span style="font-size: 1.75rem;"><?= $carouselFallbackIcon ?></span>
            </div>
            <span class="small fw-semibold"><?= e($carouselFallbackLabel) ?></span>
            <?php if ($carouselFallbackSublabel !== ''): ?>
                <span class="small text-muted mt-1"><?= e($carouselFallbackSublabel) ?></span>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="zouza-img-fallback" role="img" aria-label="<?= e($carouselAlt) ?>">
            <div class="zouza-img-fallback-monogram" aria-hidden="true">
                <span style="font-size: 1.75rem;"><?= $carouselFallbackIcon ?></span>
            </div>
            <span class="small fw-semibold"><?= e($carouselFallbackLabel) ?></span>
            <?php if ($carouselFallbackSublabel !== ''): ?>
                <span class="small text-muted mt-1"><?= e($carouselFallbackSublabel) ?></span>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($carouselBadgeHtml)): ?>
        <?= $carouselBadgeHtml ?>
    <?php endif; ?>
</div>

<?php if (empty($GLOBALS['_zouzaBoxGalleryModalRendered'])): ?>
    <?php $GLOBALS['_zouzaBoxGalleryModalRendered'] = true; ?>
    <!-- Modale unique d'agrandissement photo pour examiner les coffrets en détail -->
    <div class="modal fade" id="boxGalleryModal" tabindex="-1" aria-labelledby="boxGalleryModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden bg-white">
                <div class="modal-header border-bottom bg-light py-3">
                    <h5 class="modal-title fw-bold text-dark" id="boxGalleryModalLabel">Aperçu du coffret</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
                </div>
                <div class="modal-body p-3 bg-dark-subtle text-center position-relative">
                    <div id="boxGalleryModalCarousel" class="carousel slide" data-bs-interval="false">
                        <div class="carousel-inner" id="boxGalleryModalSlides"></div>
                        <button class="carousel-control-prev box-carousel-control d-none" id="boxGalleryModalPrev" type="button" data-bs-target="#boxGalleryModalCarousel" data-bs-slide="prev" aria-label="Photo précédente">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                        </button>
                        <button class="carousel-control-next box-carousel-control d-none" id="boxGalleryModalNext" type="button" data-bs-target="#boxGalleryModalCarousel" data-bs-slide="next" aria-label="Photo suivante">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                        </button>
                    </div>
                </div>
                <div class="modal-footer justify-content-center bg-white border-top py-2 d-none" id="boxGalleryModalThumbs"></div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('boxGalleryModal');
        const titleEl = document.getElementById('boxGalleryModalLabel');
        const slidesEl = document.getElementById('boxGalleryModalSlides');
        const thumbsEl = document.getElementById('boxGalleryModalThumbs');
        const prevBtn = document.getElementById('boxGalleryModalPrev');
        const nextBtn = document.getElementById('boxGalleryModalNext');
        const carouselEl = document.getElementById('boxGalleryModalCarousel');

        if (!modalEl || typeof bootstrap === 'undefined') return;
        const bsModal = new bootstrap.Modal(modalEl);

        function openGalleryModal(title, images, startIndex) {
            if (!Array.isArray(images) || images.length === 0) return;

            const existingCarousel = bootstrap.Carousel.getInstance(carouselEl);
            if (existingCarousel) {
                existingCarousel.dispose();
            }

            titleEl.textContent = title || 'Aperçu du coffret';
            slidesEl.innerHTML = '';
            thumbsEl.innerHTML = '';

            const idx = Math.max(0, Math.min(parseInt(startIndex, 10) || 0, images.length - 1));

            images.forEach(function (src, i) {
                const slide = document.createElement('div');
                slide.className = 'carousel-item' + (i === idx ? ' active' : '');

                const img = document.createElement('img');
                img.src = src;
                img.alt = (title || 'Coffret') + ' - Photo ' + (i + 1);
                img.className = 'd-block mx-auto rounded-3 shadow-sm';
                img.style.maxHeight = '68vh';
                img.style.maxWidth = '100%';
                img.style.objectFit = 'contain';
                slide.appendChild(img);
                slidesEl.appendChild(slide);

                if (images.length > 1) {
                    const thumbBtn = document.createElement('button');
                    thumbBtn.type = 'button';
                    thumbBtn.className = 'btn p-0 border rounded overflow-hidden box-modal-thumb-btn' + (i === idx ? ' active' : '');
                    thumbBtn.setAttribute('data-bs-target', '#boxGalleryModalCarousel');
                    thumbBtn.setAttribute('data-bs-slide-to', String(i));
                    thumbBtn.setAttribute('aria-label', 'Afficher la photo ' + (i + 1));
                    const thumbImg = document.createElement('img');
                    thumbImg.src = src;
                    thumbImg.alt = 'Miniature ' + (i + 1);
                    thumbImg.style.width = '56px';
                    thumbImg.style.height = '56px';
                    thumbImg.style.objectFit = 'cover';
                    thumbBtn.appendChild(thumbImg);
                    thumbsEl.appendChild(thumbBtn);
                }
            });

            if (images.length > 1) {
                prevBtn.classList.remove('d-none');
                nextBtn.classList.remove('d-none');
                thumbsEl.classList.remove('d-none');
            } else {
                prevBtn.classList.add('d-none');
                nextBtn.classList.add('d-none');
                thumbsEl.classList.add('d-none');
            }

            new bootstrap.Carousel(carouselEl, { interval: false });
            bsModal.show();
        }

        carouselEl.addEventListener('slid.bs.carousel', function (ev) {
            thumbsEl.querySelectorAll('.box-modal-thumb-btn').forEach(function (btn, i) {
                btn.classList.toggle('active', i === ev.to);
            });
        });

        document.addEventListener('click', function (ev) {
            const zoomTarget = ev.target.closest('.box-gallery-zoomable, .box-gallery-trigger');
            if (!zoomTarget) return;

            const host = zoomTarget.dataset.galleryImages ? zoomTarget : zoomTarget.closest('[data-gallery-images]');
            if (!host) return;

            try {
                const images = JSON.parse(host.dataset.galleryImages || '[]');
                const title = host.dataset.galleryTitle || 'Aperçu du coffret';
                const startIndex = zoomTarget.dataset.slideIndex || 0;
                openGalleryModal(title, images, startIndex);
            } catch (e) {
                // Ignorer en cas de JSON invalide
            }
        });
    });
    </script>
<?php endif; ?>
