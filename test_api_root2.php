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

echo "Testing Ahrefs API root endpoint (v3)\n";
$response = Http::withToken($token)
    ->timeout(10)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3');

echo "HTTP Status: " . $response->status() . "\n";
if ($response->successful()) {
    $data = $response->json();
    echo "Response:\n";
    print_r($data);
} else {
    echo "Error response body:\n";
    echo $response->body() . "\n";
}

// Try v3 without trailing slash
echo "\n\nTesting Ahrefs API root endpoint (v3) without trailing slash\n";
$response2 = Http::withToken($token)
    ->timeout(10)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3');

echo "HTTP Status: " . $response2->status() . "\n";
if ($response2->successful()) {
    $data2 = $response2->json();
    echo "Response:\n";
    print_r($data2);
} else {
    echo "Error response body:\n";
    echo $response2->body() . "\n";
}

// Try to see if there is a version endpoint
echo "\n\nTesting Ahrefs API version\n";
$response3 = Http::withToken($token)
    ->timeout(10)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/version');

echo "HTTP Status: " . $response3->status() . "\n";
if ($response3->successful()) {
    $data3 = $response3->json();
    echo "Response:\n";
    print_r($data3);
} else {
    echo "Error response body:\n";
    echo $response3->body() . "\n";
}