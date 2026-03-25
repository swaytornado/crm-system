<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Services\AhrefsService;

// Test the connection
echo "Testing Ahrefs connection with debugging...\n";

$service = new AhrefsService();

// Test the public method
echo "Testing connection via testConnection():\n";
$result = $service->testConnection();
var_dump($result);

// If testConnection fails, let's try to get metrics for a known domain and see the error
echo "\nTrying to get metrics for ahrefs.com:\n";
$metrics = $service->getDomainMetrics('ahrefs.com');
var_dump($metrics);

// Let's also check the last error from logs by triggering a log message
// We can't easily get logs, but we can see if the service logs anything by checking if it returns empty array
if (empty($metrics)) {
    echo "Metrics returned empty. Check logs for error.\n";
} else {
    echo "Metrics received.\n";
}