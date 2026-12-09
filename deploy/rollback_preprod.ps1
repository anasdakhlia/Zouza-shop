<#
.SYNOPSIS
    Restaure la version precedente du code en preproduction sans modifier la base, config.local.php, uploads ni logs.
#>
[CmdletBinding()]
param(
    [string]$SnapshotPath = '',
    [string]$DestinationPath = 'C:\xampp\htdocs\zouza_shop_preprod',
    [string]$BackupRoot = 'C:\xampp_backups\preprod_releases',
    [string]$PhpExe = 'C:\xampp\php\php.exe',
    [string]$ExpectedDbName = 'zouza_shop_preprod'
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
    if ($LASTEXITCODE -ge 8) {
        throw "Echec robocopy ($Src -> $Dst), code=$LASTEXITCODE"
    }
}

$NormalizedDest    = [System.IO.Path]::GetFullPath($DestinationPath).TrimEnd('\', '/')
$ExpectedDestExact = 'C:\xampp\htdocs\zouza_shop_preprod'
if ($NormalizedDest -ine $ExpectedDestExact) {
    throw "REFUS ROLLBACK : destination '$NormalizedDest' non autorisee."
}
if (-not (Test-Path -LiteralPath $NormalizedDest -PathType Container)) {
    throw "REFUS ROLLBACK : destination introuvable ($NormalizedDest)."
}

$LocalConfigPath = Join-Path $NormalizedDest 'config\config.local.php'
if (-not (Test-Path -LiteralPath $LocalConfigPath -PathType Leaf)) {
    throw "REFUS ROLLBACK : config.local.php absent."
}

$ReleaseStateFile = Join-Path $BackupRoot 'preprod_current_release.json'
if ([string]::IsNullOrWhiteSpace($SnapshotPath)) {
    if (-not (Test-Path -LiteralPath $ReleaseStateFile)) {
        throw "Aucun snapshot specifie et '$ReleaseStateFile' introuvable."
    }
    $stateObj = Get-Content -LiteralPath $ReleaseStateFile -Raw | ConvertFrom-Json
    $SnapshotPath = [string]$stateObj.rollback_snapshot
}

if (-not (Test-Path -LiteralPath $SnapshotPath -PathType Container)) {
    throw "Snapshot rollback introuvable : $SnapshotPath"
}

$ManifestPath = Join-Path $SnapshotPath 'manifest.json'
$SnapshotCode = Join-Path $SnapshotPath 'code'
if (-not (Test-Path -LiteralPath $ManifestPath) -or -not (Test-Path -LiteralPath $SnapshotCode)) {
    throw "Snapshot invalide (manifest.json ou code/ manquant) : $SnapshotPath"
}

$Manifest = Get-Content -LiteralPath $ManifestPath -Raw | ConvertFrom-Json
$PreConfigSha256 = (Get-FileHash -LiteralPath $LocalConfigPath -Algorithm SHA256).Hash
$PreUploadsCount = (Get-ChildItem -LiteralPath (Join-Path $NormalizedDest 'uploads') -Recurse -File).Count

Write-Host "=== ZOUZA SHOP - ROLLBACK CODE PREPRODUCTION ===" -ForegroundColor Yellow
Write-Host "    Snapshot source : $SnapshotPath"

# Sauvegarde de securite avant ecrasement par rollback
$Timestamp = Get-Date -Format 'yyyyMMdd_HHmmss'
$PreRollbackSafetyDir = Join-Path $BackupRoot "pre_rollback_$Timestamp\code"
New-Item -ItemType Directory -Path $PreRollbackSafetyDir -Force | Out-Null

foreach ($dirRel in $Manifest.pure_dirs) {
    $liveDir = Join-Path $NormalizedDest $dirRel
    if (Test-Path -LiteralPath $liveDir) {
        Invoke-RobocopyMirror -Src $liveDir -Dst (Join-Path $PreRollbackSafetyDir $dirRel)
    }
}
foreach ($fileRel in $Manifest.allow_files) {
    $liveFile = Join-Path $NormalizedDest $fileRel
    if (Test-Path -LiteralPath $liveFile) {
        $dstSafety = Join-Path $PreRollbackSafetyDir $fileRel
        $p = Split-Path -Parent $dstSafety
        if (-not (Test-Path -LiteralPath $p)) {
            New-Item -ItemType Directory -Path $p -Force | Out-Null
        }
        Copy-Item -LiteralPath $liveFile -Destination $dstSafety -Force
    }
}

# Restauration stricte du code depuis le snapshot (sans jamais toucher uploads, logs, config.local.php, BDD)
foreach ($dirRel in $Manifest.pure_dirs) {
    $snapDir = Join-Path $SnapshotCode $dirRel
    $liveDir = Join-Path $NormalizedDest $dirRel
    if (Test-Path -LiteralPath $snapDir) {
        Invoke-RobocopyMirror -Src $snapDir -Dst $liveDir
    }
}
foreach ($fileRel in $Manifest.allow_files) {
    $snapFile = Join-Path $SnapshotCode $fileRel
    if (Test-Path -LiteralPath $snapFile) {
        $liveFile = Join-Path $NormalizedDest $fileRel
        $p = Split-Path -Parent $liveFile
        if (-not (Test-Path -LiteralPath $p)) {
            New-Item -ItemType Directory -Path $p -Force | Out-Null
        }
        Copy-Item -LiteralPath $snapFile -Destination $liveFile -Force
    }
}

# Controle post-rollback
$PostConfigSha256 = (Get-FileHash -LiteralPath $LocalConfigPath -Algorithm SHA256).Hash
if ($PostConfigSha256 -ne $PreConfigSha256) {
    throw "CRITIQUE ROLLBACK : config.local.php modifie !"
}
$PostUploadsCount = (Get-ChildItem -LiteralPath (Join-Path $NormalizedDest 'uploads') -Recurse -File).Count
if ($PostUploadsCount -lt $PreUploadsCount) {
    throw "CRITIQUE ROLLBACK : perte de fichiers uploads ($PostUploadsCount < $PreUploadsCount) !"
}

$tmpCheck = [System.IO.Path]::GetTempFileName() + '.php'
try {
    [System.IO.File]::WriteAllText($tmpCheck, "<?php`nrequire '$($NormalizedDest.Replace('\', '/'))/config/database.php';`n`$db = Database::getConnection()->query('SELECT DATABASE()')->fetchColumn();`necho `$db . '|' . APP_ENV;`n", $Utf8NoBom)
    $checkOut = (& $PhpExe $tmpCheck 2>&1).Trim()
    if ($LASTEXITCODE -ne 0 -or $checkOut -ne "$ExpectedDbName|production") {
        throw "CRITIQUE ROLLBACK : config runtime invalide ($checkOut)"
    }
} finally {
    Remove-Item -LiteralPath $tmpCheck -Force -ErrorAction SilentlyContinue
}

$HttpCode = 'NON_TESTE'
try {
    $resp = Invoke-WebRequest -Uri 'http://localhost/zouza_shop_preprod/' -UseBasicParsing -TimeoutSec 8
    $HttpCode = [string]$resp.StatusCode
} catch {
    $HttpCode = 'ERR:' + $_.Exception.Message
}

$ReportsDir = Join-Path $BackupRoot 'reports'
if (-not (Test-Path -LiteralPath $ReportsDir)) {
    New-Item -ItemType Directory -Path $ReportsDir -Force | Out-Null
}

$ReleaseStateUpdate = @{
    release_id          = "rollback_$Timestamp"
    rolled_back_at      = (Get-Date -Format 'yyyy-MM-dd HH:mm:ss')
    commit_sha          = [string]($Manifest.previous_commit)
    rollback_snapshot   = $SnapshotPath
    restored_snapshot   = $SnapshotPath
    reverted_commit     = [string]($Manifest.deploying_commit)
    restored_commit     = [string]($Manifest.previous_commit)
    destination         = $NormalizedDest
    preprod_db          = $ExpectedDbName
    config_local_sha256 = $PostConfigSha256
    uploads_count       = $PostUploadsCount
    http_status         = $HttpCode
}
Write-Utf8File -Path $ReleaseStateFile -Text ($ReleaseStateUpdate | ConvertTo-Json -Depth 4)

$RollbackReport = Join-Path $ReportsDir "rollback_$Timestamp.md"
$ReportText = @"
# Rapport de rollback preproduction - $Timestamp

- **Snapshot restaure** : ``$SnapshotPath`` (snapshot cree avant le deploiement du commit ``$($Manifest.deploying_commit)``)
- **Destination** : ``$NormalizedDest``
- **Sauvegarde de securite pre-rollback** : ``$PreRollbackSafetyDir``
- **Integrite config.local.php (SHA-256)** : ``$PostConfigSha256`` (inchange)
- **Uploads conserves** : $PostUploadsCount fichier(s)
- **Base preprod verifiee** : ``$ExpectedDbName`` (APP_ENV=``production``)
- **Sonde HTTP** : $HttpCode
"@
Write-Utf8File -Path $RollbackReport -Text $ReportText

Write-Host "[OK] Rollback reussi vers $SnapshotPath | DB=$ExpectedDbName | Uploads=$PostUploadsCount | HTTP=$HttpCode" -ForegroundColor Green
Write-Host "     Rapport : $RollbackReport"
