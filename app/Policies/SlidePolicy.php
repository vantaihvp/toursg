<?php

namespace App\Policies;

use App\Models\Slide;
use App\Models\User;

/**
 * Authorisation rules for hero slides (auto-discovered by Laravel).
 */
class SlidePolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Slide $slide): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role->canManageContent();
    }

    public function update(User $user, Slide $slide): bool
    {
        return $user->role->canManageContent();
    }

    public function delete(User $user, Slide $slide): bool
    {
        return $user->role->canManageContent();
    }
}
