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

echo "Testing /keywords-explorer/overview for {$domain} with select parameter\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/keywords-explorer/overview', [
        'target' => $domain,
        'date' => $date,
        'select' => ['organic_keywords', 'organic_traffic', 'domain_rating', 'url_rating'], // Guessing
    ]);

if ($response->successful()) {
    $data = $response->json();
    echo "Overview response:\n";
    print_r($data);
} else {
    echo "Error: " . $response->status() . " - " . $response->body() . "\n";
}

// Let's try without select to see what the error says exactly
echo "\n\nTesting without select:\n";
$response2 = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/keywords-explorer/overview', [
        'target' => $domain,
        'date' => $date,
    ]);

if ($response2->successful()) {
    $data2 = $response2->json();
    echo "Overview response:\n";
    print_r($data2);
} else {
    echo "Error: " . $response2->status() . " - " . $response2->body() . "\n";
}