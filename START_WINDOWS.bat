@echo off
chcp 65001 >nul
cd /d "%~dp0"
title Migration point 770

set "PHP=php"
where php >nul 2>nul
if not errorlevel 1 goto run
if exist "C:\xampp\php\php.exe" set "PHP=C:\xampp\php\php.exe" & goto run

echo [ERROR] PHP not found. Install XAMPP (https://www.apachefriends.org) - it includes PHP and MySQL.
echo         Then start MySQL in the XAMPP Control Panel and run this file again.
echo         Guide: README.md
pause
exit /b 1

:run
"%PHP%" scripts\start.php %*
echo.
pause
