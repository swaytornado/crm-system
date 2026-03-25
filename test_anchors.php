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

echo "Testing /site-explorer/anchors with required parameters\n";
$response = Http::withToken($token)
    ->timeout(30)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3/site-explorer/anchors', [
        'target' => $domain,
        'date' => $date,
        'select' => ['*', 'count'], // We saw this in the error for anchors
        'limit' => 10,
    ]);

if ($response->successful()) {
    echo "SUCCESS!\n";
    $data = $response->json();
    print_r($data);
} else {
    echo "FAILED (" . $response->status() . ") - " . $response->body() . "\n";
}