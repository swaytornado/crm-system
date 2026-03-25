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

// Try the backlinks endpoint with various combinations
$tests = [
    [
        'desc' => 'Minimal params',
        'params' => [
            'target' => $domain,
            'date' => $date,
        ],
    ],
    [
        'desc' => 'With mode',
        'params' => [
            'target' => $domain,
            'date' => $date,
            'mode' => 'subdomains',
        ],
    ],
    [
        'desc' => 'With limit',
        'params' => [
            'target' => $domain,
            'date' => $date,
            'limit' => 10,
        ],
    ],
    [
        'desc' => 'With mode and limit',
        'params' => [
            'target' => $domain,
            'date' => $date,
            'mode' => 'subdomains',
            'limit' => 10,
        ],
    ],
    [
        'desc' => 'With order_by',
        'params' => [
            'target' => $domain,
            'date' => $date,
            'order_by' => 'domain_rating:desc',
        ],
    ],
    [
        'desc' => 'Full set as in code',
        'params' => [
            'target' => $domain,
            'date' => $date,
            'limit' => 100,
            'mode' => 'subdomains',
            'order_by' => 'domain_rating:desc',
            'where' => ['dofollow' => 'lt|1'],
        ],
    ],
];

foreach ($tests as $test) {
    echo "\n=== {$test['desc']} ===\n";
    $response = Http::withToken($token)
        ->timeout(30)
        ->withoutVerifying()
        ->get('https://api.ahrefs.com/v3/site-explorer/backlinks', $test['params']);

    if ($response->successful()) {
        echo "SUCCESS!\n";
        $data = $response->json();
        echo "Response keys: " . implode(', ', array_keys($data)) . "\n";
        if (isset($data['backlinks'])) {
            echo "Backlinks count: " . count($data['backlinks']) . "\n";
            if (!empty($data['backlinks'])) {
                echo "First item keys: " . implode(', ', array_keys($data['backlinks'][0])) . "\n";
            }
        }
        if (isset($data['referring_domains'])) {
            echo "Referring domains count: " . count($data['referring_domains']) . "\n";
        }
    } else {
        echo "FAILED (" . $response->status() . ")";
        if (in_array($response->status(), [400, 422, 500])) {
            echo " - " . $response->body() . "\n";
        } else {
            echo "\n";
        }
    }
}

// Also try to see if there's a different endpoint like /site-explorer/backlinks/deleted
echo "\n\n=== Trying /site-explorer/backlinks/deleted ===\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/backlinks/deleted', [
        'target' => $domain,
        'date' => $date,
        'limit' => 10,
    ]);

if ($response->successful()) {
    echo "SUCCESS!\n";
    $data = $response->json();
    echo "Response keys: " . implode(', ', array_keys($data)) . "\n";
} else {
    echo "FAILED (" . $response->status() . ") - " . $response->body() . "\n";
}