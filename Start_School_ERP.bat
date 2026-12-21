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

netstat -ano | findstr ":8000 " | findstr "LISTENING" >nul 2>&1
if not errorlevel 1 (
    echo Site age thekei chalu ache!
    echo Browser e open kora hocche: http://127.0.0.1:8000/login
    start "" "http://127.0.0.1:8000/login"
    timeout /t 3 /nobreak >nul
    exit /b 0
)

echo Site chalu hocche: http://127.0.0.1:8000/login
echo.
echo [INFO] Server bondho korte ei window close koren othoba Ctrl+C chapun.
echo.

start "" cmd /c "timeout /t 2 /nobreak >nul & start http://127.0.0.1:8000/login"
php artisan serve --host=127.0.0.1 --port=8000

echo.
echo Server bondho hoyeche.
pause
