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

// Try with country parameter (based on error message)
echo "Testing with country parameter\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/keywords-explorer/overview', [
        'target' => $domain,
        'date' => $date,
        'select' => 'organic_keywords,organic_traffic',
        'country' => 'US', // or maybe it wants a country code
    ]);

if ($response->successful()) {
    echo "SUCCESS!\n";
    $data = $response->json();
    print_r($data);
} else {
    echo "FAILED (" . $response->status() . ") - " . $response->body() . "\n";
}

// Try with country as array
echo "\n\nTrying with country as array\n";
$response2 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/keywords-explorer/overview', [
        'target' => $domain,
        'date' => $date,
        'select' => ['organic_keywords', 'organic_traffic'],
        'country' => 'US',
    ]);

if ($response2->successful()) {
    echo "SUCCESS!\n";
    $data2 = $response2->json();
    print_r($data2);
} else {
    echo "FAILED (" . $response2->status() . ") - " . $response2->body() . "\n";
}

// Try without select but with country
echo "\n\nTrying without select but with country\n";
$response3 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/keywords-explorer/overview', [
        'target' => $domain,
        'date' => $date,
        'country' => 'US',
    ]);

if ($response3->successful()) {
    echo "SUCCESS!\n";
    $data3 = $response3->json();
    print_r($data3);
} else {
    echo "FAILED (" . $response3->status() . ") - " . $response3->body() . "\n";
}

// Try with mode parameter
echo "\n\nTrying with mode=domain and country\n";
$response4 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/keywords-explorer/overview', [
        'target' => $domain,
        'date' => $date,
        'mode' => 'domain',
        'select' => 'organic_keywords,organic_traffic',
        'country' => 'US',
    ]);

if ($response4->successful()) {
    echo "SUCCESS!\n";
    $data4 = $response4->json();
    print_r($data4);
} else {
    echo "FAILED (" . $response4->status() . ") - " . $response4->body() . "\n";
}