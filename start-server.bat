@echo off
title DeepSell Local Server Launcher
echo ===================================================
echo           DeepSell E-Commerce Web Server
echo ===================================================
echo.

:: Check if PHP is available in PATH
where php >nul 2>nul
if %errorlevel% neq 0 (
    echo [ERROR] PHP was not found in your system PATH.
    echo.
    echo To run PHP files properly:
    echo 1. Install XAMPP from https://www.apachefriends.org/ OR install PHP from https://windows.php.net/download/
    echo 2. If using XAMPP, place this 'deepsell' folder inside 'C:\xampp\htdocs\'
    echo    and start Apache & MySQL from the XAMPP Control Panel.
    echo    Then open: http://localhost/deepsell/index.html
    echo.
    echo Press any key to exit...
    pause >nul
    exit /b
)

echo Starting PHP built-in web server at http://localhost:8000 ...
echo Storefront: http://localhost:8000/index.html
echo Admin Login: http://localhost:8000/admin/login.php
echo.
echo Press Ctrl+C in this window to stop the server anytime.
echo.

:: Open default browser automatically
start http://localhost:8000/admin/login.php
start http://localhost:8000/index.html

:: Start PHP Server
php -S localhost:8000
pause
