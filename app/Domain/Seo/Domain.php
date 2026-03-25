<?php

namespace App\Domain\Seo;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Domain extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'status',
        'registered_at',
        'expires_at',
        'age_days',
        'recovered_at',
        'days_since_recovery',
        'monitor_enabled',
        'ahrefs_target',
        'tags',
        'notes',
        'ahrefs_last_error',
        'ahrefs_checked_at',
        'project_id',
        'created_by',
    ];

    protected $casts = [
        'status' => DomainStatus::class,
        'registered_at' => 'date',
        'expires_at' => 'date',
        'recovered_at' => 'date',
        'ahrefs_checked_at' => 'datetime',
        'tags' => 'array',
        'monitor_enabled' => 'boolean',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($domain) {
            if (!$domain->age_days && $domain->registered_at) {
                $domain->age_days = now()->diffInDays($domain->registered_at);
            }
            if (!$domain->days_since_recovery && $domain->recovered_at) {
                $domain->days_since_recovery = now()->diffInDays($domain->recovered_at);
            }
            if (!$domain->ahrefs_target) {
                $domain->ahrefs_target = $domain->name;
            }
        });

        static::saving(function ($domain) {
            // Auto-update computed fields
            if ($domain->registered_at) {
                $domain->age_days = now()->diffInDays($domain->registered_at);
            }
            if ($domain->recovered_at) {
                $domain->days_since_recovery = now()->diffInDays($domain->recovered_at);
            }
        });
    }

    // Computed attributes
    public function getDaysUntilExpiryAttribute(): ?int
    {
        if (!$this->expires_at) {
            return null;
        }
        $expiry = $this->expires_at->startOfDay();
        $now = now()->startOfDay();
        return $expiry->gt($now) ? $expiry->diffInDays($now) : 0;
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        return $this->days_until_expiry !== null && $this->days_until_expiry <= 30;
    }

    public function getLastMetricAttribute(): ?DomainMetric
    {
        if (!$this->relationLoaded('metrics')) {
            $this->load('metrics');
        }
        return $this->metrics->first();
    }

    // Relations
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo('App\Models\User', 'created_by');
    }

    public function metrics(): HasMany
    {
        return $this->hasMany(DomainMetric::class)->orderByDesc('metric_date');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(DomainAlert::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', DomainStatus::Active);
    }

    public function scopeMonitoring($query)
    {
        return $query->where('monitor_enabled', true);
    }

    public function scopeExpiringSoon($query, int $days = 30)
    {
        return $query->where('expires_at', '<=', now()->addDays($days));
    }

    public function scopeInProject($query, ?int $projectId)
    {
        if ($projectId) {
            return $query->where('project_id', $projectId);
        }
        return $query;
    }

    public function scopeWithTags($query, array $tags)
    {
        return $query->whereJsonContains('tags', $tags);
    }
}
