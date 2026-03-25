<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Services\AhrefsService;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

// Set up logging to file
$log = new Logger('ahrefs_debug');
$log->pushHandler(new StreamHandler(storage_path('logs/ahrefs_debug.log'), Logger::DEBUG));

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

// Let's also check if we can get any error from logs by forcing a log
$log->info("Debug test completed", [
    'result' => $result,
    'metrics' => $metrics
]);

echo "Check storage/logs/ahrefs_debug.log for details.\n";