<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Domain\Seo\Domain;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Domain\Seo\DomainMetric;

// Get or create a test domain
$domain = Domain::first();
if (!$domain) {
    // Create a default user if none exists
    $user = \App\Models\User::first();
    if (!$user) {
        $user = \App\Models\User::create([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);
    }

    $domain = Domain::create([
        'name' => 'example.com',
        'ahrefs_target' => 'example.com',
        'monitor_enabled' => true,
        'recovery_date' => now()->subMonths(6)->toDateString(),
        'notes' => 'Test domain for SEO monitoring',
        'created_by' => $user->id,
    ]);

    echo "Created test domain with ID: {$domain->id}\n";
} else {
    echo "Using existing domain: {$domain->name} (ID: {$domain->id})\n";
}

echo "Testing metric collection for domain: {$domain->name}\n";

// We'll create a modified AhrefsService that disables SSL verification for testing
class TestAhrefsService extends \App\Services\AhrefsService {
    private function request(string $endpoint, array $params = []): ?array
    {
        if (empty($this->apiKey)) {
            \Illuminate\Support\Facades\Log::error('Ahrefs API token not configured');
            return null;
        }

        // Rate limiting
        $this->applyRateLimit();

        // Add date parameter for historical data (as per user request: Ahrefs traffic as of 9.10.2025)
        if ($endpoint === '/site-explorer/metrics' && !isset($params['date'])) {
            $params['date'] = '2025-10-09';
        }

        $response = \Illuminate\Support\Facades\Http::timeout(30)
            ->withToken($this->apiKey)
            ->withoutSSLVerification() // Disable SSL verification for testing
            ->get($this->baseUrl . $endpoint, $params);

        if ($response->successful()) {
            return $response->json();
        }

        \Illuminate\Support\Facades\Log::error('Ahrefs API error', [
            'endpoint' => $endpoint,
            'params' => $params,
            'status' => $response->status(),
            'body' => $response->body(),
        ]);

        if ($response->status() === 401) {
            \Illuminate\Support\Facades\Log::error('Ahrefs API unauthorized - check token');
        }

        if ($response->status() === 429) {
            \Illuminate\Support\Facades\Log::warning('Ahrefs API rate limit exceeded, waiting...');
            sleep(5);
            return $this->request($endpoint, $params);
        }

        return null;
    }
}

$ahrefs = new TestAhrefsService();

// Test connection first (with date parameter)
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