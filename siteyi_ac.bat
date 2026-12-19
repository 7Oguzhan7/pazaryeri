@echo off
cd /d "%~dp0"
chcp 65001 >nul
title TIKLAAL - SITEYI BASLAT

powershell -NoProfile -ExecutionPolicy Bypass -File ".\siteyi_ac.ps1" %*
if %errorlevel% neq 0 (
    echo.
    echo [HATA] Site baslatilirken bir sorun olustu.
    pause
    exit /b 1
)
