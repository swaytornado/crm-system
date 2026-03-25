<?php

namespace App\Domain\Contact;

use App\Domain\Contact\ContactStatus;

readonly class ContactDTO
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public ?string $middleName = null,
        public ?string $email = null,
        public ?string $phone = null,
        public ?string $position = null,
        public ?string $telegram = null,
        public ContactStatus $status = ContactStatus::Lead,
        public ?int $companyId = null,
        public ?int $assignedTo = null,
        public ?array $customFields = null,
        public ?array $tags = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            firstName: $data['first_name'],
            lastName: $data['last_name'],
            middleName: $data['middle_name'] ?? null,
            email: $data['email'] ?? null,
            phone: $data['phone'] ?? null,
            position: $data['position'] ?? null,
            telegram: $data['telegram'] ?? null,
            status: ContactStatus::from($data['status'] ?? 'lead'),
            companyId: $data['company_id'] ?? null,
            assignedTo: $data['assigned_to'] ?? null,
            customFields: $data['custom_fields'] ?? null,
            tags: $data['tags'] ?? null,
        );
    }
}
