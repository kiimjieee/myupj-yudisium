@echo off
setlocal EnableExtensions
cd /d "%~dp0"

echo ======================================================
echo  MYUPJ YUDISIUM - SETUP PROTOTYPE LOKAL
echo ======================================================

where php >nul 2>nul
if errorlevel 1 (
  echo [ERROR] PHP tidak ditemukan. Tambahkan C:\xampp\php ke PATH Windows.
  pause
  exit /b 1
)
if not exist artisan (
  echo [ERROR] File artisan tidak ditemukan. Ekstrak ZIP ke folder project dengan benar.
  pause
  exit /b 1
)
if not exist .env (
  copy .env.example .env >nul
  if errorlevel 1 goto :failed
  echo [INFO] .env dibuat dari .env.example. Periksa konfigurasi DB_* sebelum melanjutkan.
) else (
  echo [INFO] .env yang sudah ada dipertahankan dan tidak ditimpa.
)

php -m | findstr /I /C:"pdo_mysql" >nul
if errorlevel 1 (
  echo [ERROR] Ekstensi pdo_mysql belum aktif pada PHP yang dipakai.
  echo Aktifkan extension=pdo_mysql pada php.ini XAMPP lalu buka terminal baru.
  pause
  exit /b 1
)
php -m | findstr /I /C:"mbstring" >nul
if errorlevel 1 (
  echo [ERROR] Ekstensi mbstring belum aktif pada PHP yang dipakai.
  pause
  exit /b 1
)
php -m | findstr /I /C:"openssl" >nul
if errorlevel 1 (
  echo [ERROR] Ekstensi openssl belum aktif pada PHP yang dipakai.
  pause
  exit /b 1
)
php -m | findstr /I /C:"fileinfo" >nul
if errorlevel 1 (
  echo [ERROR] Ekstensi fileinfo belum aktif pada PHP yang dipakai.
  pause
  exit /b 1
)

if not exist vendor\autoload.php (
  echo [INFO] Folder vendor tidak ditemukan. Composer diperlukan untuk memasang dependency.
  where composer >nul 2>nul
  if errorlevel 1 (
    echo [ERROR] Composer tidak ditemukan. Instal Composer atau pulihkan folder vendor.
    pause
    exit /b 1
  )
  composer install --no-interaction --prefer-dist
  if errorlevel 1 goto :failed
) else (
  echo [INFO] Dependency vendor tersedia. Composer dilewati.
)

if not exist storage\app\private mkdir storage\app\private
if not exist storage\framework\sessions mkdir storage\framework\sessions
if not exist storage\framework\views mkdir storage\framework\views
if not exist storage\framework\cache\data mkdir storage\framework\cache\data
if not exist storage\logs mkdir storage\logs
if not exist bootstrap\cache mkdir bootstrap\cache

findstr /B /C:"APP_KEY=base64:" .env >nul
if errorlevel 1 (
  echo [INFO] Membuat APP_KEY...
  php artisan key:generate
  if errorlevel 1 goto :failed
) else (
  echo [INFO] APP_KEY sudah tersedia; tidak diubah.
)

echo.
echo PERHATIAN DATABASE:
echo - Buat database myupj_yudisium_srs_baru terlebih dahulu melalui phpMyAdmin.
echo - Migration dan seeder berikut hanya untuk database prototype baru/kosong.
echo - Jangan lanjutkan jika database berisi data penting atau data project lama.
echo.
choice /C YN /M "Lanjutkan migrate --seed pada database prototype baru ini"
if errorlevel 2 exit /b 1

php artisan migrate --seed
if errorlevel 1 goto :failed
php artisan optimize:clear
if errorlevel 1 goto :failed

echo.
echo ======================================================
echo SETUP SELESAI
echo Jalankan run_windows.bat, lalu buka http://127.0.0.1:8000
echo ======================================================
pause
exit /b 0

:failed
echo.
echo [GAGAL] Baca pesan error di atas. Jangan menjalankan migrate:fresh.
pause
exit /b 1
