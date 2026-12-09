<#
.SYNOPSIS
    Deploie le code valide depuis Git vers la preproduction locale Windows/XAMPP sans ecraser les donnees.

.DESCRIPTION
    Synchronise uniquement les fichiers applicatifs suivis par Git (depuis un commit valide via `git archive`)
    vers `C:\xampp\htdocs\zouza_shop_preprod`.
    Preserve strictement : config.local.php, .env, base de donnees, uploads/, logs/, database/backups/ et seed.sql.
    Realise un snapshot code + sauvegarde BDD preprod avant deploiement pour permettre un rollback immediat.
#>
[CmdletBinding()]
param(
    [string]$Branch = 'master',
    [string]$Commit = '',
    [string]$DestinationPath = 'C:\xampp\htdocs\zouza_shop_preprod',
    [string]$BackupRoot = 'C:\xampp_backups\preprod_releases',
    [string]$PhpExe = 'C:\xampp\php\php.exe',
    [string]$MysqldumpExe = 'C:\xampp\mysql\bin\mysqldump.exe',
    [string]$ExpectedDbName = 'zouza_shop_preprod',
    [string]$ExpectedPreprodUrl = 'http://localhost/zouza_shop_preprod',
    [switch]$AllowDirty,
    [switch]$AcknowledgePendingMigrations,
    [switch]$DryRun
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'

$Utf8NoBom = New-Object System.Text.UTF8Encoding($false)

function Write-Utf8File {
    param([string]$Path, [string]$Text)
    $dir = Split-Path -Parent $Path
    if (-not (Test-Path -LiteralPath $dir)) {
        New-Item -ItemType Directory -Path $dir -Force | Out-Null
    }
    [System.IO.File]::WriteAllText($Path, $Text, $Utf8NoBom)
}

function Invoke-RobocopyMirror {
    param([string]$Src, [string]$Dst)
    if (-not (Test-Path -LiteralPath $Dst)) {
        New-Item -ItemType Directory -Path $Dst -Force | Out-Null
    }
    & robocopy.exe $Src $Dst /MIR /NFL /NDL /NJH /NJS /NC /NS /R:2 /W:1 | Out-Null
    $rc = $LASTEXITCODE
    if ($rc -ge 8) {
        throw "Echec robocopy ($Src -> $Dst), code=$rc"
    }
}

function Copy-AllowlistedTreeToSnapshot {
    param(
        [string]$RootDir,
        [string]$SnapshotCodeDir,
        [string[]]$PureDirs,
        [string[]]$AllowFiles
    )
    foreach ($dirRel in $PureDirs) {
        $srcDir = Join-Path $RootDir $dirRel
        if (Test-Path -LiteralPath $srcDir) {
            $dstDir = Join-Path $SnapshotCodeDir $dirRel
            Invoke-RobocopyMirror -Src $srcDir -Dst $dstDir
        }
    }
    foreach ($fileRel in $AllowFiles) {
        $srcFile = Join-Path $RootDir $fileRel
        if (Test-Path -LiteralPath $srcFile) {
            $dstFile = Join-Path $SnapshotCodeDir $fileRel
            $dstParent = Split-Path -Parent $dstFile
            if (-not (Test-Path -LiteralPath $dstParent)) {
                New-Item -ItemType Directory -Path $dstParent -Force | Out-Null
            }
            Copy-Item -LiteralPath $srcFile -Destination $dstFile -Force
        }
    }
}

function Get-PreprodRuntimeState {
    param([string]$TargetRoot, [string]$PhpBin)
    $phpScript = @"
require '$($TargetRoot.Replace('\', '/'))/config/database.php';
`$pdo = Database::getConnection();
`$tables = [];
foreach (`$pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as `$t) {
    `$tables[`$t] = (int)`$pdo->query("SELECT COUNT(*) FROM ``" . str_replace('``', '', `$t) . "``")->fetchColumn();
}
`$wa = `$pdo->query('SELECT whatsapp_enabled, whatsapp_api_enabled, whatsapp_api_mode FROM atelier_info LIMIT 1')->fetch();
echo json_encode([
    'db' => `$pdo->query('SELECT DATABASE()')->fetchColumn(),
    'env' => APP_ENV,
    'base_url' => BASE_URL,
    'log_file' => APP_LOG_FILE,
    'host' => DB_HOST,
    'port' => DB_PORT,
    'wa_api_enabled' => (int)(`$wa['whatsapp_api_enabled'] ?? 0),
    'wa_mode' => (string)(`$wa['whatsapp_api_mode'] ?? ''),
    'tables' => `$tables,
], JSON_UNESCAPED_SLASHES);
"@
    $tmpPhp = [System.IO.Path]::GetTempFileName() + '.php'
    try {
        [System.IO.File]::WriteAllText($tmpPhp, "<?php`n$phpScript", $Utf8NoBom)
        $jsonOut = & $PhpBin $tmpPhp 2>&1
        if ($LASTEXITCODE -ne 0) {
            throw "Verification PHP preprod echouee : $jsonOut"
        }
        return ($jsonOut | Out-String | ConvertFrom-Json)
    } finally {
        Remove-Item -LiteralPath $tmpPhp -Force -ErrorAction SilentlyContinue
    }
}

function Get-DevRuntimeDbCheck {
    param([string]$DevRoot, [string]$PhpBin)
    $phpScript = @"
require '$($DevRoot.Replace('\', '/'))/config/database.php';
`$pdo = Database::getConnection();
echo json_encode([
    'db' => `$pdo->query('SELECT DATABASE()')->fetchColumn(),
    'orders' => (int)`$pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'products' => (int)`$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
]);
"@
    $tmpPhp = [System.IO.Path]::GetTempFileName() + '.php'
    try {
        [System.IO.File]::WriteAllText($tmpPhp, "<?php`n$phpScript", $Utf8NoBom)
        $out = & $PhpBin $tmpPhp 2>&1
        if ($LASTEXITCODE -ne 0) {
            throw "Verification BDD dev echouee : $out"
        }
        return ($out | Out-String | ConvertFrom-Json)
    } finally {
        Remove-Item -LiteralPath $tmpPhp -Force -ErrorAction SilentlyContinue
    }
}

function Test-PhpSyntaxTree {
    param([string]$TargetRoot, [string]$PhpBin)
    $phpFiles = Get-ChildItem -LiteralPath $TargetRoot -Recurse -File -Filter '*.php' | Where-Object {
        $rel = $_.FullName.Substring($TargetRoot.Length).TrimStart('\')
        $rel -eq 'index.php' -or
        $rel -match '^(config\\(config|database|config\.example)\.php|core\\|models\\|controllers\\)'
    }
    foreach ($file in $phpFiles) {
        $out = & $PhpBin -l $file.FullName 2>&1
        if ($LASTEXITCODE -ne 0) {
            throw "Erreur de syntaxe PHP dans $($file.FullName) : $out"
        }
    }
    return $phpFiles.Count
}

$SourceRepo = Split-Path -Parent $PSScriptRoot
$NormalizedSource = [System.IO.Path]::GetFullPath($SourceRepo).TrimEnd('\', '/')
$NormalizedDest   = [System.IO.Path]::GetFullPath($DestinationPath).TrimEnd('\', '/')
$ExpectedDestExact = 'C:\xampp\htdocs\zouza_shop_preprod'

Write-Host "=== ZOUZA SHOP - DEPLOIEMENT SECURISE VERS PREPRODUCTION ===" -ForegroundColor Cyan

# 1. Controle strict de la destination
if ($NormalizedDest -ine $ExpectedDestExact) {
    throw "REFUS : destination '$NormalizedDest' non autorisee. Seule '$ExpectedDestExact' est autorisee."
}
if ($NormalizedDest -ieq $NormalizedSource -or $NormalizedDest -ieq 'C:\xampp\htdocs\zouza-shop' -or $NormalizedDest -ieq 'C:\freelance\projet zouzza\zouza-shop') {
    throw "REFUS : la destination cible le repertoire de developpement."
}
if (-not (Test-Path -LiteralPath $NormalizedDest -PathType Container)) {
    throw "REFUS : dossier de preproduction introuvable ($NormalizedDest)."
}
$destItem = Get-Item -LiteralPath $NormalizedDest -Force
if ($destItem.Attributes -band [System.IO.FileAttributes]::ReparsePoint) {
    throw "REFUS : '$NormalizedDest' est un lien symbolique / jonction."
}

$LocalConfigPath = Join-Path $NormalizedDest 'config\config.local.php'
if (-not (Test-Path -LiteralPath $LocalConfigPath -PathType Leaf)) {
    throw "REFUS : '$LocalConfigPath' manquant en preproduction. Isolation requise avant deploiement."
}
if (-not (Test-Path -LiteralPath $PhpExe -PathType Leaf)) {
    throw "PHP introuvable : $PhpExe"
}

# 2. Controle Git source (branche + commit + proprete du code)
$inGit = & git.exe -C $NormalizedSource rev-parse --is-inside-work-tree 2>$null
if ($LASTEXITCODE -ne 0 -or $inGit.Trim() -ne 'true') {
    throw "REFUS : '$NormalizedSource' n'est pas un depot Git valide."
}

$CurrentBranch = (& git.exe -C $NormalizedSource rev-parse --abbrev-ref HEAD).Trim()
if ($CurrentBranch -eq 'HEAD' -or $CurrentBranch -ne $Branch) {
    throw "REFUS : branche active '$CurrentBranch' != '$Branch' attendue."
}

$TargetRef = if ([string]::IsNullOrWhiteSpace($Commit)) { $Branch } else { $Commit.Trim() }
$TargetSha = (& git.exe -C $NormalizedSource rev-parse --verify "$TargetRef^{commit}" 2>$null)
if ($LASTEXITCODE -ne 0 -or [string]::IsNullOrWhiteSpace($TargetSha)) {
    throw "REFUS : commit/reference introuvable ($TargetRef)."
}
$TargetSha = $TargetSha.Trim()
$ShortSha  = $TargetSha.Substring(0, 7)

# Verifier que $TargetSha appartient bien a $Branch
& git.exe -C $NormalizedSource merge-base --is-ancestor $TargetSha $Branch
if ($LASTEXITCODE -ne 0) {
    throw "REFUS : le commit '$ShortSha' n'appartient pas a l'historique de '$Branch'."
}

$CommitSubject = (& git.exe -C $NormalizedSource log -1 --format=%s $TargetSha).Trim()

$CodeCheckPaths = @(
    'assets', 'controllers', 'core', 'models', 'views',
    'config/config.php', 'config/config.example.php', 'config/database.php',
    'index.php', '.htaccess', 'robots.txt', 'database/migrations', 'uploads/.htaccess'
)
$dirtyCode = & git.exe -C $NormalizedSource status --porcelain -- @CodeCheckPaths
if ($dirtyCode -and -not $AllowDirty) {
    throw ("REFUS : modifications non commitees dans le code applicatif (commitez d'abord ou passez -AllowDirty) :`n" + ($dirtyCode -join "`n"))
}

$dirtyAll = & git.exe -C $NormalizedSource status --porcelain
if ($dirtyAll) {
    Write-Host "[INFO] L'export utilise uniquement le commit Git $ShortSha ($Branch). Les fichiers locaux non commites sont ignores :" -ForegroundColor Yellow
    $dirtyAll | ForEach-Object { Write-Host "       $_" -ForegroundColor DarkGray }
}

# 3. Verification etat pre-deploiement preprod & dev
$PreState = Get-PreprodRuntimeState -TargetRoot $NormalizedDest -PhpBin $PhpExe
if ($PreState.db -ne $ExpectedDbName) {
    throw "REFUS : la preproduction pointe vers '$($PreState.db)' au lieu de '$ExpectedDbName'."
}
if ($PreState.env -ne 'production') {
    throw "REFUS : APP_ENV en preproduction vaut '$($PreState.env)' au lieu de 'production'."
}
if ($PreState.wa_api_enabled -ne 0) {
    throw "REFUS : WhatsApp Cloud API doit rester desactivee (whatsapp_api_enabled=0)."
}

$DevBefore = Get-DevRuntimeDbCheck -DevRoot $NormalizedSource -PhpBin $PhpExe
if ($DevBefore.db -ne 'zouza_shop') {
    throw "REFUS : la base dev attendue est 'zouza_shop', detectee '$($DevBefore.db)'."
}

$PreConfigSha256 = (Get-FileHash -LiteralPath $LocalConfigPath -Algorithm SHA256).Hash
$PreUploadsDir   = Join-Path $NormalizedDest 'uploads'
$PreUploadsCount = (Get-ChildItem -LiteralPath $PreUploadsDir -Recurse -File).Count
$PreLogPath      = Join-Path $NormalizedDest 'logs\php_errors.log'
$PreLogSize      = if (Test-Path -LiteralPath $PreLogPath) { (Get-Item -LiteralPath $PreLogPath).Length } else { 0 }

# 4. Preparation du staging propre depuis git archive (liste blanche stricte)
$SyncDirs = @('assets', 'controllers', 'core', 'models', 'views', 'database\migrations')
$SyncFiles = @(
    '.env.example',
    '.gitignore',
    '.htaccess',
    'AGENTS.md',
    'README.md',
    'index.php',
    'robots.txt',
    'config\config.php',
    'config\config.example.php',
    'config\database.php',
    'config\.gitkeep',
    'database\schema.sql',
    'database\README.md',
    'database\README_WHATSAPP_CLOUD_API.md',
    'uploads\.htaccess'
)

$ArchiveCandidates = @(
    '.env.example', '.gitignore', '.htaccess', 'AGENTS.md', 'README.md', 'index.php', 'robots.txt',
    'assets', 'controllers', 'core', 'models', 'views',
    'config/config.php', 'config/config.example.php', 'config/database.php', 'config/.gitkeep',
    'database/schema.sql', 'database/README.md', 'database/README_WHATSAPP_CLOUD_API.md', 'database/migrations',
    'uploads/.htaccess'
)

$CommittedTreePaths = & git.exe -C $NormalizedSource ls-tree -r --name-only $TargetSha
$ExportArgs = @()
foreach ($cand in $ArchiveCandidates) {
    $candSlash = $cand -replace '\\', '/'
    $exists = $CommittedTreePaths | Where-Object { $_ -eq $candSlash -or $_ -like "$candSlash/*" } | Select-Object -First 1
    if ($exists) {
        $ExportArgs += $candSlash
    }
}
if ($ExportArgs.Count -eq 0) {
    throw "REFUS : aucun fichier exportable trouve dans le commit $ShortSha."
}

$Timestamp = Get-Date -Format 'yyyyMMdd_HHmmss'
$StageRoot = Join-Path $env:TEMP ("zouza_preprod_stage_$Timestamp")
$TarPath   = Join-Path $env:TEMP ("zouza_preprod_stage_$Timestamp.tar")
New-Item -ItemType Directory -Path $StageRoot -Force | Out-Null

try {
    & git.exe -C $NormalizedSource archive --format=tar --output="$TarPath" $TargetSha -- @ExportArgs
    if ($LASTEXITCODE -ne 0) {
        throw "Echec git archive pour $ShortSha"
    }
    & C:\Windows\System32\tar.exe -xf "$TarPath" -C "$StageRoot"
    if ($LASTEXITCODE -ne 0) {
        throw "Echec extraction tar dans staging"
    }

    # Controle anti-fuite strict sur le staging avant toute copie
    $ForbiddenChecks = @(
        'config\config.local.php',
        '.env',
        '.git',
        'database\backups',
        'database\seed.sql',
        'scratch',
        'deploy',
        'logs'
    )
    foreach ($forb in $ForbiddenChecks) {
        if (Test-Path -LiteralPath (Join-Path $StageRoot $forb)) {
            throw "REFUS SECURITE : element interdit detecte dans le paquet de deploiement ($forb)."
        }
    }
    $ForbiddenPatternFiles = Get-ChildItem -LiteralPath $StageRoot -Recurse -File -Force | Where-Object {
        $rel = $_.FullName.Substring($StageRoot.Length).TrimStart('\')
        ($rel -like '.env.*' -and $rel -ne '.env.example') -or
        ($rel -like 'uploads\*' -and $rel -ne 'uploads\.htaccess') -or
        $rel -match '\.(bak|dump|log)$'
    }
    if ($ForbiddenPatternFiles) {
        $names = ($ForbiddenPatternFiles | ForEach-Object { $_.FullName }) -join '; '
        throw "REFUS SECURITE : fichiers interdits dans le staging : $names"
    }

    # 5. Controle strict des migrations SQL (aucune execution automatique)
    $StageMigDir = Join-Path $StageRoot 'database\migrations'
    $DestMigDir  = Join-Path $NormalizedDest 'database\migrations'
    $NewMigrations = @()
    $ModifiedMigrations = @()
    $DestructiveMigrations = @()

    if (Test-Path -LiteralPath $StageMigDir) {
        $stageSqls = Get-ChildItem -LiteralPath $StageMigDir -Filter '*.sql' -File
        foreach ($sqlFile in $stageSqls) {
            $dstSql = Join-Path $DestMigDir $sqlFile.Name
            $isChanged = $false
            if (-not (Test-Path -LiteralPath $dstSql)) {
                $NewMigrations += $sqlFile.Name
                $isChanged = $true
            } else {
                $t1 = ([System.IO.File]::ReadAllText($sqlFile.FullName)) -replace "`r`n", "`n"
                $t2 = ([System.IO.File]::ReadAllText($dstSql)) -replace "`r`n", "`n"
                $sha = [System.Security.Cryptography.SHA256]::Create()
                try {
                    $h1 = [BitConverter]::ToString($sha.ComputeHash($Utf8NoBom.GetBytes($t1)))
                    $h2 = [BitConverter]::ToString($sha.ComputeHash($Utf8NoBom.GetBytes($t2)))
                } finally {
                    $sha.Dispose()
                }
                if ($h1 -ne $h2) {
                    $ModifiedMigrations += $sqlFile.Name
                    $isChanged = $true
                }
            }

            if ($isChanged) {
                $sqlContent = [System.IO.File]::ReadAllText($sqlFile.FullName)
                if ($sqlContent -match '(?is)\b(DROP\s+(TABLE|COLUMN|DATABASE|INDEX|VIEW|TRIGGER|SCHEMA)|TRUNCATE\s+|DELETE\s+FROM\b|ALTER\s+TABLE\s+[^;]*?\bDROP\b)') {
                    $DestructiveMigrations += $sqlFile.Name
                }
            }
        }
    }

    if ($DestructiveMigrations.Count -gt 0 -and -not $AcknowledgePendingMigrations) {
        throw ("BLOCAGE MIGRATION DESTRUCTIVE : les migrations suivantes contiennent DROP/TRUNCATE/DELETE et ne seront JAMAIS executees automatiquement : " + ($DestructiveMigrations -join ', ') + ". Verifiez-les manuellement puis passez -AcknowledgePendingMigrations uniquement pour synchroniser le code.")
    }
    if (($NewMigrations.Count -gt 0 -or $ModifiedMigrations.Count -gt 0) -and -not $AcknowledgePendingMigrations) {
        $allPending = @($NewMigrations + $ModifiedMigrations) -join ', '
        throw "MIGRATIONS SQL EN ATTENTE ($allPending). Aucune migration SQL n'est executee automatiquement. Appliquez/verifiez les migrations non destructives manuellement puis relancez avec -AcknowledgePendingMigrations."
    }

    # Controle syntaxe PHP directement sur le staging avant copie
    [void](Test-PhpSyntaxTree -TargetRoot $StageRoot -PhpBin $PhpExe)

    if ($DryRun) {
        Write-Host "[DRY-RUN] Toutes les verifications sont valides pour $Branch ($ShortSha - '$CommitSubject')." -ForegroundColor Green
        Write-Host "          Destination : $NormalizedDest | DB : $($PreState.db) | Uploads : $PreUploadsCount | Migrations nouvelles/modifiees : $($NewMigrations.Count + $ModifiedMigrations.Count)"
        return
    }

    # 6. Creation snapshot code + sauvegarde non destructive BDD preprod
    $ReleaseId   = "${Timestamp}_${ShortSha}"
    $SnapshotDir = Join-Path $BackupRoot "release_$ReleaseId"
    $SnapshotCode = Join-Path $SnapshotDir 'code'
    $ReportsDir  = Join-Path $BackupRoot 'reports'
    New-Item -ItemType Directory -Path $SnapshotCode -Force | Out-Null
    New-Item -ItemType Directory -Path $ReportsDir -Force | Out-Null

    Copy-AllowlistedTreeToSnapshot -RootDir $NormalizedDest -SnapshotCodeDir $SnapshotCode -PureDirs $SyncDirs -AllowFiles $SyncFiles

    # Sauvegarde BDD zouza_shop_preprod uniquement via option temporaire ecrite sans transit stdout
    $PreDbDump = Join-Path $SnapshotDir 'zouza_shop_preprod_before_deploy.sql'
    if (Test-Path -LiteralPath $MysqldumpExe) {
        $tmpCnf = [System.IO.Path]::GetTempFileName()
        $tmpCnfPhp = [System.IO.Path]::GetTempFileName() + '.php'
        try {
            $cnfWriter = @"
<?php
require '$($NormalizedDest.Replace('\', '/'))/config/config.php';
`$cnf = "[client]\nhost=" . DB_HOST . "\nport=" . DB_PORT . "\nuser=" . DB_USER . "\npassword=\"" . addslashes(DB_PASS) . "\"\ndefault-character-set=utf8mb4\n";
file_put_contents('$($tmpCnf.Replace('\', '/'))', `$cnf);
"@
            Write-Utf8File -Path $tmpCnfPhp -Text $cnfWriter
            & $PhpExe $tmpCnfPhp
            if ($LASTEXITCODE -ne 0) {
                throw "Impossible de preparer le fichier d'options mysqldump."
            }
            & $MysqldumpExe "--defaults-extra-file=$tmpCnf" --single-transaction --no-create-db $ExpectedDbName "--result-file=$PreDbDump"
            if ($LASTEXITCODE -ne 0) {
                throw "Echec sauvegarde pre-deploiement mysqldump sur $ExpectedDbName"
            }
        } finally {
            Remove-Item -LiteralPath $tmpCnfPhp -Force -ErrorAction SilentlyContinue
            Remove-Item -LiteralPath $tmpCnf -Force -ErrorAction SilentlyContinue
        }
    }

    $PrevReleaseFile = Join-Path $BackupRoot 'preprod_current_release.json'
    $PrevCommit = ''
    if (Test-Path -LiteralPath $PrevReleaseFile) {
        $prevObj = Get-Content -LiteralPath $PrevReleaseFile -Raw | ConvertFrom-Json
        if ($prevObj.PSObject.Properties['commit_sha']) {
            $PrevCommit = [string]($prevObj.commit_sha)
        } elseif ($prevObj.PSObject.Properties['restored_commit']) {
            $PrevCommit = [string]($prevObj.restored_commit)
        }
    }

    $Manifest = @{
        snapshot_id      = "release_$ReleaseId"
        created_at       = (Get-Date -Format 'yyyy-MM-dd HH:mm:ss')
        captured_from    = $NormalizedDest
        previous_commit  = $PrevCommit
        deploying_commit = $TargetSha
        deploying_branch = $Branch
        pure_dirs        = $SyncDirs
        allow_files      = $SyncFiles
        pre_config_sha256 = $PreConfigSha256
        pre_uploads_count = $PreUploadsCount
    }
    Write-Utf8File -Path (Join-Path $SnapshotDir 'manifest.json') -Text ($Manifest | ConvertTo-Json -Depth 4)

    # 7. Synchronisation securisee du code vers la preproduction
    try {
        foreach ($dirRel in $SyncDirs) {
            $srcDir = Join-Path $StageRoot $dirRel
            $dstDir = Join-Path $NormalizedDest $dirRel
            if (Test-Path -LiteralPath $srcDir) {
                Invoke-RobocopyMirror -Src $srcDir -Dst $dstDir
            }
        }

        foreach ($fileRel in $SyncFiles) {
            $srcFile = Join-Path $StageRoot $fileRel
            if (Test-Path -LiteralPath $srcFile) {
                $dstFile = Join-Path $NormalizedDest $fileRel
                $dstParent = Split-Path -Parent $dstFile
                if (-not (Test-Path -LiteralPath $dstParent)) {
                    New-Item -ItemType Directory -Path $dstParent -Force | Out-Null
                }
                Copy-Item -LiteralPath $srcFile -Destination $dstFile -Force
            }
        }

        # 8. Verifications post-deploiement
        if (-not (Test-Path -LiteralPath $LocalConfigPath -PathType Leaf)) {
            throw "CRITIQUE : config.local.php absent apres deploiement !"
        }
        $PostConfigSha256 = (Get-FileHash -LiteralPath $LocalConfigPath -Algorithm SHA256).Hash
        if ($PostConfigSha256 -ne $PreConfigSha256) {
            throw "CRITIQUE : config.local.php modifie pendant le deploiement !"
        }

        $PostUploadsCount = (Get-ChildItem -LiteralPath $PreUploadsDir -Recurse -File).Count
        if ($PostUploadsCount -lt $PreUploadsCount) {
            throw "CRITIQUE : nombre d'uploads diminue ($PostUploadsCount < $PreUploadsCount) !"
        }

        $SyntaxChecked = Test-PhpSyntaxTree -TargetRoot $NormalizedDest -PhpBin $PhpExe
        $PostState = Get-PreprodRuntimeState -TargetRoot $NormalizedDest -PhpBin $PhpExe
        if ($PostState.db -ne $ExpectedDbName -or $PostState.env -ne 'production' -or $PostState.wa_api_enabled -ne 0) {
            throw "CRITIQUE : etat runtime preprod invalide apres deploiement (db=$($PostState.db), env=$($PostState.env), wa=$($PostState.wa_api_enabled))."
        }

        $DevAfter = Get-DevRuntimeDbCheck -DevRoot $NormalizedSource -PhpBin $PhpExe
        if ($DevAfter.db -ne 'zouza_shop' -or $DevAfter.orders -ne $DevBefore.orders -or $DevAfter.products -ne $DevBefore.products) {
            throw "CRITIQUE : anomalie detectee sur l'environnement de developpement."
        }
    } catch {
        Write-Host "[AUTO-ROLLBACK] Erreur post-deploiement detectee : $_" -ForegroundColor Red
        & (Join-Path $PSScriptRoot 'rollback_preprod.ps1') -SnapshotPath $SnapshotDir -DestinationPath $NormalizedDest -BackupRoot $BackupRoot -PhpExe $PhpExe
        throw
    }

    # Probe HTTP non bloquant si Apache tourne
    $HttpCode = 'NON_TESTE'
    try {
        $resp = Invoke-WebRequest -Uri ($ExpectedPreprodUrl + '/') -UseBasicParsing -TimeoutSec 8
        $HttpCode = [string]$resp.StatusCode
    } catch {
        $HttpCode = 'ERR:' + $_.Exception.Message
    }

    $PostLogSize = if (Test-Path -LiteralPath $PreLogPath) { (Get-Item -LiteralPath $PreLogPath).Length } else { 0 }

    # Mise a jour du pointeur de version + rapport de deploiement
    $ReleaseState = @{
        release_id          = $ReleaseId
        deployed_at         = (Get-Date -Format 'yyyy-MM-dd HH:mm:ss')
        branch              = $Branch
        commit_sha          = $TargetSha
        short_sha           = $ShortSha
        commit_subject      = $CommitSubject
        destination         = $NormalizedDest
        rollback_snapshot   = $SnapshotDir
        preprod_db          = $PostState.db
        config_local_sha256 = $PostConfigSha256
        uploads_count       = $PostUploadsCount
        php_lint_files      = $SyntaxChecked
        http_status         = $HttpCode
    }
    Write-Utf8File -Path $PrevReleaseFile -Text ($ReleaseState | ConvertTo-Json -Depth 4)

    $ReportPath = Join-Path $ReportsDir "deploy_$ReleaseId.md"
    $MigSummary = if (($NewMigrations.Count + $ModifiedMigrations.Count) -eq 0) {
        'Aucune migration SQL nouvelle ou modifiee.'
    } else {
        "Nouvelles: [$($NewMigrations -join ', ')] | Modifiees: [$($ModifiedMigrations -join ', ')] | Destructives detectees: [$($DestructiveMigrations -join ', ')] (non executees automatiquement)"
    }

    $ReportMd = @"
# Rapport de deploiement preproduction - $ReleaseId

- **Date** : $($ReleaseState.deployed_at)
- **Branche source** : ``$Branch``
- **Commit deploye** : ``$TargetSha`` ($CommitSubject)
- **Destination** : ``$NormalizedDest``
- **Snapshot rollback** : ``$SnapshotDir``
- **Dump preprod pre-deploiement** : ``$PreDbDump``
- **Base preprod verifiee** : ``$($PostState.db)`` (APP_ENV=``$($PostState.env)``, BASE_URL=``$($PostState.base_url)``, WhatsApp Cloud API=``$($PostState.wa_api_enabled)``)
- **Base dev verifiee intacte** : ``$($DevAfter.db)`` (commandes=$($DevAfter.orders), produits=$($DevAfter.products))
- **Integrite config.local.php (SHA-256)** : ``$PostConfigSha256`` (inchange)
- **Uploads preprod** : $PostUploadsCount fichier(s) (avant : $PreUploadsCount)
- **Logs PHP** : ``logs\php_errors.log`` preserve ($PreLogSize -> $PostLogSize octets)
- **Migrations SQL** : $MigSummary
- **Verification syntaxe PHP (`php -l`)** : $SyntaxChecked fichier(s) OK
- **Sonde HTTP** : $HttpCode

## Retour arriere rapide
``````powershell
.\deploy\rollback_preprod.ps1 -SnapshotPath "$SnapshotDir"
``````
"@
    Write-Utf8File -Path $ReportPath -Text $ReportMd

    Write-Host "[OK] Deploiement reussi : $Branch@$ShortSha -> $NormalizedDest" -ForegroundColor Green
    Write-Host "     DB preprod=$($PostState.db) | Uploads=$PostUploadsCount | Config SHA256 intact | HTTP=$HttpCode"
    Write-Host "     Rapport : $ReportPath"
} finally {
    Remove-Item -LiteralPath $StageRoot -Recurse -Force -ErrorAction SilentlyContinue
    Remove-Item -LiteralPath $TarPath -Force -ErrorAction SilentlyContinue
}
