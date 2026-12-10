@echo off
cd /d "%~dp0"
where php >nul 2>nul || (echo PHP is not installed or not on PATH. Install Laravel Herd from https://herd.laravel.com and try again. & pause & exit /b 1)
php -r "exit(version_compare(PHP_VERSION, '8.3.0', '>=') ? 0 : 1);" || (echo PHP 8.3 or newer is required. & php -v & pause & exit /b 1)
echo Updating the database...
php artisan migrate --force || (echo Database update failed. & pause & exit /b 1)
php artisan db:seed --force || (echo Seeding failed. & pause & exit /b 1)
echo Starting Clearance System on http://127.0.0.1:8000 ...
start "" http://127.0.0.1:8000
php artisan serve --host=127.0.0.1 --port=8000
pause
