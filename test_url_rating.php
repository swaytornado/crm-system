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

// Try to find where URL rating comes from
echo "Testing various endpoints for URL rating...\n\n";

// 1. Try /site-explorer/url-rating (we know this 404s)
// 2. Try /site-explorer/overview with different modes
// 3. Try /site-explorer/ratings (we know this 404s)
// 4. Try to see if url_rating is in the metrics response under a different name
// 5. Try /site-explorer/domain-rating for subdomains maybe?

$endpointsToTry = [
    ['/site-explorer/url-rating', []],
    ['/site-explorer/overview', ['mode' => 'domain']],
    ['/site-explorer/overview', ['mode' => 'subdomains']],
    ['/site-explorer/overview', ['mode' => 'exact']],
    ['/site-explorer/ratings', []],
    ['/site-explorer/domain-rating', ['mode' => 'domain']],
    ['/site-explorer/domain-rating', ['mode' => 'subdomains']],
];

foreach ($endpointsToTry as $endpointInfo) {
    $endpoint = $endpointInfo[0];
    $params = array_merge($endpointInfo[1], [
        'target' => $domain,
        'date' => $date,
    ]);

    echo "Testing $endpoint: ";
    $response = Http::withToken($token)
        ->timeout(10)
        ->withoutVerifying()
        ->get('https://api.ahrefs.com/v3' . $endpoint, $params);

    if ($response->successful()) {
        echo "SUCCESS\n";
        $data = $response->json();
        // Look for url_rating or similar
        $found = false;
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                if (strpos(strtolower($key), 'url') !== false || strpos(strtolower($key), 'rating') !== false) {
                    echo "  Found potential match: $key = ";
                    if (is_array($value)) {
                        echo json_encode($value);
                    } else {
                        echo $value;
                    }
                    echo "\n";
                    $found = true;
                }
            }
            if (!$found && isset($data['domain_rating'])) {
                echo "  Has domain_rating: ";
                if (is_array($data['domain_rating'])) {
                    foreach ($data['domain_rating'] as $k => $v) {
                        if (strpos(strtolower($k), 'url') !== false) {
                            echo "$k = $v\n";
                        }
                    }
                }
            }
        }
    } else {
        echo "FAILED (" . $response->status() . ")\n";
    }
}

// Let's also check if the metrics endpoint has url_rating under a different name
echo "\n\nChecking metrics endpoint for any rating-like fields:\n";
$response = Http::withToken($token)
    ->timeout(10)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
        'target' => $domain,
        'date' => $date,
        'mode' => 'subdomains',
    ]);

if ($response->successful()) {
    $data = $response->json();
    $metrics = $data['metrics'] ?? [];
    echo "Metrics keys: " . implode(', ', array_keys($metrics)) . "\n";
    foreach ($metrics as $key => $value) {
        if (strpos(strtolower($key), 'rating') !== false || strpos(strtolower($key), 'ur') !== false) {
            echo "  Found: $key = $value\n";
        }
    }
} else {
    echo "Failed to get metrics\n";
}

// Try the exact endpoint
echo "\n\nTrying exact mode for metrics:\n";
$response = Http::withToken($token)
    ->timeout(10)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
        'target' => $domain,
        'date' => $date,
        'mode' => 'exact',
    ]);

if ($response->successful()) {
    $data = $response->json();
    $metrics = $data['metrics'] ?? [];
    echo "Exact mode metrics keys: " . implode(', ', array_keys($metrics)) . "\n";
    foreach ($metrics as $key => $value) {
        if (strpos(strtolower($key), 'rating') !== false || strpos(strtolower($key), 'ur') !== false) {
            echo "  Found: $key = $value\n";
        }
    }
} else {
    echo "Failed to get exact mode metrics\n";
}