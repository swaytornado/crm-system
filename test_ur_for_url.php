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
    echo "All metrics:\n";
    print_r($metrics);
} else {
    echo "FAILED (" . $response->status() . ") - " . $response->body() . "\n";
}

// Also try the domain-rating endpoint for a URL (might not work)
echo "\n\nTesting /site-explorer/domain-rating for URL:\n";
$response2 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/domain-rating', [
        'target' => $url,
        'date' => $date,
    ]);

if ($response2->successful()) {
    $data2 = $response2->json();
    echo "SUCCESS!\n";
    print_r($data2);
} else {
    echo "FAILED (" . $response2->status() . ") - " . $response2->body() . "\n";
}

// Let's try to get backlinks for a URL
echo "\n\nTesting /site-explorer/backlinks for URL:\n";
$response3 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/backlinks', [
        'target' => $url,
        'date' => $date,
        'limit' => 5,
        'mode' => 'exact',
    ]);

if ($response3->successful()) {
    echo "SUCCESS!\n";
    $data3 = $response3->json();
    if (isset($data3['backlinks'])) {
        echo "Backlinks count: " . ($data3['backlinks'][0]['count'] ?? 0) . "\n";
        echo "Number of backlinks: " . count($data3['backlinks']) . "\n";
        if (!empty($data3['backlinks'])) {
            echo "First backlink:\n";
            print_r($data3['backlinks'][0]);
        }
    }
    if (isset($data3['referring_domains'])) {
        echo "Referring domains count: " . ($data3['referring_domains'][0]['count'] ?? 0) . "\n";
    }
} else {
    echo "FAILED (" . $response3->status() . ") - " . $response3->body() . "\n";
}