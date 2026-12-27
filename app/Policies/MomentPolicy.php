<?php

namespace App\Policies;

use App\Models\Moment;
use App\Models\User;

/**
 * Authorisation rules for scrapbook moments (auto-discovered by Laravel).
 */
class MomentPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Moment $moment): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role->canManageContent();
    }

    public function update(User $user, Moment $moment): bool
    {
        return $user->role->canManageContent();
    }

    public function delete(User $user, Moment $moment): bool
    {
        return $user->role->canManageContent();
    }
}
