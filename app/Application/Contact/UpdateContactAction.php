<?php

namespace App\Application\Contact;

use App\Domain\Contact\ContactRepository;
use App\Domain\Contact\ContactDTO;
use App\Models\Contact;
use Illuminate\Support\Facades\DB;

class UpdateContactAction
{
    public function __construct(
        private ContactRepository $contacts,
    ) {}

    public function execute(Contact $contact, ContactDTO $dto): Contact
    {
        return DB::transaction(function () use ($contact, $dto) {
            $contact->update([
                'first_name' => $dto->firstName,
                'last_name' => $dto->lastName,
                'middle_name' => $dto->middleName,
                'email' => $dto->email,
                'phone' => $dto->phone,
                'position' => $dto->position,
                'telegram' => $dto->telegram,
                'birthdate' => $dto->birthdate,
                'description' => $dto->description,
                'status' => $dto->status->value,
                'company_id' => $dto->companyId,
                'assigned_to' => $dto->assignedTo,
                'custom_fields' => $dto->customFields,
                'tags' => $dto->tags,
            ]);

            return $contact->fresh(['company', 'assignee']);
        });
    }
}
