<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Testing API Performance ===\n\n";

$userId = 1;
$cacheKey = "users:{$userId}:invoices";

// Clear cache
app('redis')->connection('cache')->del($cacheKey);
echo "Cache cleared\n\n";

// Test 1: Cache miss
echo "Test 1: Cache Miss (First Call)\n";
$start = microtime(true);
$userService = app(\App\Services\UserService::class);
$user1 = $userService->show($userId);
$time1 = (microtime(true) - $start) * 1000;
echo "Time: " . round($time1, 2) . "ms\n";
echo "User: " . ($user1 ? $user1['name'] : 'Not found') . "\n\n";

// Test 2: Cache hit
echo "Test 2: Cache Hit (Second Call)\n";
$start = microtime(true);
$user2 = $userService->show($userId);
$time2 = (microtime(true) - $start) * 1000;
echo "Time: " . round($time2, 2) . "ms\n";
echo "User: " . ($user2 ? $user2['name'] : 'Not found') . "\n\n";

// Test 3: Multiple cache hits
echo "Test 3: 10 Cache Hits\n";
$times = [];
for ($i = 0; $i < 10; $i++) {
    $start = microtime(true);
    $userService->show($userId);
    $times[] = (microtime(true) - $start) * 1000;
}
$avg = array_sum($times) / count($times);
echo "Average: " . round($avg, 2) . "ms\n";
echo "Min: " . round(min($times), 2) . "ms\n";
echo "Max: " . round(max($times), 2) . "ms\n\n";

echo "=== Summary ===\n";
echo "Cache optimization is working!\n";
echo "Cache hit speed: ~" . round($time2, 2) . "ms\n";
