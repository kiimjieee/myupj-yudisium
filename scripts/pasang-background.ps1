$ErrorActionPreference = 'Stop'
$projectRoot = (Get-Location).Path
$cssTarget = Join-Path $projectRoot 'public\css\campus-background.css'
$imageTarget = Join-Path $projectRoot 'public\images\background-gedung-upj.jpg'
$layoutPaths = @(
    (Join-Path $projectRoot 'resources\views\layouts\app.blade.php'),
    (Join-Path $projectRoot 'resources\views\gate\layout.blade.php')
)
$linkTag = '<link rel="stylesheet" href="{{ asset(''css/campus-background.css'') }}?v=20261130-2">'

if (-not (Test-Path (Join-Path $projectRoot 'artisan'))) {
    throw 'Folder aktif bukan root Laravel. Jalankan script dari C:\xampp\htdocs\myupj-yudisium-srs.'
}
if (-not (Test-Path $cssTarget) -or -not (Test-Path $imageTarget)) {
    throw 'File CSS/foto belum ada. Ekstrak seluruh ZIP ke root project terlebih dahulu.'
}
foreach ($layoutPath in $layoutPaths) {
    if (-not (Test-Path $layoutPath)) { throw "Layout tidak ditemukan: $layoutPath" }
    $layout = [System.IO.File]::ReadAllText($layoutPath)
    if ($layout -notmatch [regex]::Escape('campus-background.css')) {
        if ($layout -notmatch '(?i)</head>') { throw "Tag </head> tidak ditemukan: $layoutPath" }
        $layout = [regex]::Replace($layout, '(?i)</head>', ($linkTag + "`r`n</head>"), 1)
        [System.IO.File]::WriteAllText($layoutPath, $layout, (New-Object System.Text.UTF8Encoding $false))
        Write-Host "Stylesheet ditambahkan: $layoutPath" -ForegroundColor Green
    } else {
        Write-Host "Stylesheet sudah terpasang: $layoutPath" -ForegroundColor Cyan
    }
}
Write-Host ''
Write-Host 'Background gedung kampus aktif untuk seluruh role dan portal setelah login.' -ForegroundColor Green
Write-Host 'Login dan halaman ganti password tidak diubah.' -ForegroundColor Cyan
Write-Host 'Berikutnya jalankan: php artisan optimize:clear'
