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

echo "Testing /site-explorer/backlinks for {$domain} with correct parameters\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/backlinks', [
        'target' => $domain,
        'date' => $date,
        'limit' => 10,
        'mode' => 'subdomains',
        'order_by' => 'domain_rating:desc',
        'where' => ['dofollow' => 'lt|1'], // All links, not just dofollow
        'select' => ['*', 'count'], // Include count
    ]);

if ($response->successful()) {
    $data = $response->json();
    echo "Backlinks response:\n";
    echo "Count: " . ($data['backlinks'][0]['count'] ?? 0) . "\n";
    echo "First few backlinks:\n";
    print_r(array_slice($data['backlinks'] ?? [], 0, 3));
} else {
    echo "Error: " . $response->status() . " - " . $response->body() . "\n";
}