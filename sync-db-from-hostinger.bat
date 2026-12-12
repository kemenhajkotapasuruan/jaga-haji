@echo off
title JAGA HAJI - Tarik Database dari Hosting ke Lokal
cd /d "%~dp0"

set "PHP_EXE="
for /d %%D in ("C:\laragon\bin\php\php-*") do (
    if exist "%%D\php.exe" set "PHP_EXE=%%D\php.exe"
)
if "%PHP_EXE%"=="" set "PHP_EXE=php"

"%PHP_EXE%" "%~dp0scripts\sync-db-from-hostinger.php"
echo.
pause
