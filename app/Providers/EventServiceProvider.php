<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        \App\Domain\Contact\Events\ContactCreated::class => [
            \App\Listeners\AuditContactChanges::class,
        ],

        \App\Domain\Deal\Events\DealStatusChanged::class => [
            \App\Listeners\NotifyDealAssigned::class,
        ],
    ];

    public function boot(): void
    {
        parent::boot();
    }
}
