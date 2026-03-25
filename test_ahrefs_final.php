<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Config;

$token = Config::get('services.ahrefs.token');
echo "Ahrefs token: [$token]\n";
if (empty($token)) {
    die("Error: AHREFS_API_TOKEN is not set in .env file.\n");
}

echo "Testing Ahrefs API connection with SSL verification disabled...\n";

$response = Http::withToken($token)
    ->withOptions([
        'verify' => false, // Disable SSL verification
        'timeout' => 30,
    ])
    ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
        'target' => 'ahrefs.com',
        'limit' => 1,
    ]);

if ($response->successful()) {
    echo "SUCCESS: Connection to Ahrefs API established.\n";
    $data = $response->json();
    echo "Response data:\n";
    print_r($data);
} else {
    echo "FAILED: Unable to connect to Ahrefs API.\n";
    echo "HTTP Status: " . $response->status() . "\n";
    echo "Response body: " . $response->body() . "\n";
    // Check for common errors
    if ($response->status() === 401) {
        echo "Error 401: Unauthorized. Check your Ahrefs API token.\n";
    } elseif ($response->status() === 429) {
        echo "Error 429: Rate limit exceeded. Wait and try again later.\n";
    } elseif ($response->status() === 0) {
        echo "Error 0: cURL error. This might be due to SSL issues or network problems.\n";
    }
}