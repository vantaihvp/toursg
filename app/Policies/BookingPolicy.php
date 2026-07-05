<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/**
 * Only CMS users manage bookings; only admins may delete them.
 */
class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role->canManageContent();
    }

    public function view(User $user, Booking $booking): bool
    {
        return $user->role->canManageContent();
    }

    public function update(User $user, Booking $booking): bool
    {
        return $user->role->canManageContent();
    }

    public function delete(User $user, Booking $booking): bool
    {
        return $user->isAdmin();
    }
}
