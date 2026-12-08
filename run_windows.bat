@echo off
setlocal
cd /d "%~dp0"
if not exist composer.json (
  echo [ERROR] Jalankan dari folder utama proyek yang berisi composer.json.
  pause
  exit /b 1
)
if not exist vendor\autoload.php (
  echo [ERROR] Dependency belum terpasang. Jalankan setup_windows.bat terlebih dahulu.
  pause
  exit /b 1
)
if not exist storage\framework\sessions mkdir storage\framework\sessions
if not exist storage\framework\views mkdir storage\framework\views
if not exist storage\framework\cache\data mkdir storage\framework\cache\data
if not exist storage\logs mkdir storage\logs
php artisan serve --host=127.0.0.1 --port=8000
