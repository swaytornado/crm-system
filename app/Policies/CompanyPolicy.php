<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Company;

class CompanyPolicy
{
    public function view(User $user, Company $company): bool
    {
        // Owner can view
        if ($company->owner_id === $user->id) {
            return true;
        }

        // Shared with user?
        return $company->shares()
            ->where('shared_with_id', $user->id)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->where('permission', 'view')
            ->exists();
    }

    public function update(User $user, Company $company): bool
    {
        if ($company->owner_id === $user->id) {
            return true;
        }

        return $company->shares()
            ->where('shared_with_id', $user->id)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->whereIn('permission', ['edit', 'manage'])
            ->exists();
    }

    public function delete(User $user, Company $company): bool
    {
        return $company->owner_id === $user->id || $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('create-company') || $user->hasRole('admin');
    }

    public function manage(User $user, Company $company): bool
    {
        return $company->owner_id === $user->id || $user->hasRole('admin');
    }
}
