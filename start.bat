@echo off
cd /d "%~dp0"
chcp 65001 >nul
where php >nul 2>nul || (echo Добавьте PHP 8.4 в PATH & pause & exit /b 1)
echo Откройте http://127.0.0.1:8080/
php -S 127.0.0.1:8080 -t assets router.php
pause
