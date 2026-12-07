<?php
/**
 * ZOUZA SHOP - Limiteur de Tentatives d'Authentification (Anti Force-Brute)
 *
 * Enregistre de façon atomique (flock + JSON) les échecs d'authentification dans
 * un dossier protégé (`logs/auth_ratelimit/`) sans dépendre d'une migration SQL.
 * Protège à la fois contre les attaques ciblant une IP+email, un email distribué
 * ou le balayage depuis une même IP.
 */

class LoginRateLimiter
{
    public const MAX_ATTEMPTS_IP_EMAIL = 5;
    public const MAX_ATTEMPTS_EMAIL    = 10;
    public const MAX_ATTEMPTS_IP       = 15;
    public const WINDOW_SECONDS        = 900; // 15 minutes

    private string $storageDir;
    /** @var callable */
    private $clock;

    public function __construct(?string $storageDir = null, ?callable $clock = null)
    {
        $baseRoot         = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__);
        $this->storageDir = rtrim($storageDir ?? ($baseRoot . '/logs/auth_ratelimit'), "/\\");
        $this->clock      = $clock ?? static fn(): int => time();

        $this->ensureStorageProtected();
    }

    /**
     * Vérifie si une tentative pour ce couple (IP, email) doit être bloquée.
     *
     * @return array{blocked: bool, retry_after: int, scope: string|null}
     */
    public function isBlocked(string $ip, string $email): array
    {
        $now = ($this->clock)();
        $maxRetry = 0;
        $blockedScope = null;

        foreach ($this->buildBuckets($ip, $email) as $scope => $spec) {
            $timestamps = $this->readValidTimestamps($spec['file'], $now);
            if (count($timestamps) >= $spec['limit']) {
                $oldest = (int)$timestamps[0];
                $retry  = max(1, ($oldest + self::WINDOW_SECONDS) - $now);
                if ($retry > $maxRetry) {
                    $maxRetry     = $retry;
                    $blockedScope = $scope;
                }
            }
        }

        return [
            'blocked'     => $blockedScope !== null,
            'retry_after' => $maxRetry,
            'scope'       => $blockedScope,
        ];
    }

    /**
     * Enregistre un échec d'authentification sur les seaux concernés.
     *
     * @return array{blocked: bool, retry_after: int, scope: string|null}
     */
    public function recordFailure(string $ip, string $email): array
    {
        $now = ($this->clock)();
        $maxRetry = 0;
        $blockedScope = null;

        foreach ($this->buildBuckets($ip, $email) as $scope => $spec) {
            $timestamps = $this->mutateBucket($spec['file'], static function (array $existing) use ($now): array {
                $cutoff = $now - self::WINDOW_SECONDS;
                $filtered = array_values(array_filter(
                    $existing,
                    static fn($ts): bool => is_int($ts) && $ts > $cutoff && $ts <= ($now + 60)
                ));
                $filtered[] = $now;
                return $filtered;
            });

            if (count($timestamps) >= $spec['limit']) {
                $oldest = (int)$timestamps[0];
                $retry  = max(1, ($oldest + self::WINDOW_SECONDS) - $now);
                if ($retry > $maxRetry) {
                    $maxRetry     = $retry;
                    $blockedScope = $scope;
                }
            }
        }

        if (mt_rand(1, 50) === 1) {
            $this->cleanupExpired(86400);
        }

        return [
            'blocked'     => $blockedScope !== null,
            'retry_after' => $maxRetry,
            'scope'       => $blockedScope,
        ];
    }

    /**
     * Réinitialise les compteurs lors d'une connexion administrateur réussie.
     */
    public function clear(string $ip, string $email): void
    {
        foreach ($this->buildBuckets($ip, $email) as $spec) {
            if (is_file($spec['file'])) {
                @unlink($spec['file']);
            }
        }
    }

    /**
     * Supprime les fichiers d'état expirés plus anciens que $maxAgeSeconds.
     */
    public function cleanupExpired(int $maxAgeSeconds = 86400): void
    {
        if (!is_dir($this->storageDir)) {
            return;
        }

        $now = ($this->clock)();
        $files = glob($this->storageDir . '/*.json');
        if (!is_array($files)) {
            return;
        }

        foreach ($files as $file) {
            $mtime = @filemtime($file);
            if ($mtime !== false && ($now - $mtime) > $maxAgeSeconds) {
                @unlink($file);
            }
        }
    }

    /**
     * Construit les clés hachées (aucun email ou IP en clair dans les noms de fichiers).
     *
     * @return array<string, array{file: string, limit: int}>
     */
    private function buildBuckets(string $ip, string $email): array
    {
        $normIp    = $this->normalizeIp($ip);
        $normEmail = mb_strtolower(trim($email), 'UTF-8');

        $buckets = [];
        if ($normEmail !== '') {
            $buckets['ip_email'] = [
                'file'  => $this->storageDir . '/ie_' . hash('sha256', $normIp . '|' . $normEmail) . '.json',
                'limit' => self::MAX_ATTEMPTS_IP_EMAIL,
            ];
            $buckets['email'] = [
                'file'  => $this->storageDir . '/em_' . hash('sha256', $normEmail) . '.json',
                'limit' => self::MAX_ATTEMPTS_EMAIL,
            ];
        }
        $buckets['ip'] = [
            'file'  => $this->storageDir . '/ip_' . hash('sha256', $normIp) . '.json',
            'limit' => self::MAX_ATTEMPTS_IP,
        ];

        return $buckets;
    }

    private function normalizeIp(string $ip): string
    {
        $trimmed = trim($ip);
        if ($trimmed === '' || filter_var($trimmed, FILTER_VALIDATE_IP) === false) {
            return '0.0.0.0';
        }
        return $trimmed;
    }

    /**
     * @return int[]
     */
    private function readValidTimestamps(string $filePath, int $now): array
    {
        if (!is_file($filePath)) {
            return [];
        }

        $fh = @fopen($filePath, 'rb');
        if ($fh === false) {
            return [];
        }

        try {
            if (!@flock($fh, LOCK_SH)) {
                return [];
            }
            $raw = stream_get_contents($fh);
            @flock($fh, LOCK_UN);
        } finally {
            @fclose($fh);
        }

        $decoded = json_decode((string)$raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $cutoff = $now - self::WINDOW_SECONDS;
        return array_values(array_filter(
            $decoded,
            static fn($ts): bool => is_int($ts) && $ts > $cutoff && $ts <= ($now + 60)
        ));
    }

    /**
     * Lit, transforme et écrit atomiquement un fichier de seau sous verrou exclusif.
     *
     * @param callable(int[]): int[] $mutator
     * @return int[]
     */
    private function mutateBucket(string $filePath, callable $mutator): array
    {
        $this->ensureStorageProtected();

        $fh = @fopen($filePath, 'c+b');
        if ($fh === false) {
            return [];
        }

        try {
            if (!@flock($fh, LOCK_EX)) {
                return [];
            }

            rewind($fh);
            $raw = stream_get_contents($fh);
            $decoded = ($raw !== false && $raw !== '') ? json_decode($raw, true) : [];
            if (!is_array($decoded)) {
                $decoded = [];
            }

            $updated = $mutator($decoded);

            rewind($fh);
            ftruncate($fh, 0);
            fwrite($fh, json_encode($updated));
            fflush($fh);
            @flock($fh, LOCK_UN);

            return $updated;
        } finally {
            @fclose($fh);
        }
    }

    private function ensureStorageProtected(): void
    {
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0750, true);
        }

        $htaccessPath = $this->storageDir . '/.htaccess';
        if (is_dir($this->storageDir) && !file_exists($htaccessPath)) {
            $rules = "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n";
            @file_put_contents($htaccessPath, $rules, LOCK_EX);
        }
    }
}
