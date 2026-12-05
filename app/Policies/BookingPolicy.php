<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        if ($booking->customer_id === $user->id) {
            return true;
        }
        if ($user->isVendor() && $booking->salon->owner_id === $user->id) {
            return true;
        }
        if ($user->isWorker() && $user->workerProfile?->id === $booking->worker_id) {
            return true;
        }
        return false;
    }

    public function cancel(User $user, Booking $booking): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        if ($booking->customer_id === $user->id) {
            return true;
        }
        return $user->isVendor() && $booking->salon->owner_id === $user->id;
    }

    public function manageVendor(User $user, Booking $booking): bool
    {
        return $user->isSuperAdmin() || ($user->isVendor() && $booking->salon->owner_id === $user->id);
    }
}
