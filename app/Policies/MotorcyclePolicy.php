<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Motorcycle;
use App\Models\User;

/**
 * All staff manage the fleet; rates, retiring and deleting are for admins.
 */
class MotorcyclePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Motorcycle $motorcycle): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Motorcycle $motorcycle): bool
    {
        return true;
    }

    public function updateRate(User $user, Motorcycle $motorcycle): bool
    {
        return $user->isAdmin();
    }

    public function retire(User $user, Motorcycle $motorcycle): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Motorcycle $motorcycle): bool
    {
        return $user->isAdmin();
    }
}
