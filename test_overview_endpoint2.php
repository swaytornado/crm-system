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

// Try the site-explorer/overview endpoint with a guess for select parameters
// Based on the keywords-explorer/overview, we need a select array.
// Let's try to get domain rating and url rating by guessing the field names.
$select = ['domain_rating', 'url_rating'];

echo "Testing /site-explorer/overview for {$domain} with select: " . implode(', ', $select) . "\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/overview', [
        'target' => $domain,
        'date' => $date,
        'select' => $select,
    ]);

if ($response->successful()) {
    $data = $response->json();
    echo "Overview response:\n";
    print_r($data);
} else {
    echo "Error: " . $response->status() . " - " . $response->body() . "\n";
}

// Let's also try without the date parameter (maybe it's not required for overview)
echo "\n\nTesting without date:\n";
$response2 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/overview', [
        'target' => $domain,
        'select' => $select,
    ]);

if ($response2->successful()) {
    $data2 = $response2->json();
    echo "Overview response:\n";
    print_r($data2);
} else {
    echo "Error: " . $response2->status() . " - " . $response2->body() . "\n";
}