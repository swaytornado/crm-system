<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Note extends Model
{
    use HasFactory, SoftDeletes;

    const VISIBILITY_PRIVATE = 'private';
    const VISIBILITY_TEAM = 'team';
    const VISIBILITY_PUBLIC = 'public';

    protected $fillable = [
        'tenant_id',
        'author_id',
        'notable_id',
        'notable_type',
        'content',
        'visibility',
        'attachments',
        'custom_fields',
    ];

    protected $casts = [
        'attachments' => 'array',
        'custom_fields' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // Relationships
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function notable(): MorphTo
    {
        return $this->morphTo();
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    // Scopes
    public function scopeVisibleTo($query, User $user): Builder
    {
        return $query->where(function ($q) use ($user) {
            $q->where('visibility', self::VISIBILITY_PUBLIC)
              ->orWhere('visibility', self::VISIBILITY_TEAM)
              ->orWhere('author_id', $user->id);
        });
    }

    // Helper: can user view?
    public function canView(User $user): bool
    {
        return $this->visibility === self::VISIBILITY_PUBLIC ||
               $this->visibility === self::VISIBILITY_TEAM ||
               $this->author_id === $user->id;
    }
}
