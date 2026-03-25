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

echo "Testing /site-explorer/referring-domains with select\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/referring-domains', [
        'target' => $domain,
        'date' => $date,
        'limit' => 10,
        'select' => ['*', 'count'],
    ]);

if ($response->successful()) {
    echo "SUCCESS!\n";
    $data = $response->json();
    print_r($data);
} else {
    echo "FAILED (" . $response->status() . ") - " . $response->body() . "\n";
}

// Try without select
echo "\n\nTrying without select\n";
$response2 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/referring-domains', [
        'target' => $domain,
        'date' => $date,
        'limit' => 10,
    ]);

if ($response2->successful()) {
    echo "SUCCESS!\n";
    $data2 = $response2->json();
    print_r($data2);
} else {
    echo "FAILED (" . $response2->status() . ") - " . $response2->body() . "\n";
}