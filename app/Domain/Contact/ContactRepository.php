<?php

namespace App\Domain\Contact;

use App\Domain\Contact\Contact;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface ContactRepository
{
    public function findById(int $id): ?Contact;

    public function findByEmail(string $email): ?Contact;

    public function paginate(array $filters, int $perPage = 25): LengthAwarePaginator;

    public function create(ContactDTO $dto): Contact;

    public function update(Contact $contact, ContactDTO $dto): Contact;

    public function delete(Contact $contact): void;

    public function search(string $query, int $limit = 10): Collection;
}
