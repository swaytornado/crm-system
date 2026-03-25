<?php

namespace App\Domain\Deal;

use App\Domain\Deal\DealStatus;

readonly class DealDTO
{
    public function __construct(
        public string $title,
        public float $amount,
        public string $currency,
        public DealStatus $status,
        public int $pipelineId,
        public int $pipelineStageId,
        public ?int $contactId = null,
        public ?int $companyId = null,
        public ?string $expectedCloseDate = null,
        public ?string $description = null,
        public ?array $customFields = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            title: $data['title'],
            amount: $data['amount'],
            currency: $data['currency'],
            status: DealStatus::from($data['status'] ?? 'new'),
            pipelineId: $data['pipeline_id'],
            pipelineStageId: $data['pipeline_stage_id'],
            contactId: $data['contact_id'] ?? null,
            companyId: $data['company_id'] ?? null,
            expectedCloseDate: $data['expected_close_date'] ?? null,
            description: $data['description'] ?? null,
            customFields: $data['custom_fields'] ?? null,
        );
    }
}
