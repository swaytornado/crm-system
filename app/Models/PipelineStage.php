<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PipelineStage extends Model
{
    use HasFactory;

    protected $fillable = [
        'pipeline_id',
        'name',
        'slug',
        'description',
        'sort_order',
        'is_won_stage',
        'is_lost_stage',
        'settings', // JSON: probability, color, etc.
    ];

    protected $casts = [
        'settings' => 'array',
        'is_won_stage' => 'boolean',
        'is_lost_stage' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationships
    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class);
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class, 'pipeline_stage_id');
    }

    // Accessors
    public function getProbabilityAttribute(): int
    {
        return $this->settings['probability'] ?? 0;
    }

    public function getColorAttribute(): string
    {
        return $this->settings['color'] ?? '#6B7280';
    }

    // Helper: get deals count
    public function getDealsCountAttribute(): int
    {
        return $this->deals()->count();
    }
}
