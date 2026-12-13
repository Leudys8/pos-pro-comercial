@echo off
title Actualizador POS Pro Comercial
cd /d "%~dp0"

echo ==========================================
echo   ACTUALIZANDO SISTEMA POS PRO COMERCIAL
echo ==========================================
echo.

where git >nul 2>nul
if %errorlevel% neq 0 (
    echo [ERROR] Git no esta instalado o no esta en el PATH de Windows.
    echo Descargalo desde https://git-scm.com/download/win
    pause
    exit /b 1
)

for /f "delims=" %%b in ('git rev-parse --abbrev-ref HEAD') do set BRANCH=%%b
echo Rama actual del cliente: %BRANCH%
echo Descargando cambios desde GitHub...
echo.

git pull origin %BRANCH%
if %errorlevel% neq 0 (
    echo.
    echo [ERROR] No se pudo actualizar. Verifica conexion a internet o cambios locales sin guardar.
    pause
    exit /b 1
)

echo.
echo ==========================================
echo   ACTUALIZACION COMPLETADA CON EXITO
echo   Recarga el navegador con Ctrl + F5
echo ==========================================
pause
