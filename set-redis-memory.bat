@echo off
echo ========================================
echo Set Redis Max Memory
echo ========================================
echo.
echo 1. 512MB (Development)
echo 2. 1GB
echo 3. 2GB (Recommended)
echo 4. 4GB
echo 5. 8GB (Large dataset)
echo 6. Custom
echo.

set /p choice="Chon (1-6): "

if "%choice%"=="1" set memory=512mb
if "%choice%"=="2" set memory=1gb
if "%choice%"=="3" set memory=2gb
if "%choice%"=="4" set memory=4gb
if "%choice%"=="5" set memory=8gb
if "%choice%"=="6" (
    set /p memory="Nhap memory (vd: 2gb): "
)

echo.
echo Setting Redis maxmemory to %memory%...
redis-cli CONFIG SET maxmemory %memory%
redis-cli CONFIG SET maxmemory-policy allkeys-lru
redis-cli CONFIG REWRITE

echo.
echo ========================================
echo Done! Current configuration:
echo ========================================
redis-cli CONFIG GET maxmemory
redis-cli CONFIG GET maxmemory-policy

echo.
echo Memory info:
redis-cli INFO memory | findstr "used_memory_human maxmemory_human"

echo.
pause
