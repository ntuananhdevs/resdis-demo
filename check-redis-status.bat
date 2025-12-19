@echo off
echo ========================================
echo Redis Status Check
echo ========================================
echo.

echo [1] Service Status:
sc query Redis
echo.

echo [2] Max Memory Configuration:
redis-cli CONFIG GET maxmemory
echo.

echo [3] Eviction Policy:
redis-cli CONFIG GET maxmemory-policy
echo.

echo [4] Memory Usage:
redis-cli INFO memory | findstr "used_memory_human used_memory_peak_human maxmemory_human"
echo.

echo [5] Total Keys:
redis-cli DBSIZE
echo.

echo [6] Cache Keys (users):
redis-cli KEYS "redis-learning-database-users:*"
echo.

pause
