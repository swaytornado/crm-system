<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Contact;

class ContactPolicy
{
    public function view(User $user, Contact $contact): bool
    {
        if ($contact->owner_id === $user->id) {
            return true;
        }

        // Can view through company ownership
        if ($contact->company && $contact->company->owner_id === $user->id) {
            return true;
        }

        // Shared with user
        return $contact->shares()
            ->where('shared_with_id', $user->id)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->where('permission', 'view')
            ->exists();
    }

    public function update(User $user, Contact $contact): bool
    {
        if ($contact->owner_id === $user->id) {
            return true;
        }

        if ($contact->company && $contact->company->owner_id === $user->id) {
            return $user->hasPermission('edit-contact');
        }

        return $contact->shares()
            ->where('shared_with_id', $user->id)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->whereIn('permission', ['edit', 'manage'])
            ->exists();
    }

    public function delete(User $user, Contact $contact): bool
    {
        return $contact->owner_id === $user->id || $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('create-contact') || $user->hasRole('admin');
    }

    public function manage(User $user, Contact $contact): bool
    {
        return $contact->owner_id === $user->id || $user->hasRole('admin');
    }
}
