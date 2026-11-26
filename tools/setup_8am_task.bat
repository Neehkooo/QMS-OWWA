@echo off
:: setup_8am_task.bat - Registers Windows Scheduled Task for QMS Daily 8:00 AM Reset
title Setup QMS Daily 8:00 AM Auto-Reset Task

echo ========================================================
echo OWWA Region 1 QMS - Register Daily 8:00 AM Reset Task
echo ========================================================
echo.

:: Detect PHP path
set PHP_BIN=php
where php >nul 2>&1
if %ERRORLEVEL% neq 0 (
    if exist "C:\wamp64\bin\php\php8.2.13\php.exe" (
        set PHP_BIN="C:\wamp64\bin\php\php8.2.13\php.exe"
    ) else if exist "C:\wamp64\bin\php\php8.1.26\php.exe" (
        set PHP_BIN="C:\wamp64\bin\php\php8.1.26\php.exe"
    ) else (
        echo [ERROR] PHP executable not found in PATH or standard WAMP directory.
        pause
        exit /b 1
    )
)

set SCRIPT_PATH="C:\wamp64\www\QMS\tools\auto_reset.php"

echo Scheduling task 'OWWA_QMS_8AM_Reset' at 08:00 AM daily...
schtasks /create /tn "OWWA_QMS_8AM_Reset" /tr "%PHP_BIN% %SCRIPT_PATH%" /sc daily /st 08:00 /f /rl highest

if %ERRORLEVEL% equ 0 (
    echo.
    echo [SUCCESS] Windows Task 'OWWA_QMS_8AM_Reset' created successfully!
    echo It will automatically execute every morning at 08:00 AM.
) else (
    echo.
    echo [NOTE] Note: Run this script as Administrator if Task creation was blocked.
)

echo.
pause
