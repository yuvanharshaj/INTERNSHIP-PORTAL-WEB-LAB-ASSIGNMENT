# tools/run_local.ps1
# Starts InternLaunch locally using PHP's built-in server on http://localhost:8000
# Automatically locates php.exe and its ext/ folder so Windows PHP works even without php.ini.
# No secrets are required or set.

$ErrorActionPreference = "Stop"

$phpCmd = Get-Command php -ErrorAction SilentlyContinue
if (-not $phpCmd) {
    Write-Host "ERROR: php.exe was not found on your PATH." -ForegroundColor Red
    Write-Host "Install PHP 8 and add its folder to PATH, then re-run this script."
    exit 1
}

$phpDir = Split-Path -Parent $phpCmd.Source
$extDir = Join-Path $phpDir "ext"
if (-not (Test-Path $extDir)) {
    Write-Host "ERROR: PHP ext folder not found at $extDir" -ForegroundColor Red
    exit 1
}

# Always run from the project root so router.php and relative paths resolve cleanly
$projectRoot = Split-Path -Parent $PSScriptRoot
Push-Location $projectRoot
try {
    Write-Host ""
    Write-Host "Starting InternLaunch..." -ForegroundColor Cyan
    Write-Host "  URL : http://localhost:8000" -ForegroundColor Green
    Write-Host "  PHP : $($phpCmd.Source)"
    Write-Host "  Stop: Press Ctrl + C"
    Write-Host ""

    & $phpCmd.Source `
        -d "extension_dir=$extDir" `
        -d "extension=pdo_sqlite" `
        -d "extension=fileinfo" `
        -d "extension=mbstring" `
        -d "upload_max_filesize=5M" `
        -d "post_max_size=8M" `
        -S "localhost:8000" `
        "router.php"
}
finally {
    Pop-Location
}
