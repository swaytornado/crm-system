<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Config;

echo "Ahrefs token from config: " . Config::get('services.ahrefs.token') . "\n";
echo "Ahrefs rate limit: " . Config::get('services.ahrefs.rate_limit') . "\n";

// Test with Http facade directly, disabling SSL verification
$response = Http::withToken(Config::get('services.ahrefs.token'))
    ->withoutSSLVerification()
    ->get('https://api.ahrefs.com/v3/site-explorer/metrics', [
        'target' => 'ahrefs.com',
        'limit' => 1,
    ]);

if ($response->successful()) {
    echo "Connection successful!\n";
    $data = $response->json();
    var_dump($data);
} else {
    echo "Connection failed.\n";
    echo "Status: " . $response->status() . "\n";
    echo "Body: " . $response->body() . "\n";
}