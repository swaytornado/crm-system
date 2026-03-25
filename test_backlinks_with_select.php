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

// Try backlinks with select parameter
echo "Testing /site-explorer/backlinks with select parameter\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/backlinks', [
        'target' => $domain,
        'date' => $date,
        'limit' => 10,
        'mode' => 'subdomains',
        'order_by' => 'domain_rating:desc',
        'where' => ['dofollow' => 'lt|1'],
        'select' => ['*', 'count'], // This is what we used for anchors and it worked for the count?
    ]);

if ($response->successful()) {
    echo "SUCCESS!\n";
    $data = $response->json();
    echo "Response keys: " . implode(', ', array_keys($data)) . "\n";
    if (isset($data['backlinks'])) {
        echo "Backlinks count: " . ($data['backlinks'][0]['count'] ?? 0) . "\n";
        echo "Number of backlinks returned: " . count($data['backlinks']) . "\n";
        // Show first backlink
        if (!empty($data['backlinks'])) {
            echo "First backlink:\n";
            print_r($data['backlinks'][0]);
        }
    }
    if (isset($data['referring_domains'])) {
        echo "Referring domains count: " . ($data['referring_domains'][0]['count'] ?? 0) . "\n";
    }
} else {
    echo "FAILED (" . $response->status() . ") - " . $response->body() . "\n";
}

// Also try without the where parameter to see if that's the issue
echo "\n\nTrying without where parameter\n";
$response2 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/backlinks', [
        'target' => $domain,
        'date' => $date,
        'limit' => 10,
        'mode' => 'subdomains',
        'order_by' => 'domain_rating:desc',
        'select' => ['*', 'count'],
    ]);

if ($response2->successful()) {
    echo "SUCCESS!\n";
    $data2 = $response2->json();
    echo "Response keys: " . implode(', ', array_keys($data2)) . "\n";
    if (isset($data2['backlinks'])) {
        echo "Backlinks count: " . ($data2['backlinks'][0]['count'] ?? 0) . "\n";
        echo "Number of backlinks returned: " . count($data2['backlinks']) . "\n";
    }
} else {
    echo "FAILED (" . $response2->status() . ") - " . $response2->body() . "\n";
}