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

echo "Testing /site-explorer/metrics for {$domain} without limit to see all metrics\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
        'target' => $domain,
        'date' => $date,
        // No limit
    ]);

if ($response->successful()) {
    $data = $response->json();
    echo "Response keys: " . implode(', ', array_keys($data)) . "\n";
    if (isset($data['metrics'])) {
        echo "Metrics is an array with " . count($data['metrics']) . " items.\n";
        if (count($data['metrics']) > 0) {
            echo "First item:\n";
            print_r($data['metrics'][0]);
        }
    }
} else {
    echo "Error: " . $response->status() . " - " . $response->body() . "\n";
}