<?php

namespace App\Domain\Deal;

use App\Domain\Deal\Deal;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface DealRepository
{
    public function findById(int $id): ?Deal;

    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator;

    public function create(DealDTO $dto): Deal;

    public function update(Deal $deal, DealDTO $dto): Deal;

    public function delete(Deal $deal): void;

    public function moveToStage(Deal $deal, int $stageId): Deal;
}
