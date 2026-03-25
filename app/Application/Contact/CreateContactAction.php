<?php

namespace App\Application\Contact;

use App\Domain\Contact\ContactDTO;
use App\Domain\Contact\ContactRepository;
use App\Domain\Contact\Events\ContactCreated;
use App\Models\Contact;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;

class CreateContactAction
{
    public function __construct(
        private ContactRepository $contacts,
    ) {}

    public function execute(ContactDTO $dto, int $createdBy): Contact
    {
        return DB::transaction(function () use ($dto, $createdBy) {
            $contact = $this->contacts->create([
                'first_name' => $dto->firstName,
                'last_name' => $dto->lastName,
                'middle_name' => $dto->middleName,
                'email' => $dto->email,
                'phone' => $dto->phone,
                'position' => $dto->position,
                'telegram' => $dto->telegram,
                'status' => $dto->status->value,
                'company_id' => $dto->companyId,
                'assigned_to' => $dto->assignedTo,
                'custom_fields' => $dto->customFields,
                'tags' => $dto->tags,
                'created_by' => $createdBy,
            ]);

            Event::dispatch(new ContactCreated($contact, $createdBy));

            return $contact->fresh(['company', 'assignee']);
        });
    }
}
