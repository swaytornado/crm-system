<?php

require __DIR__ . '/../../vendor/autoload.php';

$app = require_once __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Domain\Seo\DomainMetric;
use Carbon\Carbon;

$today = Carbon::today()->toDateString();

$row = DomainMetric::query()
    ->where('metric_date', $today)
    ->selectRaw('COUNT(*) as total')
    ->selectRaw('SUM(CASE WHEN dr IS NOT NULL THEN 1 ELSE 0 END) as with_dr')
    ->selectRaw('SUM(CASE WHEN traffic IS NOT NULL THEN 1 ELSE 0 END) as with_traffic')
    ->selectRaw('SUM(CASE WHEN backlinks_count IS NOT NULL AND backlinks_count > 0 THEN 1 ELSE 0 END) as with_backlinks')
    ->first();

echo json_encode([
    'date' => $today,
    'total' => (int) ($row->total ?? 0),
    'with_dr' => (int) ($row->with_dr ?? 0),
    'with_traffic' => (int) ($row->with_traffic ?? 0),
    'with_backlinks' => (int) ($row->with_backlinks ?? 0),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
