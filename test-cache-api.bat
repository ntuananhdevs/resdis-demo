@echo off
echo ========================================
echo Test Redis Cache Performance
echo ========================================
echo.

echo [1] Clear cache
php artisan cache:clear
echo.

echo [2] Test API - Lan 1 (tu database - cham)
echo Dang goi API...
curl -s -w "\nTime: %%{time_total}s\n" http://127.0.0.1:8000/api/users?page=1 > nul
echo.

echo [3] Test API - Lan 2 (tu Redis cache - nhanh)
echo Dang goi API...
curl -s -w "\nTime: %%{time_total}s\n" http://127.0.0.1:8000/api/users?page=1 > nul
echo.

echo [4] Test single user - Lan 1 (tu database)
curl -s -w "\nTime: %%{time_total}s\n" http://127.0.0.1:8000/api/users/1 > nul
echo.

echo [5] Test single user - Lan 2 (tu Redis cache)
curl -s -w "\nTime: %%{time_total}s\n" http://127.0.0.1:8000/api/users/1 > nul
echo.

echo ========================================
echo Xem cache trong Redis:
echo ========================================
"C:\Program Files\Redis\redis-cli.exe" KEYS "*users*"
echo.

pause
