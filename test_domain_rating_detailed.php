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

echo "Testing /site-explorer/domain-rating in detail:\n";
$response = Http::withToken($token)
    ->timeout(10)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/domain-rating', [
        'target' => $domain,
        'date' => $date,
    ]);

if ($response->successful()) {
    $data = $response->json();
    echo "Full response:\n";
    print_r($data);
} else {
    echo "Error: " . $response->status() . " - " . $response->body() . "\n";
}

// Let's also test a few other domains to see if the structure is consistent
$domains = ['yahoo.com', 'github.com'];
foreach ($domains as $testDomain) {
    echo "\n\nTesting $testDomain:\n";
    $response = Http::withToken($token)
        ->timeout(10)
        ->withoutVerifying()
        ->get('https://api.ahrefs.com/v3/site-explorer/domain-rating', [
            'target' => $testDomain,
            'date' => $date,
        ]);
    if ($response->successful()) {
        $data = $response->json();
        echo "domain_rating: " . ($data['domain_rating']['domain_rating'] ?? 'N/A') . "\n";
        echo "ahrefs_rank: " . ($data['domain_rating']['ahrefs_rank'] ?? 'N/A') . "\n";
    } else {
        echo "Error: " . $response->status() . "\n";
    }
}