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

echo "Exploring Ahrefs API endpoints for domain {$domain} with date {$date}\n\n";

// 1. Try /site-explorer/metrics with different modes
$modes = [null, 'exact', 'domain', 'subdomains', 'subdomain'];
foreach ($modes as $mode) {
    $params = ['target' => $domain, 'date' => $date];
    if ($mode !== null) {
        $params['mode'] = $mode;
    }
    $modeStr = $mode ?? 'null';
    echo "  Testing /site-explorer/metrics with mode=$modeStr: ";
    $response = Http::withToken($token)
        ->timeout(10)
        ->withoutVerifying()
        ->get('https://api.ahrefs.com/v3/site-explorer/metrics', $params);
    if ($response->successful()) {
        $data = $response->json();
        $metrics = $data['metrics'] ?? [];
        echo "SUCCESS. Keys: " . implode(', ', array_keys($metrics)) . "\n";
        // Check for DR/UR
        if (isset($metrics['domain_rating']) || isset($metrics['url_rating'])) {
            echo "    Found domain_rating or url_rating!\n";
        }
    } else {
        echo "FAILED (" . $response->status() . ")\n";
    }
}

// 2. Try /site-explorer/ratings
echo "\n  Testing /site-explorer/ratings: ";
$response = Http::withToken($token)
    ->timeout(10)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/ratings', [
        'target' => $domain,
        'date' => $date,
    ]);
if ($response->successful()) {
    echo "SUCCESS\n";
    print_r($response->json());
} else {
    echo "FAILED (" . $response->status() . ")\n";
}

// 3. Try /site-explorer/overview
echo "\n  Testing /site-explorer/overview: ";
$response = Http::withToken($token)
    ->timeout(10)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/overview', [
        'target' => $domain,
        'date' => $date,
    ]);
if ($response->successful()) {
    echo "SUCCESS\n";
    print_r($response->json());
} else {
    echo "FAILED (" . $response->status() . ")\n";
}

// 4. Try /site-explorer/backlinks with minimal params
echo "\n  Testing /site-explorer/backlinks (no mode, no limit): ";
$response = Http::withToken($token)
    ->timeout(10)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/backlinks', [
        'target' => $domain,
        'date' => $date,
    ]);
if ($response->successful()) {
    echo "SUCCESS\n";
    $data = $response->json();
    if (isset($data['backlinks'])) {
        echo "    Found backlinks array with " . count($data['backlinks']) . " items.\n";
    }
    if (isset($data['referring_domains'])) {
        echo "    Found referring_domains array with " . count($data['referring_domains']) . " items.\n";
    }
} else {
    echo "FAILED (" . $response->status() . ")\n";
}

// 5. Try /keywords-explorer/overview
echo "\n  Testing /keywords-explorer/overview: ";
$response = Http::withToken($token)
    ->timeout(10)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/keywords-explorer/overview', [
        'target' => $domain,
        'date' => $date,
    ]);
if ($response->successful()) {
    echo "SUCCESS\n";
    $data = $response->json();
    echo "    Keys: " . implode(', ', array_keys($data)) . "\n";
} else {
    echo "FAILED (" . $response->status() . ")\n";
}

echo "\nDone.\n";