<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Company\Company;
use App\Domain\Company\CompanyDTO;
use App\Domain\Company\CompanyRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentCompanyRepository implements CompanyRepository
{
    public function findById(int $id): ?Company
    {
        return Company::with(['owner', 'contacts'])->find($id);
    }

    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $query = Company::query()
            ->with(['owner'])
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('inn', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            })
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->orderBy($filters['sort_by'] ?? 'created_at', $filters['sort_dir'] ?? 'desc');

        return $query->paginate($perPage);
    }

    public function create(CompanyDTO $dto): Company
    {
        return Company::create([
            'name' => $dto->name,
            'legal_name' => $dto->legalName,
            'inn' => $dto->inn,
            'website' => $dto->website,
            'email' => $dto->email,
            'phone' => $dto->phone,
            'employees_count' => $dto->employeesCount,
            'industry' => $dto->industry,
            'description' => $dto->description,
            'custom_fields' => $dto->customFields,
            'owner_id' => auth()->id(),
        ]);
    }

    public function update(Company $company, CompanyDTO $dto): Company
    {
        $company->update([
            'name' => $dto->name,
            'legal_name' => $dto->legalName,
            'inn' => $dto->inn,
            'website' => $dto->website,
            'email' => $dto->email,
            'phone' => $dto->phone,
            'employees_count' => $dto->employeesCount,
            'industry' => $dto->industry,
            'description' => $dto->description,
            'custom_fields' => $dto->customFields,
        ]);

        return $company->fresh();
    }

    public function delete(Company $company): void
    {
        $company->delete();
    }
}
