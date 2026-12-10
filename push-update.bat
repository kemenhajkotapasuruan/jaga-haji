@echo off
title JAGA HAJI - Push Update ke GitHub & Auto-Deploy Hostinger
cd /d "%~dp0"

where git >nul 2>&1
if errorlevel 1 (
    if exist "C:\laragon\bin\git\cmd\git.exe" (
        set "PATH=C:\laragon\bin\git\cmd;%PATH%"
    )
)

echo ============================================================
echo   JAGA HAJI - Sinkronisasi Update Lokal ke Hosting Hostinger
echo ============================================================
echo.

git status --short
echo.

set /p MSG="Masukkan catatan perubahan (contoh: update tampilan dashboard): "
if "%MSG%"=="" set MSG=Update script JAGA HAJI

git add .
git commit -m "%MSG%"
git push origin main

echo.
echo Selesai! Perubahan sedang otomatis di-deploy ke Hostinger (cek tab Actions di GitHub).
pause
