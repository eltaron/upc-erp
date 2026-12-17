@echo off
REM ─────────────────────────────────────────────────────────────────
REM  UPC Platform — local start (double-click)
REM  Laravel 12 needs PHP 8.2+. XAMPP's Apache here runs PHP 8.0, so the
REM  site is served by PHP 8.2 (Laragon) on its own port instead.
REM ─────────────────────────────────────────────────────────────────
cd /d "%~dp0"

set "PHP=php"
if exist "G:\laragon\bin\php\php-8.2.20-Win32-vs16-x64_2\php.exe" set "PHP=G:\laragon\bin\php\php-8.2.20-Win32-vs16-x64_2\php.exe"

"%PHP%" -r "exit(version_compare(PHP_VERSION, '8.2.0', '>=') ? 0 : 1);"
if errorlevel 1 (
  echo [UPC] PHP 8.2 or newer is required. Install Laragon / XAMPP 8.2 and edit the PHP path in this file.
  pause
  exit /b 1
)

"%PHP%" artisan optimize:clear >nul
start "" "http://127.0.0.1:8010/erp/login"
echo [UPC] Website : http://127.0.0.1:8010
echo [UPC] ERP     : http://127.0.0.1:8010/erp
echo [UPC] Portal  : http://127.0.0.1:8010/portal
echo [UPC] Press Ctrl+C to stop.
"%PHP%" artisan serve --host=127.0.0.1 --port=8010
