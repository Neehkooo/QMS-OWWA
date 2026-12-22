@echo off
setlocal EnableExtensions EnableDelayedExpansion
title Start OWWA QMS (PACD Queuing System)

rem Put the Windows system folders first on PATH. A Git Bash, MSYS or WSL entry
rem on PATH can hide find.exe / timeout.exe / sc.exe, and then the script stops
rem with errors such as "find: 'STOPPED': No such file or directory".
set "PATH=%SystemRoot%\System32;%SystemRoot%;%SystemRoot%\System32\Wbem;%SystemRoot%\System32\WindowsPowerShell\v1.0;%PATH%"

rem ============================================================
rem  Starts the OWWA Region 1 PACD & Migrant's Brew QMS.
rem
rem  The QMS is a PHP/MySQL web app served by WAMP (Apache).
rem  This script starts the WAMP Apache + MySQL services, then
rem  opens the QMS in your default browser.
rem
rem  Usage:
rem    start_qms.bat                 start and open browser
rem    start_qms.bat no-browser      start services only
rem    start_qms.bat last            ...and keep this window open
rem
rem  Note: this file must keep Windows (CRLF) line endings.
rem ============================================================

rem ===== Self-elevate (starting Windows services needs Administrator) =====
net session >nul 2>&1
if %errorLevel% neq 0 (
    echo Requesting administrator privileges...
    powershell -NoProfile -Command "Start-Process -FilePath '%~f0' -Verb RunAs -ArgumentList '%*'"
    exit /b
)

rem ===== Options =====
set "KEEP_OPEN="
set "OPEN_BROWSER=1"
if /i "%~1"=="no-browser" set "OPEN_BROWSER="
if /i "%~2"=="no-browser" set "OPEN_BROWSER="
if /i "%~1"=="last" set "KEEP_OPEN=1"
if /i "%~2"=="last" set "KEEP_OPEN=1"

rem ===== Locate WAMP root =====
set "WAMP_ROOT="
for %%D in (C D E) do (
    if not defined WAMP_ROOT if exist "%%D:\wamp64\wampmanager.exe" set "WAMP_ROOT=%%D:\wamp64"
)
for %%D in (C D E) do (
    if not defined WAMP_ROOT if exist "%%D:\wamp\wampmanager.exe" set "WAMP_ROOT=%%D:\wamp"
)
if not defined WAMP_ROOT (
    echo [ERROR] WAMP installation not found - expected C:\wamp64
    echo         Install WampServer first, then run this again.
    pause
    exit /b 1
)
echo WAMP root: %WAMP_ROOT%

rem ===== Start WAMP services =====
echo.
echo Starting WAMP services...
sc query wampmysqld64 2>nul | find "STOPPED" >nul && net start wampmysqld64 >nul 2>&1
sc query wampapache64 2>nul | find "STOPPED" >nul && net start wampapache64 >nul 2>&1

rem ===== Allow Apache through Windows Firewall (needed for LAN terminals) =====
netsh advfirewall firewall show rule name="QMS Apache HTTP (port 80)" >nul 2>&1
if errorlevel 1 (
    netsh advfirewall firewall add rule name="QMS Apache HTTP (port 80)" dir=in action=allow protocol=TCP localport=80 profile=any >nul 2>&1
    if errorlevel 1 (echo Firewall : rule could NOT be added - LAN access may be blocked) else (echo Firewall : inbound TCP 80 allowed)
) else (
    echo Firewall : inbound TCP 80 already allowed
)

rem Wait for Apache to come up (up to ~15 seconds)
set /a WAIT=0
:waitloop
sc query wampapache64 2>nul | find "RUNNING" >nul
if not errorlevel 1 goto services_up
set /a WAIT+=1
if %WAIT% geq 15 goto services_up
timeout /t 1 /nobreak >nul
goto waitloop

:services_up
echo.
echo Service status:
sc query wampapache64 2>nul | find "STATE"
sc query wampmysqld64 2>nul | find "STATE"

rem ===== Launch the WAMP tray manager if it is not already running =====
tasklist 2>nul | find /i "wampmanager.exe" >nul
if errorlevel 1 start "" "%WAMP_ROOT%\wampmanager.exe"

rem ===== Fixed LAN addresses of this PC =====
rem  These are always shown, so the terminals keep working when the network
rem  gives this PC the other address (.252 today, .254 before, or the reverse).
set "EXTRA_IPS=10.1.71.252 10.1.71.254"

rem ===== Detect this PC's LAN IPv4 =====
rem Prefer the adapter that has a default gateway (the real network), and skip
rem VPN / virtual adapters and link-local 169.254.x.x addresses.
set "LAN_IP="
set "IP_LIST="
set "IPTMP=%TEMP%\qms_ip.txt"
powershell -NoProfile -Command "Get-NetIPConfiguration | Where-Object { $_.NetAdapter.Status -eq 'Up' -and $_.IPv4DefaultGateway -ne $null } | ForEach-Object { $_.IPv4Address.IPAddress }" > "%IPTMP%" 2>nul
if exist "%IPTMP%" (
    for /f "usebackq delims=" %%a in ("%IPTMP%") do (
        if not "%%a"=="" (
            echo %%a | findstr /b "169.254." >nul || (
                if not defined LAN_IP set "LAN_IP=%%a"
                set "IP_LIST=!IP_LIST! %%a"
            )
        )
    )
    del "%IPTMP%" >nul 2>&1
)
rem Fallback: plain ipconfig scan if PowerShell is unavailable
if not defined LAN_IP (
    for /f "tokens=2 delims=:" %%a in ('ipconfig ^| findstr /c:"IPv4 Address"') do (
        if not defined LAN_IP (
            set "LAN_IP=%%a"
            set "LAN_IP=!LAN_IP: =!"
        )
    )
)
if not defined LAN_IP set "LAN_IP=127.0.0.1"

rem ===== Open the browser =====
if defined OPEN_BROWSER (
    echo.
    echo Opening QMS in your browser...
    start "" "http://127.0.0.1/QMS/"
    timeout /t 2 /nobreak >nul
)

echo.
echo ============================================================
echo   OWWA QMS is running
echo ------------------------------------------------------------
echo   This PC : http://127.0.0.1/QMS/
echo   Network : http://%LAN_IP%/QMS/   ^(other devices on the LAN^)
if defined EXTRA_IPS (
    for %%E in (%EXTRA_IPS%) do (
        if /i not "%%E"=="!LAN_IP!" echo   Also    : http://%%E/QMS/
    )
)
echo ============================================================
echo   Terminals ^(open these on any device on the same network^):
echo     Guard Kiosk      http://%LAN_IP%/QMS/guard.php
echo     Counter 1        http://%LAN_IP%/QMS/staff.php?counter=1
echo     Counter 2        http://%LAN_IP%/QMS/staff.php?counter=2
echo     Cash Counter     http://%LAN_IP%/QMS/staff.php?counter=3
echo     TV Display       http://%LAN_IP%/QMS/display.php
echo     Admin Portal     http://%LAN_IP%/QMS/admin.php
echo     Reports          http://%LAN_IP%/QMS/reports.php
echo     PSD Reports      http://%LAN_IP%/QMS/psd_reports.php
echo ------------------------------------------------------------
echo   Database: MySQL 127.0.0.1:3306  (qms_db)
echo   To stop:  WAMP tray icon ^> MySQL ^> Stop, Apache ^> Stop
echo ============================================================
echo.

if defined KEEP_OPEN (
    echo Press any key to close this window - the services keep running.
    pause >nul
) else (
    echo This window closes in 5 seconds - the services keep running.
    timeout /t 5 /nobreak >nul
)
endlocal
exit /b 0
