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

// Try various endpoints that might contain domain rating and url rating
$endpoints = [
    ['/site-explorer/domain-rating', []],
    ['/site-explorer/url-rating', []],
    ['/site-explorer/overview', ['select' => ['domain_rating', 'url_rating']]],
    ['/site-explorer/summary', []],
    ['/site-explorer/main', []],
    ['/domain-rating', []],
    ['/url-rating', []],
    ['/rank', []],
    ['/metrics', []],
    ['/domain-metrics', []],
];

foreach ($endpoints as $endpointInfo) {
    $endpoint = $endpointInfo[0];
    $params = $endpointInfo[1];

    // Add common parameters
    $params = array_merge($params, [
        'target' => $domain,
        'date' => $date,
    ]);

    echo "\nTesting endpoint: {$endpoint}";
    if (!empty($params)) {
        echo " with params: " . json_encode($params);
    }
    echo "\n";

    $response = Http::withToken($token)
        ->timeout(10)
        ->withoutVerifying()
        ->get('https://api.ahrefs.com/v3' . $endpoint, $params);

    if ($response->successful()) {
        echo "SUCCESS!\n";
        $data = $response->json();
        // Print a summary of the data
        if (is_array($data)) {
            echo "Response keys: " . implode(', ', array_keys($data)) . "\n";
            // If there's a data or metrics key, show that too
            if (isset($data['data'])) {
                echo "Data keys: " . implode(', ', array_keys($data['data'])) . "\n";
            }
            if (isset($data['metrics'])) {
                echo "Metrics keys: " . implode(', ', array_keys($data['metrics'])) . "\n";
            }
        } else {
            echo "Response type: " . gettype($data) . "\n";
        }
        // For the first few successful ones, show some data
        static $shown = 0;
        if ($shown < 2) {
            echo "Data snippet: ";
            $snippet = is_array($data) && count($data) > 0 ?
                (isset($data['metrics']) ? $data['metrics'] :
                (isset($data['data']) ? $data['data'] : $data)) : $data;
            if (is_array($snippet)) {
                print_r(array_slice($snippet, 0, 3));
            } else {
                var_dump($snippet);
            }
            $shown++;
        }
    } else {
        echo "FAILED (" . $response->status() . ")";
        if ($response->status() === 400 || $response->status() === 422) {
            echo " - " . $response->body() . "\n";
        } else {
            echo "\n";
        }
    }
}

// Now let's specifically try to get backlink data with different endpoints
echo "\n\n=== Testing Backlink Endpoints ===\n";
$backlinkEndpoints = [
    ['/site-explorer/backlinks', ['limit' => 10]],
    ['/site-explorer/backlinks/deleted', ['limit' => 10]],
    ['/site-explorer/backlinks/new', ['limit' => 10]],
    ['/site-explorer/referring-domains', ['limit' => 10]],
    ['/site-explorer/anchors', ['limit' => 10]],
    ['/site-explorer/internal-backlinks', ['limit' => 10]],
];

foreach ($backlinkEndpoints as $endpointInfo) {
    $endpoint = $endpointInfo[0];
    $params = array_merge($endpointInfo[1], [
        'target' => $domain,
        'date' => $date,
        'mode' => 'subdomains',
    ]);

    echo "\nTesting backlink endpoint: {$endpoint}";
    $response = Http::withToken($token)
        ->timeout(10)
        ->withoutVerifying()
        ->get('https://api.ahrefs.com/v3' . $endpoint, $params);

    if ($response->successful()) {
        echo "SUCCESS!\n";
        $data = $response->json();
        if (is_array($data)) {
            echo "Response keys: " . implode(', ', array_keys($data)) . "\n";
            if (isset($data['backlinks'])) {
                echo "Backlinks count: " . count($data['backlinks']) . "\n";
            }
            if (isset($data['referring_domains'])) {
                echo "Referring domains count: " . count($data['referring_domains']) . "\n";
            }
        }
    } else {
        echo "FAILED (" . $response->status() . ")";
        if (in_array($response->status(), [400, 422])) {
            echo " - " . $response->body() . "\n";
        } else {
            echo "\n";
        }
    }
}