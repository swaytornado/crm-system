<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'ui_preferences',
        'notification_preferences',
        'pipeline_views',
        'email_notifications_enabled',
        'push_notifications_enabled',
        'session_timeout_minutes',
    ];

    protected $casts = [
        'ui_preferences' => 'array',
        'notification_preferences' => 'array',
        'pipeline_views' => 'array',
        'email_notifications_enabled' => 'boolean',
        'push_notifications_enabled' => 'boolean',
        'session_timeout_minutes' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
