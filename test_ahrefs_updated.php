<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Services\AhrefsService;

echo "Testing Ahrefs connection with updated service (SSL verification disabled)...\n";

$service = new AhrefsService();
$result = $service->testConnection();

if ($result) {
    echo "SUCCESS: Connection to Ahrefs API established.\n";
    var_dump($result);
} else {
    echo "FAILED: Unable to connect to Ahrefs API.\n";
}