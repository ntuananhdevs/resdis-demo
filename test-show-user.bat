@echo off
REM Quick test script for show user API

echo ========================================
echo Test Show User API (Microseconds)
echo ========================================
echo.

set /p USER_ID="Enter User ID to test (default: 1): "
if "%USER_ID%"=="" set USER_ID=1

echo.
echo Testing User ID: %USER_ID%
echo.

php test-show-user.php %USER_ID%

echo.
pause
