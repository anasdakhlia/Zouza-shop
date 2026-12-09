# Déploiement sécurisé vers la préproduction (Windows / XAMPP)

## Principe

La copie de préproduction (`C:\xampp\htdocs\zouza_shop_preprod`) n'est **jamais** mise à jour par `git pull` ni par copie brute du dossier de développement.
Les scripts [deploy_preprod.ps1](deploy_preprod.ps1) et [rollback_preprod.ps1](rollback_preprod.ps1) exportent uniquement les fichiers applicatifs depuis un **commit Git validé** (`git archive`), après vérifications et création d'un snapshot complet hors webroot (`C:\xampp_backups\preprod_releases`).

## Ce qui est synchronisé vs préservé

### Synchronisé (code et ressources applicatives uniquement)
- Entrée et sécurité Apache : `index.php`, `.htaccess`, `robots.txt`, `.gitignore`, `.env.example`, `uploads/.htaccess`
- Modèles de config : `config/config.php`, `config/config.example.php`, `config/database.php`
- Code MVC et assets : `assets/`, `controllers/`, `core/`, `models/`, `views/`
- Référence migrations (lecture seule, jamais exécutée auto) : `database/migrations/`, `database/schema.sql`

### Toujours préservé (jamais écrasé ni supprimé sur la préproduction)
- Configuration privée : `config/config.local.php` et éventuel `.env`
- Base de données `zouza_shop_preprod` (et `zouza_shop` en dev)
- Photos téléversées : `uploads/products/*`, `uploads/boxes/*`, `uploads/flavors/*`, `uploads/atelier/*`
- Journaux et rate-limiting : `logs/php_errors.log`, `logs/auth_ratelimit/*`
- Sauvegardes historiques (`database/backups/`, `*.sql.bak`, `*.dump`) et `database/seed.sql` (exclu de la synchro et jamais exécuté)

## Garde-fous intégrés

1. Refuse toute destination autre que `C:\xampp\htdocs\zouza_shop_preprod` (et refuse toute jonction/lien symbolique).
2. Vérifie que la branche source active est `master`, que le commit existe et qu'aucun fichier applicatif n'est laissé non commité.
3. Vérifie avant et après déploiement que `config/config.local.php` est inchangé (empreinte SHA-256), que `DB_NAME === 'zouza_shop_preprod'`, `APP_ENV === 'production'` et `whatsapp_api_enabled === 0`.
4. **Contrôle des migrations SQL** : compare `database/migrations/*.sql`. Si une migration est nouvelle ou modifiée, bloque par défaut et signale tout mot-clé destructif (`DROP`, `TRUNCATE`, `DELETE FROM`, `ALTER TABLE ... DROP`). Aucune requête SQL n'est jamais exécutée automatiquement.
5. Vérifie la syntaxe PHP (`php -l`) et restaure automatiquement le snapshot précédent si un contrôle post-déploiement échoue.

## Procédure manuelle de déploiement

1. Validez et commitez vos modifications dans le projet de développement sur `master` :
   ```powershell
   git status
   git add <fichiers_modifies>
   git commit -m "feat: description claire"
   ```
2. *(Simulation recommandée sans modification)* :
   ```powershell
   .\deploy\deploy_preprod.ps1 -DryRun
   ```
3. *(Si une nouvelle migration SQL existe dans `database/migrations/`)* : examinez le fichier `.sql`, vérifiez qu'il est non destructif, exécutez-le manuellement dans phpMyAdmin/`mysql` sur `zouza_shop_preprod` après sauvegarde, puis déployez le code avec `-AcknowledgePendingMigrations`.
4. Exécutez le déploiement :
   ```powershell
   .\deploy\deploy_preprod.ps1
   ```
5. En cas de régression, restaurez immédiatement la version précédente du code :
   ```powershell
   .\deploy\rollback_preprod.ps1
   ```
   Les snapshots et rapports complets sont conservés hors webroot dans `C:\xampp_backups\preprod_releases\`.
