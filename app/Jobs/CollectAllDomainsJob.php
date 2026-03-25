<?php

namespace App\Jobs;

use App\Domain\Seo\Domain;
use Illuminate\Bus\Batch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;

class CollectAllDomainsJob implements ShouldQueue
{
    use Dispatchable;

    public int $timeout = 3600;
    public string $queue = 'seo-metrics';

    public function __construct(
        public ?int $projectId = null,
    ) {}

    public function handle(): void
    {
        $query = Domain::monitoring();

        if ($this->projectId) {
            $query->where('project_id', $this->projectId);
        }

        $domains = $query->get();

        if ($domains->isEmpty()) {
            Log::info('No domains found for metrics collection');
            return;
        }

        Log::info("Starting metrics collection for {$domains->count()} domains");

        // Создаём batch из jobs
        $jobs = $domains->map(function ($domain) {
            // Добавляем случайную задержку чтобы не превысить rate limit
            return (new CollectDomainMetricsJob($domain->id))
                ->delay(now()->addSeconds(rand(0, 30)))
                ;
        });

        $batch = Bus::batch($jobs->toArray())
            ->then(function (Batch $batch) {
                Log::info("Metrics collection batch completed. Total jobs: {$batch->totalJobs}");
            })
            ->catch(function (Batch $batch, \Throwable $e) {
                Log::error("Metrics collection batch failed", [
                    'error' => $e->getMessage(),
                    'failed_jobs' => $batch->failedJobs,
                ]);
            })
            ->finally(function (Batch $batch) {
                $success = $batch->totalJobs - $batch->failedJobs;
                Log::info("Metrics collection batch finished. Success: {$success}, Failed: {$batch->failedJobs}");
            })
            ->name('SEO Metrics Collection')
            ->onQueue('seo-metrics')
            ->dispatch();
    }
}
