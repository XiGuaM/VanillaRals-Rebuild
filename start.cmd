@echo off
setlocal
title VanillaRals 1.1 Rebuild
cd /d "%~dp0"

set "PHP_BINARY=%~dp0bin\php\php.exe"
set "SERVER_ENTRY=%~dp0src\pocketmine\PocketMine.php"

if not exist "%PHP_BINARY%" (
    echo [ERROR] Missing bundled PHP runtime: "%PHP_BINARY%"
    pause
    exit /b 1
)

if not exist "%SERVER_ENTRY%" (
    echo [ERROR] Missing rebuilt GenisysPro source: "%SERVER_ENTRY%"
    pause
    exit /b 1
)

"%PHP_BINARY%" -c "%~dp0bin\php" "%SERVER_ENTRY%" --no-wizard %*
echo.
echo Server process exited with code %ERRORLEVEL%.
pause
