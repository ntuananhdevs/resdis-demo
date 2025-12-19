<?php

/**
 * Simple Load Test Script
 * Test concurrent requests to API
 */

$url = 'http://127.0.0.1:8000/api/users?page=1';
$requests = 100; // Số requests
$concurrent = 10; // Số requests đồng thời

echo "========================================\n";
echo "Load Test\n";
echo "========================================\n";
echo "URL: {$url}\n";
echo "Total Requests: {$requests}\n";
echo "Concurrent: {$concurrent}\n";
echo "========================================\n\n";

$startTime = microtime(true);
$results = [];

// Chia thành batches
$batches = ceil($requests / $concurrent);

for ($batch = 0; $batch < $batches; $batch++) {
    $batchStart = microtime(true);
    $handles = [];
    $mh = curl_multi_init();

    // Tạo concurrent requests
    for ($i = 0; $i < $concurrent && ($batch * $concurrent + $i) < $requests; $i++) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_NOBODY, false);
        curl_multi_add_handle($mh, $ch);
        $handles[] = $ch;
    }

    // Execute
    $running = null;
    do {
        curl_multi_exec($mh, $running);
        curl_multi_select($mh);
    } while ($running > 0);

    // Get results
    foreach ($handles as $ch) {
        $response = curl_multi_getcontent($ch);
        $info = curl_getinfo($ch);

        // Parse headers
        $headerSize = $info['header_size'];
        $headers = substr($response, 0, $headerSize);

        $cacheStatus = 'UNKNOWN';
        if (preg_match('/X-Cache: (\w+)/', $headers, $matches)) {
            $cacheStatus = $matches[1];
        }

        $results[] = [
            'time' => $info['total_time'],
            'code' => $info['http_code'],
            'cache' => $cacheStatus,
        ];

        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }

    curl_multi_close($mh);

    $batchTime = microtime(true) - $batchStart;
    $completed = ($batch + 1) * $concurrent;
    if ($completed > $requests) $completed = $requests;

    echo sprintf(
        "Batch %d/%d: %d requests in %.2fs\n",
        $batch + 1,
        $batches,
        min($concurrent, $requests - $batch * $concurrent),
        $batchTime
    );
}

$totalTime = microtime(true) - $startTime;

// Calculate stats
$times = array_column($results, 'time');
$codes = array_column($results, 'code');
$caches = array_column($results, 'cache');

$avgTime = array_sum($times) / count($times);
$minTime = min($times);
$maxTime = max($times);
$successCount = count(array_filter($codes, fn($c) => $c == 200));
$errorCount = count($results) - $successCount;

$cacheHits = count(array_filter($caches, fn($c) => $c == 'HIT'));
$cacheMisses = count(array_filter($caches, fn($c) => $c == 'MISS'));
$cacheWaits = count(array_filter($caches, fn($c) => $c == 'WAIT'));

echo "\n========================================\n";
echo "Results\n";
echo "========================================\n";
echo "Total Time: " . round($totalTime, 2) . "s\n";
echo "Requests/sec: " . round($requests / $totalTime, 2) . "\n";
echo "Avg Response Time: " . round($avgTime * 1000, 2) . "ms\n";
echo "Min Response Time: " . round($minTime * 1000, 2) . "ms\n";
echo "Max Response Time: " . round($maxTime * 1000, 2) . "ms\n";
echo "\n";
echo "Success: {$successCount}\n";
echo "Errors: {$errorCount}\n";
echo "\n";
echo "Cache Stats:\n";
echo "  HIT: {$cacheHits} (" . round($cacheHits / count($results) * 100, 1) . "%)\n";
echo "  MISS: {$cacheMisses} (" . round($cacheMisses / count($results) * 100, 1) . "%)\n";
echo "  WAIT: {$cacheWaits} (" . round($cacheWaits / count($results) * 100, 1) . "%)\n";
echo "========================================\n";
