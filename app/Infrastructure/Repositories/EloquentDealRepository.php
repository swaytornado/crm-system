<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Deal\Deal;
use App\Domain\Deal\DealDTO;
use App\Domain\Deal\DealRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentDealRepository implements DealRepository
{
    public function findById(int $id): ?Deal
    {
        return Deal::with(['owner', 'contact', 'company', 'pipeline', 'stage'])->find($id);
    }

    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $query = Deal::query()
            ->with(['owner', 'contact', 'company', 'stage'])
            ->when($filters['search'] ?? null, fn($q, $search) => $q->where('title', 'like', "%{$search}%"))
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['pipeline_id'] ?? null, fn($q, $v) => $q->where('pipeline_id', $v))
            ->when($filters['stage_id'] ?? null, fn($q, $v) => $q->where('pipeline_stage_id', $v))
            ->when($filters['owner_id'] ?? null, fn($q, $v) => $q->where('owner_id', $v))
            ->orderBy($filters['sort_by'] ?? 'created_at', $filters['sort_dir'] ?? 'desc');

        return $query->paginate($perPage);
    }

    public function create(DealDTO $dto): Deal
    {
        return Deal::create([
            'title' => $dto->title,
            'amount' => $dto->amount,
            'currency' => $dto->currency,
            'status' => $dto->status->value,
            'pipeline_id' => $dto->pipelineId,
            'pipeline_stage_id' => $dto->pipelineStageId,
            'contact_id' => $dto->contactId,
            'company_id' => $dto->companyId,
            'expected_close_date' => $dto->expectedCloseDate,
            'description' => $dto->description,
            'custom_fields' => $dto->customFields,
            'owner_id' => auth()->id(),
        ]);
    }

    public function update(Deal $deal, DealDTO $dto): Deal
    {
        $deal->update([
            'title' => $dto->title,
            'amount' => $dto->amount,
            'currency' => $dto->currency,
            'status' => $dto->status->value,
            'pipeline_id' => $dto->pipelineId,
            'pipeline_stage_id' => $dto->pipelineStageId,
            'contact_id' => $dto->contactId,
            'company_id' => $dto->companyId,
            'expected_close_date' => $dto->expectedCloseDate,
            'description' => $dto->description,
            'custom_fields' => $dto->customFields,
        ]);

        return $deal->fresh();
    }

    public function delete(Deal $deal): void
    {
        $deal->delete();
    }

    public function moveToStage(Deal $deal, int $stageId): Deal
    {
        $deal->pipeline_stage_id = $stageId;
        $deal->save();

        return $deal->fresh();
    }
}
