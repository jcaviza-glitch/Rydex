<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;

/**
 * All staff take and view payments; the rules live in PaymentService.
 */
class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }
}
