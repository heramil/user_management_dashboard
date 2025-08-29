<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function deleteAny(User $user): bool
    {
        return (bool) $user->is_admin;
    }

    public function delete(User $user, User $target): bool
    {
        // Must be an admin
        if (! $this->deleteAny($user)) {
            return false;
        }
        // Cannot delete yourself
        if ($user->id === $target->id) {
            return false;
        }
        // (Optional) Prevent deleting other admins
        if ($target->is_admin) {
            return false;
        }

        return true;
    }
}