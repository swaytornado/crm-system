<?php

namespace App\Infrastructure\Repositories;

use App\Domain\Contact\Contact;
use App\Domain\Contact\ContactDTO;
use App\Domain\Contact\ContactRepository;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class EloquentContactRepository implements ContactRepository
{
    public function findById(int $id): ?Contact
    {
        return Contact::with(['company', 'assignee', 'deals', 'activities'])->find($id);
    }

    public function findByEmail(string $email): ?Contact
    {
        return Contact::where('email', $email)->first();
    }

    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $query = Contact::query()
            ->with(['company', 'assignee'])
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->whereFullText(['first_name', 'last_name', 'email', 'phone'], $search);
            })
            ->when($filters['status'] ?? null, fn($q, $v) => $q->where('status', $v))
            ->when($filters['company_id'] ?? null, fn($q, $v) => $q->where('company_id', $v))
            ->when($filters['assigned_to'] ?? null, fn($q, $v) => $q->where('assigned_to', $v))
            ->when($filters['tags'] ?? null, function ($q, $tags) {
                foreach ((array)$tags as $tag) {
                    $q->whereJsonContains('tags', $tag);
                }
            })
            ->orderBy($filters['sort_by'] ?? 'created_at', $filters['sort_dir'] ?? 'desc');

        return $query->paginate($perPage);
    }

    public function create(ContactDTO $dto): Contact
    {
        return Contact::create([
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
            'created_by' => auth()->id(),
        ]);
    }

    public function update(Contact $contact, ContactDTO $dto): Contact
    {
        $contact->update([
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
        ]);

        return $contact->fresh();
    }

    public function delete(Contact $contact): void
    {
        $contact->delete(); // Soft delete
    }

    public function search(string $query, int $limit = 10): Collection
    {
        return Contact::whereFullText(['first_name', 'last_name', 'email', 'phone'], $query)
            ->limit($limit)
            ->get(['id', 'first_name', 'last_name', 'email', 'phone']);
    }
}
