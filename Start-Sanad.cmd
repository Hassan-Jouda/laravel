@echo off
setlocal
cd /d "%~dp0" || goto failed
if not exist artisan goto failed
if exist "%~dp0runtime\php-8.5.14\php.exe" set "PATH=%~dp0runtime\php-8.5.14;%PATH%"
where php >nul 2>&1
if errorlevel 1 if exist "C:\xampp\php\php.exe" set "PATH=C:\xampp\php;%PATH%"
php -v || goto failed
if not exist vendor\autoload.php (
    call composer install --no-interaction --prefer-dist
    if errorlevel 1 goto failed
)
php "%~dp0setup-sanad.php" || goto failed
echo Open the local address shown below. Keep this window open.
php artisan serve --host=127.0.0.1
if errorlevel 1 goto failed
exit /b 0
:failed
echo Setup stopped. Check the message above.
pause
exit /b 1
