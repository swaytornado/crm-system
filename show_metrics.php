<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Domain\Seo\Domain;
use App\Domain\Seo\DomainMetric;

$domain = Domain::find(1);
if (!$domain) {
    echo "Domain not found.\n";
    exit;
}

echo "Domain: {$domain->name}\n";
echo "Recovery date: {$domain->recovery_date}\n";
echo "Days since recovery: {$domain->days_since_recovery}\n";
echo "Monitor enabled: {$domain->monitor_enabled}\n";
echo "Last Ahrefs check: {$domain->ahrefs_checked_at}\n";
echo "Ahrefs last error: {$domain->ahrefs_last_error}\n";
echo "\n";

$metrics = DomainMetric::where('domain_id', $domain->id)
    ->orderByDesc('metric_date')
    ->get();

echo "Metrics history:\n";
foreach ($metrics as $metric) {
    echo "  ID: {$metric->id}\n";
    echo "    Date: {$metric->metric_date}\n";
    echo "    DR: {$metric->dr} (delta: {$metric->dr_delta})\n";
    echo "    UR: {$metric->ur} (delta: {$metric->ur_delta})\n";
    echo "    Traffic: {$metric->traffic} (delta: {$metric->traffic_delta})\n";
    echo "    Backlinks: {$metric->backlinks_count} (delta: {$metric->backlinks_delta})\n";
    echo "    Organic keywords: {$metric->organic_keywords}\n";
    echo "    Referring domains: {$metric->referring_domains}\n";
    echo "    Source: {$metric->source}\n";
    echo "\n";
}