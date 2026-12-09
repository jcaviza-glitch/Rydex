<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MaintenanceLog;
use App\Models\User;

/**
 * All staff record maintenance; the rules live in MaintenanceService.
 */
class MaintenanceLogPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, MaintenanceLog $log): bool
    {
        return true;
    }
}
