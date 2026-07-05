<?php

namespace App\Policies;

use App\Models\Tour;
use App\Models\User;

/**
 * Authorisation rules for the Tour resource. Registered automatically by
 * Laravel's policy auto-discovery (App\Models\Tour -> App\Policies\TourPolicy).
 */
class TourPolicy
{
    public function viewAny(?User $user): bool
    {
        return true; // Public catalogue.
    }

    public function view(?User $user, Tour $tour): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->role->canManageContent();
    }

    public function update(User $user, Tour $tour): bool
    {
        return $user->role->canManageContent();
    }

    public function delete(User $user, Tour $tour): bool
    {
        return $user->isAdmin();
    }
}
