<?php

namespace App\Jobs;

use App\Domain\Seo\Domain;
use App\Domain\Seo\DomainMetric;
use App\Services\AhrefsService;
use Illuminate\Bus\Batch;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CollectDomainMetricsJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 120;
    public int $uniqueFor = 3600; // Не запускать дубликат в течение часа

    public function __construct(
        public int $domainId,
    ) {
        $this->onQueue('seo-metrics');
    }

    public function handle(AhrefsService $ahrefs): void
    {
        $domain = Domain::findOrFail($this->domainId);

        if (!$domain->monitor_enabled) {
            Log::info("Monitoring disabled for domain {$domain->name}, skipping");
            return;
        }

        Log::info("Collecting metrics for domain {$domain->name}");

        try {
            DB::transaction(function () use ($domain, $ahrefs) {
                // 1. Собираем данные из Ahrefs
                $ahrefsMetrics = $ahrefs->getDomainMetrics($domain->ahrefs_target ?? $domain->name);
                $ahrefsLinks = $ahrefs->getBacklinksSummary($domain->ahrefs_target ?? $domain->name);

                if (empty($ahrefsMetrics) && empty($ahrefsLinks)) {
                    Log::warning("No data received from Ahrefs for domain {$domain->name}");
                    $domain->ahrefs_last_error = 'No data received from Ahrefs API';
                    $domain->save();
                    return;
                }

                // Очищаем ошибку если всё ок
                $domain->ahrefs_last_error = null;
                $domain->ahrefs_checked_at = now();
                $domain->save();

                // 2. Находим предыдущую метрику для расчёта дельт
                $previousMetric = DomainMetric::where('domain_id', $domain->id)
                    ->where('metric_date', '<', today()->toDateString())
                    ->where('source', 'ahrefs')
                    ->orderByDesc('metric_date')
                    ->first();

                // 3. Создаём или обновляем метрику за текущую дату
                $metric = DomainMetric::updateOrCreate(
                    [
                        'domain_id' => $domain->id,
                        'source' => 'ahrefs',
                        'metric_date' => today()->toDateString(),
                    ],
                    [
                        'dr' => $ahrefsMetrics['dr'] ?? null,
                        'ur' => $ahrefsMetrics['ur'] ?? null,
                        'backlinks_count' => $ahrefsMetrics['backlinks_count'] ?? $ahrefsLinks['total_links'] ?? null,
                        'referring_domains' => $ahrefsMetrics['referring_domains'] ?? null,
                        'traffic' => $ahrefsMetrics['traffic'] ?? null,
                        'traffic_value' => $ahrefsMetrics['traffic_value'] ?? null,
                        'organic_keywords' => $ahrefsMetrics['organic_keywords'] ?? null,
                        'organic_keywords_top3' => $ahrefsMetrics['organic_keywords_top3'] ?? null,
                        'organic_keywords_top10' => $ahrefsMetrics['organic_keywords_top10'] ?? null,
                        'do_follow_links' => $ahrefsLinks['do_follow_links'] ?? 0,
                        'no_follow_links' => $ahrefsLinks['no_follow_links'] ?? 0,
                        'toxic_links' => $ahrefsLinks['toxic_links'] ?? 0,
                        'good_links' => $ahrefsLinks['good_links'] ?? 0,
                        'impressions' => $ahrefsMetrics['impressions'] ?? null,
                        'ahrefs_rank' => $ahrefsMetrics['ahrefs_rank'] ?? null,
                    ]
                );

                // 4. Вычисляем дельты
                $metric->calculateDeltas($previousMetric);
                $metric->save();

                Log::info("Metrics collected for domain {$domain->name}", [
                    'dr' => $metric->dr,
                    'traffic' => $metric->traffic,
                    'backlinks' => $metric->backlinks_count,
                ]);
            });
        } catch (\Throwable $e) {
            Log::error("Failed to collect metrics for domain {$domain->name}", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            $domain->ahrefs_last_error = $e->getMessage();
            $domain->save();

            throw $e; // Перекидываем в retry
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::error("Job failed for domain {$this->domainId}", [
            'error' => $exception->getMessage(),
        ]);

        // Обновляем статус ошибки в домене
        Domain::where('id', $this->domainId)->update([
            'ahrefs_last_error' => $exception->getMessage(),
        ]);
    }

    public function uniqueId(): string
    {
        return "domain-{$this->domainId}-metrics";
    }
}
