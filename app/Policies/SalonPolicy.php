<?php

namespace App\Policies;

use App\Models\Salon;
use App\Models\User;

class SalonPolicy
{
    public function viewVendor(User $user, Salon $salon): bool
    {
        return $user->isSuperAdmin() || $salon->owner_id === $user->id;
    }

    public function update(User $user, Salon $salon): bool
    {
        return $user->isSuperAdmin() || $salon->owner_id === $user->id;
    }
}
