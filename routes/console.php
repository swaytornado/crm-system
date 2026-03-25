<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// CRM specific commands
Artisan::command('crm:install', function () {
    // Run all setup commands
    $this->call('migrate');
    $this->call('db:seed', ['--class' => 'DatabaseSeeder']);
    $this->call('permission:cache-reset');
    $this->call('config:cache');
    $this->info('CRM installation complete!');
});

Artisan::command('crm:reset-audit', function ($days = 30) {
    // Clean old audit logs
    $cutoff = now()->subDays($days);
    $deleted = \OwenIt\Auditing\Models\Audit::where('created_at', '<', $cutoff)->delete();
    $this->info("Deleted {$deleted} audit records older than {$days} days");
});

Artisan::command('crm:import-meilisearch', function () {
    // Reindex all searchable models
    $this->info('Reindexing data for Meilisearch...');
    // Implement search indexing
});
