<?php

namespace App\Domain\Contact\Events;

use App\Domain\Contact\Contact;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ContactCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Contact $contact,
        public int $createdBy
    ) {}
}
