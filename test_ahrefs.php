<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$service = new App\Services\AhrefsService();
echo "Testing Ahrefs connection...\n";
$result = $service->testConnection();
var_dump($result);