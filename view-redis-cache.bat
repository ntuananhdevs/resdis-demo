@echo off
echo ================================
echo Redis Cache Viewer
echo ================================
echo.

echo Connecting to Redis...
echo.

redis-cli -h 127.0.0.1 -p 6379 << EOF
echo --- All Cache Keys ---
KEYS *
echo.
echo --- Users List Cache ---
GET redis-learning-database-users:all
echo.
echo --- All Keys with TTL ---
KEYS * | xargs -I {} redis-cli TTL {}
EOF

pause
