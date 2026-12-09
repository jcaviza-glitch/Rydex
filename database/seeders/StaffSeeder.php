<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Demo staff accounts (password: "password"). Safe to run more than once.
 */
class StaffSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('StaffSeeder creates demo accounts with known passwords and only runs in local or testing.');
        }

        $accounts = [
            ['email' => 'admin@rydex.test', 'name' => 'Marisol Dizon', 'role' => UserRole::Admin],
            ['email' => 'staff@rydex.test', 'name' => 'Paolo Santos', 'role' => UserRole::Staff],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'role' => $account['role'],
                    'is_active' => true,
                    'password' => 'password',
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
