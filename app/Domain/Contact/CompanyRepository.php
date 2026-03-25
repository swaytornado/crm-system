<?php

namespace App\Domain\Company;

use App\Domain\Company\Company;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface CompanyRepository
{
    public function findById(int $id): ?Company;

    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator;

    public function create(CompanyDTO $dto): Company;

    public function update(Company $company, CompanyDTO $dto): Company;

    public function delete(Company $company): void;
}
