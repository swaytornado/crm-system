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

echo "Testing /site-explorer/metrics for {$domain}\n";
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
    echo "Metrics response:\n";
    print_r($data['metrics'] ?? []);
} else {
    echo "Error: " . $response->status() . " - " . $response->body() . "\n";
}

echo "\n\nTesting /site-explorer/backlinks for {$domain}\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/backlinks', [
        'target' => $domain,
        'date' => $date,
        'limit' => 1,
    ]);
if ($response->successful()) {
    $data = $response->json();
    echo "Backlinks response:\n";
    print_r($data['backlinks'] ?? []);
} else {
    echo "Error: " . $response->status() . " - " . $response->body() . "\n";
}

echo "\n\nTesting /keywords-explorer/overview for {$domain}\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/keywords-explorer/overview', [
        'target' => $domain,
        'date' => $date,
    ]);
if ($response->successful()) {
    $data = $response->json();
    echo "Keywords overview response:\n";
    print_r($data ?? []);
} else {
    echo "Error: " . $response->status() . " - " . $response->body() . "\n";
}