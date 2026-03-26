<?php

require __DIR__ . '/../../vendor/autoload.php';

$app = require_once __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Seo\Domain;
use App\Domain\Seo\DomainMetric;

$domainName = $argv[1] ?? 'local-moving-company.com';

$domain = Domain::where('name', $domainName)->first();

if (!$domain) {
    echo json_encode(['error' => 'Domain not found', 'domain' => $domainName], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
    exit(1);
}

$metrics = DomainMetric::query()
    ->where('domain_id', $domain->id)
    ->where('source', 'ahrefs')
    ->orderByDesc('metric_date')
    ->orderByDesc('id')
    ->limit(10)
    ->get([
        'id',
        'metric_date',
        'dr',
        'ur',
        'traffic',
        'traffic_value',
        'organic_keywords',
        'backlinks_count',
        'do_follow_links',
        'no_follow_links',
        'good_links',
        'toxic_links',
        'created_at',
        'updated_at',
    ]);

echo json_encode([
    'domain_id' => $domain->id,
    'domain' => $domain->name,
    'metrics' => $metrics,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
