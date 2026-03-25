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

$endpoints = [
    '/site-explorer/backlinks',
    '/site-explorer/backlinks/deleted',
    '/site-explorer/anchors',
    '/site-explorer/referring-domains',
    '/site-explorer/internal-backlinks',
    '/site-explorer/broken-backlinks',
];

foreach ($endpoints as $endpoint) {
    echo "\nTesting endpoint: {$endpoint}\n";
    $response = Http::withToken($token)
        ->timeout(30)
        ->withoutVerifying()
        ->get('https://api.ahrefs.com/v3' . $endpoint, [
            'target' => $domain,
            'date' => $date,
            'limit' => 1,
            'mode' => 'subdomains',
        ]);

    if ($response->successful()) {
        $data = $response->json();
        echo "Success! Response keys: " . implode(', ', array_keys($data)) . "\n";
        if (isset($data['backlinks'])) {
            echo "Backlinks count: " . count($data['backlinks']) . "\n";
        }
        if (isset($data['referring_domains'])) {
            echo "Referring domains count: " . count($data['referring_domains']) . "\n";
        }
        // Print a snippet of the data
        echo "Data snippet: ";
        var_dump(array_slice($data, 0, 2));
    } else {
        echo "Error: " . $response->status() . " - " . $response->body() . "\n";
    }
}