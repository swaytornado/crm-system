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

$domain = 'ahrefs.com';
$date = '2025-10-09';

// Test without mode
echo "Testing without mode:\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
        'target' => $domain,
        'date' => $date,
        'limit' => 1,
    ]);
if ($response->successful()) {
    $data = $response->json();
    echo "Response keys: " . implode(', ', array_keys($data)) . "\n";
    if (isset($data['metrics'])) {
        echo "Metrics keys: " . implode(', ', array_keys($data['metrics'])) . "\n";
        print_r($data['metrics']);
    }
} else {
    echo "Error: " . $response->status() . " - " . $response->body() . "\n";
}

// Test with mode='exact'
echo "\n\nTesting with mode='exact':\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
        'target' => $domain,
        'date' => $date,
        'mode' => 'exact',
        'limit' => 1,
    ]);
if ($response->successful()) {
    $data = $response->json();
    echo "Response keys: " . implode(', ', array_keys($data)) . "\n";
    if (isset($data['metrics'])) {
        echo "Metrics keys: " . implode(', ', array_keys($data['metrics'])) . "\n";
        print_r($data['metrics']);
    }
} else {
    echo "Error: " . $response->status() . " - " . $response->body() . "\n";
}

// Test with mode='subdomains' (what we were using)
echo "\n\nTesting with mode='subdomains':\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
        'target' => $domain,
        'date' => $date,
        'mode' => 'subdomains',
        'limit' => 1,
    ]);
if ($response->successful()) {
    $data = $response->json();
    echo "Response keys: " . implode(', ', array_keys($data)) . "\n";
    if (isset($data['metrics'])) {
        echo "Metrics keys: " . implode(', ', array_keys($data['metrics'])) . "\n";
        print_r($data['metrics']);
    }
} else {
    echo "Error: " . $response->status() . " - " . $response->body() . "\n";
}