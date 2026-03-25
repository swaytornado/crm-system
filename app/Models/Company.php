<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'owner_id',
        'name',
        'legal_name',
        'inn',
        'kpp',
        'ogrn',
        'website',
        'email',
        'phone',
        'fax',
        'employees_count',
        'industry',
        'type',
        'status',
        'description',
        'location',
        'custom_fields',
    ];

    protected $casts = [
        'employees_count' => 'integer',
        'custom_fields' => 'array',
        'location' => 'array', // PostGIS point as [lat, lng]
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // Boot to generate UUIDs if needed (optional)
    protected static function booted(): void
    {
        static::creating(function (self $company) {
            if (empty($company->uuid)) {
                $company->uuid = (string) Str::orderedUuid();
            }
        });
    }

    // Relationships
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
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
    public function scopeActive($query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeProspects($query): Builder
    {
        return $query->where('status', 'prospect');
    }

    public function scopeCustomers($query): Builder
    {
        return $query->where('status', 'customer');
    }

    // Helper: access primary contact if set
    public function getPrimaryContactAttribute(): ?Contact
    {
        return $this->contacts()->where('is_primary', true)->first();
    }

    // Helper: calculate total deals value
    public function getTotalDealsValueAttribute(): float
    {
        return $this->deals()->where('status', 'open')->sum('amount');
    }
}
