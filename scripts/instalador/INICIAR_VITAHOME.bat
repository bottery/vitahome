@echo off
chcp 65001 >nul
title VitaHome
rem Arranca MySQL y Apache si no estan corriendo y abre la app.

tasklist /FI "IMAGENAME eq mysqld.exe" 2>nul | find /i "mysqld.exe" >nul
if %errorlevel% neq 0 (
    start "MySQL VitaHome" /min C:\xampp\mysql\bin\mysqld.exe --defaults-file=C:\xampp\mysql\bin\my.ini --standalone
)

tasklist /FI "IMAGENAME eq httpd.exe" 2>nul | find /i "httpd.exe" >nul
if %errorlevel% neq 0 (
    start "Apache VitaHome" /min C:\xampp\apache\bin\httpd.exe
)

timeout /t 4 /nobreak >nul
start "" "http://localhost/VitaHome/public/index.php?route=auth/login"
exit
