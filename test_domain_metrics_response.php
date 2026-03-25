<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Services\AhrefsService;

$ahrefs = new AhrefsService();

// Test with a known domain
$domain = 'google.com';
echo "Testing getDomainMetrics for {$domain} with date 2025-10-09\n";
$metrics = $ahrefs->getDomainMetrics($domain);
echo "Response:\n";
var_dump($metrics);

echo "\n\nTesting getBacklinksSummary for {$domain}\n";
$backlinks = $ahrefs->getBacklinksSummary($domain);
var_dump($backlinks);

echo "\n\nTesting getTrafficStats for {$domain}\n";
$traffic = $ahrefs->getTrafficStats($domain);
var_dump($traffic);