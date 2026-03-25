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

echo "Testing Ahrefs API root endpoint\n";
$response = Http::withToken($token)
    ->timeout(10)
    ->withoutVerifying()
    ->get('https://api.ahrefs.com/v3');

echo "HTTP Status: " . $response->status() . "\n";
if ($response->successful()) {
    $data = $response->json();
    echo "Response:\n";
    print_r($data);
} else {
    echo "Error response body:\n";
    echo $response->body() . "\n";
}