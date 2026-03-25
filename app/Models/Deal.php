<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Deal extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'owner_id',
        'contact_id',
        'company_id',
        'pipeline_id',
        'pipeline_stage_id',
        'title',
        'amount',
        'currency',
        'probability',
        'status',
        'expected_close_date',
        'actual_close_date',
        'source',
        'description',
        'custom_fields',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'probability' => 'integer',
        'expected_close_date' => 'date',
        'actual_close_date' => 'date',
        'custom_fields' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // Relationships
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(Pipeline::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(PipelineStage::class, 'pipeline_stage_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function activities(): HasMany
    {
        return $this->morphMany(Activity::class, 'subject');
    }

    public function notes(): HasMany
    {
        return $this->morphMany(Note::class, 'notable');
    }

    public function tags(): BelongsToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function shares(): MorphMany
    {
        return $this->morphMany(Share::class, 'shareable');
    }

    // Scopes
    public function scopeOpen($query): Builder
    {
        return $query->where('status', 'open');
    }

    public function scopeWon($query): Builder
    {
        return $query->where('status', 'won');
    }

    public function scopeLost($query): Builder
    {
        return $query->where('status', 'lost');
    }

    public function scopeByOwner($query, int $userId): Builder
    {
        return $query->where('owner_id', $userId);
    }

    public function scopeByStage($query, int $stageId): Builder
    {
        return $query->where('pipeline_stage_id', $stageId);
    }

    public function scopeExpectedCloseBetween($query, $from, $to): Builder
    {
        return $query->whereBetween('expected_close_date', [$from, $to]);
    }

    // Helper: weighted amount (probability * amount)
    public function getWeightedAmountAttribute(): float
    {
        return $this->amount * ($this->probability / 100);
    }

    // Helper: is won?
    public function getIsWonAttribute(): bool
    {
        return $this->status === 'won';
    }

    // Helper: is lost?
    public function getIsLostAttribute(): bool
    {
        return $this->status === 'lost';
    }
}
