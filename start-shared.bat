@echo off
rem Runs Clearance System so other PCs on the same network can open it.
cd /d "%~dp0"
where php >nul 2>nul || (echo PHP is not installed or not on PATH. & pause & exit /b 1)

for /f "usebackq delims=" %%i in (`powershell -NoProfile -Command "(Get-NetIPConfiguration | Where-Object { $_.IPv4DefaultGateway -ne $null -and $_.NetAdapter.Status -eq 'Up' } | Select-Object -First 1).IPv4Address.IPAddress"`) do set IP=%%i
if "%IP%"=="" (echo Could not find this PC's network address. Are you connected to the network? & pause & exit /b 1)

rem Links in e-mails must point to this PC, and error details must stay hidden from testers.
powershell -NoProfile -Command "(Get-Content .env) -replace '^APP_URL=.*', 'APP_URL=http://%IP%:8000' -replace '^APP_DEBUG=.*', 'APP_DEBUG=false' | Set-Content -Encoding ascii .env"

echo Updating the database...
php artisan migrate --force || (echo Database update failed. & pause & exit /b 1)
php artisan db:seed --force || (echo Seeding failed. & pause & exit /b 1)

echo.
echo ==============================================================
echo   Clearance System is shared on your network.
echo   Send this link to HR:   http://%IP%:8000
echo   Keep this window open while they test. Close it to stop.
echo ==============================================================
echo.
start "" http://%IP%:8000
php artisan serve --host=0.0.0.0 --port=8000
pause
