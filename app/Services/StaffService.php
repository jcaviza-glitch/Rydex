<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Staff accounts. Guards: nobody can demote or deactivate themselves, and the shop always keeps
 * at least one active admin. Changes that touch admins lock the admin rows so two admins acting
 * at once cannot both pass the "last admin" check.
 */
class StaffService
{
    /**
     * @param  array{name: string, email: string, role: string, password: string}  $data
     */
    public function create(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => UserRole::from($data['role']),
            'password' => $data['password'],
            'is_active' => true,
        ]);
    }

    /**
     * @param  array{name: string, email: string, role: string}  $data
     */
    public function update(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor) {
            $this->lockActiveAdmins();
            $user = User::findOrFail($user->id);
            $role = UserRole::from($data['role']);

            if ($user->isAdmin() && $role !== UserRole::Admin) {
                if ($user->is($actor)) {
                    throw new BusinessRuleException('You cannot change your own role. Ask another admin to do it.');
                }

                $this->ensureAnotherActiveAdmin($user, "{$user->name} is the only active admin. Make someone else an admin first.");
            }

            $user->update(['name' => $data['name'], 'email' => $data['email'], 'role' => $role]);

            return $user;
        });
    }

    public function deactivate(User $user, User $actor): User
    {
        return DB::transaction(function () use ($user, $actor) {
            $this->lockActiveAdmins();
            $user = User::findOrFail($user->id);

            if ($user->is($actor)) {
                throw new BusinessRuleException('You cannot deactivate your own account.');
            }

            if (! $user->is_active) {
                throw new BusinessRuleException("{$user->name} is already deactivated.");
            }

            if ($user->isAdmin()) {
                $this->ensureAnotherActiveAdmin($user, "{$user->name} is the only active admin, so the account cannot be deactivated.");
            }

            $user->update(['is_active' => false]);

            return $user;
        });
    }

    public function reactivate(User $user): User
    {
        if ($user->is_active) {
            throw new BusinessRuleException("{$user->name} is already active.");
        }

        $user->update(['is_active' => true]);

        return $user;
    }

    public function setPassword(User $user, string $password): User
    {
        $user->update(['password' => $password]);

        return $user;
    }

    private function lockActiveAdmins(): void
    {
        User::where('role', UserRole::Admin)->where('is_active', true)->lockForUpdate()->get(['id']);
    }

    private function ensureAnotherActiveAdmin(User $user, string $message): void
    {
        $others = User::where('role', UserRole::Admin)
            ->where('is_active', true)
            ->whereKeyNot($user->id)
            ->exists();

        if (! $others) {
            throw new BusinessRuleException($message);
        }
    }
}
