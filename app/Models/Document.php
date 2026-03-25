<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    const TYPE_PDF = 'pdf';
    const TYPE_DOC = 'doc';
    const TYPE_DOCX = 'docx';
    const TYPE_XLS = 'xls';
    const TYPE_XLSX = 'xlsx';
    const TYPE_IMAGE = 'image';
    const TYPE_ARCHIVE = 'archive';
    const TYPE_OTHER = 'other';

    const CATEGORY_CONTRACT = 'contract';
    const CATEGORY_PROPOSAL = 'proposal';
    const CATEGORY_INVOICE = 'invoice';
    const CATEGORY_SPECIFICATION = 'specification';
    const CATEGORY_PRESENTATION = 'presentation';
    const CATEGORY_OTHER = 'other';

    protected $fillable = [
        'tenant_id',
        'owner_id',
        'deal_id',
        'contact_id',
        'company_id',
        'name',
        'filename',
        'mime_type',
        'file_size',
        'file_type',
        'storage_path',
        'storage_driver',
        'hash',
        'category',
        'document_date',
        'expiry_date',
        'is_signed',
        'signed_at',
        'description',
        'metadata',
        'versions',
    ];

    protected $casts = [
        'file_size' => 'integer',
        'document_date' => 'date',
        'expiry_date' => 'date',
        'is_signed' => 'boolean',
        'signed_at' => 'datetime',
        'metadata' => 'array',
        'versions' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    // Relationships
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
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

    public function activities(): HasMany
    {
        return $this->morphMany(Activity::class, 'subject');
    }

    public function tags(): BelongsToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    // Helper: human readable file size
    public function getFileSizeFormattedAttribute(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        for ($i = 0; $bytes >= 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }

    // Helper: file extension
    public function getExtensionAttribute(): string
    {
        return pathinfo($this->filename, PATHINFO_EXTENSION);
    }

    // Helper: check if expired
    public function getIsExpiredAttribute(): bool
    {
        return $this->expiry_date && $this->expiry_date->isPast();
    }
}
