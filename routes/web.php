<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Redis;

Route::get('/', function () {
    return view('welcome');
});

// Route để xem Redis cache
Route::get('/redis-cache', function () {
    $keys = Redis::keys('*');

    $cacheData = [];
    foreach ($keys as $key) {
        $ttl = Redis::ttl($key);
        $value = Redis::get($key);

        $cacheData[] = [
            'key' => $key,
            'ttl' => $ttl > 0 ? "{$ttl}s" : ($ttl == -1 ? "no expiry" : "expired"),
            'type' => Redis::type($key),
            'value' => json_decode($value) ?? $value,
            'size' => strlen($value) . ' bytes'
        ];
    }

    return response()->json([
        'total_keys' => count($keys),
        'cache_data' => $cacheData,
        'redis_info' => [
            'memory' => Redis::info('memory')['used_memory_human'],
            'connected_clients' => Redis::info('clients')['connected_clients']
        ]
    ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
});
