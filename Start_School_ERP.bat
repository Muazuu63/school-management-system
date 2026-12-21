@echo off
title EduCore School ERP Server
cd /d "%~dp0"

echo ========================================================
echo   EduCore School Management System - Local Launcher
echo ========================================================
echo.

where php >nul 2>&1
if errorlevel 1 (
    echo [ERROR] PHP khuje paoa jayni. Doya kore PHP install koren ba PATH check koren.
    echo.
    pause
    exit /b 1
)

if not exist "vendor\autoload.php" (
    echo [ERROR] vendor folder paoa jayni. Age "composer install" chalan.
    echo.
    pause
    exit /b 1
)

for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /I "IPv4"') do (
    for /f "tokens=* delims= " %%b in ("%%a") do set "LAN_IP=%%b"
)

netstat -ano | findstr ":8000 " | findstr "LISTENING" >nul 2>&1
if not errorlevel 1 (
    echo Site age thekei chalu ache!
    echo PC URL    : http://127.0.0.1:8000/login
    if defined LAN_IP echo Phone URL : http://%LAN_IP%:8000/login
    start "" "http://127.0.0.1:8000/login"
    timeout /t 4 /nobreak >nul
    exit /b 0
)

echo Site chalu hocche (PC o eki Wi-Fi er Phone duita thekei cholbe):
echo   PC URL    : http://127.0.0.1:8000/login
if defined LAN_IP echo   Phone URL : http://%LAN_IP%:8000/login
echo.
echo [INFO] Phone e na khulle Windows Firewall e PHP (Port 8000) Allow koren.
echo [INFO] Server bondho korte ei window close koren othoba Ctrl+C chapun.
echo.

start "" cmd /c "timeout /t 2 /nobreak >nul & start http://127.0.0.1:8000/login"
php artisan serve --host=0.0.0.0 --port=8000

echo.
echo Server bondho hoyeche.
pause
