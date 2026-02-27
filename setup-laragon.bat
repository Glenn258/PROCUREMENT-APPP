@echo off
echo ========================================
echo  PT Paradigma Oktaf Cahaya
echo  Procurement App - Laragon Setup
echo ========================================
echo.

set "SOURCE_DIR=%~dp0"
set "LARAGON_WWW=C:\laragon\www\procurement-app"

echo Checking if Laragon directory exists...
if not exist "C:\laragon\www\" (
    echo ERROR: Laragon www directory not found at C:\laragon\www\
    echo Please make sure Laragon is installed correctly.
    pause
    exit /b 1
)

echo.
echo Copying files to Laragon www directory...
if exist "%LARAGON_WWW%" (
    echo Directory already exists. Removing old files...
    rmdir /s /q "%LARAGON_WWW%"
)

mkdir "%LARAGON_WWW%"
xcopy "%SOURCE_DIR%*" "%LARAGON_WWW%\" /E /H /C /I /Y

echo.
echo ========================================
echo  Setup Complete!
echo ========================================
echo.
echo Next steps:
echo 1. Open Laragon
echo 2. Click "Start All" to start Apache
echo 3. Access your app at:
echo    - http://localhost/procurement-app/
echo    - http://procurement-app.test (if pretty URLs enabled)
echo.
echo Demo Accounts:
echo - Pemohon: pemohon1 / password123
echo - Head Dept: head1 / password123  
echo - Procurement: procurement1 / password123
echo - Finance: finance1 / password123
echo.
echo Press any key to open Laragon folder...
pause > nul
explorer "%LARAGON_WWW%"
