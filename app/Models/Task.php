<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use HasFactory, SoftDeletes;

    const TYPE_CALL = 'call';
    const TYPE_EMAIL = 'email';
    const TYPE_MEETING = 'meeting';
    const TYPE_TASK = 'task';
    const TYPE_FOLLOW_UP = 'follow_up';
    const TYPE_REMINDER = 'reminder';
    const TYPE_OTHER = 'other';

    const PRIORITY_LOW = 'low';
    const PRIORITY_NORMAL = 'normal';
    const PRIORITY_HIGH = 'high';
    const PRIORITY_URGENT = 'urgent';

    const STATUS_PENDING = 'pending';
    const STATUS_IN_PROGRESS = 'in_progress';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';
    const STATUS_DEFERRED = 'deferred';

    protected $fillable = [
        'tenant_id',
        'creator_id',
        'assignee_id',
        'deal_id',
        'contact_id',
        'company_id',
        'parent_task_id',
        'title',
        'description',
        'type',
        'priority',
        'status',
        'due_date',
        'started_at',
        'completed_at',
        'estimated_duration_minutes',
        'actual_duration_minutes',
        'is_recurring',
        'recurrence_rule',
        'custom_fields',
    ];

    protected $casts = [
        'due_date' => 'datetime',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'estimated_duration_minutes' => 'integer',
        'actual_duration_minutes' => 'integer',
        'is_recurring' => 'boolean',
        'recurrence_rule' => 'array',
        'custom_fields' => 'array',
    ];

    // Relationships
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'parent_task_id');
    }

    public function subtasks(): HasMany
    {
        return $this->hasMany(Task::class, 'parent_task_id');
    }

    public function activities(): HasMany
    {
        return $this->morphMany(Activity::class, 'subject');
    }

    // Scopes
    public function scopePending($query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeInProgress($query): Builder
    {
        return $query->where('status', self::STATUS_IN_PROGRESS);
    }

    public function scopeCompleted($query): Builder
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    public function scopeOverdue($query): Builder
    {
        return $query->where('status', self::STATUS_PENDING)
            ->where('due_date', '<', now());
    }

    public function scopeAssignedTo($query, int $userId): Builder
    {
        return $query->where('assignee_id', $userId);
    }

    public function scopeCreatedBy($query, int $userId): Builder
    {
        return $query->where('creator_id', $userId);
    }

    // Helpers
    public function complete(): bool
    {
        $this->status = self::STATUS_COMPLETED;
        $this->completed_at = now();
        $this->actual_duration_minutes = $this->estimated_duration_minutes;

        // Complete all subtasks too
        $this->subtasks()->update(['status' => self::STATUS_COMPLETED]);

        return $this->save();
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_PENDING && $this->due_date && $this->due_date->isPast();
    }
}
