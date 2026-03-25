<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Domain\Seo\DomainMetric;
use Carbon\Carbon;

$today = Carbon::today()->toDateString();
echo "Checking for metrics for domain ID 1 on $today\n";

$metrics = DomainMetric::where('domain_id', 1)
    ->where('metric_date', $today)
    ->where('source', 'ahrefs')
    ->get();

echo "Found " . $metrics->count() . " metrics for today.\n";
foreach($metrics as $m) {
    echo 'ID: ' . $m->id . ', DR: ' . $m->dr . ', Traffic: ' . $m->traffic . PHP_EOL;
}