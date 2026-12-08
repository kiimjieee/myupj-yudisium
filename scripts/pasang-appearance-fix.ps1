$ErrorActionPreference = 'Stop'
$projectRoot = (Get-Location).Path
$linkTag = '<link rel="stylesheet" href="{{ asset(''css/myupj-appearance-tune.css'') }}?v=20261130-4">'
$required = @(
    (Join-Path $projectRoot 'public\css\myupj-appearance-tune.css'),
    (Join-Path $projectRoot 'public\images\background-gedung-upj.jpg')
)
$layouts = @(
    (Join-Path $projectRoot 'resources\views\layouts\app.blade.php'),
    (Join-Path $projectRoot 'resources\views\gate\layout.blade.php')
)
if (-not (Test-Path (Join-Path $projectRoot 'artisan'))) {
    throw 'Jalankan script dari root project Laravel (folder yang berisi artisan).'
}
foreach ($file in $required) {
    if (-not (Test-Path $file)) { throw "File belum ditemukan: $file. Ekstrak seluruh ZIP ke root project." }
}
foreach ($layoutPath in $layouts) {
    if (-not (Test-Path $layoutPath)) { throw "Layout tidak ditemukan: $layoutPath" }
    $layout = [System.IO.File]::ReadAllText($layoutPath)
    if ($layout -notmatch 'myupj-appearance-tune\.css') {
        if ($layout -notmatch '(?i)</head>') { throw "Tag </head> tidak ditemukan: $layoutPath" }
        $layout = [regex]::Replace($layout, '(?i)</head>', ($linkTag + "`r`n</head>"), 1)
        [System.IO.File]::WriteAllText($layoutPath, $layout, (New-Object System.Text.UTF8Encoding $false))
        Write-Host "Appearance CSS dipasang: $layoutPath" -ForegroundColor Green
    } else {
        Write-Host "Appearance CSS sudah terpasang: $layoutPath" -ForegroundColor Cyan
    }
}
Write-Host ''
Write-Host 'Background gedung dan desain langkah pendaftaran berhasil diaktifkan.' -ForegroundColor Green
Write-Host 'Jalankan: php artisan optimize:clear, lalu refresh dengan Ctrl+F5.' -ForegroundColor Cyan
