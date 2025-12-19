@echo off
echo ========================================
echo Cau hinh Redis Memory
echo ========================================
echo.

echo Dang cau hinh Redis...
echo.

"C:\Program Files\Redis\redis-cli.exe" CONFIG SET maxmemory 4gb
"C:\Program Files\Redis\redis-cli.exe" CONFIG SET maxmemory-policy allkeys-lru
"C:\Program Files\Redis\redis-cli.exe" CONFIG REWRITE

echo.
echo ========================================
echo Hoan thanh! Kiem tra cau hinh:
echo ========================================
echo.

"C:\Program Files\Redis\redis-cli.exe" CONFIG GET maxmemory
"C:\Program Files\Redis\redis-cli.exe" CONFIG GET maxmemory-policy

echo.
echo Memory info:
"C:\Program Files\Redis\redis-cli.exe" INFO memory | findstr "used_memory_human maxmemory_human"

echo.
pause
