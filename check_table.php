<?php
chdir(__DIR__);
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

// Get the table columns
$columns = Schema::getColumnListing('domain_metrics');
echo "Current columns in domain_metrics:" . PHP_EOL;
foreach ($columns as $col) {
    echo "- $col" . PHP_EOL;
}
