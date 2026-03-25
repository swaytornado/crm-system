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

// Test with a few domains
$domains = ['ahrefs.com', 'yahoo.com', 'github.com', 'example.com'];

foreach ($domains as $domain) {
    echo "\n\nTesting domain: {$domain}\n";
    $response = Http::withToken($token)
        ->timeout(30)
        ->withoutVerifying()
        ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
            'target' => $domain,
            'date' => '2025-10-09',
            'limit' => 1,
        ]);

    if ($response->successful()) {
        $data = $response->json();
        echo "Response for {$domain}:\n";
        print_r($data['metrics'] ?? []);
    } else {
        echo "Error for {$domain}: " . $response->status() . " - " . $response->body() . "\n";
    }
}