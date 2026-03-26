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
        // deltas
        'dr_delta',
        'ur_delta',
        'traffic_delta',
        'backlinks_delta',
        'backlinks_count_delta', // Добавлено поле для соответствия calculateDeltas()
        'organic_keywords_delta',
        'do_follow_links_delta',
        'no_follow_links_delta',
        'toxic_links_delta',
        'good_links_delta',
        'traffic_value_delta',
        'referring_domains_delta',
        'total_pages_delta',
        'indexed_pages_delta',
        'pages_in_top_delta',
        'articles_count_delta',
        'impressions',
        'impressions_delta',
        'ahrefs_rank',
        'ahrefs_rank_delta',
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

        // List of numeric fields to calculate deltas for
        $fields = [
            'dr', 'ur', 'backlinks_count', 'referring_domains', 'traffic', 'traffic_value',
            'organic_keywords', 'do_follow_links', 'no_follow_links', 'toxic_links', 'good_links',
            'total_pages', 'indexed_pages', 'pages_in_top', 'articles_count', 'impressions', 'ahrefs_rank'
        ];

        foreach ($fields as $field) {
            $deltaField = $field . '_delta';
            $this->$deltaField = ($this->$field !== null && $previous->$field !== null)
                ? $this->$field - $previous->$field
                : null;
        }
    }

    public function calculateIndexedPercent(): void
    {
        if ($this->total_pages !== null && $this->total_pages > 0 && $this->indexed_pages !== null) {
            $this->indexed_percent = ($this->indexed_pages / $this->total_pages) * 100;
            $this->not_indexed_pages = $this->total_pages - $this->indexed_pages;
        }
    }
}
