<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Deal;

class DealPolicy
{
    public function view(User $user, Deal $deal): bool
    {
        if ($deal->owner_id === $user->id) {
            return true;
        }

        // View through contact or company ownership
        if ($deal->contact && $deal->contact->owner_id === $user->id) {
            return true;
        }

        if ($deal->company && $deal->company->owner_id === $user->id) {
            return true;
        }

        // Shared
        return $deal->shares()
            ->where('shared_with_id', $user->id)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->where('permission', 'view')
            ->exists();
    }

    public function update(User $user, Deal $deal): bool
    {
        if ($deal->owner_id === $user->id) {
            return true;
        }

        if ($deal->company && $deal->company->owner_id === $user->id) {
            return $user->hasPermission('edit-deal');
        }

        return $deal->shares()
            ->where('shared_with_id', $user->id)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->whereIn('permission', ['edit', 'manage'])
            ->exists();
    }

    public function delete(User $user, Deal $deal): bool
    {
        return $deal->owner_id === $user->id || $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('create-deal') || $user->hasRole('admin');
    }

    public function changeStage(User $user, Deal $deal): bool
    {
        return $this->update($user, $deal);
    }

    public function manage(User $user, Deal $deal): bool
    {
        return $deal->owner_id === $user->id || $user->hasRole('admin');
    }
}
