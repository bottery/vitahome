@echo off
chcp 65001 >nul
title Instalador de VitaHome
color 1F
echo.
echo  ==================================================
echo    INSTALADOR DE VITAHOME  (XAMPP portable + app)
echo  ==================================================
echo.

rem ---- Requiere permisos de administrador (escribe en C:\) ----
net session >nul 2>&1
if %errorlevel% neq 0 (
    echo  [!] Este instalador necesita permisos de administrador.
    echo.
    echo      Cierra esta ventana, haz CLIC DERECHO sobre
    echo      INSTALAR.bat y elige "Ejecutar como administrador".
    echo.
    pause
    exit /b 1
)

set "ORIGEN=%~dp0"

rem ---- Paso 1: XAMPP ----
if exist "C:\xampp\xampp-control.exe" (
    echo  [1/5] C:\xampp ya existe: se conserva el XAMPP actual.
) else (
    echo  [1/5] Copiando XAMPP a C:\xampp ... esto tarda varios minutos.
    robocopy "%ORIGEN%xampp" "C:\xampp" /E /NFL /NDL /NJH /NJS /NP >nul
    if not exist "C:\xampp\xampp-control.exe" (
        echo  [X] La copia de XAMPP fallo. Verifica el espacio en disco C:.
        pause
        exit /b 1
    )
    echo        XAMPP copiado.
)

rem ---- Paso 2: proyecto ----
echo  [2/5] Copiando el proyecto VitaHome...
if not exist "C:\xampp\htdocs" mkdir "C:\xampp\htdocs"
robocopy "%ORIGEN%VitaHome" "C:\xampp\htdocs\VitaHome" /E /NFL /NDL /NJH /NJS /NP >nul
if not exist "C:\xampp\htdocs\VitaHome\public\index.php" (
    echo  [X] La copia del proyecto fallo.
    pause
    exit /b 1
)
echo        Proyecto copiado.

rem ---- Paso 3: MySQL + base de datos ----
echo  [3/5] Iniciando MySQL...
tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /i "mysqld.exe" >nul
if %errorlevel% neq 0 (
    start "MySQL VitaHome" /min C:\xampp\mysql\bin\mysqld.exe --defaults-file=C:\xampp\mysql\bin\my.ini --standalone
    timeout /t 10 /nobreak >nul
)
C:\xampp\mysql\bin\mysql.exe -u root -e "SELECT 1;" >nul 2>&1
if %errorlevel% neq 0 (
    echo  [X] MySQL no responde. Abre C:\xampp\xampp-control.exe,
    echo      pulsa Start en MySQL y vuelve a ejecutar este instalador.
    pause
    exit /b 1
)
C:\xampp\mysql\bin\mysql.exe -u root -e "SELECT COUNT(*) FROM vitahome_db.usuarios;" >nul 2>&1
if %errorlevel% equ 0 (
    echo        Base de datos vitahome_db encontrada: OK.
) else (
    echo        Restaurando la base de datos desde el respaldo...
    C:\xampp\mysql\bin\mysql.exe -u root -e "CREATE DATABASE IF NOT EXISTS vitahome_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    C:\xampp\mysql\bin\mysql.exe -u root --default-character-set=utf8mb4 vitahome_db < "C:\xampp\htdocs\VitaHome\database\vitahome_dump.sql"
    if %errorlevel% neq 0 (
        echo  [X] La restauracion de la base fallo.
        pause
        exit /b 1
    )
    echo        Base de datos restaurada.
)

rem ---- Paso 4: Apache ----
echo  [4/5] Iniciando Apache...
tasklist /FI "IMAGENAME eq httpd.exe" 2>nul | find /i "httpd.exe" >nul
if %errorlevel% neq 0 (
    start "Apache VitaHome" /min C:\xampp\apache\bin\httpd.exe
    timeout /t 5 /nobreak >nul
)

rem ---- Paso 5: verificacion completa (suite E2E de 292 checks) ----
echo  [5/5] Verificando la instalacion (esto tarda 1-2 minutos)...
C:\xampp\php\php.exe C:\xampp\htdocs\VitaHome\scripts\test_journey_e2e.php > "%TEMP%\vitahome_e2e.txt" 2>&1
findstr /C:"TODOS LOS CHECKS PASARON" "%TEMP%\vitahome_e2e.txt" >nul
if %errorlevel% equ 0 (
    color 2F
    echo.
    echo  ==================================================
    echo    INSTALACION COMPLETA Y VERIFICADA
    echo    Los 292 checks de la suite pasaron.
    echo  ==================================================
) else (
    color 6F
    echo.
    echo  [!] La app quedo instalada pero la verificacion no paso
    echo      completa. Detalle en: %TEMP%\vitahome_e2e.txt
    echo      Causa comun: Apache sin arrancar por puerto 80 ocupado
    echo      (abre C:\xampp\xampp-control.exe y revisa).
)

copy /y "%ORIGEN%INICIAR_VITAHOME.bat" "%USERPROFILE%\Desktop\INICIAR_VITAHOME.bat" >nul
echo.
echo  Se creo "INICIAR_VITAHOME.bat" en el Escritorio:
echo  usalo cada vez que quieras abrir la app.
echo.
echo  Usuarios de prueba (email / contrasena):
echo    admin@vitahome.com        /  VitaHome2026!
echo    coordinador@vitahome.com  /  Coordinador2026!
echo    profesional@vitahome.com  /  Profesional2026!
echo    paciente@vitahome.com     /  Paciente2026!
echo.
echo  Abriendo VitaHome en el navegador...
start "" "http://localhost/VitaHome/public/index.php?route=auth/login"
echo.
pause
