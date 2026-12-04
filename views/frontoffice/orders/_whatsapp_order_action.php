<?php
/**
 * Composant partiel : Bouton WhatsApp prérempli pour une commande
 *
 * Variables attendues :
 * - array  $order
 * - array  $whatsappConfig (injecté par Controller::render pour le layout front)
 * - string $trackingUrl
 * - bool   $hasPersistentToken
 */
$waCfg          = $whatsappConfig ?? [];
$waOrderUrl     = '';
$waDisplayPhone = '';
if (class_exists('WhatsApp') && !empty($order)) {
    $safeTrackingUrl = (!empty($hasPersistentToken) && !empty($trackingUrl)) ? (string)$trackingUrl : '';
    $waOrderUrl      = WhatsApp::buildOrderContactUrl($waCfg, $order, $safeTrackingUrl);
    $waDisplayPhone  = WhatsApp::formatDisplayNumber((string)($waCfg['whatsapp'] ?? ''));
}
?>
<?php if ($waOrderUrl !== ''): ?>
    <div class="wa-order-action-wrap">
        <a href="<?= e($waOrderUrl) ?>"
           target="_blank"
           rel="noopener noreferrer"
           class="btn btn-whatsapp-zouza w-100 py-2"
           aria-label="Contacter la boutique sur WhatsApp<?= $waDisplayPhone !== '' ? ' (' . e($waDisplayPhone) . ')' : '' ?> au sujet de la commande <?= e((string)($order['reference'] ?? '')) ?>">
            <?= WhatsApp::iconSvg(18) ?>
            <span>Contacter sur WhatsApp</span>
        </a>
        <div class="text-muted text-center mt-1" style="font-size: 0.72rem;">
            <?= $waDisplayPhone !== '' ? 'WhatsApp : ' . e($waDisplayPhone) . ' &bull; ' : '' ?>Message prérempli avec votre référence (sans coordonnées ni adresse).
        </div>
    </div>
<?php endif; ?>
