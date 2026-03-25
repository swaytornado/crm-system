<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Domain\Seo\Domain;
use App\Services\AhrefsService;
use Illuminate\Support\Facades\Log;

// Get the test domain we created
$domain = Domain::find(1);
if (!$domain) {
    die("Test domain not found. Please run create_test_domain.php first.\n");
}

echo "Testing metric collection for domain: {$domain->name}\n";

// Initialize Ahrefs service
$ahrefs = new AhrefsService();

// Test connection first
if (!$ahrefs->testConnection()) {
    echo "Ahrefs API connection test failed. Check your token and network.\n";
    exit(1);
}

// Collect metrics for the domain
echo "Collecting metrics...\n";
$ahrefsMetrics = $ahrefs->getDomainMetrics($domain->ahrefs_target ?? $domain->name);
$ahrefsLinks = $ahrefs->getBacklinksSummary($domain->ahrefs_target ?? $domain->name);

if (empty($ahrefsMetrics) && empty($ahrefsLinks)) {
    echo "No data received from Ahrefs.\n";
} else {
    echo "Metrics received:\n";
    print_r($ahrefsMetrics);
    echo "\nLinks summary:\n";
    print_r($ahrefsLinks);
}

// Now let's store the metrics in the database using the job logic
echo "\nStoring metrics in database...\n";

use Illuminate\Support\Facades\DB;
use App\Domain\Seo\DomainMetric;

DB::transaction(function () use ($domain, $ahrefsMetrics, $ahrefsLinks) {
    // Find previous metric for delta calculation
    $previousMetric = DomainMetric::where('domain_id', $domain->id)
        ->where('metric_date', '<', today()->toDateString())
        ->where('source', 'ahrefs')
        ->orderByDesc('metric_date')
        ->first();

    // Create new metric
    $metric = DomainMetric::create([
        'domain_id' => $domain->id,
        'dr' => $ahrefsMetrics['domain_rating'] ?? null,
        'ur' => $ahrefsMetrics['url_rating'] ?? null,
        'backlinks_count' => $ahrefsMetrics['backlinks'] ?? null,
        'referring_domains' => $ahrefsMetrics['referring_domains'] ?? null,
        'traffic' => $ahrefsMetrics['traffic'] ?? null,
        'traffic_value' => $ahrefsMetrics['traffic_value'] ?? null,
        'organic_keywords' => $ahrefsMetrics['organic_keywords'] ?? null,
        'organic_keywords_top3' => $ahrefsMetrics['organic_keywords_top_3'] ?? null,
        'organic_keywords_top10' => $ahrefsMetrics['organic_keywords_top_10'] ?? null,
        'do_follow_links' => $ahrefsLinks['do_follow_links'] ?? null,
        'no_follow_links' => $ahrefsLinks['no_follow_links'] ?? null,
        'toxic_links' => $ahrefsLinks['toxic_links'] ?? null,
        'good_links' => $ahrefsLinks['good_links'] ?? null,
        'source' => 'ahrefs',
        'metric_date' => today()->toDateString(),
    ]);

    // Calculate deltas
    $metric->calculateDeltas($previousMetric);
    $metric->save();

    echo "Stored metric with ID: {$metric->id}\n";
    echo "DR: {$metric->dr} (delta: {$metric->dr_delta})\n";
    echo "Traffic: {$metric->traffic} (delta: {$metric->traffic_delta})\n";
});

// Update domain's last checked time and clear any error
$domain->ahrefs_last_error = null;
$domain->ahrefs_checked_at = now();
$domain->save();

echo "Domain last checked updated.\n";
echo "Test completed successfully.\n";