$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$routesPath = Join-Path $root 'routes\web.php'
$resetRoutesPath = Join-Path $root 'routes\password-reset.php'
$loginPath = Join-Path $root 'resources\views\auth\login.blade.php'

if (!(Test-Path $routesPath) -or !(Test-Path $resetRoutesPath) -or !(Test-Path $loginPath)) {
    throw 'Jalankan script dari project Laravel yang berisi routes/web.php dan resources/views/auth/login.blade.php.'
}

$routes = Get-Content -LiteralPath $routesPath -Raw
$includeLine = "require_once __DIR__ . '/password-reset.php';"
if ($routes -notmatch [regex]::Escape($includeLine)) {
    $stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
    $backupDir = Join-Path $root "storage\app\patch-backups\password-reset-$stamp"
    New-Item -ItemType Directory -Force -Path $backupDir | Out-Null
    Copy-Item -LiteralPath $routesPath -Destination (Join-Path $backupDir 'web.php')
    Add-Content -LiteralPath $routesPath -Value "`r`n// MyUPJ password reset routes`r`n$includeLine`r`n"
    Write-Host "Routes password reset ditambahkan. Backup: $backupDir" -ForegroundColor Green
} else {
    Write-Host 'Routes password reset sudah terpasang; tidak ada duplikasi.' -ForegroundColor Yellow
}

$login = Get-Content -LiteralPath $loginPath -Raw
if ($login -notmatch "route\('password\.request'\)") {
    $stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
    $backupDir = Join-Path $root "storage\app\patch-backups\password-reset-$stamp"
    New-Item -ItemType Directory -Force -Path $backupDir | Out-Null
    Copy-Item -LiteralPath $loginPath -Destination (Join-Path $backupDir 'login.blade.php')
    $needle = '(?s)(<label>Password.*?</label>)\s*(<label class="checkline">)'
    $replacement = '$1' + "`r`n                <div class=`"password-reset-link-row`"><a href=`"{{ route('password.request') }}`">Lupa password?</a></div>`r`n                " + '$2'
    $updated = [regex]::Replace($login, $needle, $replacement, 1)
    if ($updated -eq $login) {
        throw 'Titik sisip tautan lupa password tidak ditemukan pada login.blade.php. Route sudah dipasang; tambahkan link secara manual atau gunakan login view dari paket.'
    }
    Set-Content -LiteralPath $loginPath -Value $updated -Encoding UTF8
    Write-Host "Link Lupa password ditambahkan. Backup: $backupDir" -ForegroundColor Green
} else {
    Write-Host 'Link Lupa password sudah ada; tidak ada duplikasi.' -ForegroundColor Yellow
}

Write-Host 'Aktivasi selesai. Jalankan php artisan migrate lalu php artisan optimize:clear.' -ForegroundColor Green
