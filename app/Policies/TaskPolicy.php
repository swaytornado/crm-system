<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Task;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        if ($task->creator_id === $user->id) {
            return true;
        }

        if ($task->assignee_id === $user->id) {
            return true;
        }

        if ($task->deal && $this->view($user, $task->deal)) {
            return true;
        }

        if ($task->contact && $this->view($user, $task->contact)) {
            return true;
        }

        if ($task->company && $this->view($user, $task->company)) {
            return true;
        }

        return false;
    }

    public function update(User $user, Task $task): bool
    {
        if ($task->creator_id === $user->id) {
            return true;
        }

        // Assignee can update status
        if ($task->assignee_id === $user->id && $user->hasPermission('update-task-status')) {
            return true;
        }

        // Related entity owners
        if ($task->deal && $this->update($user, $task->deal)) {
            return true;
        }

        return false;
    }

    public function delete(User $user, Task $task): bool
    {
        return $task->creator_id === $user->id || $user->hasRole('admin');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('create-task') || $user->hasRole('admin');
    }

    public function complete(User $user, Task $task): bool
    {
        if ($task->assignee_id === $user->id) {
            return true;
        }

        if ($task->creator_id === $user->id) {
            return true;
        }

        return false;
    }
}
