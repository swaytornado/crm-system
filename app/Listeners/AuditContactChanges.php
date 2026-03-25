<?php

namespace App\Listeners;

use App\Domain\Contact\Events\ContactCreated;
use Illuminate\Contracts\Queue\ShouldQueue;

class AuditContactChanges implements ShouldQueue
{
    public function handle(ContactCreated $event): void
    {
        // Audit automatically via OwenIt\Auditing
        // This listener can be used for custom audit logic
    }
}
