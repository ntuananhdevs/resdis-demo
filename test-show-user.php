<?php

/**
 * Test script cho API show user (microseconds performance)
 * 
 * Usage: php test-show-user.php [user_id]
 */

$userId = $argv[1] ?? 1;
$baseUrl = "http://localhost:8000/api/users/{$userId}";

echo "╔════════════════════════════════════════════════════════════╗\n";
echo "║  TEST: Show User API (Microseconds Performance)           ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

echo "Testing User ID: {$userId}\n";
echo "URL: {$baseUrl}\n\n";

function testRequest($url, $iteration)
{
    $start = microtime(true);

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $end = microtime(true);
    $duration = ($end - $start) * 1000000; // microseconds

    // Parse headers
    list($headers, $body) = explode("\r\n\r\n", $response, 2);

    preg_match('/X-Cache: ([^\r\n]+)/', $headers, $cacheMatch);
    preg_match('/X-Cache-Age: ([^\r\n]+)/', $headers, $ageMatch);
    preg_match('/X-Response-Time: ([^\r\n]+)/', $headers, $timeMatch);

    $cacheStatus = $cacheMatch[1] ?? 'UNKNOWN';
    $cacheAge = $ageMatch[1] ?? 'N/A';
    $responseTime = $timeMatch[1] ?? 'N/A';

    // Parse body
    $data = json_decode($body, true);
    $userName = $data['name'] ?? 'N/A';
    $invoiceCount = isset($data['invoices']) ? count($data['invoices']) : 0;

    echo sprintf(
        "Request %2d: %10.2f µs (%6.2f ms) | Cache: %-12s | Age: %4s | HTTP: %d | User: %s | Invoices: %d\n",
        $iteration,
        $duration,
        $duration / 1000,
        $cacheStatus,
        $cacheAge,
        $httpCode,
        $userName,
        $invoiceCount
    );

    return [
        'duration' => $duration,
        'cache' => $cacheStatus,
        'httpCode' => $httpCode,
    ];
}

// Run tests
$results = [];
$iterations = 20;

echo "Running {$iterations} requests...\n\n";

for ($i = 1; $i <= $iterations; $i++) {
    $results[] = testRequest($baseUrl, $i);
    usleep(50000); // 50ms delay
}

// Calculate statistics
$durations = array_column($results, 'duration');
$avg = array_sum($durations) / count($durations);
$min = min($durations);
$max = max($durations);

sort($durations);
$count = count($durations);
$middle = floor($count / 2);
$median = $count % 2 ? $durations[$middle] : ($durations[$middle - 1] + $durations[$middle]) / 2;

// Count cache hits
$cacheStats = array_count_values(array_column($results, 'cache'));

echo "\n╔════════════════════════════════════════════════════════════╗\n";
echo "║  STATISTICS                                                ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

echo "Response Times:\n";
echo sprintf("  Average:  %10.2f µs (%6.2f ms)\n", $avg, $avg / 1000);
echo sprintf("  Median:   %10.2f µs (%6.2f ms)\n", $median, $median / 1000);
echo sprintf("  Min:      %10.2f µs (%6.2f ms)\n", $min, $min / 1000);
echo sprintf("  Max:      %10.2f µs (%6.2f ms)\n", $max, $max / 1000);

echo "\nCache Statistics:\n";
foreach ($cacheStats as $status => $count) {
    $percentage = ($count / $iterations) * 100;
    echo sprintf("  %-12s: %2d requests (%5.1f%%)\n", $status, $count, $percentage);
}

echo "\n╔════════════════════════════════════════════════════════════╗\n";
echo "║  PERFORMANCE RATING                                        ║\n";
echo "╚════════════════════════════════════════════════════════════╝\n\n";

if ($avg < 100) {
    echo "🚀 EXCELLENT! Average response time < 100µs\n";
    echo "   Your API is running at microsecond speeds!\n";
} elseif ($avg < 1000) {
    echo "✅ VERY GOOD! Average response time < 1ms\n";
    echo "   Your API is highly optimized.\n";
} elseif ($avg < 10000) {
    echo "👍 GOOD! Average response time < 10ms\n";
    echo "   Your API performance is acceptable.\n";
} else {
    echo "⚠️  NEEDS IMPROVEMENT! Average response time > 10ms\n";
    echo "   Consider checking:\n";
    echo "   - Redis connection\n";
    echo "   - Database indexes\n";
    echo "   - Cache configuration\n";
}

echo "\nExpected Performance:\n";
echo "  - First request (MISS):    ~5-10ms\n";
echo "  - Redis cache (REDIS-HIT): ~50-100µs\n";
echo "  - Static cache (STATIC-HIT): ~1-5µs\n";
echo "  - Cache hit rate: >95%\n";

echo "\n";
