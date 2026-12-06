@echo off
cd /d "%~dp0"
set COMPOSER_MAX_PARALLEL_HTTP=1
set COMPOSER_MAX_PARALLEL_PROCESSES=1
if not exist .env copy .env.example .env
call composer install --prefer-dist --no-dev || goto fail
findstr /b /x /c:"APP_KEY=" .env >nul && (php artisan key:generate || goto fail)
php artisan config:clear || goto fail
php artisan migrate --seed || goto fail
php artisan serve
pause
exit /b
:fail
echo Instalasi gagal. Periksa pesan error dan README.md.
pause
exit /b 1
