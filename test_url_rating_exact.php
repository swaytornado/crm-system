<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Config;

$token = Config::get('services.ahrefs.token');
if (empty($token)) {
    die("No token set.\n");
}

// Test for a specific URL to see if we can get URL rating
$url = 'https://ahrefs.com/blog/';
$date = '2025-10-09';

echo "Testing /site-explorer/metrics for exact URL: {$url}\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
        'target' => $url,
        'date' => $date,
        'mode' => 'exact',
    ]);

if ($response->successful()) {
    $data = $response->json();
    echo "SUCCESS!\n";
    $metrics = $data['metrics'] ?? [];
    echo "Metrics keys: " . implode(', ', array_keys($metrics)) . "\n";
    foreach ($metrics as $key => $value) {
        if (strpos(strtolower($key), 'rating') !== false || strpos(strtolower($key), 'ur') !== false) {
            echo "  Found: $key = $value\n";
        }
    }
    // Print all metrics for inspection
    print_r($metrics);
} else {
    echo "FAILED (" . $response->status() . ") - " . $response->body() . "\n";
}

// Also try without mode (defaults to subdomains? but we want exact)
echo "\n\nTesting without mode (should be subdomains?):\n";
$response2 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
        'target' => $url,
        'date' => $date,
    ]);

if ($response2->successful()) {
    $data2 = $response2->json();
    echo "SUCCESS!\n";
    $metrics2 = $data2['metrics'] ?? [];
    echo "Metrics keys: " . implode(', ', array_keys($metrics2)) . "\n";
    print_r($metrics2);
} else {
    echo "FAILED (" . $response2->status() . ") - " . $response2->body() . "\n";
}