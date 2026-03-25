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

echo "Testing /site-explorer/overview with exact mode and select\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/overview', [
        'target' => $domain,
        'date' => $date,
        'mode' => 'exact',
        'select' => ['domain_rating', 'url_rating'],
    ]);

if ($response->successful()) {
    echo "SUCCESS!\n";
    $data = $response->json();
    print_r($data);
} else {
    echo "FAILED (" . $response->status() . ") - " . $response->body() . "\n";
}

// Also try without mode
echo "\n\nTesting /site-explorer/overview with select only\n";
$response2 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/overview', [
        'target' => $domain,
        'date' => $date,
        'select' => ['domain_rating', 'url_rating'],
    ]);

if ($response2->successful()) {
    echo "SUCCESS!\n";
    $data2 = $response2->json();
    print_r($data2);
} else {
    echo "FAILED (" . $response2->status() . ") - " . $response2->body() . "\n";
}

// Try the keywords-explorer/overview with select
echo "\n\nTesting /keywords-explorer/overview with select\n";
$response3 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/keywords-explorer/overview', [
        'target' => $domain,
        'date' => $date,
        'select' => ['organic_keywords', 'organic_traffic'],
    ]);

if ($response3->successful()) {
    echo "SUCCESS!\n";
    $data3 = $response3->json();
    print_r($data3);
} else {
    echo "FAILED (" . $response3->status() . ") - " . $response3->body() . "\n";
}