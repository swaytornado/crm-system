<?php

namespace App\Listeners;

use App\Domain\Deal\Events\DealStatusChanged;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Notification;

class NotifyDealAssigned implements ShouldQueue
{
    public function handle(DealStatusChanged $event): void
    {
        // Send email/telegram to assignee
        Notification::route('mail', $event->deal->assignee->email)
            ->notify(new \App\Notifications\DealAssigned($event->deal));
    }
}
