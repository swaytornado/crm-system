<?php

require __DIR__ . '/../../vendor/autoload.php';

$app = require_once __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Seo\DomainMetric;
use Illuminate\Support\Facades\DB;

$rows = DomainMetric::query()
    ->select('metric_date')
    ->selectRaw('COUNT(*) as total')
    ->selectRaw('SUM(CASE WHEN dr IS NOT NULL THEN 1 ELSE 0 END) as with_dr')
    ->selectRaw('SUM(CASE WHEN traffic IS NOT NULL THEN 1 ELSE 0 END) as with_traffic')
    ->selectRaw('SUM(CASE WHEN backlinks_count IS NOT NULL AND backlinks_count > 0 THEN 1 ELSE 0 END) as with_backlinks')
    ->groupBy('metric_date')
    ->orderByDesc('metric_date')
    ->limit(10)
    ->get();

echo json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
