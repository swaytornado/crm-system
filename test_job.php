<?php
require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use App\Domain\Seo\Domain;
use App\Jobs\CollectDomainMetricsJob;
use App\Models\User;
use App\Domain\Seo\DomainMetric;
use Illuminate\Support\Facades\Hash;

// Get or create a test domain
$domain = Domain::first();
if (!$domain) {
    // Create a default user if none exists
    $user = User::first();
    if (!$user) {
        $user = User::create([
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
        ]);
        echo "Created default user with ID: {$user->id}\n";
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

// Delete any existing metric for today to avoid duplicate key error
$today = today()->toDateString();
$deleted = DomainMetric::where('domain_id', $domain->id)
    ->where('metric_date', $today)
    ->where('source', 'ahrefs')
    ->delete();
if ($deleted) {
    echo "Deleted existing metric for today.\n";
}

// Create and run the job synchronously
$job = new CollectDomainMetricsJob($domain->id);
// We need to resolve the AhrefsService from the container to simulate how the queue would call it
$ahrefs = app(\App\Services\AhrefsService::class);
$job->handle($ahrefs);

echo "Job completed.\n";

// Check the metrics
$metrics = DomainMetric::where('domain_id', $domain->id)->orderByDesc('metric_date')->first();
if ($metrics) {
    echo "Latest metric for domain {$domain->name}:\n";
    echo "DR: {$metrics->dr}\n";
    echo "Traffic: {$metrics->traffic}\n";
    echo "Backlinks: {$metrics->backlinks_count}\n";
    echo "Organic keywords: {$metrics->organic_keywords}\n";
} else {
    echo "No metrics found for domain.\n";
}