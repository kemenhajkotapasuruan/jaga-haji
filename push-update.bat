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
git diff --cached --quiet
if errorlevel 1 (
    git commit -m "%MSG%"
) else (
    echo Tidak ada perubahan baru untuk di-commit, melanjutkan push...
)

git push origin main

if errorlevel 1 (
    echo.
    echo [GAGAL] Push ke GitHub gagal. Cek koneksi internet atau login GitHub.
) else (
    echo.
    echo [SUKSES] Perubahan sudah dikirim ke GitHub!
    echo Auto-deploy ke Hostinger sedang berjalan (~15-30 detik).
    echo Pantau statusnya di: https://github.com/kemenhajkotapasuruan/jaga-haji/actions
)
pause
