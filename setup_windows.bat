@echo off
setlocal EnableExtensions
cd /d "%~dp0"

echo ======================================================
echo  MYUPJ YUDISIUM PROTOTYPE - INSTALASI BARU
echo ======================================================

echo.
where php >nul 2>nul
if errorlevel 1 (
  echo [ERROR] PHP tidak ditemukan. Tambahkan C:\xampp\php ke PATH.
  pause
  exit /b 1
)
where composer >nul 2>nul
if errorlevel 1 (
  echo [ERROR] Composer tidak ditemukan. Instal Composer, lalu buka terminal baru.
  pause
  exit /b 1
)
if not exist composer.json (
  echo [ERROR] composer.json tidak ada. Jalankan file ini dari folder utama proyek.
  pause
  exit /b 1
)
if not exist artisan (
  echo [ERROR] File artisan tidak ditemukan. Ekstrak ZIP ke folder proyek dengan benar.
  pause
  exit /b 1
)
if not exist .env (
  copy .env.example .env >nul
)

if not exist storage\framework\sessions mkdir storage\framework\sessions
if not exist storage\framework\views mkdir storage\framework\views
if not exist storage\framework\cache\data mkdir storage\framework\cache\data
if not exist storage\logs mkdir storage\logs
if not exist bootstrap\cache mkdir bootstrap\cache

 echo.
 echo LANGKAH WAJIB SEBELUM MELANJUTKAN:
 echo 1. Jalankan MySQL pada XAMPP.
 echo 2. Buat database myupj_yudisium_srs_baru melalui phpMyAdmin.
 echo    Atau import file CREATE_DATABASE.sql.
 echo 3. Pastikan .env memakai database myupj_yudisium_srs_baru.
 echo.
 echo PERINGATAN DATA:
 echo Perintah migrate --seed akan menyiapkan sampel prototype dan dapat menyelaraskan
 echo ulang cohort mahasiswa serta pendaftaran pada periode prototype. Jalankan hanya
 echo pada database prototype yang baru/kosong atau setelah backup database.
 echo Jangan gunakan pada database produksi atau database berisi data penting.
 echo.
 choice /C YN /M "Database ini khusus prototype dan sudah siap diisi data demo"
 if errorlevel 2 exit /b 1

echo.
echo [1/4] Menginstal dependency Composer...
composer install
if errorlevel 1 goto :failed

echo.
echo [2/4] Memeriksa application key...
findstr /B /C:"APP_KEY=base64:" .env >nul
if errorlevel 1 (
  php artisan key:generate
  if errorlevel 1 goto :failed
) else (
  echo APP_KEY sudah ada; tidak diubah.
)

echo.
echo [3/4] Membuat tabel dan mengisi data prototype...
php artisan migrate --seed
if errorlevel 1 goto :failed

echo.
echo [4/4] Membersihkan cache...
php artisan optimize:clear
if errorlevel 1 goto :failed

echo.
echo ======================================================
echo INSTALASI SELESAI
echo Jalankan run_windows.bat atau: php artisan serve
echo Buka http://127.0.0.1:8000
echo ======================================================
pause
exit /b 0

:failed
echo.
echo [GAGAL] Baca pesan error di atas. Jangan jalankan migrate:fresh.
pause
exit /b 1
