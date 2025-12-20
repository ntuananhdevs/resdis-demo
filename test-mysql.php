<?php

require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Testing MySQL Connection ===\n";

try {
    $pdo = DB::connection()->getPdo();
    echo "✓ MySQL Connected!\n";
    echo "Server: " . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION) . "\n\n";

    // Test query
    echo "=== Testing Query ===\n";
    $user = DB::table('users')->where('id', 1)->first();

    if ($user) {
        echo "✓ User found: {$user->name}\n";
        echo "Email: {$user->email}\n";
    } else {
        echo "✗ No user with id=1 found\n";
    }
} catch (\Exception $e) {
    echo "✗ MySQL Error: " . $e->getMessage() . "\n";
    echo "\nConfig:\n";
    echo "Host: " . config('database.connections.mysql.host') . "\n";
    echo "Port: " . config('database.connections.mysql.port') . "\n";
    echo "Database: " . config('database.connections.mysql.database') . "\n";
    echo "Username: " . config('database.connections.mysql.username') . "\n";
}
