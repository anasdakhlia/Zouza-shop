<?php
declare(strict_types=1);

/**
 * ZOUZA SHOP - Worker CLI de traitement de la file WhatsApp (Phase C)
 *
 * Exécutable uniquement en ligne de commande / tâche cron serveur :
 *   php database/cron/process_whatsapp_queue.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Accès interdit.');
}

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../core/OrderNotificationService.php';

$service = new OrderNotificationService();
$stats   = $service->processPendingQueue(25);

echo sprintf(
    "[%s] File WhatsApp traitée (%d) : sent=%d, simulated=%d, failed=%d, skipped=%d\n",
    date('Y-m-d H:i:s'),
    $stats['total'],
    $stats['sent'],
    $stats['simulated'],
    $stats['failed'],
    $stats['skipped']
);
