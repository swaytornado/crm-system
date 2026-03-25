<?php

return [
    'custom_fields' => env('FEATURE_CUSTOM_FIELDS', false),
    'import_export' => env('FEATURE_IMPORT_EXPORT', true),
    'telegram_bot' => env('FEATURE_TELEGRAM', false),
    'meilisearch' => env('FEATURE_MEILISEARCH', false),
    'email_tracking' => env('FEATURE_EMAIL_TRACKING', false),
];
