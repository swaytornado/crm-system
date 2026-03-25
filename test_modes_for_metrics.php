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

$modes = ['exact', 'domain', 'subdomains', 'subdomain']; // Note: Ahrefs might use 'subdomain' or 'subdomains'

foreach ($modes as $mode) {
    echo "\nTesting mode: {$mode}\n";
    $response = Http::withToken($token)
        ->timeout(30)
        ->withoutVerifying()
        ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
            'target' => $domain,
            'date' => $date,
            'mode' => $mode,
            'limit' => 1,
        ]);

    if ($response->successful()) {
        $data = $response->json();
        echo "Success! Response keys: " . implode(', ', array_keys($data)) . "\n";
        if (isset($data['metrics'])) {
            echo "Metrics keys: " . implode(', ', array_keys($data['metrics'])) . "\n";
            // Check if we have domain_rating or url_rating in the metrics
            $metrics = $data['metrics'];
            if (isset($metrics['domain_rating']) || isset($metrics['url_rating'])) {
                echo "Found domain_rating or url_rating!\n";
                if (isset($metrics['domain_rating'])) {
                    echo "domain_rating: " . $metrics['domain_rating'] . "\n";
                }
                if (isset($metrics['url_rating'])) {
                    echo "url_rating: " . $metrics['url_rating'] . "\n";
                }
            }
            print_r($metrics);
        }
    } else {
        echo "Error: " . $response->status() . " - " . $response->body() . "\n";
    }
}