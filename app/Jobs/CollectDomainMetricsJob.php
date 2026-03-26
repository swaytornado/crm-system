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
                $ahrefsData = $ahrefs->getFullDomainMetrics($domain->ahrefs_target ?? $domain->name);
                $ahrefsLinks = $ahrefs->getBacklinksSummary($domain->ahrefs_target ?? $domain->name);

                if (empty($ahrefsData) && empty($ahrefsLinks)) {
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

                // Текущую запись за сегодня не перетираем пустыми значениями из частичного ответа API
                $existingMetric = DomainMetric::where('domain_id', $domain->id)
                    ->where('source', 'ahrefs')
                    ->where('metric_date', today()->toDateString())
                    ->first();

                $metricPayload = [
                    'dr' => $ahrefsData['dr'] ?? $existingMetric?->dr,
                    'ur' => $ahrefsData['ur'] ?? $existingMetric?->ur,
                    'backlinks_count' => $ahrefsData['backlinks_count'] ?? $ahrefsLinks['total_links'] ?? $existingMetric?->backlinks_count,
                    'referring_domains' => $ahrefsData['referring_domains'] ?? $existingMetric?->referring_domains,
                    'traffic' => $ahrefsData['traffic'] ?? $existingMetric?->traffic,
                    'traffic_value' => $ahrefsData['traffic_value'] ?? $existingMetric?->traffic_value,
                    'organic_keywords' => $ahrefsData['organic_keywords'] ?? $existingMetric?->organic_keywords,
                    'organic_keywords_top3' => $ahrefsData['organic_keywords_top3'] ?? $existingMetric?->organic_keywords_top3,
                    'organic_keywords_top10' => $ahrefsData['organic_keywords_top10'] ?? $existingMetric?->organic_keywords_top10,
                    'do_follow_links' => array_key_exists('do_follow_links', $ahrefsLinks) ? $ahrefsLinks['do_follow_links'] : $existingMetric?->do_follow_links,
                    'no_follow_links' => array_key_exists('no_follow_links', $ahrefsLinks) ? $ahrefsLinks['no_follow_links'] : $existingMetric?->no_follow_links,
                    'toxic_links' => array_key_exists('toxic_links', $ahrefsLinks) ? $ahrefsLinks['toxic_links'] : $existingMetric?->toxic_links,
                    'good_links' => array_key_exists('good_links', $ahrefsLinks) ? $ahrefsLinks['good_links'] : $existingMetric?->good_links,
                    'impressions' => $ahrefsData['impressions'] ?? $existingMetric?->impressions,
                    'ahrefs_rank' => $ahrefsData['ahrefs_rank'] ?? $existingMetric?->ahrefs_rank,
                ];

                // 3. Создаём или обновляем метрику за текущую дату
                $metric = DomainMetric::updateOrCreate(
                    [
                        'domain_id' => $domain->id,
                        'source' => 'ahrefs',
                        'metric_date' => today()->toDateString(),
                    ],
                    $metricPayload
                );

                // 4. Вычисляем дельты
                $metric->calculateDeltas($previousMetric);
                $metric->save();

                Log::info("Metrics collected for domain {$domain->name}", [
                    'dr' => $metric->dr,
                    'ur' => $metric->ur,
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
