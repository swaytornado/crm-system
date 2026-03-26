<?php

namespace App\Jobs;

use App\Domain\Seo\Domain;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Log;

class CollectAllDomainsJob implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $timeout = 3600;

    public function __construct(
        public ?int $projectId = null,
    ) {
        $this->onQueue('seo-metrics');
    }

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

        $domains->each(function ($domain) {
            CollectDomainMetricsJob::dispatch($domain->id)
                ->delay(now()->addSeconds(rand(0, 30)));
        });

        Log::info("Metrics collection jobs dispatched for {$domains->count()} domains");
    }
}
