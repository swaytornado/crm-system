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

// Test with string select
echo "Testing /keywords-explorer/overview with select as string\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/keywords-explorer/overview', [
        'target' => $domain,
        'date' => $date,
        'select' => 'organic_keywords,organic_traffic', // string
    ]);

if ($response->successful()) {
    echo "SUCCESS!\n";
    $data = $response->json();
    print_r($data);
} else {
    echo "FAILED (" . $response->status() . ") - " . $response->body() . "\n";
}

// Test with array select (as we were doing)
echo "\n\nTesting with array select\n";
$response2 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/keywords-explorer/overview', [
        'target' => $domain,
        'date' => $date,
        'select' => ['organic_keywords', 'organic_traffic'],
    ]);

if ($response2->successful()) {
    echo "SUCCESS!\n";
    $data2 = $response2->json();
    print_r($data2);
} else {
    echo "FAILED (" . $response2->status() . ") - " . $response2->body() . "\n";
}