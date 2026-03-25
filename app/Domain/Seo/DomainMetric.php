<?php

namespace App\Domain\Seo;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DomainMetric extends Model
{
    protected $fillable = [
        'domain_id',
        'dr',
        'ur',
        'backlinks_count',
        'referring_domains',
        'traffic',
        'traffic_value',
        'organic_keywords',
        'organic_keywords_top3',
        'organic_keywords_top10',
        'total_pages',
        'indexed_pages',
        'not_indexed_pages',
        'indexed_percent',
        'do_follow_links',
        'no_follow_links',
        'toxic_links',
        'good_links',
        'articles_count',
        'pages_in_top',
        'metric_date',
        'source',
        'dr_delta',
        'traffic_delta',
        'backlinks_delta',
    ];

    protected $casts = [
        'metric_date' => 'date',
        'indexed_percent' => 'decimal:2',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($metric) {
            if (!$metric->metric_date) {
                $metric->metric_date = now()->toDateString();
            }
        });
    }

    // Relations
    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    // Computed attributes
    public function getDrChangeLabelAttribute(): ?string
    {
        return match(true) {
            $this->dr_delta > 0 => "+{$this->dr_delta}",
            $this->dr_delta < 0 => "{$this->dr_delta}",
            default => null,
        };
    }

    public function getDrChangeColorAttribute(): ?string
    {
        return match(true) {
            $this->dr_delta > 0 => 'green',
            $this->dr_delta < 0 => 'red',
            default => null,
        };
    }

    public function getTrafficChangeLabelAttribute(): ?string
    {
        return match(true) {
            $this->traffic_delta > 0 => "+{$this->traffic_delta}",
            $this->traffic_delta < 0 => "{$this->traffic_delta}",
            default => null,
        };
    }

    public function getTrafficChangeColorAttribute(): ?string
    {
        return match(true) {
            $this->traffic_delta > 0 => 'green',
            $this->traffic_delta < 0 => 'red',
            default => null,
        };
    }

    // Helper methods
    public function calculateDeltas(?DomainMetric $previous): void
    {
        if (!$previous) {
            return;
        }

        $this->dr_delta = $this->dr !== null && $previous->dr !== null
            ? $this->dr - $previous->dr
            : null;

        $this->traffic_delta = $this->traffic !== null && $previous->traffic !== null
            ? $this->traffic - $previous->traffic
            : null;

        $this->backlinks_delta = $this->backlinks_count !== null && $previous->backlinks_count !== null
            ? $this->backlinks_count - $previous->backlinks_count
            : null;
    }

    public function calculateIndexedPercent(): void
    {
        if ($this->total_pages !== null && $this->total_pages > 0 && $this->indexed_pages !== null) {
            $this->indexed_percent = ($this->indexed_pages / $this->total_pages) * 100;
            $this->not_indexed_pages = $this->total_pages - $this->indexed_pages;
        }
    }
}
