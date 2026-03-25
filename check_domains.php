<?php

chdir(__DIR__);
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Domain\Seo\Domain;
use Illuminate\Support\Facades\DB;

echo "Total domains (excluding soft deleted): " . Domain::count() . PHP_EOL;
echo "Total domains (including soft deleted): " . Domain::withTrashed()->count() . PHP_EOL;
echo "Soft deleted domains: " . Domain::onlyTrashed()->count() . PHP_EOL . PHP_EOL;

echo "Dropped domains: " . Domain::where('status', 'dropped')->count() . PHP_EOL;
echo "Active domains: " . Domain::where('status', 'active')->count() . PHP_EOL;
echo "Monitoring enabled: " . Domain::where('monitor_enabled', true)->count() . PHP_EOL . PHP_EOL;

// Check if any of the problematic domains exist
$problematic = ['firstmile-fitness.com', 'woulfwarehouse.com', 'robertkipniss.net', 'carsonnm.org', 'levapparel.com'];
echo "Checking problematic domains:" . PHP_EOL;
foreach ($problematic as $domainName) {
    $exists = Domain::where('name', $domainName)->count();
    $existsTrashed = Domain::onlyTrashed()->where('name', $domainName)->count();
    echo "- $domainName: active=$exists, soft_deleted=$existsTrashed" . PHP_EOL;
}

echo PHP_EOL . "Latest 10 active domains:" . PHP_EOL;
foreach (Domain::orderBy('id', 'desc')->take(10)->get() as $d) {
    echo "- {$d->name} (status: {$d->status->value}, monitor: " . ($d->monitor_enabled ? 'yes' : 'no') . ", created_by: {$d->created_by})" . PHP_EOL;
}

echo PHP_EOL . "Soft deleted domains:" . PHP_EOL;
foreach (Domain::onlyTrashed()->orderBy('id', 'desc')->take(10)->get() as $d) {
    echo "- {$d->name} (status: {$d->status->value}, deleted_at: {$d->deleted_at})" . PHP_EOL;
}
