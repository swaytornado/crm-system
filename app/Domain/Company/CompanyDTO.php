<?php

namespace App\Domain\Company;

readonly class CompanyDTO
{
    public function __construct(
        public string $name,
        public ?string $legalName = null,
        public ?string $inn = null,
        public ?string $website = null,
        public ?string $email = null,
        public ?string $phone = null,
        public ?int $employeesCount = null,
        public ?string $industry = null,
        public ?string $description = null,
        public ?array $customFields = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            legalName: $data['legal_name'] ?? null,
            inn: $data['inn'] ?? null,
            website: $data['website'] ?? null,
            email: $data['email'] ?? null,
            phone: $data['phone'] ?? null,
            employeesCount: $data['employees_count'] ?? null,
            industry: $data['industry'] ?? null,
            description: $data['description'] ?? null,
            customFields: $data['custom_fields'] ?? null,
        );
    }
}
