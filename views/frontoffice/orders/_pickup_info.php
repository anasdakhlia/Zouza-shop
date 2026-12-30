<?php
/**
 * Composant partiel : Encadré d'informations pour le retrait gratuit à l'atelier
 *
 * Variable attendue :
 * - array $atelier Informations de l'atelier (issues de About::getInfo())
 */
$atelierName      = trim((string)($atelier['nom_atelier'] ?? 'Sweet Zouzza — By Cyrine'));
$atelierAddress   = trim((string)($atelier['adresse'] ?? 'Menzel Bouzelfa'));
$atelierCity      = trim((string)($atelier['ville'] ?? 'Nabeul, Tunisie'));
$atelierHours     = trim((string)($atelier['horaires'] ?? 'Tous les jours sauf le lundi'));
$atelierPhone     = trim((string)($atelier['telephone'] ?? '99324295'));
$atelierMaps      = trim((string)($atelier['google_maps_url'] ?? ''));
$atelierNotes     = trim((string)($atelier['instructions_retrait'] ?? ''));
?>
<div class="p-3 rounded-3 border bg-light">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
        <div>
            <div class="fw-bold text-dark small">&#127978; <?= e($atelierName) ?></div>
            <div class="small text-muted">
                <?= e($atelierAddress) ?><?= $atelierCity !== '' ? ', ' . e($atelierCity) : '' ?>
            </div>
        </div>
        <a href="<?= e(Lang::url('/about')) ?>" class="btn btn-sm btn-outline-secondary py-1 px-2" style="font-size: 0.75rem;" target="_blank" rel="noopener">
            Infos atelier &rarr;
        </a>
    </div>

    <div class="row g-2 small text-muted mb-2">
        <div class="col-sm-6">
            <strong class="text-dark">Horaires :</strong><br>
            <?= nl2br(e($atelierHours)) ?>
        </div>
        <div class="col-sm-6">
            <strong class="text-dark">Téléphone / WhatsApp :</strong><br>
            <a href="tel:<?= e(preg_replace('/\s+/', '', $atelierPhone)) ?>" class="text-decoration-none text-zouza fw-semibold">
                <?= e($atelierPhone) ?>
            </a>
        </div>
    </div>

    <?php if ($atelierNotes !== ''): ?>
        <div class="small text-secondary bg-white border rounded-2 p-2 mb-2">
            <?= nl2br(e($atelierNotes)) ?>
        </div>
    <?php endif; ?>

    <?php if ($atelierMaps !== ''): ?>
        <a href="<?= e($atelierMaps) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
            &#128205; Voir sur Google Maps
        </a>
    <?php else: ?>
        <div class="small text-muted fst-italic">
            &#128172; La localisation Google Maps exacte vous sera envoyée par WhatsApp après validation de votre commande.
        </div>
    <?php endif; ?>
</div>
