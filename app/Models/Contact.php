<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Contact extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'owner_id',
        'company_id',
        'first_name',
        'middle_name',
        'last_name',
        'email',
        'phone',
        'mobile',
        'birth_date',
        'gender',
        'position',
        'address',
        'city',
        'region',
        'postal_code',
        'country_code',
        'social_links',
        'description',
        'custom_fields',
        'last_contacted_at',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'social_links' => 'array',
        'custom_fields' => 'array',
        'last_contacted_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // Relationships
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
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
    public function scopeWithCompany($query): Builder
    {
        return $query->with('company');
    }

    public function scopeWithOwner($query): Builder
    {
        return $query->with('owner');
    }

    // Accessors
    public function getFullNameAttribute(): string
    {
        return trim("{$this->first_name} {$this->middle_name ?? ''} {$this->last_name}");
    }

    public function getInitialsAttribute(): string
    {
        return strtoupper(substr($this->first_name, 0, 1) . substr($this->last_name, 0, 1));
    }

    // Helpers
    public function isActive(): bool
    {
        return !$this->deleted_at && $this->email;
    }
}
