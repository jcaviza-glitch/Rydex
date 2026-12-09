<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Demo data is for local development and tests only; production gets nothing.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('Demo data is only seeded in local and testing environments. Nothing was seeded.');

            return;
        }

        $this->call([
            StaffSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
