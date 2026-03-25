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

// Try the ratings endpoint
echo "Testing /site-explorer/ratings for {$domain}\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/ratings', [
        'target' => $domain,
        'date' => $date,
    ]);

if ($response->successful()) {
    $data = $response->json();
    echo "Ratings response:\n";
    print_r($data);
} else {
    echo "Error: " . $response->status() . " - " . $response->body() . "\n";
}

// Also try without date
echo "\n\nTesting /site-explorer/ratings without date:\n";
$response2 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/ratings', [
        'target' => $domain,
    ]);

if ($response2->successful()) {
    $data2 = $response2->json();
    echo "Ratings response:\n";
    print_r($data2);
} else {
    echo "Error: " . $response2->status() . " - " . $response2->body() . "\n";
}