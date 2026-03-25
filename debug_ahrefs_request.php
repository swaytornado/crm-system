<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Config;

// Get the token
$token = Config::get('services.ahrefs.token');
if (empty($token)) {
    die("No token set.\n");
}

// Let's try a simple request to the metrics endpoint with the date parameter
echo "Testing Ahrefs API with target=ahrefs.com and date=2025-10-09\n";

$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying() // Disable SSL verification for local testing
    ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
        'target' => 'ahrefs.com',
        'date' => '2025-10-09',
        'limit' => 1,
    ]);

echo "HTTP Status: " . $response->status() . "\n";
if ($response->successful()) {
    $data = $response->json();
    echo "Success! Full response:\n";
    print_r($data);
} else {
    echo "Error response body:\n";
    echo $response->body() . "\n";
}

// Now let's try without the date parameter to see what the API expects
echo "\n\nTesting without date parameter:\n";
$response2 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
        'target' => 'ahrefs.com',
        'limit' => 1,
    ]);

echo "HTTP Status: " . $response2->status() . "\n";
if ($response2->successful()) {
    $data2 = $response2->json();
    echo "Success! Full response:\n";
    print_r($data2);
} else {
    echo "Error response body:\n";
    echo $response2->body() . "\n";
}

// Let's also check the available parameters by looking at the API documentation via a call without required params?
// But we can try to see if the API returns an error about missing parameters.
echo "\n\nTesting with no parameters (except target):\n";
$response3 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
        'target' => 'ahrefs.com',
    ]);

echo "HTTP Status: " . $response3->status() . "\n";
if ($response3->successful()) {
    $data3 = $response3->json();
    echo "Success! Full response:\n";
    print_r($data3);
} else {
    echo "Error response body:\n";
    echo $response3->body() . "\n";
}