# Intégration WhatsApp Business Platform (Meta Cloud API) — Phase C

Ce document décrit la configuration serveur requise pour connecter **ZOUZA SHOP (Sweet Zouzza — By Cyrine)** à l'API officielle **Meta WhatsApp Business Cloud API** lorsque les accès Meta sont prêts.

---

## 1. Architecture en place

- **Service HTTP officiel** : `core/WhatsAppCloudClient.php` (`POST https://graph.facebook.com/{api_version}/{phone_number_id}/messages`, vérification HMAC-SHA256 `X-Hub-Signature-256`).
- **Orchestration, opt-in & anti-doublon** : `core/OrderNotificationService.php` déclenché automatiquement lors des changements de statut réels dans `AdminOrderController::updateStatus()`.
- **File d'attente & historique** : `models/WhatsAppNotification.php` (`whatsapp_notifications`, `whatsapp_notification_templates`).
- **Webhook officiel** : `controllers/WhatsAppWebhookController.php` (`GET /webhooks/whatsapp` et `POST /webhooks/whatsapp`).
- **Worker cron optionnel** : `database/cron/process_whatsapp_queue.php` (CLI uniquement).

---

## 2. Statuts de commande couverts (réels dans `orders.statut`)

Les statuts réels définis dans `Order::ALLOWED_STATUSES` sont :
`pending`, `confirmed`, `preparing`, `ready`, `delivered`, `cancelled`.

> Remarque : le statut distinct `expédiée / en livraison` (`shipped`) n'existe pas dans l'ENUM actuel de `orders.statut`. Les 5 événements automatiques configurables sont donc :
> 1. `confirmed` — Confirmation de commande (`zouza_order_confirmed`)
> 2. `preparing` — Commande en préparation (`zouza_order_preparing`)
> 3. `ready` — Commande prête (`zouza_order_ready`)
> 4. `delivered` — Commande livrée / retirée (`zouza_order_delivered`)
> 5. `cancelled` — Annulation de commande (`zouza_order_cancelled`)

---

## 3. Configuration des secrets côté serveur (hors Git)

Ne jamais commiter de jetons dans Git ni les placer dans le Front Office.
Renseigner les variables suivantes dans `config/config.local.php` (ou variables d'environnement Apache/PHP) :

```php
// Indispensable en production pour les liens de suivi générés par le worker cron CLI :
define('BASE_URL', 'https://votre-domaine.tld');

define('META_WHATSAPP_ACCESS_TOKEN', 'VOTRE_JETON_PERMANENT_SYSTEM_USER');
define('META_WHATSAPP_APP_SECRET', 'VOTRE_APP_SECRET_META');
define('META_WHATSAPP_WEBHOOK_VERIFY_TOKEN', 'JETON_ALEATOIRE_VERIFICATION_WEBHOOK');
define('META_WHATSAPP_PHONE_NUMBER_ID', 'VOTRE_PHONE_NUMBER_ID');
define('META_WHATSAPP_BUSINESS_ACCOUNT_ID', 'VOTRE_WABA_ID');
define('META_WHATSAPP_API_VERSION', 'v21.0');
```

---

## 4. Prérequis Meta avant passage en mode Production (`live`)

1. Créer une application Meta dans **Meta for Developers** avec le produit **WhatsApp** et un **System User Token** permanent (scope `whatsapp_business_messaging`).
2. Vérifier le numéro d'expédition de la boutique dans WhatsApp Manager et noter le `Phone Number ID` + `WABA ID`.
3. Créer et faire approuver par Meta les **5 Utility Templates** en langue `fr` correspondant aux noms configurés dans `/admin/settings/whatsapp#templates`, avec 3 variables `{{1}}`, `{{2}}`, `{{3}}` (aucun contenu marketing).
4. Déployer le site en **HTTPS public** et déclarer le webhook dans Meta :
   - Callback URL : `https://votre-domaine.tld/webhooks/whatsapp`
   - Verify Token : valeur identique à `META_WHATSAPP_WEBHOOK_VERIFY_TOKEN`
   - Champ abonné : `messages`
5. Exécuter la migration `database/migrations/add_whatsapp_cloud_api_notifications.sql` sur la base de production (après sauvegarde), puis passer le mode dans `/admin/settings/whatsapp#cloud-api` de `Simulation` à `Production`.
6. Planifier le worker CLI toutes les 2 à 5 minutes pour les renvois automatiques en cas d'erreur temporaire (429 / 5xx) :
   ```bash
   # Linux / serveur mutualisé ou VPS :
   php /chemin/vers/zouza-shop/database/cron/process_whatsapp_queue.php

   # Windows (projet local) :
   php "C:\freelance\projet zouzza\zouza-shop\database\cron\process_whatsapp_queue.php"
   ```
