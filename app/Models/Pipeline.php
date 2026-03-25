<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pipeline extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'description',
        'stages', // JSON array of stage definitions
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'stages' => 'array',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // Relationship
    public function stages(): HasMany
    {
        return $this->hasMany(PipelineStage::class)->orderBy('sort_order');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    // Helper: get stages as ordered collection
    public function getOrderedStagesAttribute(): Collection
    {
        return $this->stages()->orderBy('sort_order')->get();
    }

    // Helper: get won stage
    public function getWonStage(): ?PipelineStage
    {
        return $this->stages()->where('is_won_stage', true)->first();
    }

    // Helper: get lost stage
    public function getLostStage(): ?PipelineStage
    {
        return $this->stages()->where('is_lost_stage', true)->first();
    }
}
