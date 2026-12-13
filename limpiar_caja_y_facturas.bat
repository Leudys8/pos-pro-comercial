@echo off
title Limpiar Facturas y Caja - POS Pro Comercial
cd /d "%~dp0"

echo ==================================================
echo   LIMPIEZA DE FACTURAS Y CAJA DE PRUEBA
echo ==================================================
echo.
echo Esto borrara:
echo   - Todas las facturas / ventas y colas e-CF de prueba
echo   - Todas las ordenes de cocina de prueba
echo   - Todos los turnos y movimientos de caja (para abrir caja nueva)
echo.
echo Se conservaran: productos, clientes, usuarios y datos del negocio.
echo.
set /p CONFIRMAR=Escribe SI y presiona Enter para continuar: 
if /i not "%CONFIRMAR%"=="SI" (
    echo Operacion cancelada.
    pause
    exit /b 0
)

set PHP_EXE=
where php >nul 2>nul
if %errorlevel%==0 (
    set PHP_EXE=php
) else (
    for /d %%D in ("C:\laragon\bin\php\php-*") do (
        if exist "%%~fD\php.exe" set PHP_EXE=%%~fD\php.exe
    )
)

if "%PHP_EXE%"=="" (
    echo [ERROR] No se encontro PHP en el PATH ni en C:\laragon\bin\php.
    pause
    exit /b 1
)

echo.
"%PHP_EXE%" "%~dp0limpiar_caja_y_facturas.php"
echo.
pause
